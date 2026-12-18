@if (checkUserRoles('developer'))
    @php
        $estimationAiIsReprint = isset($order_taking) && (int) ($order_taking->tags ?? 0) === 1 ? 1 : 0;
    @endphp
    <button type="button"
            class="btn btn-xs estimation-ai-recommend-btn"
            style="margin-left: 6px; vertical-align: middle;"
            data-detail-id="{{ $order_detail->id }}"
            data-is-reprint="{{ $estimationAiIsReprint }}"
            title="Estimation AI recommend (multi-qty)">
        <i class="voyager-params"></i> Estimation AI
    </button>
@endif

@once
    @if (checkUserRoles('developer'))
        <style>
            .estimation-ai-recommend-btn {
                background: linear-gradient(135deg, #e8f5e9 0%, #f8f1e3 55%, #dff3e6 100%) !important;
                border: 1px solid #9ccc9a !important;
                color: #1f5c45 !important;
                font-weight: 600;
                border-radius: 999px;
                padding: 3px 10px;
                box-shadow: 0 1px 0 rgba(255, 255, 255, 0.7) inset;
            }

            .estimation-ai-recommend-btn:hover,
            .estimation-ai-recommend-btn:focus {
                background: linear-gradient(135deg, #d9efdd 0%, #f3ebd8 55%, #cfead8 100%) !important;
                color: #154734 !important;
                border-color: #7db87a !important;
            }

            .estimation-ai-recommend-btn:disabled {
                opacity: 0.7;
                cursor: wait;
            }

            tr.estimation-ai-row td {
                background: linear-gradient(90deg, #f8f4ea 0%, #eef8f0 48%, #f7f1e4 100%) !important;
                border-top: 1px solid #c9dfc4 !important;
                border-bottom: 1px solid #e6dcc8 !important;
                padding-top: 10px !important;
                padding-bottom: 10px !important;
            }

            tr.estimation-ai-row .estimation-ai-shell {
                width: 100%;
                padding: 2px 4px;
            }

            tr.estimation-ai-row .estimation-ai-head {
                display: flex;
                align-items: baseline;
                justify-content: flex-end;
                gap: 10px;
                margin-bottom: 8px;
                padding-right: 4px;
            }

            tr.estimation-ai-row .estimation-ai-head h3 {
                margin: 0;
                font-size: 18px;
                font-weight: 700;
                color: #1f5c45;
            }

            tr.estimation-ai-row .estimation-ai-meta {
                font-size: 11px;
                color: #6b7c6f;
                font-weight: 500;
            }

            tr.estimation-ai-row .estimation-ai-tier-price {
                background: rgba(255, 255, 255, 0.72) !important;
                border: 1px solid #cfe0cb !important;
                border-radius: 8px;
                font-weight: 700;
                color: #184d39;
                text-align: center;
                box-shadow: 0 1px 2px rgba(31, 92, 69, 0.05);
            }

            tr.estimation-ai-row .estimation-ai-tier-price.estimation-ai-clickable {
                cursor: pointer;
                background: linear-gradient(160deg, #edf8ef 0%, #faf6eb 100%) !important;
            }

            tr.estimation-ai-row .estimation-ai-tier-price.estimation-ai-clickable:hover {
                border-color: #6faf78 !important;
                box-shadow: 0 0 0 2px rgba(111, 175, 120, 0.18);
            }

            tr.estimation-ai-row .estimation-ai-tier-sub {
                display: block;
                margin-top: 4px;
                font-size: 11px;
                color: #64748b;
                text-align: center;
                font-weight: 500;
            }

            tr.estimation-ai-row .estimation-ai-reasons {
                margin-top: 8px;
                font-size: 11px;
                color: #4f5f52;
                background: rgba(255, 252, 245, 0.8);
                border: 1px solid #e5dcc8;
                border-radius: 8px;
                padding: 6px 10px;
                line-height: 1.35;
            }
        </style>

        @push('javascript')
        <script>
            (function() {
                @php
                    $estimationAiClickEnabled = isset($order_taking) && in_array((int) $order_taking->status_order, [2, 3], true);
                @endphp
                const ESTIMATION_AI_CLICK_ENABLED = @json($estimationAiClickEnabled ?? false);
                const recommendState = {};

                function escapeHtml(value) {
                    return String(value ?? '')
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;');
                }

                function isClickEnabled() {
                    if (ESTIMATION_AI_CLICK_ENABLED) {
                        return true;
                    }
                    const statusEl = document.getElementById('queryStatus')
                        || document.getElementById('orderStatusForPricing');
                    if (!statusEl) {
                        return false;
                    }
                    const status = parseInt(statusEl.value, 10);
                    return status === 2 || status === 3;
                }

                function collectTierLiveValues(table) {
                    const quantities = [];
                    const unitCosts = [];

                    for (let tier = 1; tier <= 3; tier++) {
                        const qtyInput = table.querySelector('.qty' + tier + '_main')
                            || table.querySelector('.qty_main' + tier);
                        const costInput = table.querySelector('.calculated-unit-price[data-number="' + tier + '"]')
                            || table.querySelector('.total_sku' + tier);

                        const qtyRaw = qtyInput ? String(qtyInput.value).replace(/,/g, '').trim() : '';
                        const costRaw = costInput ? String(costInput.value).replace(/,/g, '').trim() : '';

                        const qty = qtyRaw === '' ? 0 : parseFloat(qtyRaw);
                        const cost = costRaw === '' ? null : parseFloat(costRaw);

                        quantities.push(Number.isFinite(qty) ? qty : 0);
                        unitCosts.push(Number.isFinite(cost) ? Number(cost.toFixed(4)) : null);
                    }

                    return {
                        quantities: quantities,
                        unit_costs: unitCosts,
                    };
                }

                function hasReadyCosts(live) {
                    for (let i = 0; i < 3; i++) {
                        if ((live.quantities[i] || 0) > 0 && live.unit_costs[i] != null && live.unit_costs[i] > 0) {
                            return true;
                        }
                    }
                    return false;
                }

                function removeRecommendRows(table) {
                    table.querySelectorAll('tr.estimation-ai-row').forEach(function(row) {
                        row.remove();
                    });
                }

                function insertAnchor(table) {
                    const candidates = [
                        'tr.estimation-ai-row',
                        'tr.ai-suggestion-row-v2',
                        'tr.ai-suggestion-row',
                        'tr.saved-ai-suggestion-row',
                        'tr.suggested',
                    ];
                    for (let i = 0; i < candidates.length; i++) {
                        const row = table.querySelector(candidates[i]);
                        if (row) {
                            return row;
                        }
                    }
                    return null;
                }

                /**
                 * API may return:
                 * - batch: { model, selected_model, count, results: [ {...}, ... ] }
                 * - single multi-qty: { tiers: [...] }
                 * - single qty: flat recommended_unit_price / customer_unit_price / suggestions
                 */
                function unwrapEstimationResult(payload, quoteRef) {
                    if (!payload || typeof payload !== 'object') {
                        return {};
                    }

                    let item = null;
                    if (Array.isArray(payload.results) && payload.results.length) {
                        if (quoteRef) {
                            for (let i = 0; i < payload.results.length; i++) {
                                const candidate = payload.results[i];
                                if (candidate && String(candidate.quote_ref || '') === String(quoteRef)) {
                                    item = candidate;
                                    break;
                                }
                            }
                        }
                        if (!item) {
                            item = payload.results[0] || {};
                        }
                    } else {
                        item = payload;
                    }

                    if (!item || typeof item !== 'object') {
                        return {};
                    }

                    // Preserve batch-level model labels on the chosen result.
                    if (!item.selected_model && payload.selected_model) {
                        item.selected_model = payload.selected_model;
                    }
                    if (!item.model && payload.model) {
                        item.model = payload.model;
                    }

                    return item;
                }

                function normalizeTiers(data) {
                    if (!data) {
                        return [];
                    }
                    // estimation_5: results[] items carry tiers[] with customer_unit_price / recommended_unit_price.
                    if (Array.isArray(data.tiers) && data.tiers.length) {
                        const rootReprint = data.is_reprint != null ? Number(data.is_reprint) : 0;
                        return data.tiers.map(function(tier) {
                            if (!tier || typeof tier !== 'object') {
                                return tier;
                            }
                            if (tier.is_reprint == null && rootReprint) {
                                tier.is_reprint = rootReprint;
                            }
                            if (tier.notes == null && data.notes) {
                                tier.notes = data.notes;
                            }
                            return tier;
                        });
                    }

                    // Flat single-qty response → one synthetic tier.
                    const hasFlat = data.recommended_unit_price != null
                        || data.customer_unit_price != null
                        || (Array.isArray(data.suggestions) && data.suggestions.length);
                    if (hasFlat) {
                        const first = (Array.isArray(data.suggestions) && data.suggestions[0]) ? data.suggestions[0] : {};
                        return [{
                            quantity: data.quantity != null ? data.quantity : null,
                            unit_cost: data.unit_cost != null ? data.unit_cost : null,
                            recommended_unit_price: data.recommended_unit_price != null
                                ? data.recommended_unit_price
                                : first.unit_price,
                            recommended_total_price: data.recommended_total_price != null
                                ? data.recommended_total_price
                                : null,
                            customer_unit_price: data.customer_unit_price != null
                                ? data.customer_unit_price
                                : null,
                            customer_total_price: data.customer_total_price != null
                                ? data.customer_total_price
                                : null,
                            is_reprint: data.is_reprint != null ? Number(data.is_reprint) : 0,
                            notes: data.notes || '',
                            suggestions: Array.isArray(data.suggestions) ? data.suggestions : [],
                            confidence: data.confidence || '',
                            reasons: Array.isArray(data.reasons) ? data.reasons : [],
                            customer_band: data.customer_band || null,
                            p_accept: first.p_accept != null ? first.p_accept : data.p_accept,
                            margin_pct: first.margin_pct != null ? first.margin_pct : data.margin_pct,
                            verdict: data.verdict || '',
                            proposed_unit_price: data.proposed_unit_price != null ? data.proposed_unit_price : null,
                            proposed_total_price: data.proposed_total_price != null ? data.proposed_total_price : null,
                        }];
                    }

                    return [];
                }

                function customerDisplayPrice(tierData) {
                    if (!tierData) {
                        return NaN;
                    }
                    if (tierData.customer_unit_price != null && tierData.customer_unit_price !== '') {
                        return Number(tierData.customer_unit_price);
                    }
                    if (tierData.recommended_unit_price != null) {
                        return Number(tierData.recommended_unit_price);
                    }
                    if (tierData.suggestions && tierData.suggestions[0]) {
                        return Number(tierData.suggestions[0].unit_price);
                    }
                    return NaN;
                }

                function formatMoney(value) {
                    return Number(value).toFixed(3);
                }

                function formatProb(value) {
                    if (value == null || value === '') {
                        return '';
                    }
                    const num = Number(value);
                    if (!Number.isFinite(num)) {
                        return '';
                    }
                    if (num <= 1) {
                        return (num * 100).toFixed(1) + '%';
                    }
                    return num.toFixed(1) + '%';
                }

                function collectReasons(tiers) {
                    const reasons = [];
                    tiers.forEach(function(tier, index) {
                        const list = Array.isArray(tier.reasons) ? tier.reasons : [];
                        list.forEach(function(reason) {
                            if (!reason) {
                                return;
                            }
                            reasons.push('T' + (index + 1) + ': ' + reason);
                        });
                    });
                    return reasons.slice(0, 6);
                }

                function buildRecommendRow(data) {
                    const tiers = normalizeTiers(data);
                    const model = data.selected_model || data.model || 'estimation_5';
                    const isReprint = Number(data.is_reprint) === 1
                        || tiers.some(function(tier) { return tier && Number(tier.is_reprint) === 1; });
                    const clickable = isClickEnabled();
                    const cells = [];

                    for (let t = 1; t <= 3; t++) {
                        const tierData = tiers[t - 1] || null;
                        const customerPrice = customerDisplayPrice(tierData);
                        const recommendedPrice = tierData && tierData.recommended_unit_price != null
                            ? Number(tierData.recommended_unit_price)
                            : (tierData && tierData.suggestions && tierData.suggestions[0]
                                ? Number(tierData.suggestions[0].unit_price)
                                : NaN);
                        const totalPrice = tierData && tierData.customer_total_price != null
                            ? Number(tierData.customer_total_price)
                            : (tierData && tierData.recommended_total_price != null
                                ? Number(tierData.recommended_total_price)
                                : NaN);
                        const confidence = tierData && tierData.confidence ? String(tierData.confidence) : '';
                        const pAccept = tierData
                            ? (tierData.p_accept != null
                                ? tierData.p_accept
                                : (tierData.suggestions && tierData.suggestions[0] ? tierData.suggestions[0].p_accept : null))
                            : null;
                        const qty = tierData && tierData.quantity != null ? tierData.quantity : '';
                        const tierReprint = tierData && Number(tierData.is_reprint) === 1;

                        const hasPrice = Number.isFinite(customerPrice);
                        // Reprints charge customer 0; still allow click-to-apply that zero.
                        const canApply = hasPrice && (customerPrice > 0 || (isReprint || tierReprint));
                        let subBits = [];
                        if (qty !== '') {
                            subBits.push('Qty ' + escapeHtml(qty));
                        } else {
                            subBits.push('Tier ' + t);
                        }
                        if (Number.isFinite(totalPrice)) {
                            subBits.push('$' + escapeHtml(Number(totalPrice).toFixed(2)));
                        }
                        if (pAccept != null) {
                            subBits.push('P ' + escapeHtml(formatProb(pAccept)));
                        }
                        if (confidence) {
                            subBits.push(escapeHtml(confidence));
                        }
                        if ((isReprint || tierReprint)
                            && Number.isFinite(recommendedPrice)
                            && (!Number.isFinite(customerPrice) || recommendedPrice !== customerPrice)) {
                            subBits.push('cost $' + escapeHtml(formatMoney(recommendedPrice)));
                        }

                        cells.push(
                            '<div class="col-md-2 col-xs-2 col-sm-2">' +
                                '<input type="text" class="form-control estimation-ai-tier-price' +
                                (clickable && canApply ? ' estimation-ai-clickable' : '') + '" readonly ' +
                                'data-tier="' + t + '" ' +
                                'data-is-reprint="' + ((isReprint || tierReprint) ? '1' : '0') + '" ' +
                                'value="' + (hasPrice ? escapeHtml(formatMoney(customerPrice)) : '') + '" ' +
                                'placeholder="Tier ' + t + '"' +
                                (clickable && canApply
                                    ? ' title="Click to apply customer_unit_price"'
                                    : '') + '>' +
                                '<span class="estimation-ai-tier-sub">' + subBits.join(' · ') + '</span>' +
                            '</div>'
                        );
                    }

                    const reasons = collectReasons(tiers);
                    const notes = [];
                    if (data.notes) {
                        notes.push(String(data.notes));
                    }
                    tiers.forEach(function(tier) {
                        if (tier && tier.notes) {
                            notes.push(String(tier.notes));
                        }
                    });
                    const footerBits = reasons.concat(notes.filter(Boolean));

                    return (
                        '<tr class="estimation-ai-row">' +
                            '<td>' +
                                '<div class="estimation-ai-shell">' +
                                    '<div class="row">' +
                                        '<div class="col-md-6 col-xs-6 col-sm-6">' +
                                            '<div class="estimation-ai-head">' +
                                                '<h3>Estimation AI</h3>' +
                                                '<span class="estimation-ai-meta">recommend · ' + escapeHtml(model) +
                                                    (isReprint ? ' · reprint' : '') +
                                                '</span>' +
                                            '</div>' +
                                        '</div>' +
                                        cells.join('') +
                                    '</div>' +
                                    (footerBits.length
                                        ? '<div class="estimation-ai-reasons">' + escapeHtml(footerBits.join(' · ')) + '</div>'
                                        : '') +
                                '</div>' +
                            '</td>' +
                        '</tr>'
                    );
                }

                function applyRecommendedPrice(input) {
                    if (!isClickEnabled()) {
                        return;
                    }
                    const tier = input.getAttribute('data-tier');
                    const isReprint = String(input.getAttribute('data-is-reprint') || '0') === '1';
                    const raw = String(input.value || '').replace(/,/g, '').trim();
                    const price = parseFloat(raw);
                    // Reprints may apply customer_unit_price = 0; normal quotes need > 0.
                    if (!tier || !Number.isFinite(price) || (price < 0) || (!isReprint && price <= 0)) {
                        return;
                    }

                    const table = input.closest('table.asad');
                    if (!table) {
                        return;
                    }

                    const suggestedInput = table.querySelector('input.sugested-main-price[data-number="' + tier + '"]')
                        || table.querySelector('.unit_cost' + tier);
                    if (!suggestedInput || suggestedInput.disabled || suggestedInput.readOnly) {
                        return;
                    }

                    suggestedInput.value = price.toFixed(3);
                    if (typeof jQuery !== 'undefined') {
                        jQuery(suggestedInput).trigger('keyup').trigger('input').trigger('change');
                    } else {
                        suggestedInput.dispatchEvent(new Event('input', { bubbles: true }));
                        suggestedInput.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                    if (typeof window.updateReferralPrices === 'function') {
                        window.updateReferralPrices();
                    }
                    if (typeof toastr !== 'undefined') {
                        toastr.success(
                            isReprint
                                ? 'Reprint customer price ($0) applied to Tier ' + tier
                                : 'Estimation AI recommended price applied to Tier ' + tier
                        );
                    }
                }

                function postEstimation(url, body) {
                    return $.ajax({
                        url: url,
                        method: 'POST',
                        contentType: 'application/json',
                        data: JSON.stringify(body),
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                            'Accept': 'application/json',
                        },
                    });
                }

                function fetchRecommend(btn) {
                    const detailId = btn.getAttribute('data-detail-id');
                    const table = btn.closest('table.asad');
                    if (!detailId || !table) {
                        return;
                    }
                    if (recommendState[detailId] && recommendState[detailId].inFlight) {
                        return;
                    }

                    const live = collectTierLiveValues(table);
                    if (!hasReadyCosts(live)) {
                        toastr.error('Calculate unit costs first, then run Estimation AI.');
                        return;
                    }

                    recommendState[detailId] = { inFlight: true };
                    const originalHtml = btn.innerHTML;
                    btn.disabled = true;
                    btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i>';
                    removeRecommendRows(table);

                    const quoteRef = 'detail-' + detailId;
                    const isReprint = String(btn.getAttribute('data-is-reprint') || '0') === '1' ? 1 : 0;
                    postEstimation(
                        '/admin/us-customer-order-latests/details/' + detailId + '/estimation-ai-recommend',
                        {
                            quote_ref: quoteRef,
                            is_reprint: isReprint,
                            quantities: live.quantities,
                            unit_costs: live.unit_costs,
                        }
                    )
                        .done(function(response) {
                            if (!response || !response.success) {
                                toastr.error((response && response.message) ? response.message : 'Estimation AI recommend failed.');
                                return;
                            }
                            const anchor = insertAnchor(table);
                            if (!anchor) {
                                toastr.error('Could not find pricing row for Estimation AI.');
                                return;
                            }
                            const result = unwrapEstimationResult(response.data || {}, quoteRef);
                            anchor.insertAdjacentHTML('afterend', buildRecommendRow(result));
                        })
                        .fail(function(xhr) {
                            let message = 'Estimation AI recommend failed.';
                            if (xhr.responseJSON && xhr.responseJSON.message) {
                                message = xhr.responseJSON.message;
                            }
                            toastr.error(message);
                        })
                        .always(function() {
                            recommendState[detailId] = { inFlight: false };
                            btn.disabled = false;
                            btn.innerHTML = originalHtml;
                        });
                }

                document.addEventListener('click', function(e) {
                    const priceInput = e.target.closest('.estimation-ai-tier-price.estimation-ai-clickable');
                    if (priceInput) {
                        e.preventDefault();
                        e.stopPropagation();
                        applyRecommendedPrice(priceInput);
                        return;
                    }

                    const recommendBtn = e.target.closest('.estimation-ai-recommend-btn');
                    if (recommendBtn && !recommendBtn.disabled) {
                        e.preventDefault();
                        e.stopPropagation();
                        fetchRecommend(recommendBtn);
                    }
                }, true);

                window.EstimationAiSuggestion = {
                    fetch: fetchRecommend,
                };
            })();
        </script>
        @endpush
    @endif
@endonce
