{{-- Suggest Qty (developer): pin/center like China Ledger price-calculator modals --}}
@once
<style>
    button.sqty-btn,
    .sqty-btn {
        margin-left: 8px !important;
        vertical-align: middle !important;
        background: #0f766e !important;
        border: 1px solid #0f766e !important;
        color: #fff !important;
        font-weight: 700 !important;
        border-radius: 999px !important;
        padding: 4px 12px !important;
        font-size: 12px !important;
        display: inline-block !important;
        cursor: pointer !important;
        white-space: nowrap !important;
        z-index: 5;
        position: relative;
    }
    button.sqty-btn:hover,
    .sqty-btn:hover {
        background: #115e59 !important;
        color: #fff !important;
    }

    /* Hidden until opened — avoid Voyager/Bootstrap conflict */
    #suggestQtyModal {
        display: none !important;
    }

    body #suggestQtyModal.in,
    body #suggestQtyModal.show,
    .app-container #suggestQtyModal.in,
    .app-container #suggestQtyModal.show {
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        bottom: 0 !important;
        width: 100vw !important;
        max-width: 100vw !important;
        height: 100vh !important;
        margin: 0 !important;
        padding: 0 !important;
        transform: none !important;
        opacity: 1 !important;
        pointer-events: auto !important;
        z-index: 200080 !important;
        overflow-x: hidden !important;
        overflow-y: auto !important;
        display: block !important;
        background: rgba(15, 23, 42, 0.48) !important;
    }

    /* Center dialog: left 50% + translateX beats Voyager sidebar margin */
    body #suggestQtyModal.in .modal-dialog,
    body #suggestQtyModal.show .modal-dialog,
    body #suggestQtyModal.in .sqty-dialog,
    body #suggestQtyModal.show .sqty-dialog,
    .app-container #suggestQtyModal.in .modal-dialog,
    .app-container #suggestQtyModal.show .modal-dialog {
        position: fixed !important;
        top: 48px !important;
        left: 50% !important;
        right: auto !important;
        bottom: auto !important;
        width: min(560px, 94vw) !important;
        max-width: 94vw !important;
        margin: 0 !important;
        margin-left: 0 !important;
        transform: translateX(-50%) !important;
        -webkit-transform: translateX(-50%) !important;
        pointer-events: auto !important;
        z-index: 200081 !important;
    }

    body #suggestQtyModal.in .modal-content,
    body #suggestQtyModal.in .modal-header,
    body #suggestQtyModal.in .modal-body,
    body #suggestQtyModal.in .modal-footer,
    body #suggestQtyModal.show .modal-content,
    body #suggestQtyModal.show .modal-header,
    body #suggestQtyModal.show .modal-body,
    body #suggestQtyModal.show .modal-footer {
        pointer-events: auto !important;
        opacity: 1 !important;
        position: relative !important;
        z-index: 200082 !important;
        max-width: 100% !important;
    }

    body #suggestQtyModal .modal-content {
        border-radius: 16px !important;
        overflow: hidden !important;
        border: 1px solid #dbe4ee !important;
        box-shadow: 0 22px 48px rgba(15, 23, 42, 0.2) !important;
        width: 100% !important;
        background: #fff !important;
    }

    body #suggestQtyModal .modal-header {
        display: flex !important;
        align-items: flex-start !important;
        justify-content: space-between !important;
        gap: 12px !important;
        padding: 16px 18px 14px !important;
        background: linear-gradient(120deg, #ecfeff 0%, #f8fafc 55%, #eff6ff 100%) !important;
        border-bottom: 1px solid #e2e8f0 !important;
    }

    body #suggestQtyModal .modal-title {
        margin: 0 !important;
        display: flex !important;
        align-items: center !important;
        gap: 10px !important;
        font-size: 18px !important;
        font-weight: 800 !important;
        color: #0f172a !important;
        line-height: 1.2 !important;
        float: none !important;
    }

    body #suggestQtyModal .sqty-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        border-radius: 10px;
        background: #0f766e;
        color: #fff;
        font-size: 14px;
        flex: 0 0 auto;
    }

    body #suggestQtyModal .sqty-subtitle {
        margin: 6px 0 0;
        color: #64748b;
        font-size: 12px;
        font-weight: 500;
        line-height: 1.35;
    }

    body #suggestQtyModal .modal-header .close {
        margin: 0 !important;
        opacity: 0.7 !important;
        font-size: 28px !important;
        line-height: 1 !important;
        order: 2;
    }

    body #suggestQtyModal .modal-body {
        padding: 18px !important;
        background: #f8fafc !important;
    }

    body #suggestQtyModal .modal-footer {
        display: flex !important;
        align-items: center !important;
        justify-content: flex-end !important;
        flex-wrap: wrap !important;
        gap: 8px !important;
        padding: 12px 18px !important;
        background: #fff !important;
        border-top: 1px solid #e2e8f0 !important;
        text-align: right !important;
    }

    body #suggestQtyModal .form-group {
        margin-bottom: 14px;
    }

    body #suggestQtyModal .form-group > label {
        display: block;
        font-size: 12px;
        font-weight: 700;
        color: #334155;
        margin-bottom: 6px;
    }

    body #suggestQtyModal #sqtyQuantity {
        height: 42px;
        border-radius: 10px;
        border: 1px solid #cbd5e1;
        font-size: 16px;
        font-weight: 600;
        padding: 8px 12px;
        box-shadow: none;
    }

    body #suggestQtyModal #sqtyQuantity:focus {
        border-color: #0f766e;
        box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.15);
    }

    body #suggestQtyModal #sqtyCalculateBtn {
        background: #0ea5e9 !important;
        border-color: #0ea5e9 !important;
        color: #fff !important;
        font-weight: 700 !important;
        border-radius: 10px !important;
        padding: 8px 16px !important;
        min-width: 160px;
    }

    body #suggestQtyModal .sqty-calc-row {
        display: flex;
        justify-content: flex-end;
        margin-bottom: 4px;
    }

    body #suggestQtyModal .sqty-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }

    body #suggestQtyModal .sqty-card {
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 12px 14px;
        background: #fff;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    body #suggestQtyModal .sqty-card label {
        display: block;
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
        font-weight: 700;
        margin-bottom: 4px;
    }

    body #suggestQtyModal .sqty-card .sqty-value {
        font-size: 22px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.2;
    }

    body #suggestQtyModal .sqty-card.sqty-bad .sqty-value { color: #b91c1c; }

    body #suggestQtyModal .sqty-hint {
        margin-top: 10px;
        font-size: 12px;
        color: #64748b;
        line-height: 1.4;
    }

    body #suggestQtyModal .sqty-apply-row {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        justify-content: flex-end;
    }

    body #suggestQtyModal .sqty-apply-row .btn {
        font-weight: 700 !important;
        border-radius: 10px !important;
        padding: 8px 14px !important;
    }

    body #suggestQtyModal #sqtyCloseBtn {
        border-radius: 10px !important;
        font-weight: 600 !important;
    }

    @media (max-width: 640px) {
        body #suggestQtyModal .sqty-grid {
            grid-template-columns: 1fr;
        }
        body #suggestQtyModal.in .modal-dialog,
        body #suggestQtyModal.show .modal-dialog {
            top: 16px !important;
            width: 96vw !important;
        }
    }
</style>
@endonce

<div class="modal fade sqty-modal" id="suggestQtyModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog sqty-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div class="sqty-heading" style="min-width:0;flex:1;">
                    <h4 class="modal-title">
                        <span class="sqty-icon"><i class="voyager-params"></i></span>
                        Suggest Qty / Unit Cost
                    </h4>
                    <p class="sqty-subtitle" id="sqtyProjectLabel"></p>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" id="sqtyCloseX">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="sqtyQuantity">Quantity</label>
                    <input type="number" step="100" min="1" class="form-control" id="sqtyQuantity"
                           placeholder="e.g. 5000">
                </div>
                <div class="sqty-calc-row">
                    <button type="button" class="btn btn-info" id="sqtyCalculateBtn">Calculate Unit Cost</button>
                </div>

                <div id="sqtyResultWrap" style="display:none;margin-top:14px;">
                    <div class="sqty-grid">
                        <div class="sqty-card" id="sqtyQtyCard">
                            <label>Quantity</label>
                            <div class="sqty-value" id="sqtyOutQty">—</div>
                        </div>
                        <div class="sqty-card">
                            <label>Calculated Unit Cost</label>
                            <div class="sqty-value" id="sqtyOutPrice">—</div>
                        </div>
                    </div>
                    <div class="sqty-hint" id="sqtyHint"></div>
                    <div class="sqty-hint" id="sqtyTierHint"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal" id="sqtyCloseBtn">Close</button>
                <div class="sqty-apply-row" id="sqtyApplyButtons"></div>
            </div>
        </div>
    </div>
</div>

<script>
// Safe stub so button onclick never throws before init finishes
if (typeof window.openSuggestQtyModal !== 'function') {
    window.openSuggestQtyModal = function () {
        alert('Suggest Qty is still loading. Wait a second and try again.');
        return false;
    };
}

(function () {
    if (window.__suggestQtyModalBound) {
        return;
    }
    window.__suggestQtyModalBound = true;

    var state = {
        detailId: null,
        tr: null,
        targetPrice: null,
        suggestedQty: null,
        feasible: false,
        applyTiers: []
    };

    function money(n) {
        return '$' + (Math.round(Number(n) * 1000) / 1000).toFixed(3);
    }

    function parseNum(el) {
        if (!el) return NaN;
        var raw = String(el.value != null ? el.value : '').replace(/,/g, '').trim();
        if (raw === '') return NaN;
        var n = parseFloat(raw);
        return isFinite(n) ? n : NaN;
    }

    function qtyEl(tr, tier) {
        return tr.querySelector('.qty' + tier + '_main')
            || tr.querySelector('.qty_main' + tier)
            || tr.querySelectorAll('.qty_main')[tier - 1]
            || null;
    }

    function readCurrentTierQtys(tr) {
        var qtys = { 1: 0, 2: 0, 3: 0 };
        if (!tr) return qtys;
        for (var tier = 1; tier <= 3; tier++) {
            var q = parseNum(qtyEl(tr, tier));
            qtys[tier] = (!isNaN(q) && q > 0) ? Math.round(q) : 0;
        }
        return qtys;
    }

    function detectOrderId() {
        var pathMatch = window.location.pathname.match(/calculate_price\/[^\/]+\/(\d+)/);
        return pathMatch ? pathMatch[1] : null;
    }

    function detectDevice() {
        var deviceMatch = window.location.pathname.match(/calculate_price\/([^\/]+)\//);
        return deviceMatch ? deviceMatch[1] : 'web';
    }

    function csrfTokenValue() {
        return (window.jQuery && jQuery('meta[name="csrf-token"]').attr('content'))
            || (typeof csrfToken !== 'undefined' ? csrfToken : '')
            || (window.jQuery ? jQuery('input[name="_token"]').first().val() : '');
    }

    function resolveApplyTiers(suggestedQty, qtys) {
        var q1 = (qtys && qtys[1]) || 0;
        var q2 = (qtys && qtys[2]) || 0;
        var q3 = (qtys && qtys[3]) || 0;
        var q = Math.round(suggestedQty);

        if (q3 > 0 && q > q3) return [3];
        if (q2 > 0 && q > q2) return [2, 3];
        if (q1 > 0 && q > q1) return [1, 2];
        return [1];
    }

    function ensureModalOnBody() {
        var modal = document.getElementById('suggestQtyModal');
        if (modal && modal.parentElement !== document.body) {
            document.body.appendChild(modal);
        }
        return modal;
    }

    function showModalEl(modal) {
        if (!modal) return;
        // Always force pin classes so Voyager CSS cannot shove dialog right
        modal.classList.add('in', 'show');
        modal.style.display = 'block';
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('modal-open');

        if (window.jQuery && typeof jQuery.fn.modal === 'function') {
            try {
                jQuery(modal).modal({ backdrop: true, keyboard: true, show: true });
            } catch (e) {}
            // Re-assert after Bootstrap settles
            setTimeout(function () {
                modal.classList.add('in', 'show');
                modal.style.display = 'block';
            }, 0);
        }
    }

    function hideModalEl() {
        var modal = document.getElementById('suggestQtyModal');
        if (!modal) return;
        if (window.jQuery && typeof jQuery.fn.modal === 'function') {
            try { jQuery(modal).modal('hide'); } catch (e) {}
        }
        modal.classList.remove('in', 'show');
        modal.style.display = 'none';
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('modal-open');
        // Remove leftover backdrops if any
        if (window.jQuery) {
            jQuery('.modal-backdrop').remove();
        }
    }

    function openModal(detailId, tr) {
        var modal = ensureModalOnBody();
        if (!modal) {
            if (window.toastr) toastr.error('Suggest Qty modal missing from page');
            else alert('Suggest Qty modal missing from page');
            return;
        }

        state.detailId = detailId;
        state.tr = tr || null;
        state.targetPrice = null;
        state.suggestedQty = null;
        state.feasible = false;
        state.applyTiers = [];

        var label = '';
        if (tr) {
            var job = tr.querySelector('input.job_name, .job_name');
            if (job && job.value) label = job.value;
        }
        document.getElementById('sqtyProjectLabel').textContent = label
            ? ('Project: ' + label + ' (detail #' + detailId + ')')
            : ('Detail #' + detailId);

        var qtyInput = document.getElementById('sqtyQuantity');
        var presetQty = '';
        if (tr) {
            var t1 = parseNum(qtyEl(tr, 1));
            if (!isNaN(t1) && t1 > 0) presetQty = String(Math.round(t1));
        }
        qtyInput.value = presetQty;
        document.getElementById('sqtyResultWrap').style.display = 'none';
        document.getElementById('sqtyApplyButtons').innerHTML = '';
        document.getElementById('sqtyHint').textContent = '';
        document.getElementById('sqtyTierHint').textContent = '';
        document.getElementById('sqtyQtyCard').classList.remove('sqty-bad');

        showModalEl(modal);
        setTimeout(function () {
            if (qtyInput) qtyInput.focus();
        }, 200);
    }

    /** Called directly from Suggest Qty button onclick — most reliable open path */
    window.openSuggestQtyModal = function (btn) {
        try {
            if (!btn) return false;
            var detailId = btn.getAttribute('data-detail-id');
            if (!detailId) {
                if (window.toastr) toastr.error('Missing project detail id');
                return false;
            }
            var tr = btn.closest ? btn.closest('tr.count') : null;
            openModal(detailId, tr);
            return false;
        } catch (err) {
            console.error('openSuggestQtyModal failed', err);
            if (window.toastr) toastr.error('Failed to open Suggest Qty modal');
            return false;
        }
    };

    function renderApplyButtons(tiers) {
        var wrap = document.getElementById('sqtyApplyButtons');
        wrap.innerHTML = '';
        tiers.forEach(function (tier) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn btn-success sqty-apply-btn';
            btn.setAttribute('data-tier', String(tier));
            btn.textContent = 'Apply on Tier ' + tier;
            wrap.appendChild(btn);
        });
    }

    function runCalculate() {
        var requestedQty = parseFloat(document.getElementById('sqtyQuantity').value);
        if (!requestedQty || requestedQty <= 0 || isNaN(requestedQty)) {
            if (window.toastr) toastr.error('Enter a valid quantity');
            return;
        }
        if (!state.detailId) {
            if (window.toastr) toastr.error('Project detail not found');
            return;
        }
        if (!window.jQuery) {
            if (window.toastr) toastr.error('jQuery required');
            return;
        }

        var orderId = detectOrderId();
        if (!orderId) {
            if (window.toastr) toastr.error('Could not detect query id from URL');
            return;
        }

        var $btn = jQuery('#sqtyCalculateBtn');
        $btn.prop('disabled', true).text('Calculating…');

        jQuery.ajax({
            url: "{{ url('admin/us-customer-order-latests') }}/" + orderId + "/suggest-qty/calculate",
            type: 'POST',
            dataType: 'json',
            data: {
                _token: csrfTokenValue(),
                detail_id: state.detailId,
                quantity: requestedQty,
                tier: 1
            },
            success: function (res) {
                $btn.prop('disabled', false).text('Calculate Unit Cost');

                document.getElementById('sqtyResultWrap').style.display = 'block';

                var qtys = (res && res.current_tiers) ? res.current_tiers : readCurrentTierQtys(state.tr);
                var qtyOut = (res && res.quantity) ? parseInt(res.quantity, 10) : Math.round(requestedQty);

                if (!res || res.status !== 'success' || !res.feasible || !res.unit_price) {
                    state.feasible = false;
                    state.suggestedQty = null;
                    state.targetPrice = null;
                    state.applyTiers = [];
                    document.getElementById('sqtyOutQty').textContent = qtyOut.toLocaleString();
                    document.getElementById('sqtyOutPrice').textContent = '—';
                    document.getElementById('sqtyQtyCard').classList.add('sqty-bad');
                    document.getElementById('sqtyHint').textContent =
                        (res && res.message) || 'Could not calculate unit cost for this qty.';
                    document.getElementById('sqtyTierHint').textContent = '';
                    document.getElementById('sqtyApplyButtons').innerHTML = '';
                    if (window.toastr) toastr.warning((res && res.message) || 'Calculation failed');
                    return;
                }

                state.feasible = true;
                state.suggestedQty = qtyOut;
                state.targetPrice = parseFloat(res.unit_price);

                document.getElementById('sqtyQtyCard').classList.remove('sqty-bad');
                document.getElementById('sqtyOutQty').textContent = state.suggestedQty.toLocaleString();
                document.getElementById('sqtyOutPrice').textContent = money(state.targetPrice);

                var sourceHint = '';
                if (res.source === 'china_ai') sourceHint = 'China AI final unit cost';
                else if (res.source === 'folding_live') sourceHint = 'Folding layout calc';
                else sourceHint = 'Weight/shipment slab calc';

                var bd = res.breakdown || {};
                var extra = '';
                if (bd.premium_percent != null) {
                    extra = ' AI unit ' + money(bd.ai_unit_cost || 0) +
                        ' + ship ' + money(bd.shipment_cost || 0) +
                        ' → +' + bd.premium_percent + '% premium.';
                }

                document.getElementById('sqtyHint').textContent =
                    sourceHint + ' for these specs at qty ' + state.suggestedQty.toLocaleString() +
                    ' (rounded to 100s).' + extra +
                    ' Current tiers: T1=' + (qtys[1] || 0).toLocaleString() +
                    ', T2=' + (qtys[2] || 0).toLocaleString() +
                    ', T3=' + (qtys[3] || 0).toLocaleString() + '.';

                var applyTiers = resolveApplyTiers(state.suggestedQty, qtys);
                state.applyTiers = applyTiers;
                document.getElementById('sqtyTierHint').textContent =
                    'Apply available on: Tier ' + applyTiers.join(' & Tier ');
                renderApplyButtons(applyTiers);
            },
            error: function (xhr) {
                $btn.prop('disabled', false).text('Calculate Unit Cost');
                var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Failed to calculate unit cost';
                if (window.toastr) toastr.error(msg);
            }
        });
    }

    function applyTier(tier) {
        if (!state.feasible || !state.suggestedQty || !state.targetPrice || !state.detailId) return;
        if (state.applyTiers.indexOf(tier) === -1) {
            if (window.toastr) toastr.error('This tier is not available for the calculated quantity');
            return;
        }

        var orderId = detectOrderId();
        if (!orderId) {
            if (window.toastr) toastr.error('Could not detect query id from URL');
            return;
        }

        var device = detectDevice();
        var $btns = window.jQuery ? jQuery('#sqtyApplyButtons .sqty-apply-btn') : null;
        if ($btns) $btns.prop('disabled', true);

        if (!window.jQuery) {
            if (window.toastr) toastr.error('jQuery required to apply');
            return;
        }

        jQuery.ajax({
            url: "{{ url('admin/us-customer-order-latests') }}/" + orderId + "/suggest-qty/apply",
            type: 'POST',
            dataType: 'json',
            data: {
                _token: csrfTokenValue(),
                detail_id: state.detailId,
                tier: tier,
                quantity: state.suggestedQty,
                unit_price: state.targetPrice,
                device: device
            },
            success: function (res) {
                if (res.status === 'success') {
                    if (window.toastr) toastr.success(res.message || 'Applied');
                    hideModalEl();
                    window.location.href = res.reload_url || window.location.href;
                    return;
                }
                if (window.toastr) toastr.error((res && res.message) || 'Failed to apply');
                if ($btns) $btns.prop('disabled', false);
            },
            error: function (xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Failed to apply suggested quantity';
                if (window.toastr) toastr.error(msg);
                if ($btns) $btns.prop('disabled', false);
            }
        });
    }

    // Delegated handlers (backup if onclick missing)
    document.addEventListener('click', function (e) {
        var t = e.target;
        if (!t) return;

        if (t.id === 'sqtyCloseX' || t.id === 'sqtyCloseBtn' || (t.closest && t.closest('#sqtyCloseX, #sqtyCloseBtn'))) {
            hideModalEl();
            return;
        }

        var openBtn = t.closest ? t.closest('.sqty-btn') : null;
        if (openBtn) {
            e.preventDefault();
            e.stopPropagation();
            window.openSuggestQtyModal(openBtn);
            return;
        }

        var applyBtn = t.closest ? t.closest('.sqty-apply-btn') : null;
        if (applyBtn) {
            e.preventDefault();
            applyTier(parseInt(applyBtn.getAttribute('data-tier'), 10));
            return;
        }

        if (t.id === 'sqtyCalculateBtn') {
            e.preventDefault();
            runCalculate();
        }
    }, true);

    // Keep Bootstrap data-dismiss working too
    if (window.jQuery) {
        jQuery(document).on('click', '#suggestQtyModal [data-dismiss="modal"]', function () {
            hideModalEl();
        });
    }
})();
</script>
