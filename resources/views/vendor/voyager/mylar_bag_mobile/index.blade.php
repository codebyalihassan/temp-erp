<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <title>Mylar Bag – Material & Finishing</title>
    <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f0f2f5; min-height: 100vh; font-size: 13px; }
    .mylar-mobile { max-width: 520px; margin: 0 auto; padding: 10px; padding-bottom: 14px; }
    .mylar-mobile h1 { font-size: 1.05rem; font-weight: 700; color: #fff; margin-bottom: 3px; }
    .mylar-mobile .query-ref { font-size: 0.72rem; color: rgba(255, 255, 255, 0.92); margin-bottom: 0; }
    .top-hero {
        background: linear-gradient(135deg, #4338ca 0%, #7c3aed 100%);
        border-radius: 12px;
        padding: 10px;
        margin-bottom: 10px;
        box-shadow: 0 4px 14px rgba(67, 56, 202, 0.25);
    }
    .top-hero-actions {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 8px;
    }
    .top-link-btn {
        flex: 1;
        min-width: 145px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        font-size: 0.74rem;
        font-weight: 600;
        border-radius: 9px;
        padding: 8px 10px;
        border: 1px solid rgba(255, 255, 255, 0.4);
        color: #fff;
        background: rgba(255, 255, 255, 0.15);
    }
    .top-link-btn:hover { background: rgba(255, 255, 255, 0.24); color: #fff; text-decoration: none; }
    .top-link-btn.logs { background: rgba(16, 185, 129, 0.22); border-color: rgba(16, 185, 129, 0.55); }
    .hero-title-row { display: flex; align-items: end; justify-content: space-between; gap: 10px; }
    .hero-badge {
        font-size: 0.65rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: #1e1b4b;
        background: rgba(255, 255, 255, 0.88);
        padding: 4px 8px;
        border-radius: 999px;
        white-space: nowrap;
    }
    .card { background: #fff; border-radius: 8px; padding: 8px 10px; margin-bottom: 8px; box-shadow: 0 1px 2px rgba(0,0,0,0.06); }
    .card-title { font-size: 0.65rem; font-weight: 600; color: #475569; margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.02em; }
    .form-control { width: 100%; padding: 6px 8px; border: 1px solid #e2e8f0; border-radius: 6px; font-size: 0.85rem; background: #fff; }
    .form-control:focus { outline: none; border-color: #6366f1; box-shadow: 0 0 0 2px rgba(99, 102, 241, 0.2); }
    .finish-group { margin-bottom: 8px; }
    .finish-group:last-child { margin-bottom: 0; }
    .finish-group-name { font-size: 0.65rem; font-weight: 600; color: #334155; margin-bottom: 4px; }
    .finish-options { display: flex; flex-wrap: wrap; gap: 4px; }
    .finish-option { display: inline-flex; align-items: center; gap: 4px; cursor: pointer; padding: 4px 8px; border-radius: 6px; border: 1px solid #e2e8f0; background: #fff; font-size: 0.7rem; }
    .finish-option:hover { border-color: #c7d2fe; background: #f8fafc; }
    .finish-option input { width: 14px; height: 14px; accent-color: #6366f1; cursor: pointer; }
    .finish-option input:checked + span { font-weight: 600; color: #4338ca; }
    .btn-calc { width: 100%; padding: 8px; font-size: 0.85rem; font-weight: 600; border: none; border-radius: 8px; background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%); color: #fff; cursor: pointer; margin-top: 4px; }
    .btn-calc:disabled { opacity: 0.6; cursor: not-allowed; }
    .btn-calc:not(:disabled):active { opacity: 0.9; }
    .price-card { background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%); color: #fff; padding: 10px 12px; border-radius: 8px; margin-top: 8px; display: none; }
    .price-card.visible { display: block; }
    .price-card .label { font-size: 0.6rem; opacity: 0.9; text-transform: uppercase; letter-spacing: 0.05em; }
    .price-card .value { font-size: 1.1rem; font-weight: 700; }
    .price-card .row { display: flex; justify-content: space-between; align-items: center; padding: 4px 0; border-bottom: 1px solid rgba(255,255,255,0.2); }
    .price-card .row:last-child { border-bottom: none; }
    .price-error { background: #fef2f2; color: #b91c1c; padding: 6px 8px; border-radius: 6px; margin-top: 6px; font-size: 0.75rem; display: none; }
    .price-error.visible { display: block; }
    .back-link { display: inline-block; margin-bottom: 6px; color: #6366f1; text-decoration: none; font-size: 0.75rem; font-weight: 500; }
    .back-link:hover { text-decoration: underline; }
    .dimension-row { display: flex; gap: 6px; flex-wrap: wrap; }
    .dimension-row .dimension-inp { flex: 1; min-width: 60px; }
    .product-type-options { display: flex; flex-wrap: wrap; gap: 6px; }
    .product-type-option { flex: 1; min-width: 56px; cursor: pointer; text-align: center; padding: 4px; border-radius: 8px; border: 2px solid #e2e8f0; background: #fff; transition: border-color 0.2s, box-shadow 0.2s; }
    .product-type-option:hover { border-color: #c7d2fe; }
    .product-type-option.selected { border-color: #6366f1; box-shadow: 0 0 0 2px rgba(99, 102, 241, 0.25); background: #f5f3ff; }
    .product-type-option img { width: 100%; max-width: 44px; height: auto; max-height: 34px; object-fit: contain; display: block; margin: 0 auto 4px; }
    .product-type-option span { font-size: 0.65rem; font-weight: 500; color: #334155; }
    .one-page-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
    .one-page-grid .card { margin-bottom: 0; }
    .span-full { grid-column: 1 / -1; }
    .price-table { width: 100%; font-size: 0.7rem; border-collapse: collapse; }
    .price-table th, .price-table td { padding: 4px 8px; text-align: right; }
    .price-table th:first-child, .price-table td:first-child { text-align: left; }
    .price-table .label { opacity: 0.9; font-weight: 500; }
    .price-table .value { font-weight: 700; }
    .share-pricing-row { display: flex; gap: 10px; margin-top: 12px; flex-wrap: wrap; }
    .btn-share-pricing { flex: 1; min-width: 120px; padding: 10px 12px; font-size: 0.75rem; font-weight: 600; border: 1px solid rgba(255,255,255,0.5); border-radius: 10px; background: rgba(255,255,255,0.18); color: #fff; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.12); letter-spacing: 0.02em; }
    .btn-share-pricing::before { content: '↗'; opacity: 0.95; margin-right: 2px; }
    .btn-share-pricing:active { opacity: 0.88; transform: scale(0.98); }
    .btn-share-pricing:disabled { opacity: 0.45; cursor: not-allowed; transform: none; box-shadow: none; }
    .btn-copy-pricing::before { content: '⧉'; }
    @media (max-width: 420px) {
        .mylar-mobile { padding: 8px; }
        /*.one-page-grid { grid-template-columns: 1fr; }*/
        .top-link-btn { min-width: 100%; }
        .hero-title-row { flex-direction: column; align-items: flex-start; }
    }
    </style>
</head>
<body>
<div class="mylar-mobile">
    <div class="top-hero">
        <div class="top-hero-actions">
          
            <a href="{{ route('mylar-bag-mobile.share-click-logs') }}" class="top-link-btn logs">
               Logs Browse
            </a>
        </div>
        <div class="hero-title-row">
            <div>
                <h1>RealTime Pricing Mylar Bag  By Print247</h1>
{{--                <p class="query-ref">Query #{{ $order_taking->order_ref }}</p>--}}
            </div>
        </div>
    </div>

    <form id="mylar-mobile-form">
        @csrf
        <input type="hidden" name="query_id" value="{{ $order_taking->id }}">
        <input type="hidden" name="detail_id" value="{{ $firstDetail->id }}">

        <div class="card">
            <div class="card-title">Product type</div>
            <div class="product-type-options" id="product-type-options">
                @foreach($productTypes as $pt)
                    @php
                        $imgSrc = $pt->name ? asset('storage/' . $pt->name) : '';
                        $isSelected = $firstDetail->image == $pt->id;
                        $dimNameRaw = $pt->dimension_name ?? '["W","L","G"]';
                        $dimArr = is_string($dimNameRaw) ? json_decode($dimNameRaw, true) : $dimNameRaw;
                        $dimArr = is_array($dimArr) ? $dimArr : ['W','L','G'];
                        $dimCount = count($dimArr);
                        $dimName = is_string($dimNameRaw) ? $dimNameRaw : json_encode($dimArr);
                    @endphp
                    <div class="product-type-option {{ $isSelected ? 'selected' : '' }}" data-id="{{ $pt->id }}" data-name="{{ $pt->img_name ?? 'Product ' . $pt->id }}" data-dimension-name="{{ $dimName }}" data-dimension-count="{{ $dimCount }}">
                        @if($imgSrc)
                            <img src="{{ $imgSrc }}" alt="{{ $pt->img_name ?? '' }}">
                        @else
                            <div style="width:44px;height:34px;margin:0 auto 4px;background:#e2e8f0;border-radius:4px;display:flex;align-items:center;justify-content:center;font-size:0.55rem;color:#64748b;">No img</div>
                        @endif
                        <span>{{ $pt->img_name ?? 'Product ' . $pt->id }}</span>
                    </div>
                @endforeach
            </div>
            <input type="hidden" name="product_type" id="product_type" value="{{ $firstDetail->image ?? ($productTypes->first()->id ?? '') }}">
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
                        <input type="number" step="0.01" name="dimension_g" id="dimension_g" class="form-control dimension-inp" placeholder="G" value="{{ $dimensionG }}">
                    </div>
                </div>
            </div>
            <div class="card">
                <div class="card-title">Thickness (Micron)</div>
                <input type="number" step="0.1" name="thickness_micro" id="thickness_micro" class="form-control" placeholder="Micron" value="{{ $firstDetail->thickness_micro ?? '' }}">
            </div>
            <div class="card">
                <div class="card-title">Single qty (per SKU)</div>
                <input type="number" name="qty" id="qty" class="form-control" min="1" step="1" value="{{ $qty }}" required placeholder="Qty per SKU">
            </div>
            <div class="card">
                <div class="card-title">No of SKU</div>
                <input type="number" name="no_of_sku" id="no_of_sku" class="form-control" min="1" max="50" step="1" value="{{ $noOfSku ?? 1 }}" placeholder="1–50">
                <div class="card-title" style="margin-top:6px;margin-bottom:0;">Total qty = <span id="total-qty-display">{{ $qty * ($noOfSku ?? 1) }}</span></div>
            </div>
            <div class="card" style="width:200%">
                <div class="card-title">Material</div>
                <select name="material_id" id="material_id" class="form-control" required>
                    <option value="">Select material</option>
                    @foreach($materials as $m)
                        <option value="{{ $m->id }}" {{ $firstDetail->board_id == $m->id ? 'selected' : '' }}>{{ $m->product_name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="card">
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
                    @endphp
                    @if(!$skipAttr)
                    @php
                        $attrNameNorm = strtolower(trim($attrName ?? ''));
                        $isLaminationCoatingAttr = in_array($attrNameNorm, ['lamination & coating', 'lamination and coating'], true);
                        $laminationExclusiveLabels = ['gloss finish', 'matte finish', 'softtouch finish', 'soft touch finish'];
                        $optsExclusive = $isLaminationCoatingAttr
                            ? $options->filter(function ($o) use ($laminationExclusiveLabels) {
                                return in_array(strtolower(trim($o->name)), $laminationExclusiveLabels, true);
                            })
                            : collect();
                        $optsOther = $isLaminationCoatingAttr
                            ? $options->filter(function ($o) use ($laminationExclusiveLabels) {
                                return !in_array(strtolower(trim($o->name)), $laminationExclusiveLabels, true);
                            })
                            : $options;
                        $laminationExclusiveSelectedId = null;
                        if ($isLaminationCoatingAttr && $optsExclusive->isNotEmpty()) {
                            foreach ($optsExclusive as $o) {
                                if (array_key_exists($o->id, $selectedFinishes) || in_array($o->id, array_keys($selectedFinishes))) {
                                    $laminationExclusiveSelectedId = (int) $o->id;
                                    break;
                                }
                            }
                        }
                        $finishSingleSelectAttrs = ['zipper'];
                        $isSingleSelectAttr = !$isLaminationCoatingAttr && in_array($attrNameNorm, $finishSingleSelectAttrs, true);
                        $singleSelectedId = null;
                        if ($isSingleSelectAttr) {
                            foreach ($options as $o) {
                                if (array_key_exists($o->id, $selectedFinishes) || in_array($o->id, array_keys($selectedFinishes))) {
                                    $singleSelectedId = (int) $o->id;
                                    break;
                                }
                            }
                        }
                    @endphp
                    @if($isLaminationCoatingAttr)
                    <div class="finish-group" data-finish-group="lamination-mixed">
                        <div class="finish-group-name">{{ $attrName ?: 'Finishing' }}</div>
                        @if($optsExclusive->isNotEmpty())
                        <div class="finish-options lamination-exclusive" style="margin-bottom:6px;">
                            @foreach($optsExclusive as $opt)
                                @php $checked = $laminationExclusiveSelectedId !== null && (int) $opt->id === $laminationExclusiveSelectedId; @endphp
                                <label class="finish-option">
                                    <input type="radio" name="lamination_exclusive_id" value="{{ $opt->id }}" {{ $checked ? 'checked' : '' }}>
                                    <span>{{ $opt->name }}</span>
                                </label>
                            @endforeach
                        </div>
                        @endif
                        @if($optsOther->isNotEmpty())
                        <div class="finish-options">
                            @foreach($optsOther as $opt)
                                @php $checked = array_key_exists($opt->id, $selectedFinishes) || in_array($opt->id, array_keys($selectedFinishes)); @endphp
                                <label class="finish-option">
                                    <input type="checkbox" name="finishing_ids[]" value="{{ $opt->id }}" {{ $checked ? 'checked' : '' }}>
                                    <span>{{ $opt->name }}</span>
                                </label>
                            @endforeach
                        </div>
                        @endif
                    </div>
                    @else
                    <div class="finish-group" data-finish-group="{{ $isSingleSelectAttr ? 'single' : 'multi' }}">
                        <div class="finish-group-name">{{ $attrName ?: 'Finishing' }}</div>
                        <div class="finish-options">
                            @foreach($options as $opt)
                                @php
                                    if ($isSingleSelectAttr) {
                                        $checked = $singleSelectedId !== null && (int) $opt->id === $singleSelectedId;
                                    } else {
                                        $checked = array_key_exists($opt->id, $selectedFinishes) || in_array($opt->id, array_keys($selectedFinishes));
                                    }
                                @endphp
                                <label class="finish-option">
                                    @if($isSingleSelectAttr)
                                        <input type="radio" name="single_finish[{{ $attrId }}]" value="{{ $opt->id }}" {{ $checked ? 'checked' : '' }}>
                                    @else
                                        <input type="checkbox" name="finishing_ids[]" value="{{ $opt->id }}" {{ $checked ? 'checked' : '' }}>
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

        <button type="submit" class="btn-calc" id="btn-calc">Get Price</button>
    </form>

    <div class="price-card" id="price-card">
        <div class="price-table-wrap" id="china-usa-table-wrap">
            <table class="price-table">
                <thead>
                    <tr>
                        <th></th>
                        <th id="th-china">China</th>
                        <th id="th-usa">USA</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="label">product cost</td>
                        <td class="value" id="china-product-cost">—</td>
                        <td class="value" id="usa-product-cost">—</td>
                    </tr>
                    <tr>
                        <td class="label">Unit price (Actual)</td>
                        <td class="value">
                            <input type="number" step="0.001" min="0" inputmode="decimal" class="form-control" id="china-unit-cost-input" placeholder="—" readonly style="padding:4px 6px;font-size:0.75rem;background:#f3f4f6;">
                        </td>
                        <td class="value">
                            <input type="number" step="0.001" min="0" inputmode="decimal" class="form-control" id="usa-unit-cost-input" placeholder="—" readonly style="padding:4px 6px;font-size:0.75rem;background:#f3f4f6;">
                        </td>
                    </tr>
                    <tr>
                        <td class="label">Suggested unit price</td>
                        <td class="value">
                            <input type="number" step="0.001" min="0" inputmode="decimal" class="form-control" id="china-suggested-unit-cost-input" placeholder="—" style="padding:4px 6px;font-size:0.75rem;">
                        </td>
                        <td class="value">
                            <input type="number" step="0.001" min="0" inputmode="decimal" class="form-control" id="usa-suggested-unit-cost-input" placeholder="—" style="padding:4px 6px;font-size:0.75rem;">
                        </td>
                    </tr>
                    <tr>
                        <td class="label">total price</td>
                        <td class="value" id="china-price">—</td>
                        <td class="value" id="usa-price">—</td>
                    </tr>
                    <tr>
                        <td class="label">WPS</td>
                        <td class="value" id="wps-china">—</td>
                        <td class="value" id="wps-usa">—</td>
                    </tr>

                    <tr>
                        <td class="label">Suggested total price</td>
                        <td class="value" id="china-suggested-price">—</td>
                        <td class="value" id="usa-suggested-price">—</td>
                    </tr>
                    <tr>
                        <td class="label">Final cost per kg (Suggested)</td>
                        <td class="value">
                            <input type="number" step="0.01" min="0" inputmode="decimal" class="form-control" id="final-cost-per-kg-china-input" placeholder="—" style="padding:4px 6px;font-size:0.75rem;">
                        </td>
                        <td class="value">
                            <input type="number" step="0.01" min="0" inputmode="decimal" class="form-control" id="final-cost-per-kg-usa-input" placeholder="—" style="padding:4px 6px;font-size:0.75rem;">
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="share-pricing-row">
            <button type="button" class="btn-share-pricing" id="share-pricing-china-btn" data-share-label="Share China" title="Copy China pricing and open WhatsApp" disabled>
                Share China
            </button>
            <button type="button" class="btn-share-pricing btn-copy-pricing" id="copy-pricing-china-btn" data-copy-label="Copy China" title="Copy China pricing" disabled>
                Copy China
            </button>
            <button type="button" class="btn-share-pricing" id="share-pricing-usa-btn" data-share-label="Share USA" title="Copy USA pricing and open WhatsApp" disabled>
                Share USA
            </button>
            <button type="button" class="btn-share-pricing btn-copy-pricing" id="copy-pricing-usa-btn" data-copy-label="Copy USA" title="Copy USA pricing" disabled>
                Copy USA
            </button>
        </div>
    </div>
    <div class="price-error" id="price-error"></div>
</div>
<script>
(function() {
    var form = document.getElementById('mylar-mobile-form');
    var card = document.getElementById('price-card');
    var errEl = document.getElementById('price-error');
    var chinaProductCostEl = document.getElementById('china-product-cost');
    var chinaUnitCostInp = document.getElementById('china-unit-cost-input');
    var chinaPriceEl = document.getElementById('china-price');
    var chinaSuggestedUnitCostInp = document.getElementById('china-suggested-unit-cost-input');
    var chinaSuggestedPriceEl = document.getElementById('china-suggested-price');
    var usaProductCostEl = document.getElementById('usa-product-cost');
    var usaUnitCostInp = document.getElementById('usa-unit-cost-input');
    var usaPriceEl = document.getElementById('usa-price');
    var usaSuggestedUnitCostInp = document.getElementById('usa-suggested-unit-cost-input');
    var usaSuggestedPriceEl = document.getElementById('usa-suggested-price');
    var wpsChinaEl = document.getElementById('wps-china');
    var wpsUsaEl = document.getElementById('wps-usa');
    var finalCostPerKgChinaInp = document.getElementById('final-cost-per-kg-china-input');
    var finalCostPerKgUsaInp = document.getElementById('final-cost-per-kg-usa-input');
    var shareBtnChina = document.getElementById('share-pricing-china-btn');
    var shareBtnUsa = document.getElementById('share-pricing-usa-btn');
    var copyBtnChina = document.getElementById('copy-pricing-china-btn');
    var copyBtnUsa = document.getElementById('copy-pricing-usa-btn');
    var sharePricingPhone = '17252688276';
    var queryRefShare = '{{ $order_taking->order_ref }}';
    var shareCompanyNameStatic = 'Print247 LLC';
    var calcUrl = '{{ url("mylar-bag-mobile/calculate-price") }}';
    var aiSuggestUrlBase = '{{ url("api/ai-pricing") }}';
    var shareLogUrl = '{{ url("mylar-bag-mobile/share-click-log") }}';
    var latestShareMeta = @json($latestShareMeta ?? null);
    var debounceTimer;
    var lastCalculationResponse = null;
    var lastSuggestionRunId = 0;
    var lastServer = {
        weightKg: null,
        totalQty: null,
        chinaFinalCostPerKg: null,
        usaFinalCostPerKg: null,
        chinaUnitCost: null,
        usaUnitCost: null,
        chinaPrice: null,
        usaPrice: null,
        chinaSuggestedUnitCost: null,
        usaSuggestedUnitCost: null,
        chinaSuggestedPrice: null,
        usaSuggestedPrice: null
    };

    // Actual values are read-only (readonly inputs in HTML).

    function setSharePricingEnabled(ok) {
        if (shareBtnChina) shareBtnChina.disabled = !ok;
        if (shareBtnUsa) shareBtnUsa.disabled = !ok;
        if (copyBtnChina) copyBtnChina.disabled = !ok;
        if (copyBtnUsa) copyBtnUsa.disabled = !ok;
    }

    function copyToClipboardMylar(text) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            return navigator.clipboard.writeText(text).then(function() { return true; });
        }
        return new Promise(function(resolve) {
            var textarea = document.createElement('textarea');
            textarea.value = text;
            textarea.setAttribute('readonly', '');
            textarea.style.position = 'absolute';
            textarea.style.left = '-9999px';
            document.body.appendChild(textarea);
            textarea.select();
            var ok = document.execCommand('copy');
            document.body.removeChild(textarea);
            resolve(ok);
        });
    }

    function getSelectedFinishingsText() {
        var parts = [];
        form.querySelectorAll('input[name="finishing_ids[]"]:checked').forEach(function(cb) {
            var sp = cb.closest('label') && cb.closest('label').querySelector('span');
            if (sp) parts.push(sp.textContent.trim());
        });
        var lam = form.querySelector('input[name="lamination_exclusive_id"]:checked');
        if (lam) {
            var spL = lam.closest('label') && lam.closest('label').querySelector('span');
            if (spL) parts.push(spL.textContent.trim());
        }
        form.querySelectorAll('input[type="radio"][name^="single_finish"]:checked').forEach(function(r) {
            var sp = r.closest('label') && r.closest('label').querySelector('span');
            if (sp) parts.push(sp.textContent.trim());
        });
        return parts.length ? parts.join(', ') : '-';
    }

    function formatDimensionsShare() {
        var w = (form.querySelector('#dimension_w') && form.querySelector('#dimension_w').value) || '';
        var l = (form.querySelector('#dimension_l') && form.querySelector('#dimension_l').value) || '';
        var gEl = form.querySelector('#dimension_g');
        var gWrap = document.getElementById('dimension-g-wrap');
        var gHidden = gWrap && window.getComputedStyle(gWrap).display === 'none';
        var parts = [];
        parts.push(w || '-');
        parts.push(l || '-');
        if (!gHidden && gEl && gEl.value !== '') {
            parts.push(gEl.value);
        }
        return parts.join(' x ');
    }

    function buildMylarShareMessageHeader() {
        var pt = document.querySelector('.product-type-option.selected span');
        var productName = pt ? pt.textContent.trim() : '-';
        var noOfSku = (form.querySelector('#no_of_sku') && form.querySelector('#no_of_sku').value) || '-';
        var matSel = form.querySelector('#material_id');
        var material = matSel && matSel.options[matSel.selectedIndex] ? matSel.options[matSel.selectedIndex].text.trim() : '-';
        return [
            'Query · ' + queryRefShare,
            'Company · ' + shareCompanyNameStatic,
            '',
            'Product     · ' + productName,
            'Dimensions  · ' + formatDimensionsShare(),
            'No of SKU   · ' + noOfSku,
            'Material    · ' + material,
            'Finishings  · ' + getSelectedFinishingsText(),
            '',
            'Pricing',
            ''
        ];
    }

    /** Single tier (T1 only) — QT / CC / TP — region: 'china' | 'usa' */
    function buildMylarTierTable(region) {
        var totalEl = document.getElementById('total-qty-display');
        var qt = totalEl ? totalEl.textContent.trim() : '-';
        var unitInp = region === 'china' ? chinaSuggestedUnitCostInp : usaSuggestedUnitCostInp;
        var priceEl = region === 'china' ? chinaSuggestedPriceEl : usaSuggestedPriceEl;
        var cc = unitInp && unitInp.value !== '' ? unitInp.value : '-';
        var tp = priceEl ? priceEl.textContent.trim() : '-';
        var tierLabel = 'T1';

        function padR(s, w) {
            s = String(s);
            return s.length >= w ? s.slice(0, w) : s + ' '.repeat(w - s.length);
        }
        function padL(s, w) {
            s = String(s);
            return s.length >= w ? s.slice(-w) : ' '.repeat(w - s.length) + s;
        }
        function padC(s, w) {
            s = String(s);
            if (s.length >= w) return s.slice(0, w);
            var left = Math.floor((w - s.length) / 2);
            var right = w - s.length - left;
            return ' '.repeat(left) + s + ' '.repeat(right);
        }

        // ASCII table is more stable across WhatsApp/phones than box-drawing chars.
        var leftW = Math.max(4, 'QT'.length, 'UP'.length, 'TP'.length, 'Tier'.length);
        var valW = Math.max(
            10,
            String(tierLabel).length,
            String(qt).length,
            String(cc).length,
            String(tp).length
        );
        var border = '+' + '-'.repeat(leftW + 2) + '+' + '-'.repeat(valW + 2) + '+';
        function row(left, right, align) {
            var value = align === 'center'
                ? padC(right, valW)
                : (align === 'left' ? padR(right, valW) : padL(right, valW));
            return '| ' + padR(left, leftW) + ' | ' + value + ' |';
        }

        return [
            border,
            row('Tier', tierLabel, 'left'),
            border,
            row('QT', qt),
            row('UP', cc),
            row('TP', tp),
            border
        ].join('\n');
    }

    function buildMylarShareMessageChinaBlock() {
        return ['```', buildMylarTierTable('china'), '```'];
    }

    function buildMylarShareMessageUsaBlock() {
        return ['```', buildMylarTierTable('usa'), '```'];
    }

    /** region: 'china' | 'usa' | 'both' */
    function buildMylarShareMessage(region) {
        var header = buildMylarShareMessageHeader();
        if (region === 'china') {
            return header.concat(buildMylarShareMessageChinaBlock()).join('\n');
        }
        if (region === 'usa') {
            return header.concat(buildMylarShareMessageUsaBlock()).join('\n');
        }
        return header.concat(buildMylarShareMessageChinaBlock()).concat(['']).concat(buildMylarShareMessageUsaBlock()).join('\n');
    }

    function applyFormPayloadSnapshot(payload) {
        if (!payload || typeof payload !== 'object') return false;

        function normalizeList(val) {
            if (Array.isArray(val)) return val.map(function(v) { return String(v); });
            if (val === null || val === undefined || val === '') return [];
            return [String(val)];
        }

        function setByName(name, value) {
            var el = form.querySelector('[name="' + name + '"]');
            if (el && value !== undefined && value !== null) {
                el.value = value;
            }
        }

        var hasAny = false;

        setByName('material_id', payload.material_id);
        setByName('qty', payload.qty);
        setByName('no_of_sku', payload.no_of_sku);
        setByName('dimension_w', payload.dimension_w);
        setByName('dimension_l', payload.dimension_l);
        setByName('dimension_g', payload.dimension_g);
        setByName('thickness_micro', payload.thickness_micro);
        setByName('thickness_mil', payload.thickness_mil);

        if (payload.product_type !== undefined && payload.product_type !== null && payload.product_type !== '') {
            var productTypeVal = String(payload.product_type);
            var targetOption = document.querySelector('.product-type-option[data-id="' + productTypeVal + '"]');
            if (targetOption) {
                document.querySelectorAll('.product-type-option').forEach(function(o) { o.classList.remove('selected'); });
                targetOption.classList.add('selected');
                form.querySelector('#product_type').value = productTypeVal;
                var dimNames = [];
                try {
                    var dn = targetOption.getAttribute('data-dimension-name');
                    if (dn) dimNames = JSON.parse(dn);
                } catch (err) {}
                var dimCount = parseInt(targetOption.getAttribute('data-dimension-count'), 10) || 3;
                var dimensionGWrap = document.getElementById('dimension-g-wrap');
                if (dimensionGWrap) {
                    dimensionGWrap.style.display = dimCount >= 3 ? '' : 'none';
                }
                form.querySelector('#dimension_w').placeholder = (dimNames[0] != null) ? dimNames[0] : 'W';
                form.querySelector('#dimension_l').placeholder = (dimNames[1] != null) ? dimNames[1] : 'L';
                form.querySelector('#dimension_g').placeholder = (dimNames[2] != null) ? dimNames[2] : 'G';
                hasAny = true;
            }
        }

        var finishIds = normalizeList(payload['finishing_ids[]']);
        form.querySelectorAll('input[name="finishing_ids[]"]').forEach(function(cb) {
            cb.checked = finishIds.indexOf(String(cb.value)) !== -1;
        });

        var addonIds = normalizeList(payload['addon_ids[]']);
        form.querySelectorAll('input[name="addon_ids[]"]').forEach(function(cb) {
            cb.checked = addonIds.indexOf(String(cb.value)) !== -1;
        });

        var laminationId = payload.lamination_exclusive_id;
        if (laminationId !== undefined && laminationId !== null && laminationId !== '') {
            form.querySelectorAll('input[name="lamination_exclusive_id"]').forEach(function(r) {
                r.checked = String(r.value) === String(laminationId);
            });
        }

        Object.keys(payload).forEach(function(key) {
            if (key.indexOf('single_finish[') === 0) {
                var val = payload[key];
                if (val !== undefined && val !== null && val !== '') {
                    var selector = 'input[type="radio"][name="' + key.replace(/"/g, '\\"') + '"][value="' + String(val).replace(/"/g, '\\"') + '"]';
                    var radio = form.querySelector(selector);
                    if (radio) radio.checked = true;
                }
            }
        });

        if (payload.material_id || payload.qty || payload.no_of_sku || payload.dimension_w || payload.dimension_l || payload.dimension_g) {
            hasAny = true;
        }

        return hasAny;
    }

    function tryApplyLatestShareSnapshot() {
        if (!latestShareMeta || typeof latestShareMeta !== 'object') return false;
        var payload = latestShareMeta.client_snapshot &&
            latestShareMeta.client_snapshot.form_payload &&
            typeof latestShareMeta.client_snapshot.form_payload === 'object'
            ? latestShareMeta.client_snapshot.form_payload
            : null;
        if (!payload) return false;
        var applied = applyFormPayloadSnapshot(payload);
        if (!applied) return false;
        updateTotalQtyDisplay();
        runCalculate();
        return true;
    }

    function buildFormData() {
        var formData = new FormData(form);
        var finishingIds = [];
        form.querySelectorAll('input[name="finishing_ids[]"]:checked').forEach(function(cb) {
            finishingIds.push(cb.value);
        });
        formData.delete('finishing_ids[]');
        finishingIds.forEach(function(id) { formData.append('finishing_ids[]', id); });
        var addonIds = [];
        form.querySelectorAll('input[name="addon_ids[]"]:checked').forEach(function(cb) {
            addonIds.push(cb.value);
        });
        formData.delete('addon_ids[]');
        addonIds.forEach(function(id) { formData.append('addon_ids[]', id); });
        return formData;
    }

    function formDataToPlainObject(formData) {
        var out = {};
        formData.forEach(function(value, key) {
            if (Object.prototype.hasOwnProperty.call(out, key)) {
                if (!Array.isArray(out[key])) {
                    out[key] = [out[key]];
                }
                out[key].push(value);
                return;
            }
            out[key] = value;
        });
        return out;
    }

    function buildShareMeta(region, actionType) {
        var formData = buildFormData();
        var unitInp = region === 'china' ? chinaSuggestedUnitCostInp : usaSuggestedUnitCostInp;
        var priceEl = region === 'china' ? chinaSuggestedPriceEl : usaSuggestedPriceEl;
        var totalQtyEl = document.getElementById('total-qty-display');

        return {
            query_ref: queryRefShare,
            company_name: shareCompanyNameStatic,
            region: region,
            action_type: actionType || 'share',
            form_payload: formDataToPlainObject(formData),
            calculation_response: lastCalculationResponse,
            share_snapshot: {
                qty: totalQtyEl ? parseShareNumeric(totalQtyEl.textContent) : null,
                unit_cost: unitInp ? parseShareNumeric(unitInp.value) : null,
                total_price: priceEl ? parseShareNumeric(priceEl.textContent) : null,
                dimensions: formatDimensionsShare(),
                no_of_sku: (form.querySelector('#no_of_sku') || {}).value || '',
                material_id: (form.querySelector('#material_id') || {}).value || '',
                finishings: getSelectedFinishingsText(),
                product_name: (document.querySelector('.product-type-option.selected span') || {}).textContent || ''
            }
        };
    }

    function runCalculate() {
        var materialId = form.querySelector('#material_id').value;
        if (!materialId) {
            card.classList.remove('visible');
            errEl.classList.remove('visible');
            setSharePricingEnabled(false);
            return;
        }
        var suggestionRunId = Date.now();
        lastSuggestionRunId = suggestionRunId;
        card.classList.add('visible', 'loading');
        setSharePricingEnabled(false);
        errEl.classList.remove('visible');
        if (chinaProductCostEl) chinaProductCostEl.textContent = '…';
        if (chinaUnitCostInp) chinaUnitCostInp.value = '';
        if (chinaSuggestedUnitCostInp) chinaSuggestedUnitCostInp.value = '';
        if (chinaSuggestedPriceEl) chinaSuggestedPriceEl.textContent = '—';
        chinaPriceEl.textContent = '…';
        if (usaProductCostEl) usaProductCostEl.textContent = '…';
        if (usaUnitCostInp) usaUnitCostInp.value = '';
        if (usaSuggestedUnitCostInp) usaSuggestedUnitCostInp.value = '';
        if (usaSuggestedPriceEl) usaSuggestedPriceEl.textContent = '—';
        usaPriceEl.textContent = '…';
        if (wpsChinaEl) wpsChinaEl.textContent = '…';
        if (wpsUsaEl) wpsUsaEl.textContent = '…';
        if (finalCostPerKgChinaInp) finalCostPerKgChinaInp.value = '';
        if (finalCostPerKgUsaInp) finalCostPerKgUsaInp.value = '';

        fetch(calcUrl, {
            method: 'POST',
            body: buildFormData(),
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            card.classList.remove('loading');
            if (res.success) {
                lastCalculationResponse = res;
                if (chinaProductCostEl) chinaProductCostEl.textContent = (res.china_product_cost != null && res.china_product_cost !== '') ? parseFloat(res.china_product_cost).toFixed(3) : '—';
                if (usaProductCostEl) usaProductCostEl.textContent = (res.usa_product_cost != null && res.usa_product_cost !== '') ? parseFloat(res.usa_product_cost).toFixed(3) : '—';

                lastServer.weightKg = (res.weight_kg != null && res.weight_kg !== '') ? parseFloat(res.weight_kg) : null;
                lastServer.totalQty = (res.total_qty != null && res.total_qty !== '') ? parseInt(res.total_qty, 10) : null;
                lastServer.chinaUnitCost = (res.china_unit_cost != null && res.china_unit_cost !== '') ? parseFloat(res.china_unit_cost) : null;
                lastServer.usaUnitCost = (res.usa_unit_cost != null && res.usa_unit_cost !== '') ? parseFloat(res.usa_unit_cost) : null;
                lastServer.chinaPrice = (res.china_price != null && res.china_price !== '') ? parseFloat(res.china_price) : null;
                lastServer.usaPrice = (res.usa_price != null && res.usa_price !== '') ? parseFloat(res.usa_price) : null;
                lastServer.chinaFinalCostPerKg = (res.china_final_cost_per_kg != null && res.china_final_cost_per_kg !== '') ? parseFloat(res.china_final_cost_per_kg) : null;
                lastServer.usaFinalCostPerKg = (res.usa_final_cost_per_kg != null && res.usa_final_cost_per_kg !== '') ? parseFloat(res.usa_final_cost_per_kg) : null;

                if (chinaUnitCostInp) chinaUnitCostInp.value = lastServer.chinaUnitCost != null ? lastServer.chinaUnitCost.toFixed(3) : '';
                chinaPriceEl.textContent = lastServer.chinaPrice != null ? '$' + (lastServer.chinaPrice.toFixed(2)) : '—';
                if (usaUnitCostInp) usaUnitCostInp.value = lastServer.usaUnitCost != null ? lastServer.usaUnitCost.toFixed(3) : '';
                usaPriceEl.textContent = lastServer.usaPrice != null ? '$' + (lastServer.usaPrice.toFixed(2)) : '—';
                var wpsVal = (res.wps != null && res.wps !== '') ? (parseFloat(res.wps).toFixed(3)) : '—';
                if (wpsChinaEl) wpsChinaEl.textContent = wpsVal;
                if (wpsUsaEl) wpsUsaEl.textContent = wpsVal;
                if (finalCostPerKgChinaInp) finalCostPerKgChinaInp.value = (lastServer.chinaFinalCostPerKg != null) ? lastServer.chinaFinalCostPerKg.toFixed(2) : '';
                if (finalCostPerKgUsaInp) finalCostPerKgUsaInp.value = (lastServer.usaFinalCostPerKg != null) ? lastServer.usaFinalCostPerKg.toFixed(2) : '';
                errEl.classList.remove('visible');
                setSharePricingEnabled(true);

                // Default: show Suggested values = Actual values first.
                // AI suggestion (async) will override these fields later.
                lastServer.chinaSuggestedUnitCost = lastServer.chinaUnitCost;
                lastServer.usaSuggestedUnitCost = lastServer.usaUnitCost;
                lastServer.chinaSuggestedPrice = lastServer.chinaPrice;
                lastServer.usaSuggestedPrice = lastServer.usaPrice;

                if (chinaSuggestedUnitCostInp) chinaSuggestedUnitCostInp.value = lastServer.chinaUnitCost != null ? lastServer.chinaUnitCost.toFixed(3) : '';
                if (usaSuggestedUnitCostInp) usaSuggestedUnitCostInp.value = lastServer.usaUnitCost != null ? lastServer.usaUnitCost.toFixed(3) : '';

                if (chinaSuggestedPriceEl) chinaSuggestedPriceEl.textContent = lastServer.chinaPrice != null ? ('$' + lastServer.chinaPrice.toFixed(2)) : '—';
                if (usaSuggestedPriceEl) usaSuggestedPriceEl.textContent = lastServer.usaPrice != null ? ('$' + lastServer.usaPrice.toFixed(2)) : '—';

                if (finalCostPerKgChinaInp) finalCostPerKgChinaInp.value = lastServer.chinaFinalCostPerKg != null ? lastServer.chinaFinalCostPerKg.toFixed(2) : '';
                if (finalCostPerKgUsaInp) finalCostPerKgUsaInp.value = lastServer.usaFinalCostPerKg != null ? lastServer.usaFinalCostPerKg.toFixed(2) : '';

                // Fetch AI suggested unit price and show it separately.
                try {
                    var detailIdEl = form.querySelector('input[name="detail_id"]');
                    var detailId = detailIdEl ? parseInt(detailIdEl.value, 10) : NaN;
                    if (!isNaN(detailId) && detailId > 0 && aiSuggestUrlBase) {
                        fetch(aiSuggestUrlBase + '/' + detailId, {
                            method: 'GET',
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                        })
                        .then(function(aiRes) { return aiRes.json(); })
                        .then(function(aiData) {
                            if (lastSuggestionRunId !== suggestionRunId) return; // ignore stale response
                            if (!aiData || !aiData.status || !Array.isArray(aiData.recommendations)) return;

                            var rec = aiData.recommendations.find(function(r) { return parseInt(r.tier, 10) === 1; }) || aiData.recommendations[0];
                            if (!rec) return;

                            var suggestedUnitCost = (rec.recommended_unit_cost != null && rec.recommended_unit_cost !== '') ? parseFloat(rec.recommended_unit_cost) : null;
                            var totalQty = lastServer.totalQty;
                            var suggestedTotalPrice = (suggestedUnitCost != null && totalQty != null && totalQty > 0) ? (suggestedUnitCost * totalQty) : null;

                            // Store suggested values for later override calculations.
                            lastServer.chinaSuggestedUnitCost = suggestedUnitCost;
                            lastServer.usaSuggestedUnitCost = suggestedUnitCost;
                            lastServer.chinaSuggestedPrice = suggestedTotalPrice;
                            lastServer.usaSuggestedPrice = suggestedTotalPrice;

                            var weightKg = lastServer.weightKg;
                            var suggestedFinalPerKg = (suggestedTotalPrice != null && weightKg != null && weightKg > 0)
                                ? (suggestedTotalPrice / weightKg)
                                : null;

                            if (chinaSuggestedUnitCostInp) chinaSuggestedUnitCostInp.value = suggestedUnitCost != null ? suggestedUnitCost.toFixed(3) : '';
                            if (usaSuggestedUnitCostInp) usaSuggestedUnitCostInp.value = suggestedUnitCost != null ? suggestedUnitCost.toFixed(3) : '';

                            if (chinaSuggestedPriceEl) chinaSuggestedPriceEl.textContent = suggestedTotalPrice != null ? ('$' + suggestedTotalPrice.toFixed(2)) : '—';
                            if (usaSuggestedPriceEl) usaSuggestedPriceEl.textContent = suggestedTotalPrice != null ? ('$' + suggestedTotalPrice.toFixed(2)) : '—';

                            if (finalCostPerKgChinaInp) finalCostPerKgChinaInp.value = suggestedFinalPerKg != null ? suggestedFinalPerKg.toFixed(2) : '';
                            if (finalCostPerKgUsaInp) finalCostPerKgUsaInp.value = suggestedFinalPerKg != null ? suggestedFinalPerKg.toFixed(2) : '';
                        })
                        .catch(function() {
                            // Fallback: if AI suggestion fails, use Actual as Suggested
                            try {
                                lastServer.chinaSuggestedUnitCost = lastServer.chinaUnitCost;
                                lastServer.usaSuggestedUnitCost = lastServer.usaUnitCost;
                                lastServer.chinaSuggestedPrice = lastServer.chinaPrice;
                                lastServer.usaSuggestedPrice = lastServer.usaPrice;

                                if (chinaSuggestedUnitCostInp) chinaSuggestedUnitCostInp.value = lastServer.chinaSuggestedUnitCost != null ? lastServer.chinaSuggestedUnitCost.toFixed(3) : '';
                                if (usaSuggestedUnitCostInp) usaSuggestedUnitCostInp.value = lastServer.usaSuggestedUnitCost != null ? lastServer.usaSuggestedUnitCost.toFixed(3) : '';

                                if (chinaSuggestedPriceEl) chinaSuggestedPriceEl.textContent = lastServer.chinaSuggestedPrice != null ? ('$' + lastServer.chinaSuggestedPrice.toFixed(2)) : '—';
                                if (usaSuggestedPriceEl) usaSuggestedPriceEl.textContent = lastServer.usaSuggestedPrice != null ? ('$' + lastServer.usaSuggestedPrice.toFixed(2)) : '—';

                                if (finalCostPerKgChinaInp) finalCostPerKgChinaInp.value = lastServer.chinaFinalCostPerKg != null ? lastServer.chinaFinalCostPerKg.toFixed(2) : '';
                                if (finalCostPerKgUsaInp) finalCostPerKgUsaInp.value = lastServer.usaFinalCostPerKg != null ? lastServer.usaFinalCostPerKg.toFixed(2) : '';
                            } catch (e) {
                                // silent
                            }
                        });
                    }
                } catch (e) {
                    // ignore silently
                }
            } else {
                lastCalculationResponse = res;
                if (chinaProductCostEl) chinaProductCostEl.textContent = '—';
                if (chinaUnitCostInp) chinaUnitCostInp.value = '';
                chinaPriceEl.textContent = '—';
                if (usaProductCostEl) usaProductCostEl.textContent = '—';
                if (usaUnitCostInp) usaUnitCostInp.value = '';
                usaPriceEl.textContent = '—';
                if (wpsChinaEl) wpsChinaEl.textContent = '—';
                if (wpsUsaEl) wpsUsaEl.textContent = '—';
                if (finalCostPerKgChinaInp) finalCostPerKgChinaInp.value = '';
                if (finalCostPerKgUsaInp) finalCostPerKgUsaInp.value = '';
                errEl.textContent = res.message || 'Price calculation failed.';
                errEl.classList.add('visible');
                setSharePricingEnabled(false);
            }
        })
        .catch(function() {
            lastCalculationResponse = null;
            card.classList.remove('loading');
            if (chinaProductCostEl) chinaProductCostEl.textContent = '—';
            if (chinaUnitCostInp) chinaUnitCostInp.value = '';
            chinaPriceEl.textContent = '—';
            if (usaProductCostEl) usaProductCostEl.textContent = '—';
            if (usaUnitCostInp) usaUnitCostInp.value = '';
            usaPriceEl.textContent = '—';
            if (wpsChinaEl) wpsChinaEl.textContent = '—';
            if (wpsUsaEl) wpsUsaEl.textContent = '—';
            if (finalCostPerKgChinaInp) finalCostPerKgChinaInp.value = '';
            if (finalCostPerKgUsaInp) finalCostPerKgUsaInp.value = '';
            errEl.textContent = 'Network error. Please try again.';
            errEl.classList.add('visible');
            setSharePricingEnabled(false);
        });
    }

    function parseShareNumeric(raw) {
        if (raw === null || raw === undefined) return null;
        var cleaned = String(raw).replace(/[^0-9.\-]/g, '').trim();
        if (!cleaned) return null;
        var num = parseFloat(cleaned);
        return isNaN(num) ? null : num;
    }

    function saveMylarShareClick(region, message, actionType) {
        var queryIdEl = form.querySelector('input[name="query_id"]');
        var detailIdEl = form.querySelector('input[name="detail_id"]');
        var unitInp = region === 'china' ? chinaSuggestedUnitCostInp : usaSuggestedUnitCostInp;
        var priceEl = region === 'china' ? chinaSuggestedPriceEl : usaSuggestedPriceEl;
        var totalQtyEl = document.getElementById('total-qty-display');

        if (!queryIdEl || !detailIdEl) {
            return Promise.resolve(message);
        }

        var payload = {
            _token: form.querySelector('input[name="_token"]') ? form.querySelector('input[name="_token"]').value : '',
            query_id: queryIdEl.value,
            detail_id: detailIdEl.value,
            share_region: region,
            share_phone: sharePricingPhone,
            qty: totalQtyEl ? parseShareNumeric(totalQtyEl.textContent) : null,
            unit_cost: unitInp ? parseShareNumeric(unitInp.value) : null,
            total_price: priceEl ? parseShareNumeric(priceEl.textContent) : null,
            share_message: message,
            meta: buildShareMeta(region, actionType)
        };

        return fetch(shareLogUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(payload)
        }).then(function(r) {
            return r.json();
        }).then(function(res) {
            if (res && res.message_with_log_id) {
                return res.message_with_log_id;
            }
            return message;
        }).catch(function() {
            return message;
        });
    }

    function wireShareButton(btn, region) {
        if (!btn) return;
        btn.addEventListener('click', function() {
            if (btn.disabled) return;
            var baseMsg = buildMylarShareMessage(region);
            var restore = btn.getAttribute('data-share-label') || btn.textContent.trim();
            saveMylarShareClick(region, baseMsg, 'share').then(function(msg) {
                copyToClipboardMylar(msg).then(function(ok) {
                    if (!ok) {
                        btn.textContent = 'Copy failed';
                        setTimeout(function() { btn.textContent = restore; }, 2000);
                        return;
                    }
                    btn.textContent = 'Copied';
                    window.open('https://wa.me/' + sharePricingPhone + '?text=' + encodeURIComponent(msg), '_blank');
                    setTimeout(function() { btn.textContent = restore; }, 2000);
                });
            });
        });
    }
    function wireCopyButton(btn, region) {
        if (!btn) return;
        btn.addEventListener('click', function() {
            if (btn.disabled) return;
            var baseMsg = buildMylarShareMessage(region);
            var restore = btn.getAttribute('data-copy-label') || btn.textContent.trim();
            saveMylarShareClick(region, baseMsg, 'copy').then(function(msg) {
                copyToClipboardMylar(msg).then(function(ok) {
                    if (!ok) {
                        btn.textContent = 'Copy failed';
                        setTimeout(function() { btn.textContent = restore; }, 2000);
                        return;
                    }
                    btn.textContent = 'Copied';
                    setTimeout(function() { btn.textContent = restore; }, 2000);
                });
            });
        });
    }
    wireShareButton(shareBtnChina, 'china');
    wireShareButton(shareBtnUsa, 'usa');
    wireCopyButton(copyBtnChina, 'china');
    wireCopyButton(copyBtnUsa, 'usa');

    function applyFinalCostOverride(country, finalCostPerKg) {
        var weightKg = lastServer.weightKg;
        var totalQty = lastServer.totalQty;
        if (!weightKg || !totalQty || totalQty <= 0) {
            return;
        }
        if (finalCostPerKg == null || isNaN(finalCostPerKg) || finalCostPerKg <= 0) {
            if (country === 'china') {
                if (chinaSuggestedUnitCostInp) chinaSuggestedUnitCostInp.value = lastServer.chinaSuggestedUnitCost != null ? lastServer.chinaSuggestedUnitCost.toFixed(3) : '';
                if (chinaSuggestedPriceEl) chinaSuggestedPriceEl.textContent = lastServer.chinaSuggestedPrice != null ? ('$' + lastServer.chinaSuggestedPrice.toFixed(2)) : '—';
                if (finalCostPerKgChinaInp) finalCostPerKgChinaInp.value = '';
            } else {
                if (usaSuggestedUnitCostInp) usaSuggestedUnitCostInp.value = lastServer.usaSuggestedUnitCost != null ? lastServer.usaSuggestedUnitCost.toFixed(3) : '';
                if (usaSuggestedPriceEl) usaSuggestedPriceEl.textContent = lastServer.usaSuggestedPrice != null ? ('$' + lastServer.usaSuggestedPrice.toFixed(2)) : '—';
                if (finalCostPerKgUsaInp) finalCostPerKgUsaInp.value = '';
            }
            return;
        }

        var newPrice = finalCostPerKg * weightKg;
        var newUnitCost = newPrice / totalQty;
        if (country === 'china') {
            lastServer.chinaSuggestedUnitCost = newUnitCost;
            lastServer.chinaSuggestedPrice = newPrice;
            if (chinaSuggestedPriceEl) chinaSuggestedPriceEl.textContent = '$' + newPrice.toFixed(2);
            if (chinaSuggestedUnitCostInp) chinaSuggestedUnitCostInp.value = newUnitCost.toFixed(3);
        } else {
            lastServer.usaSuggestedUnitCost = newUnitCost;
            lastServer.usaSuggestedPrice = newPrice;
            if (usaSuggestedPriceEl) usaSuggestedPriceEl.textContent = '$' + newPrice.toFixed(2);
            if (usaSuggestedUnitCostInp) usaSuggestedUnitCostInp.value = newUnitCost.toFixed(3);
        }
    }

    function applyUnitCostOverride(country, unitCost) {
        var weightKg = lastServer.weightKg;
        var totalQty = lastServer.totalQty;
        if (!weightKg || !totalQty || totalQty <= 0) {
            return;
        }
        if (unitCost == null || isNaN(unitCost) || unitCost < 0) {
            if (country === 'china') {
                if (chinaSuggestedUnitCostInp) chinaSuggestedUnitCostInp.value = lastServer.chinaSuggestedUnitCost != null ? lastServer.chinaSuggestedUnitCost.toFixed(3) : '';
                if (chinaSuggestedPriceEl) chinaSuggestedPriceEl.textContent = lastServer.chinaSuggestedPrice != null ? ('$' + lastServer.chinaSuggestedPrice.toFixed(2)) : '—';
                if (finalCostPerKgChinaInp) finalCostPerKgChinaInp.value = '';
            } else {
                if (usaSuggestedUnitCostInp) usaSuggestedUnitCostInp.value = lastServer.usaSuggestedUnitCost != null ? lastServer.usaSuggestedUnitCost.toFixed(3) : '';
                if (usaSuggestedPriceEl) usaSuggestedPriceEl.textContent = lastServer.usaSuggestedPrice != null ? ('$' + lastServer.usaSuggestedPrice.toFixed(2)) : '—';
                if (finalCostPerKgUsaInp) finalCostPerKgUsaInp.value = '';
            }
            return;
        }
        var newTotal = unitCost * totalQty;
        var newFinalPerKg = weightKg > 0 ? (newTotal / weightKg) : 0;
        if (country === 'china') {
            lastServer.chinaSuggestedUnitCost = unitCost;
            lastServer.chinaSuggestedPrice = newTotal;
            if (chinaSuggestedPriceEl) chinaSuggestedPriceEl.textContent = '$' + newTotal.toFixed(2);
            if (finalCostPerKgChinaInp) finalCostPerKgChinaInp.value = weightKg > 0 ? newFinalPerKg.toFixed(2) : '';
        } else {
            lastServer.usaSuggestedUnitCost = unitCost;
            lastServer.usaSuggestedPrice = newTotal;
            if (usaSuggestedPriceEl) usaSuggestedPriceEl.textContent = '$' + newTotal.toFixed(2);
            if (finalCostPerKgUsaInp) finalCostPerKgUsaInp.value = weightKg > 0 ? newFinalPerKg.toFixed(2) : '';
        }
    }

    if (finalCostPerKgChinaInp) {
        finalCostPerKgChinaInp.addEventListener('input', function() {
            applyFinalCostOverride('china', parseFloat(finalCostPerKgChinaInp.value));
        });
        finalCostPerKgChinaInp.addEventListener('change', function() {
            applyFinalCostOverride('china', parseFloat(finalCostPerKgChinaInp.value));
        });
    }
    if (finalCostPerKgUsaInp) {
        finalCostPerKgUsaInp.addEventListener('input', function() {
            applyFinalCostOverride('usa', parseFloat(finalCostPerKgUsaInp.value));
        });
        finalCostPerKgUsaInp.addEventListener('change', function() {
            applyFinalCostOverride('usa', parseFloat(finalCostPerKgUsaInp.value));
        });
    }
    if (chinaSuggestedUnitCostInp) {
        chinaSuggestedUnitCostInp.addEventListener('input', function() {
            applyUnitCostOverride('china', parseFloat(chinaSuggestedUnitCostInp.value));
        });
        chinaSuggestedUnitCostInp.addEventListener('change', function() {
            applyUnitCostOverride('china', parseFloat(chinaSuggestedUnitCostInp.value));
        });
    }
    if (usaSuggestedUnitCostInp) {
        usaSuggestedUnitCostInp.addEventListener('input', function() {
            applyUnitCostOverride('usa', parseFloat(usaSuggestedUnitCostInp.value));
        });
        usaSuggestedUnitCostInp.addEventListener('change', function() {
            applyUnitCostOverride('usa', parseFloat(usaSuggestedUnitCostInp.value));
        });
    }

    function debouncedCalculate() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(runCalculate, 350);
    }

    form.querySelector('#material_id').addEventListener('change', debouncedCalculate);
    var dimensionGWrap = document.getElementById('dimension-g-wrap');

    function applyProductTypeSelection(opt, resetDimensions) {
        if (!opt) return;
        document.querySelectorAll('.product-type-option').forEach(function(o) { o.classList.remove('selected'); });
        opt.classList.add('selected');
        form.querySelector('#product_type').value = opt.getAttribute('data-id');
        var dimNames = [];
        try {
            var dn = opt.getAttribute('data-dimension-name');
            if (dn) dimNames = JSON.parse(dn);
        } catch (err) {}
        var dimCount = parseInt(opt.getAttribute('data-dimension-count'), 10) || 3;
        if (dimensionGWrap) {
            dimensionGWrap.style.display = dimCount >= 3 ? '' : 'none';
        }
        form.querySelector('#dimension_w').placeholder = (dimNames[0] != null) ? dimNames[0] : 'W';
        form.querySelector('#dimension_l').placeholder = (dimNames[1] != null) ? dimNames[1] : 'L';
        form.querySelector('#dimension_g').placeholder = (dimNames[2] != null) ? dimNames[2] : 'G';
        if (resetDimensions) {
            form.querySelector('#dimension_w').value = '';
            form.querySelector('#dimension_l').value = '';
            form.querySelector('#dimension_g').value = '';
        }
    }

    document.getElementById('product-type-options').addEventListener('click', function(e) {
        var opt = e.target.closest('.product-type-option');
        if (!opt) return;
        applyProductTypeSelection(opt, true);
        debouncedCalculate();
    });
    function updateTotalQtyDisplay() {
        var qty = parseInt(form.querySelector('#qty').value, 10) || 0;
        var noOfSku = parseInt(form.querySelector('#no_of_sku').value, 10) || 1;
        noOfSku = Math.min(50, Math.max(1, noOfSku));
        var total = qty * noOfSku;
        var el = document.getElementById('total-qty-display');
        if (el) el.textContent = total;
    }
    form.querySelector('#qty').addEventListener('input', function() { updateTotalQtyDisplay(); debouncedCalculate(); });
    form.querySelector('#qty').addEventListener('change', function() { updateTotalQtyDisplay(); debouncedCalculate(); });
    form.querySelector('#no_of_sku').addEventListener('input', function() { updateTotalQtyDisplay(); debouncedCalculate(); });
    form.querySelector('#no_of_sku').addEventListener('change', function() { updateTotalQtyDisplay(); debouncedCalculate(); });
    ['#dimension_w', '#dimension_l', '#dimension_g', '#thickness_micro'].forEach(function(sel) {
        var el = form.querySelector(sel);
        if (el) {
            el.addEventListener('input', debouncedCalculate);
            el.addEventListener('change', debouncedCalculate);
        }
    });
    form.querySelectorAll('input[name="finishing_ids[]"]').forEach(function(cb) {
        cb.addEventListener('change', debouncedCalculate);
    });
    form.querySelectorAll('input[name="lamination_exclusive_id"]').forEach(function(r) {
        r.addEventListener('change', debouncedCalculate);
    });
    form.querySelectorAll('input[type="radio"][name^="single_finish"]').forEach(function(r) {
        r.addEventListener('change', debouncedCalculate);
    });
    form.querySelectorAll('input[name="addon_ids[]"]').forEach(function(cb) {
        cb.addEventListener('change', debouncedCalculate);
    });

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        runCalculate();
    });

    var snapshotApplied = tryApplyLatestShareSnapshot();
    if (!snapshotApplied && form.querySelector('#material_id').value) {
        runCalculate();
    }
})();
</script>
</body>
</html>
