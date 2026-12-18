<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>China Cost Calculator – Mylar</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #faf7f5;
            min-height: 100vh;
            font-size: 13px;
            color: #1c1917;
        }
        .ccc-wrap { max-width: 520px; margin: 0 auto; padding: 10px; padding-bottom: 20px; }
        .ccc-hero {
            background: linear-gradient(135deg, #9f1239 0%, #e11d48 55%, #ea580c 100%);
            border-radius: 14px;
            padding: 12px;
            margin-bottom: 10px;
            box-shadow: 0 6px 18px rgba(159, 18, 57, 0.28);
            color: #fff;
        }
        .ccc-hero h1 { font-size: 1.05rem; font-weight: 700; margin-bottom: 2px; }
        .ccc-hero p { font-size: 0.72rem; opacity: 0.92; }
        .ccc-hero-actions { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 8px; }
        .ccc-link-btn {
            flex: 1; min-width: 140px; text-align: center; text-decoration: none;
            font-size: 0.74rem; font-weight: 600; border-radius: 9px; padding: 8px 10px;
            border: 1px solid rgba(255,255,255,0.4); color: #fff; background: rgba(255,255,255,0.14);
        }
        .ccc-link-btn:hover { background: rgba(255,255,255,0.24); color: #fff; text-decoration: none; }
        .ccc-link-btn.logs { background: rgba(255, 255, 255, 0.22); }
        .card {
            background: #fff; border-radius: 10px; padding: 10px 12px; margin-bottom: 8px;
            box-shadow: 0 1px 3px rgba(28, 25, 23, 0.06); border: 1px solid #ffedd5;
        }
        .card-title {
            font-size: 0.65rem; font-weight: 700; color: #9a3412; margin-bottom: 6px;
            text-transform: uppercase; letter-spacing: 0.03em;
        }
        .form-control {
            width: 100%; padding: 7px 9px; border: 1px solid #fed7aa; border-radius: 7px;
            font-size: 0.85rem; background: #fff;
        }
        .form-control:focus { outline: none; border-color: #e11d48; box-shadow: 0 0 0 2px rgba(225, 29, 72, 0.15); }
        .one-page-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
        .one-page-grid .card { margin-bottom: 0; }
        .span-full { grid-column: 1 / -1; }
        .dimension-row { display: flex; gap: 6px; }
        .dimension-row .dimension-inp { flex: 1; min-width: 0; }
        .product-type-options { display: flex; flex-wrap: wrap; gap: 6px; }
        .product-type-option {
            flex: 1; min-width: 56px; cursor: pointer; text-align: center; padding: 5px;
            border-radius: 8px; border: 2px solid #fed7aa; background: #fff;
        }
        .product-type-option.selected {
            border-color: #e11d48; background: #fff1f2;
            box-shadow: 0 0 0 2px rgba(225, 29, 72, 0.18);
        }
        .product-type-option img { width: 100%; max-width: 44px; max-height: 34px; object-fit: contain; display: block; margin: 0 auto 4px; }
        .product-type-option span { font-size: 0.65rem; font-weight: 500; color: #44403c; }
        .finish-group { margin-bottom: 8px; }
        .finish-group-name { font-size: 0.65rem; font-weight: 600; color: #57534e; margin-bottom: 4px; }
        .finish-options { display: flex; flex-wrap: wrap; gap: 4px; }
        .finish-option {
            display: inline-flex; align-items: center; gap: 4px; cursor: pointer;
            padding: 4px 8px; border-radius: 6px; border: 1px solid #fed7aa; background: #fff; font-size: 0.7rem;
        }
        .finish-option input { accent-color: #e11d48; }
        .finish-option input:checked + span { font-weight: 700; color: #9f1239; }
        .btn-calc {
            width: 100%; padding: 10px; font-size: 0.9rem; font-weight: 700; border: none; border-radius: 10px;
            background: linear-gradient(135deg, #be123c 0%, #ea580c 100%); color: #fff; cursor: pointer; margin-top: 8px;
            box-shadow: 0 4px 12px rgba(190, 18, 60, 0.25);
        }
        .btn-calc:disabled { opacity: 0.6; cursor: not-allowed; }
        .price-card {
            display: none; margin-top: 10px; border-radius: 12px; overflow: hidden;
            background: linear-gradient(160deg, #9f1239 0%, #c2410c 100%); color: #fff;
            box-shadow: 0 8px 20px rgba(159, 18, 57, 0.25);
        }
        .price-card.visible { display: block; }
        .price-card-inner { padding: 12px; }
        .price-card h3 { font-size: 0.8rem; margin-bottom: 8px; letter-spacing: 0.04em; text-transform: uppercase; opacity: 0.95; }
        .price-table { width: 100%; font-size: 0.75rem; border-collapse: collapse; }
        .price-table th, .price-table td { padding: 6px 4px; text-align: right; border-bottom: 1px solid rgba(255,255,255,0.18); }
        .price-table th:first-child, .price-table td:first-child { text-align: left; }
        .price-table .value { font-weight: 700; }
        .price-error {
            display: none; background: #fef2f2; color: #b91c1c; padding: 8px 10px;
            border-radius: 8px; margin-top: 8px; font-size: 0.78rem; border: 1px solid #fecaca;
        }
        .price-error.visible { display: block; }
        .share-row { display: flex; gap: 8px; margin-top: 10px; flex-wrap: wrap; }
        .btn-share {
            flex: 1; min-width: 120px; padding: 9px 10px; font-size: 0.75rem; font-weight: 600;
            border: 1px solid rgba(255,255,255,0.45); border-radius: 9px; background: rgba(255,255,255,0.16);
            color: #fff; cursor: pointer;
        }
        .btn-share:disabled { opacity: 0.45; cursor: not-allowed; }
        .tiers-note { font-size: 0.65rem; opacity: 0.85; margin-top: 6px; }
        @media (max-width: 420px) {
            .ccc-wrap { padding: 8px; }
            .ccc-link-btn { min-width: 100%; }
        }
    </style>
</head>
<body>
<div class="ccc-wrap">
    <div class="ccc-hero">
        <div class="ccc-hero-actions">
            <a href="{{ route('china-cost-calculator.click-logs') }}" class="ccc-link-btn logs">Logs Browse</a>
            <a href="{{ route('mylar-bag-mobile.index') }}" class="ccc-link-btn">Mylar Pricing</a>
        </div>
        <h1>China Cost Calculator</h1>
        {{-- <p>Mylar pouch AI cost · no RFQ / invoice records created</p> --}}
    </div>

    <form id="ccc-form">
        @csrf
        <div class="card">
            <div class="card-title">Product type</div>
            <div class="product-type-options" id="product-type-options">
                @foreach($productTypes as $pt)
                    @php
                        $imgSrc = $pt->name ? asset('storage/' . $pt->name) : '';
                        $isSelected = $loop->first;
                        $dimNameRaw = $pt->dimension_name ?? '["W","L","G"]';
                        $dimArr = is_string($dimNameRaw) ? json_decode($dimNameRaw, true) : $dimNameRaw;
                        $dimArr = is_array($dimArr) ? $dimArr : ['W','L','G'];
                        $dimCount = count($dimArr);
                        $dimName = is_string($dimNameRaw) ? $dimNameRaw : json_encode($dimArr);
                    @endphp
                    <div class="product-type-option {{ $isSelected ? 'selected' : '' }}"
                         data-id="{{ $pt->id }}"
                         data-name="{{ $pt->img_name ?? 'Product ' . $pt->id }}"
                         data-dimension-name="{{ $dimName }}"
                         data-dimension-count="{{ $dimCount }}">
                        @if($imgSrc)
                            <img src="{{ $imgSrc }}" alt="{{ $pt->img_name ?? '' }}">
                        @else
                            <div style="width:44px;height:34px;margin:0 auto 4px;background:#ffedd5;border-radius:4px;"></div>
                        @endif
                        <span>{{ $pt->img_name ?? 'Product ' . $pt->id }}</span>
                    </div>
                @endforeach
            </div>
            <input type="hidden" name="product_type" id="product_type" value="{{ $firstProduct->id ?? ($productTypes->first()->id ?? '') }}">
        </div>

        <div class="one-page-grid">
            <div class="card">
                <div class="card-title">Dimension (inch)</div>
                @php
                    $dimCountCurrent = 3;
                    if ($subcategory && $subcategory->dimension_name) {
                        $dn = is_string($subcategory->dimension_name) ? json_decode($subcategory->dimension_name, true) : $subcategory->dimension_name;
                        $dimCountCurrent = is_array($dn) ? count($dn) : 3;
                    }
                @endphp
                <div class="dimension-row" id="dimension-row">
                    <input type="number" step="0.01" name="dimension_w" id="dimension_w" class="form-control dimension-inp" placeholder="W" value="{{ $dimensionW }}">
                    <input type="number" step="0.01" name="dimension_l" id="dimension_l" class="form-control dimension-inp" placeholder="L" value="{{ $dimensionL }}">
                    <div class="dimension-inp" id="dimension-g-wrap" style="{{ $dimCountCurrent < 3 ? 'display:none;' : '' }}">
                        <input type="number" step="0.01" name="dimension_g" id="dimension_g" class="form-control" placeholder="G" value="{{ $dimensionG }}">
                    </div>
                </div>
            </div>
            <div class="card">
                <div class="card-title">Thickness (Micron)</div>
                <select name="thickness_micro" id="thickness_micro" class="form-control" required>
                    <option value="">Select micron</option>
                    @foreach (thicknessMicrons() as $micro)
                        <option value="{{ $micro }}">{{ $micro }}</option>
                    @endforeach
                </select>
            </div>
            <div class="card">
                <div class="card-title">Single qty (per SKU)</div>
                <input type="number" name="qty" id="qty" class="form-control" min="1" step="1" value="{{ $qty }}" required>
            </div>
            <div class="card">
                <div class="card-title">No of SKU</div>
                <input type="number" name="no_of_sku" id="no_of_sku" class="form-control" min="1" max="50" step="1" value="{{ $noOfSku }}">
                <div class="card-title" style="margin-top:6px;margin-bottom:0;">Total qty = <span id="total-qty-display">{{ $qty * $noOfSku }}</span></div>
            </div>
            <div class="card span-full">
                <div class="card-title">Material</div>
                <select name="material_id" id="material_id" class="form-control" required>
                    <option value="">Select material</option>
                    @foreach($materials as $m)
                        <option value="{{ $m->id }}">{{ $m->product_name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="card" style="margin-top:8px;">
            <div class="card-title">Finishing</div>
            @php
                $hiddenFinishingAttributes = ['Hang Hole', 'Embelishment', 'Embroidery', 'Embossing', 'Tear Notch', "Add On's", 'Add Ons', 'Extra Finishes'];
                $hiddenFinishingAttributesLower = array_map('strtolower', $hiddenFinishingAttributes);
            @endphp
            @foreach($finishesOrdered as $attrId => $options)
                @if($options && $options->count() > 0)
                    @php
                        $attrName = optional($options->first()->attribute)->name ?? '';
                        $skipAttr = in_array(strtolower(trim($attrName)), $hiddenFinishingAttributesLower);
                        $attrNameNorm = strtolower(trim($attrName ?? ''));
                        $isLaminationCoatingAttr = in_array($attrNameNorm, ['lamination & coating', 'lamination and coating'], true);
                        $laminationExclusiveLabels = ['gloss finish', 'matte finish', 'softtouch finish', 'soft touch finish'];
                        $optsExclusive = $isLaminationCoatingAttr
                            ? $options->filter(fn ($o) => in_array(strtolower(trim($o->name)), $laminationExclusiveLabels, true))
                            : collect();
                        $optsOther = $isLaminationCoatingAttr
                            ? $options->filter(fn ($o) => !in_array(strtolower(trim($o->name)), $laminationExclusiveLabels, true))
                            : $options;
                        $isSingleSelectAttr = !$isLaminationCoatingAttr && $attrNameNorm === 'zipper';
                    @endphp
                    @if(!$skipAttr)
                        @if($isLaminationCoatingAttr)
                            <div class="finish-group">
                                <div class="finish-group-name">{{ $attrName ?: 'Finishing' }}</div>
                                @if($optsExclusive->isNotEmpty())
                                    <div class="finish-options" style="margin-bottom:6px;">
                                        @foreach($optsExclusive as $opt)
                                            <label class="finish-option">
                                                <input type="radio" name="lamination_exclusive_id" value="{{ $opt->id }}">
                                                <span>{{ $opt->name }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                @endif
                                @if($optsOther->isNotEmpty())
                                    <div class="finish-options">
                                        @foreach($optsOther as $opt)
                                            <label class="finish-option">
                                                <input type="checkbox" name="finishing_ids[]" value="{{ $opt->id }}">
                                                <span>{{ $opt->name }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @else
                            <div class="finish-group">
                                <div class="finish-group-name">{{ $attrName ?: 'Finishing' }}</div>
                                <div class="finish-options">
                                    @foreach($options as $opt)
                                        <label class="finish-option">
                                            @if($isSingleSelectAttr)
                                                <input type="radio" name="single_finish[{{ $attrId }}]" value="{{ $opt->id }}">
                                            @else
                                                <input type="checkbox" name="finishing_ids[]" value="{{ $opt->id }}">
                                            @endif
                                            <span>{{ $opt->name }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endif
                @endif
            @endforeach
        </div>

        <button type="submit" class="btn-calc" id="btn-calc">Get China Cost</button>
    </form>

    <div class="price-card" id="price-card">
        <div class="price-card-inner">
            <h3>China AI Cost</h3>
            <table class="price-table">
                <tbody>
                <tr>
                    <td>Unit price</td>
                    <td class="value" id="china-unit-cost">—</td>
                </tr>
                <tr>
                    <td>Total price</td>
                    <td class="value" id="china-price">—</td>
                </tr>
                <tr>
                    <td>Weight (kg)</td>
                    <td class="value" id="china-weight">—</td>
                </tr>
                <tr>
                    <td>Final cost / kg</td>
                    <td class="value" id="china-final-kg">—</td>
                </tr>
                </tbody>
            </table>
            <div class="tiers-note" id="tiers-meta"></div>
            <div class="share-row">
                <button type="button" class="btn-share" id="share-btn" disabled>Share China</button>
                <button type="button" class="btn-share" id="copy-btn" disabled>Copy China</button>
            </div>
        </div>
    </div>
    <div class="price-error" id="price-error"></div>
</div>

<script>
(function () {
    var form = document.getElementById('ccc-form');
    var card = document.getElementById('price-card');
    var errEl = document.getElementById('price-error');
    var btnCalc = document.getElementById('btn-calc');
    var shareBtn = document.getElementById('share-btn');
    var copyBtn = document.getElementById('copy-btn');
    var calcUrl = @json(route('china-cost-calculator.calculate'));
    var shareLogUrl = @json(route('china-cost-calculator.share-click-log'));
    var sharePhone = '17252688276';
    var last = { unit: null, total: null, weight: null, totalQty: null, response: null };

    function updateTotalQty() {
        var q = parseInt(document.getElementById('qty').value, 10) || 0;
        var s = parseInt(document.getElementById('no_of_sku').value, 10) || 1;
        document.getElementById('total-qty-display').textContent = String(q * s);
    }
    document.getElementById('qty').addEventListener('input', updateTotalQty);
    document.getElementById('no_of_sku').addEventListener('input', updateTotalQty);

    document.querySelectorAll('.product-type-option').forEach(function (el) {
        el.addEventListener('click', function () {
            document.querySelectorAll('.product-type-option').forEach(function (n) { n.classList.remove('selected'); });
            el.classList.add('selected');
            document.getElementById('product_type').value = el.getAttribute('data-id');
            var count = parseInt(el.getAttribute('data-dimension-count'), 10) || 3;
            document.getElementById('dimension-g-wrap').style.display = count < 3 ? 'none' : '';
            if (count < 3) {
                document.getElementById('dimension_g').value = '';
            }
        });
    });

    function buildFormData() {
        return new FormData(form);
    }

    function setShareEnabled(on) {
        shareBtn.disabled = !on;
        copyBtn.disabled = !on;
    }

    function money(n) {
        if (n == null || isNaN(n)) return '—';
        return '$' + Number(n).toFixed(2);
    }

    function buildShareMessage() {
        var productEl = document.querySelector('.product-type-option.selected');
        var productName = productEl ? productEl.getAttribute('data-name') : 'Mylar';
        var materialSel = document.getElementById('material_id');
        var materialName = materialSel.options[materialSel.selectedIndex]
            ? materialSel.options[materialSel.selectedIndex].text
            : '';
        var lines = [
            'China Cost Calculator',
            'Company · Print247 LLC',
            'Product · ' + productName,
            'Material · ' + materialName,
            'W×L×G · ' + (document.getElementById('dimension_w').value || '-') + ' × ' +
                (document.getElementById('dimension_l').value || '-') + ' × ' +
                (document.getElementById('dimension_g').value || '-'),
            'Micron · ' + (document.getElementById('thickness_micro').value || '-'),
            'Qty · ' + document.getElementById('total-qty-display').textContent,
            'Unit · ' + (last.unit != null ? ('$' + Number(last.unit).toFixed(4)) : '—'),
            'Total · ' + money(last.total),
            'Weight kg · ' + (last.weight != null ? Number(last.weight).toFixed(1) : '—')
        ];
        return lines.join('\n');
    }

    function saveShareLog(action, message) {
        var fd = buildFormData();
        var body = {
            action: action,
            share_region: 'china',
            share_phone: sharePhone,
            qty: last.totalQty,
            unit_cost: last.unit,
            total_price: last.total,
            share_message: message,
            product_type: document.getElementById('product_type').value,
            material_id: document.getElementById('material_id').value,
            meta: last.response
        };
        return fetch(shareLogUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify(body)
        }).then(function (r) { return r.json(); });
    }

    function copyText(text) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            return navigator.clipboard.writeText(text).then(function () { return true; }).catch(function () { return false; });
        }
        var ta = document.createElement('textarea');
        ta.value = text;
        document.body.appendChild(ta);
        ta.select();
        try { document.execCommand('copy'); return Promise.resolve(true); }
        catch (e) { return Promise.resolve(false); }
        finally { document.body.removeChild(ta); }
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (!document.getElementById('material_id').value) {
            errEl.textContent = 'Please select a material.';
            errEl.classList.add('visible');
            return;
        }
        btnCalc.disabled = true;
        btnCalc.textContent = 'Calculating…';
        errEl.classList.remove('visible');
        card.classList.remove('visible');
        setShareEnabled(false);

        fetch(calcUrl, {
            method: 'POST',
            body: buildFormData(),
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        })
            .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
            .then(function (res) {
                btnCalc.disabled = false;
                btnCalc.textContent = 'Get China Cost';
                if (!res.j.success) {
                    errEl.textContent = res.j.message || 'Price calculation failed.';
                    errEl.classList.add('visible');
                    return;
                }
                last.unit = res.j.china_unit_cost;
                last.total = res.j.china_price;
                last.weight = res.j.weight_kg;
                last.totalQty = res.j.total_qty;
                last.response = res.j;

                document.getElementById('china-unit-cost').textContent =
                    last.unit != null ? ('$' + Number(last.unit).toFixed(4)) : '—';
                document.getElementById('china-price').textContent = money(last.total);
                document.getElementById('china-weight').textContent =
                    last.weight != null ? Number(last.weight).toFixed(1) : '—';
                document.getElementById('china-final-kg').textContent =
                    res.j.china_final_cost_per_kg != null
                        ? ('$' + Number(res.j.china_final_cost_per_kg).toFixed(2))
                        : '—';

                var meta = [];
                if (res.j.data && res.j.data.model) meta.push('Model: ' + res.j.data.model);
                if (res.j.data && res.j.data.confidence != null) meta.push('Confidence: ' + res.j.data.confidence);
                if (res.j.log_id) meta.push('Log #' + res.j.log_id);
                document.getElementById('tiers-meta').textContent = meta.join(' · ');

                card.classList.add('visible');
                setShareEnabled(true);
            })
            .catch(function (err) {
                btnCalc.disabled = false;
                btnCalc.textContent = 'Get China Cost';
                errEl.textContent = 'Request failed. Please try again.';
                errEl.classList.add('visible');
            });
    });

    shareBtn.addEventListener('click', function () {
        if (shareBtn.disabled) return;
        var msg = buildShareMessage();
        saveShareLog('share', msg).then(function (res) {
            var finalMsg = (res && res.message_with_log_id) ? res.message_with_log_id : msg;
            var url = 'https://wa.me/' + sharePhone + '?text=' + encodeURIComponent(finalMsg);
            window.open(url, '_blank');
        });
    });

    copyBtn.addEventListener('click', function () {
        if (copyBtn.disabled) return;
        var msg = buildShareMessage();
        var restore = copyBtn.textContent;
        saveShareLog('copy', msg).then(function (res) {
            var finalMsg = (res && res.message_with_log_id) ? res.message_with_log_id : msg;
            copyText(finalMsg).then(function (ok) {
                copyBtn.textContent = ok ? 'Copied' : 'Copy failed';
                setTimeout(function () { copyBtn.textContent = restore; }, 1800);
            });
        });
    });
})();
</script>
</body>
</html>
