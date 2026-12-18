@extends('voyager::master')

@section('page_title', 'WhatsApp API')

@section('content')
<div class="container-fluid py-3 wa-api-page">
    <style>
        .wa-api-page { max-width: 1400px; }
        .wa-api-page .wa-hero {
            background: linear-gradient(135deg, #0f172a 0%, #14532d 55%, #166534 100%);
            color: #fff;
            border-radius: 14px;
            padding: 1.25rem 1.5rem;
            margin-bottom: 1.25rem;
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
            align-items: center;
        }
        .wa-api-page .wa-hero h1 {
            margin: 0;
            font-size: 1.45rem;
            font-weight: 800;
            color: #fff;
        }
        .wa-api-page .wa-hero p { margin: .35rem 0 0; opacity: .88; font-size: .9rem; }
        .wa-api-page .wa-card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 1rem 1.1rem;
            margin-bottom: 1rem;
            box-shadow: 0 1px 3px rgba(0,0,0,.05);
        }
        .wa-api-page .wa-card h3 {
            margin: 0 0 .85rem;
            font-size: .95rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: .04em;
            color: #14532d;
        }
        .wa-api-page .wa-card h4 {
            margin: 0 0 .65rem;
            font-size: .88rem;
            font-weight: 700;
            color: #111827;
        }
        .wa-api-page label {
            font-size: .75rem;
            font-weight: 700;
            color: #4b5563;
            margin-bottom: .2rem;
        }
        .wa-api-page .form-control {
            border-radius: 8px;
            font-size: .86rem;
        }
        .wa-api-page .wa-actions {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: .9rem;
        }
        .wa-api-page .wa-action {
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: .85rem;
            background: #f8fafc;
        }
        .wa-api-page .wa-badge {
            display: inline-block;
            font-size: .65rem;
            font-weight: 800;
            padding: .15rem .4rem;
            border-radius: 4px;
            margin-right: .35rem;
            vertical-align: middle;
        }
        .wa-api-page .wa-get { background: #dbeafe; color: #1d4ed8; }
        .wa-api-page .wa-post { background: #dcfce7; color: #15803d; }
        .wa-api-page .wa-del { background: #fee2e2; color: #b91c1c; }
        .wa-api-page .wa-btn {
            border: none;
            border-radius: 8px;
            padding: .45rem .8rem;
            font-size: .8rem;
            font-weight: 700;
            color: #fff;
            background: #16a34a;
            cursor: pointer;
        }
        .wa-api-page .wa-btn:disabled { opacity: .6; cursor: wait; }
        .wa-api-page .wa-btn-dark { background: #0f172a; }
        .wa-api-page .wa-btn-blue { background: #2563eb; }
        .wa-api-page .wa-btn-red { background: #dc2626; }
        .wa-api-page .wa-response {
            background: #0f172a;
            color: #e2e8f0;
            border-radius: 12px;
            padding: 1rem;
            min-height: 280px;
            max-height: 70vh;
            overflow: auto;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: .78rem;
            white-space: pre-wrap;
            word-break: break-word;
        }
        .wa-api-page .wa-conn-panel {
            margin-top: .9rem;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 1rem;
            background: #f8fafc;
            text-align: center;
        }
        .wa-api-page .wa-conn-status {
            display: inline-flex;
            align-items: center;
            gap: .45rem;
            font-weight: 800;
            font-size: .95rem;
            margin-bottom: .65rem;
        }
        .wa-api-page .wa-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #94a3b8;
        }
        .wa-api-page .wa-conn-status.is-connected { color: #15803d; }
        .wa-api-page .wa-conn-status.is-connected .wa-dot { background: #22c55e; }
        .wa-api-page .wa-conn-status.is-waiting { color: #b45309; }
        .wa-api-page .wa-conn-status.is-waiting .wa-dot { background: #f59e0b; }
        .wa-api-page .wa-conn-status.is-offline { color: #64748b; }
        .wa-api-page .wa-qr-wrap { display: none; }
        .wa-api-page .wa-qr-wrap img {
            max-width: 240px;
            width: 100%;
            background: #fff;
            padding: 10px;
            border-radius: 10px;
            border: 1px solid #e5e7eb;
        }
        .wa-api-page .wa-connected-box {
            display: none;
            padding: 1.25rem 1rem;
            border-radius: 10px;
            background: #ecfdf5;
            border: 1px solid #86efac;
            color: #166534;
            font-size: 1.05rem;
            font-weight: 800;
        }
        .wa-api-page .wa-conn-actions {
            margin-top: .75rem;
            display: flex;
            justify-content: center;
            gap: .5rem;
            flex-wrap: wrap;
        }
        .wa-api-page .wa-btn-outline {
            background: #fff;
            color: #0f172a;
            border: 1px solid #cbd5e1;
        }
        .wa-api-page .wa-sticky {
            position: sticky;
            top: 70px;
        }
        .wa-api-page .wa-section-title {
            font-size: 1rem;
            font-weight: 800;
            margin: 1.1rem 0 .6rem;
            color: #111827;
        }
        .wa-api-page .wa-link {
            color: #bbf7d0;
            font-weight: 700;
            text-decoration: underline;
        }
    </style>

    <div class="wa-hero">
        <div>
            <h1>WhatsApp API Console</h1>
            <p>
                Postman collection ke saare endpoints yahan se call karo.
                External UI:
                <a class="wa-link" href="{{ $defaults['chatUrl'] }}" target="_blank" rel="noopener">whatsapi.biztekapps.us/chat</a>
            </p>
        </div>
        <div>
            <button type="button" class="wa-btn wa-btn-dark" id="waRefreshStatus">Check Status</button>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-7">
            <div class="wa-card">
                <h3>Connection</h3>
                <div class="row">
                    <div class="col-md-6 mb-2">
                        <label>Base URL</label>
                        <input type="text" class="form-control" id="waBaseUrl" value="{{ $defaults['base_url'] }}">
                    </div>
                    <div class="col-md-6 mb-2">
                        <label>Session Name</label>
                        <input type="text" class="form-control" id="waSession" value="{{ $defaults['sessionName'] }}">
                    </div>
                    <div class="col-md-12 mb-2">
                        <label>Auth Token (x-auth-token)</label>
                        <input type="text" class="form-control" id="waToken" value="{{ $defaults['token'] }}">
                    </div>
                    <div class="col-md-6 mb-2">
                        <label>Default Phone</label>
                        <input type="text" class="form-control" id="waPhone" value="{{ $defaults['phone'] }}" placeholder="923001234567">
                    </div>
                    <div class="col-md-6 mb-2">
                        <label>Default Group ID</label>
                        <input type="text" class="form-control" id="waGroupId" value="{{ $defaults['groupId'] }}" placeholder="120363...@g.us">
                    </div>
                </div>
                <div class="wa-conn-panel" id="waConnPanel">
                    <div class="wa-conn-status is-offline" id="waConnStatus">
                        <span class="wa-dot"></span>
                        <span id="waConnStatusText">Checking…</span>
                    </div>

                    <div class="wa-connected-box" id="waConnectedBox">
                        Connected
                        <div class="small mt-1" style="font-weight:600;opacity:.85" id="waConnectedMeta"></div>
                    </div>

                    <div class="wa-qr-wrap" id="waQrWrap">
                        <img id="waQrImg" alt="WhatsApp QR">
                        <div class="small text-muted mt-2">Scan with WhatsApp → Linked devices</div>
                    </div>

                    <div class="wa-conn-actions">
                        <button type="button" class="wa-btn wa-btn-outline" id="waReloadQr">Reload QR</button>
                        <button type="button" class="wa-btn wa-btn-dark" id="waRefreshStatusInline">Refresh Status</button>
                    </div>
                </div>
            </div>

            <div class="wa-section-title">Status / Session</div>
            <div class="wa-actions">
                <div class="wa-action" data-action="status">
                    <h4><span class="wa-badge wa-get">GET</span> Status</h4>
                    <button type="button" class="wa-btn wa-run">Run</button>
                </div>
                <div class="wa-action" data-action="status_lowercase">
                    <h4><span class="wa-badge wa-get">GET</span> Status (lowercase)</h4>
                    <button type="button" class="wa-btn wa-run">Run</button>
                </div>
                <div class="wa-action" data-action="health">
                    <h4><span class="wa-badge wa-get">GET</span> Health</h4>
                    <button type="button" class="wa-btn wa-run">Run</button>
                </div>
                <div class="wa-action" data-action="terminate_session">
                    <h4><span class="wa-badge wa-post">POST</span> Terminate Session</h4>
                    <button type="button" class="wa-btn wa-btn-red wa-run">Run</button>
                </div>
                <div class="wa-action" data-action="delete_session">
                    <h4><span class="wa-badge wa-del">DELETE</span> Delete Session</h4>
                    <button type="button" class="wa-btn wa-btn-red wa-run">Run</button>
                </div>
            </div>

            <div class="wa-section-title">Messaging</div>
            <div class="wa-actions">
                <div class="wa-action" data-action="send_message">
                    <h4><span class="wa-badge wa-post">POST</span> Send Message</h4>
                    <div class="mb-2">
                        <label>Number</label>
                        <input type="text" class="form-control wa-field" name="number" data-from="phone">
                    </div>
                    <div class="mb-2">
                        <label>Message</label>
                        <textarea class="form-control wa-field" name="message" rows="2">Hello from Print247</textarea>
                    </div>
                    <button type="button" class="wa-btn wa-run">Send</button>
                </div>

                <div class="wa-action" data-action="send_file" data-multipart="1">
                    <h4><span class="wa-badge wa-post">POST</span> Send File</h4>
                    <div class="mb-2">
                        <label>Number</label>
                        <input type="text" class="form-control wa-field" name="number" data-from="phone">
                    </div>
                    <div class="mb-2">
                        <label>Message</label>
                        <input type="text" class="form-control wa-field" name="message" value="Test File">
                    </div>
                    <div class="mb-2">
                        <label>File</label>
                        <input type="file" class="form-control wa-file" name="file">
                    </div>
                    <button type="button" class="wa-btn wa-run">Send File</button>
                </div>

                <div class="wa-action" data-action="send_group_message">
                    <h4><span class="wa-badge wa-post">POST</span> Send Group Message</h4>
                    <div class="mb-2">
                        <label>Group ID</label>
                        <input type="text" class="form-control wa-field" name="groupId" data-from="group">
                    </div>
                    <div class="mb-2">
                        <label>Message</label>
                        <textarea class="form-control wa-field" name="message" rows="2">Hello Group</textarea>
                    </div>
                    <button type="button" class="wa-btn wa-run">Send</button>
                </div>

                <div class="wa-action" data-action="send_group_file" data-multipart="1">
                    <h4><span class="wa-badge wa-post">POST</span> Send Group File</h4>
                    <div class="mb-2">
                        <label>Group ID</label>
                        <input type="text" class="form-control wa-field" name="groupId" data-from="group">
                    </div>
                    <div class="mb-2">
                        <label>Message</label>
                        <input type="text" class="form-control wa-field" name="message" value="Group File">
                    </div>
                    <div class="mb-2">
                        <label>File</label>
                        <input type="file" class="form-control wa-file" name="file">
                    </div>
                    <button type="button" class="wa-btn wa-run">Send File</button>
                </div>
            </div>

            <div class="wa-section-title">Groups</div>
            <div class="wa-actions">
                <div class="wa-action" data-action="list_groups">
                    <h4><span class="wa-badge wa-get">GET</span> List Groups</h4>
                    <button type="button" class="wa-btn wa-btn-blue wa-run">List</button>
                </div>

                <div class="wa-action" data-action="group_metadata">
                    <h4><span class="wa-badge wa-get">GET</span> Group Metadata</h4>
                    <div class="mb-2">
                        <label>Group ID</label>
                        <input type="text" class="form-control wa-field" name="groupId" data-from="group">
                    </div>
                    <button type="button" class="wa-btn wa-run">Run</button>
                </div>

                <div class="wa-action" data-action="create_group">
                    <h4><span class="wa-badge wa-post">POST</span> Create Group</h4>
                    <div class="mb-2">
                        <label>Subject</label>
                        <input type="text" class="form-control wa-field" name="subject" value="My Test Group">
                    </div>
                    <div class="mb-2">
                        <label>Participants (comma separated)</label>
                        <input type="text" class="form-control wa-field" name="participants" placeholder="92300...,92311...">
                    </div>
                    <button type="button" class="wa-btn wa-run">Create</button>
                </div>

                <div class="wa-action" data-action="add_participant">
                    <h4><span class="wa-badge wa-post">POST</span> Add Participant</h4>
                    <div class="mb-2">
                        <label>Group ID</label>
                        <input type="text" class="form-control wa-field" name="groupId" data-from="group">
                    </div>
                    <div class="mb-2">
                        <label>Participants</label>
                        <input type="text" class="form-control wa-field" name="participants" placeholder="923001234567">
                    </div>
                    <button type="button" class="wa-btn wa-run">Add</button>
                </div>

                <div class="wa-action" data-action="remove_participant">
                    <h4><span class="wa-badge wa-post">POST</span> Remove Participant</h4>
                    <div class="mb-2">
                        <label>Group ID</label>
                        <input type="text" class="form-control wa-field" name="groupId" data-from="group">
                    </div>
                    <div class="mb-2">
                        <label>Participants</label>
                        <input type="text" class="form-control wa-field" name="participants">
                    </div>
                    <button type="button" class="wa-btn wa-btn-red wa-run">Remove</button>
                </div>

                <div class="wa-action" data-action="promote_participant">
                    <h4><span class="wa-badge wa-post">POST</span> Promote Participant</h4>
                    <div class="mb-2">
                        <label>Group ID</label>
                        <input type="text" class="form-control wa-field" name="groupId" data-from="group">
                    </div>
                    <div class="mb-2">
                        <label>Participants</label>
                        <input type="text" class="form-control wa-field" name="participants">
                    </div>
                    <button type="button" class="wa-btn wa-run">Promote</button>
                </div>

                <div class="wa-action" data-action="demote_participant">
                    <h4><span class="wa-badge wa-post">POST</span> Demote Participant</h4>
                    <div class="mb-2">
                        <label>Group ID</label>
                        <input type="text" class="form-control wa-field" name="groupId" data-from="group">
                    </div>
                    <div class="mb-2">
                        <label>Participants</label>
                        <input type="text" class="form-control wa-field" name="participants">
                    </div>
                    <button type="button" class="wa-btn wa-run">Demote</button>
                </div>

                <div class="wa-action" data-action="update_group_subject">
                    <h4><span class="wa-badge wa-post">POST</span> Update Group Subject</h4>
                    <div class="mb-2">
                        <label>Group ID</label>
                        <input type="text" class="form-control wa-field" name="groupId" data-from="group">
                    </div>
                    <div class="mb-2">
                        <label>Subject</label>
                        <input type="text" class="form-control wa-field" name="subject" value="New Group Name">
                    </div>
                    <button type="button" class="wa-btn wa-run">Update</button>
                </div>

                <div class="wa-action" data-action="leave_group">
                    <h4><span class="wa-badge wa-post">POST</span> Leave Group</h4>
                    <div class="mb-2">
                        <label>Group ID</label>
                        <input type="text" class="form-control wa-field" name="groupId" data-from="group">
                    </div>
                    <button type="button" class="wa-btn wa-btn-red wa-run">Leave</button>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="wa-card wa-sticky">
                <h3>API Response (JSON)</h3>
                <div class="wa-response" id="waResponse">Ready. Koi bhi action Run karo.</div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var callUrl = @json(url('admin/whatsapp-api/call'));
    var csrf = @json(csrf_token());
    var pollTimer = null;
    var statusBusy = false;

    function connectionPayload() {
        return {
            base_url: document.getElementById('waBaseUrl').value.trim(),
            token: document.getElementById('waToken').value.trim(),
            sessionName: document.getElementById('waSession').value.trim()
        };
    }

    function fillDefaults(card) {
        card.querySelectorAll('[data-from="phone"]').forEach(function (el) {
            if (!el.value) el.value = document.getElementById('waPhone').value.trim();
        });
        card.querySelectorAll('[data-from="group"]').forEach(function (el) {
            if (!el.value) el.value = document.getElementById('waGroupId').value.trim();
        });
    }

    function setConnUi(state, meta) {
        var statusEl = document.getElementById('waConnStatus');
        var statusText = document.getElementById('waConnStatusText');
        var qrWrap = document.getElementById('waQrWrap');
        var connectedBox = document.getElementById('waConnectedBox');
        var connectedMeta = document.getElementById('waConnectedMeta');
        var reloadBtn = document.getElementById('waReloadQr');

        statusEl.classList.remove('is-connected', 'is-waiting', 'is-offline');
        if (state === 'connected') {
            statusEl.classList.add('is-connected');
            statusText.textContent = 'Connected';
            qrWrap.style.display = 'none';
            connectedBox.style.display = 'block';
            connectedMeta.textContent = meta || '';
            reloadBtn.style.display = 'none';
            stopPoll();
        } else if (state === 'qr') {
            statusEl.classList.add('is-waiting');
            statusText.textContent = 'Waiting for QR scan';
            connectedBox.style.display = 'none';
            qrWrap.style.display = 'block';
            reloadBtn.style.display = 'inline-block';
            startPoll();
        } else {
            statusEl.classList.add('is-offline');
            statusText.textContent = meta || 'Not connected';
            connectedBox.style.display = 'none';
            qrWrap.style.display = 'none';
            reloadBtn.style.display = 'inline-block';
            stopPoll();
        }
    }

    function applyStatusResponse(data, showJson) {
        if (showJson) {
            document.getElementById('waResponse').textContent = JSON.stringify(data, null, 2);
        }

        var resp = (data && data.response) ? data.response : data;
        if (!resp || typeof resp !== 'object') {
            setConnUi('offline', 'Status unavailable');
            return;
        }

        var connected = !!(resp.connected || resp.state === 'open' || resp.state === 'CONNECTED');
        var qr = resp.qr || null;
        var sessionName = resp.sessionName || connectionPayload().sessionName;
        var wid = resp.wid || '';

        if (connected) {
            setConnUi('connected', (sessionName ? ('Session: ' + sessionName) : '') + (wid ? (' · ' + wid) : ''));
            return;
        }

        if (qr && typeof qr === 'string' && qr.indexOf('data:image') === 0) {
            document.getElementById('waQrImg').src = qr;
            setConnUi('qr');
            return;
        }

        setConnUi('offline', resp.message || ('State: ' + (resp.state || 'unknown')));
    }

    function showResponse(data) {
        document.getElementById('waResponse').textContent = JSON.stringify(data, null, 2);
        var resp = data && data.response ? data.response : null;
        if (resp && (resp.qr !== undefined || resp.connected !== undefined || resp.state !== undefined)) {
            applyStatusResponse(data, false);
        }
    }

    function callStatus(opts) {
        opts = opts || {};
        if (statusBusy) return Promise.resolve();
        statusBusy = true;

        var fd = new FormData();
        fd.append('_token', csrf);
        fd.append('action', 'status');
        var conn = connectionPayload();
        Object.keys(conn).forEach(function (k) { fd.append(k, conn[k]); });

        if (opts.showLoading) {
            document.getElementById('waResponse').textContent = 'Checking status...';
        }

        return fetch(callUrl, {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        }).then(function (r) {
            return r.json().then(function (j) { return j; });
        }).then(function (body) {
            applyStatusResponse(body, !!opts.showJson);
            return body;
        }).catch(function (err) {
            if (opts.showJson) {
                document.getElementById('waResponse').textContent = JSON.stringify({ ok: false, message: String(err) }, null, 2);
            }
            setConnUi('offline', 'Status request failed');
        }).finally(function () {
            statusBusy = false;
        });
    }

    function startPoll() {
        if (pollTimer) return;
        pollTimer = setInterval(function () {
            callStatus({ showJson: false, showLoading: false });
        }, 4000);
    }

    function stopPoll() {
        if (pollTimer) {
            clearInterval(pollTimer);
            pollTimer = null;
        }
    }

    function runAction(card) {
        var action = card.getAttribute('data-action');
        var multipart = card.getAttribute('data-multipart') === '1';
        var btn = card.querySelector('.wa-run');
        fillDefaults(card);

        var fd = new FormData();
        fd.append('_token', csrf);
        fd.append('action', action);
        var conn = connectionPayload();
        Object.keys(conn).forEach(function (k) { fd.append(k, conn[k]); });

        card.querySelectorAll('.wa-field').forEach(function (el) {
            fd.append(el.name, el.value);
        });

        if (multipart) {
            var fileInput = card.querySelector('.wa-file');
            if (!fileInput || !fileInput.files || !fileInput.files[0]) {
                showResponse({ ok: false, message: 'Please select a file.' });
                return;
            }
            fd.append('file', fileInput.files[0]);
        }

        btn.disabled = true;
        document.getElementById('waResponse').textContent = 'Calling ' + action + '...';

        fetch(callUrl, {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        }).then(function (r) { return r.json().then(function (j) { return { status: r.status, body: j }; }); })
          .then(function (res) {
              showResponse(res.body);
              if (action === 'status' || action === 'status_lowercase' || action === 'terminate_session' || action === 'delete_session') {
                  callStatus({ showJson: false });
              }
          })
          .catch(function (err) { showResponse({ ok: false, message: String(err) }); })
          .finally(function () { btn.disabled = false; });
    }

    document.querySelectorAll('.wa-action .wa-run').forEach(function (btn) {
        btn.addEventListener('click', function () {
            runAction(btn.closest('.wa-action'));
        });
    });

    function refreshStatusClick() {
        callStatus({ showJson: true, showLoading: true });
    }

    document.getElementById('waRefreshStatus').addEventListener('click', refreshStatusClick);
    document.getElementById('waRefreshStatusInline').addEventListener('click', refreshStatusClick);
    document.getElementById('waReloadQr').addEventListener('click', function () {
        document.getElementById('waConnStatusText').textContent = 'Reloading QR…';
        callStatus({ showJson: true, showLoading: true });
    });

    document.querySelectorAll('.wa-action').forEach(fillDefaults);

    // Initial status + auto-poll while waiting for scan
    callStatus({ showJson: true, showLoading: true });
})();
</script>
@endsection
