<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f6f0ff;
            color: #3b0764;
            font-size: 14px;
        }
        .wrap { max-width: 920px; margin: 0 auto; padding: 16px; }
        .hero {
            background: linear-gradient(135deg, #6b21a8, #a855f7);
            color: #fff;
            border-radius: 14px;
            padding: 16px 18px;
            margin-bottom: 14px;
        }
        .hero h1 { margin: 0 0 4px; font-size: 1.2rem; }
        .hero p { margin: 0; opacity: .92; font-size: 12px; word-break: break-all; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        @media (max-width: 800px) { .grid { grid-template-columns: 1fr; } }
        .card {
            background: #fff;
            border: 1px solid #e9d5ff;
            border-radius: 12px;
            padding: 14px;
        }
        label { display: block; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; margin: 8px 0 4px; color: #7e22ce; }
        input, select {
            width: 100%;
            padding: 8px 10px;
            border: 1px solid #d8b4fe;
            border-radius: 8px;
            font-size: 14px;
        }
        .row3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 8px; }
        .btn {
            width: 100%;
            margin-top: 14px;
            padding: 11px;
            border: 0;
            border-radius: 10px;
            background: linear-gradient(135deg, #7c3aed, #a855f7);
            color: #fff;
            font-weight: 700;
            cursor: pointer;
        }
        .btn:disabled { opacity: .6; cursor: not-allowed; }
        .select2-container { width: 100% !important; margin-bottom: 2px; }
        .select2-container--default .select2-selection--single,
        .select2-container--default .select2-selection--multiple {
            border: 1px solid #d8b4fe;
            border-radius: 8px;
            min-height: 38px;
        }
        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 36px;
            color: #3b0764;
        }
        .select2-container--default .select2-selection--single .select2-selection__arrow { height: 36px; }
        .select2-dropdown { border-color: #d8b4fe; }
        .select2-container--default .select2-results__option--highlighted[aria-selected] {
            background: #7c3aed;
        }
        .result { background: #faf5ff; border-radius: 10px; padding: 10px; min-height: 220px; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 6px 4px; border-bottom: 1px dashed #e9d5ff; }
        td.k { font-weight: 600; color: #6b21a8; width: 48%; }
        td.v { text-align: right; font-variant-numeric: tabular-nums; }
        .final { font-size: 18px; font-weight: 800; color: #581c87; }
        pre { background: #1e1b4b; color: #e9d5ff; padding: 10px; border-radius: 8px; overflow: auto; font-size: 11px; max-height: 220px; }
        .err { color: #b91c1c; font-weight: 600; }
        .muted { color: #7c3aed; font-size: 12px; }
        .json-head { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-top: 8px; }
        .json-head label { margin: 0; }
        .copy-btn {
            border: 1px solid #d8b4fe;
            background: #f3e8ff;
            color: #6b21a8;
            border-radius: 8px;
            padding: 4px 10px;
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
        }
        .copy-btn.ok { background: #dcfce7; border-color: #86efac; color: #166534; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="hero">
        <h1>China AI Mylar Price – Test</h1>
        <p>Session POST: {{ $calculateUrl }}<br>Public API: {{ $apiUrl }}</p>
        <p style="margin-top:8px"><a href="{{ $logsUrl }}" style="color:#fff;font-weight:700">Saved costs →</a></p>
    </div>
    <div class="grid">
        <form class="card" id="test-form">
            <label>Product</label>
            <select name="product_id" class="js-select2" required>
                @foreach($products as $p)
                    <option value="{{ $p->id }}" @if($p->id == 36) selected @endif>{{ $p->id }} — {{ $p->img_name }}</option>
                @endforeach
            </select>

            <label>Material</label>
            <select name="material_id" class="js-select2" required>
                @foreach($materials as $m)
                    <option value="{{ $m->id }}" @if($m->id == 55) selected @endif>{{ $m->id }} — {{ $m->product_name }} (type {{ $m->type }})</option>
                @endforeach
            </select>

            <label>Dimensions (W / L / G)</label>
            <div class="row3">
                <input name="dim_w" type="number" step="any" min="0.01" value="4" required>
                <input name="dim_l" type="number" step="any" min="0.01" value="6" required>
                <input name="dim_g" type="number" step="any" min="0" value="2">
            </div>

            <div class="row3">
                <div>
                    <label>Micron</label>
                    <select name="micron" class="js-select2">
                        @foreach($microns as $micron)
                            <option value="{{ $micron }}" @if($micron == 90) selected @endif>{{ $micron }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label>Qty</label>
                    <input name="qty" type="number" min="1" value="500" required>
                </div>
                <div>
                    <label>No of SKU</label>
                    <input name="no_of_sku" type="number" min="1" max="50" value="1">
                </div>
            </div>

            <label>Finishes (optional)</label>
            <select name="finishing_ids[]" class="js-select2" multiple data-placeholder="Search finishes">
                @foreach($finishes as $finish)
                    <option value="{{ $finish->id }}">{{ $finish->name }} ({{ $finish->id }})</option>
                @endforeach
            </select>

            <div class="row3">
                <div>
                    <label>Ship override / unit</label>
                    <input name="shipment_cost" type="number" step="any" min="0" placeholder="auto">
                </div>
                <div>
                    <label>Ship service</label>
                    <input name="shipment_service_id" type="number" min="1" value="9">
                </div>
                <div>
                    <label>Premium % override</label>
                    <input name="premium_percent" type="number" step="any" min="0" placeholder="auto">
                </div>
            </div>

            <label>Chat ID</label>
            <input name="chat_id" type="text" maxlength="100" placeholder="optional chat id">

            <button class="btn" type="submit" id="btn">Get China AI Final Unit Cost</button>
        </form>

        <div class="card">
            <div class="muted">Result</div>
            <div class="result" id="result"><span class="muted">Form bharo aur submit karo.</span></div>
            <div class="json-head">
                <label>Request payload</label>
                <button type="button" class="copy-btn" data-copy="request">Copy</button>
            </div>
            <pre id="request-json">{}</pre>
            <div class="json-head">
                <label>AI payload</label>
                <button type="button" class="copy-btn" data-copy="payload">Copy</button>
            </div>
            <pre id="payload-json">{}</pre>
            <div class="json-head">
                <label>Response JSON</label>
                <button type="button" class="copy-btn" data-copy="raw">Copy</button>
            </div>
            <pre id="raw">{}</pre>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
(function () {
    $('.js-select2').not('[multiple]').select2({ width: '100%' });
    $('select[name="finishing_ids[]"]').select2({
        width: '100%',
        allowClear: true,
        placeholder: 'Search finishes',
        closeOnSelect: false
    });

    const form = document.getElementById('test-form');
    const btn = document.getElementById('btn');
    const result = document.getElementById('result');
    const raw = document.getElementById('raw');
    const requestJson = document.getElementById('request-json');
    const payloadJson = document.getElementById('payload-json');
    const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    function copyText(text, btn) {
        const done = function () {
            const old = btn.textContent;
            btn.textContent = 'Copied';
            btn.classList.add('ok');
            setTimeout(function () {
                btn.textContent = old;
                btn.classList.remove('ok');
            }, 1200);
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(done).catch(function () {
                fallbackCopy(text);
                done();
            });
            return;
        }
        fallbackCopy(text);
        done();
    }

    function fallbackCopy(text) {
        const ta = document.createElement('textarea');
        ta.value = text;
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        document.body.removeChild(ta);
    }

    document.querySelectorAll('.copy-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const id = btn.getAttribute('data-copy');
            const map = { request: requestJson, payload: payloadJson, raw: raw };
            const el = map[id];
            copyText(el ? el.textContent : '', btn);
        });
    });

    function payloadFromForm() {
        const fd = new FormData(form);
        const dims = [fd.get('dim_w'), fd.get('dim_l'), fd.get('dim_g')]
            .map(function (v) { return v === '' || v === null ? null : Number(v); })
            .filter(function (v) { return v !== null && v > 0; });
        const finishingIds = ($(form).find('[name="finishing_ids[]"]').val() || []).map(Number);
        const body = {
            product_id: Number(fd.get('product_id')),
            material_id: Number(fd.get('material_id')),
            dimensions: dims,
            micron: Number(fd.get('micron')),
            qty: Number(fd.get('qty')),
            no_of_sku: Number(fd.get('no_of_sku') || 1),
            finishing_ids: finishingIds,
            shipment_service_id: fd.get('shipment_service_id') ? Number(fd.get('shipment_service_id')) : null,
        };
        if (fd.get('shipment_cost')) body.shipment_cost = Number(fd.get('shipment_cost'));
        if (fd.get('premium_percent')) body.premium_percent = Number(fd.get('premium_percent'));
        if (fd.get('chat_id')) body.chat_id = String(fd.get('chat_id'));
        return body;
    }

    function render(data, httpStatus) {
        raw.textContent = JSON.stringify(data, null, 2);
        payloadJson.textContent = JSON.stringify((data && data.payload) ? data.payload : {}, null, 2);
        if (!data || data.status !== 'success') {
            const msg = (data && data.message) ? data.message : 'Request failed';
            const errors = data && data.errors ? JSON.stringify(data.errors, null, 2) : '';
            result.innerHTML = '<div class="err">' + httpStatus + ' — ' + msg + '</div><pre style="background:#450a0a;color:#fecaca">' + errors + '</pre>';
            return;
        }
        result.innerHTML =
            '<table>' +
            '<tr><td class="k">Saved id</td><td class="v">' + (data.id ?? '—') + '</td></tr>' +
            '<tr><td class="k">Chat id</td><td class="v">' + (data.chat_id ?? '—') + '</td></tr>' +
            '<tr><td class="k final">Final unit cost</td><td class="v final">' + (data.final_unit_cost ?? '—') + '</td></tr>' +
            '<tr><td class="k">Total price</td><td class="v">' + (data.total_price ?? '—') + '</td></tr>' +
            '</table>';
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        btn.disabled = true;
        btn.textContent = 'Calling…';
        const body = payloadFromForm();
        requestJson.textContent = JSON.stringify(body, null, 2);
        raw.textContent = JSON.stringify({ request: body }, null, 2);
        fetch(@json($calculateUrl), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf,
            },
            credentials: 'same-origin',
            body: JSON.stringify(body),
        })
            .then(function (res) {
                return res.json().then(function (json) { render(json, res.status); });
            })
            .catch(function (err) {
                result.innerHTML = '<div class="err">' + err.message + '</div>';
            })
            .finally(function () {
                btn.disabled = false;
                btn.textContent = 'Get China AI Final Unit Cost';
            });
    });
})();
</script>
</body>
</html>
