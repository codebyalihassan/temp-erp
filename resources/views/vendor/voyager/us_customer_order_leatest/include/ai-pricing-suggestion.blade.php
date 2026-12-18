<input type="hidden"
       class="ai-price-suggestions-input"
       name="ai_price_suggestions[{{ $order_detail->id }}]"
       value="{{ $order_detail->ai_price_suggestions ?? '' }}">

@if (checkUserRoles('admin') && $order_detail->type < 5)
    <button type="button"
            class="btn btn-xs btn-info ai-predict-tiers-btn"
            style="margin-left: 8px; vertical-align: middle;"
            data-detail-id="{{ $order_detail->id }}"
            title="Fetch AI suggested unit prices">
        <i class="fa fa-magic"></i> AI Suggest
    </button>
@endif
@if (checkUserRoles('developer') && $order_detail->type < 5)
    <button type="button"
            class="btn btn-xs btn-primary ai-predict-tiers-v2-btn"
            style="margin-left: 6px; vertical-align: middle;"
            data-detail-id="{{ $order_detail->id }}"
            title="Fetch AI suggested unit prices (updated model v2)">
        <i class="fa fa-magic"></i> AI Suggest v2
    </button>
@endif

@once
    <style>
        tr.pricing-ai-row td {
            background: #f0f9ff !important;
            border-top: 1px dashed #38bdf8 !important;
        }

        tr.pricing-ai-row h3 {
            color: #0369a1;
            font-size: 18px;
        }

        tr.pricing-ai-row .ai-tier-price {
            background: #e0f2fe !important;
            font-weight: 700;
            color: #0c4a6e;
            text-align: center;
        }

        tr.pricing-ai-row .ai-tier-price.ai-tier-clickable {
            cursor: pointer;
        }

        tr.pricing-ai-row .ai-tier-price.ai-tier-clickable:hover {
            background: #bae6fd !important;
            border-color: #0284c7;
        }

        tr.pricing-ai-row .ai-tier-total {
            display: block;
            margin-top: 4px;
            font-size: 11px;
            color: #64748b;
            text-align: center;
        }

        tr.pricing-ai-row .ai-meta {
            font-size: 11px;
            font-weight: 500;
            color: #64748b;
            margin-left: 6px;
        }

        tr.pricing-ai-row-v2 td {
            background: #f5f3ff !important;
            border-top: 1px dashed #a78bfa !important;
        }

        tr.pricing-ai-row-v2 h3 {
            color: #5b21b6;
        }

        tr.pricing-ai-row-v2 .ai-tier-price {
            background: #ede9fe !important;
            color: #4c1d95;
        }

        tr.pricing-ai-row-v2 .ai-tier-price.ai-tier-clickable:hover {
            background: #ddd6fe !important;
            border-color: #7c3aed;
        }
    </style>
    @push('javascript')
    <script>
        (function() {
            @php
                $aiTierClickEnabled = isset($order_taking) && in_array((int) $order_taking->status_order, [2, 3], true);
            @endphp
            const AI_TIER_CLICK_ENABLED = @json($aiTierClickEnabled ?? false);
            const stateByDetailId = {};
            const stateByDetailIdV2 = {};
            const ALL_TIERS = [1, 2, 3];

            function escapeHtml(value) {
                return String(value ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
            }

            function collectTierValuesFromTable(table) {
                const quantities = [];
                const calculatedUnitCosts = [];
                const runningMeters = [];
                let hasRunningMeterInputs = false;

                ALL_TIERS.forEach(function(tier) {
                    const qtyInput = table.querySelector('.qty' + tier + '_main')
                        || table.querySelector('.qty_main' + tier);
                    const costInput = table.querySelector('.calculated-unit-price[data-number="' + tier + '"]')
                        || table.querySelector('.total_sku' + tier);
                    const runningMeterInput = table.querySelector('.china-running-meter' + tier);

                    const qtyRaw = qtyInput ? String(qtyInput.value).replace(/,/g, '').trim() : '';
                    const costRaw = costInput ? String(costInput.value).replace(/,/g, '').trim() : '';
                    const runningMeterRaw = runningMeterInput
                        ? String(runningMeterInput.value).replace(/,/g, '').trim()
                        : '';

                    const qty = qtyRaw === '' ? 0 : parseInt(qtyRaw, 10);
                    const cost = costRaw === '' ? null : parseFloat(costRaw);
                    const runningMeter = runningMeterRaw === '' ? null : parseFloat(runningMeterRaw);

                    quantities.push(Number.isFinite(qty) ? qty : 0);
                    calculatedUnitCosts.push(Number.isFinite(cost) ? Number(cost.toFixed(3)) : null);
                    runningMeters.push(
                        Number.isFinite(runningMeter) ? Number(runningMeter.toFixed(3)) : null
                    );
                    hasRunningMeterInputs = hasRunningMeterInputs || !!runningMeterInput;
                });

                const values = {
                    quantities: quantities,
                    calculated_unit_costs: calculatedUnitCosts,
                };
                if (hasRunningMeterInputs) {
                    values.running_meter = runningMeters;
                }

                return values;
            }

            function getPayloadHash(tierValues) {
                return JSON.stringify({
                    quantities: tierValues.quantities || [],
                    calculated_unit_costs: tierValues.calculated_unit_costs || [],
                    running_meter: tierValues.running_meter || [],
                });
            }

            function hasReadyCalculatedPrices(tierValues) {
                const quantities = tierValues.quantities || [];
                const calculatedUnitCosts = tierValues.calculated_unit_costs || [];

                for (let i = 0; i < quantities.length; i++) {
                    const qty = quantities[i];
                    const cost = calculatedUnitCosts[i];
                    if (qty > 0 && cost != null && cost > 0) {
                        return true;
                    }
                }

                return false;
            }

            function removeAiRows(table) {
                table.querySelectorAll('tr.ai-suggestion-row').forEach(function(row) {
                    row.remove();
                });
            }

            function removeAiRowsV2(table) {
                table.querySelectorAll('tr.ai-suggestion-row-v2').forEach(function(row) {
                    row.remove();
                });
            }

            function isAiTierClickEnabled() {
                if (AI_TIER_CLICK_ENABLED) {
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

            function buildAiSuggestionRow(tiers, meta, options) {
                options = options || {};
                const rowClass = options.rowClass || 'ai-suggestion-row pricing-ai-row';
                const rowTitle = options.title || 'AI Suggestion';
                const tierClickEnabled = isAiTierClickEnabled();
                const tierCells = [];
                for (let t = 1; t <= 3; t++) {
                    const tierData = tiers[t - 1] || null;
                    const unitPrice = tierData && tierData.predicted_unit_price != null
                        ? Number(tierData.predicted_unit_price).toFixed(3)
                        : '';
                    const totalPrice = tierData && tierData.predicted_total_price != null
                        ? Number(tierData.predicted_total_price).toFixed(2)
                        : '';

                    tierCells.push(
                        '<div class="col-md-2 col-xs-2 col-sm-2">' +
                            '<input type="text" class="form-control ai-tier-price' +
                            (tierClickEnabled ? ' ai-tier-clickable' : '') + '" readonly ' +
                            'data-tier="' + t + '" ' +
                            'value="' + escapeHtml(unitPrice) + '" placeholder="Tier ' + t + '"' +
                            (tierClickEnabled ? ' title="Click to apply to suggested unit price"' : '') + '>' +
                            (totalPrice !== ''
                                ? '<span class="ai-tier-total">Total: $' + escapeHtml(totalPrice) + '</span>'
                                : '') +
                        '</div>'
                    );
                }

                const metaParts = [];
                if (meta.confidence) {
                    metaParts.push('confidence: ' + meta.confidence);
                }
                if (meta.model) {
                    metaParts.push('model: ' + meta.model);
                }
                if (meta.model_version) {
                    metaParts.push('model v' + meta.model_version);
                }
                if (meta.selected_model) {
                    metaParts.push(meta.selected_model);
                }
                if (meta.currency) {
                    metaParts.push(meta.currency);
                }

                return (
                    '<tr class="' + escapeHtml(rowClass) + '">' +
                        '<td>' +
                            '<div class="col-md-12">' +
                                '<div class="row">' +
                                    '<div class="col-md-6 col-xs-6 col-sm-6">' +
                                        '<h3 style="display:flex;justify-content:end;align-items:center;font-size:20px;margin:0;">' +
                                            escapeHtml(rowTitle) +
                                            (metaParts.length
                                                ? '<span class="ai-meta">(' + escapeHtml(metaParts.join(' • ')) + ')</span>'
                                                : '') +
                                        '</h3>' +
                                    '</div>' +
                                    tierCells.join('') +
                                '</div>' +
                            '</div>' +
                        '</td>' +
                    '</tr>'
                );
            }

            function updateAiSuggestionInput(table, tiers) {
                const input = table.querySelector('.ai-price-suggestions-input');
                if (!input) {
                    return;
                }

                const suggestions = ALL_TIERS.map(function(tier) {
                    const tierData = tiers[tier - 1] || null;
                    const value = tierData ? Number(tierData.predicted_unit_price) : NaN;
                    return Number.isFinite(value) ? value : null;
                });

                if (suggestions.some(function(value) { return value === null; })) {
                    return;
                }

                input.value = JSON.stringify(suggestions);
            }

            function renderSavedAiSuggestions() {
                document.querySelectorAll('.ai-predict-tiers-btn').forEach(function(btn) {
                    const detailId = btn.getAttribute('data-detail-id');
                    const table = btn.closest('table.asad');
                    const input = table ? table.querySelector('.ai-price-suggestions-input') : null;
                    const suggestedRow = table ? table.querySelector('tr.suggested') : null;

                    if (!detailId || !table || !input || !suggestedRow || table.querySelector('tr.saved-ai-suggestion-row')) {
                        return;
                    }

                    let savedSuggestions;
                    try {
                        savedSuggestions = JSON.parse(input.value || '');
                    } catch (error) {
                        return;
                    }

                    if (
                        !Array.isArray(savedSuggestions)
                        || savedSuggestions.length !== 3
                        || savedSuggestions.some(function(value) {
                            return !Number.isFinite(Number(value));
                        })
                    ) {
                        return;
                    }

                    const tiers = savedSuggestions.map(function(value) {
                        return {
                            predicted_unit_price: Number(value),
                            predicted_total_price: null,
                        };
                    });

                    suggestedRow.insertAdjacentHTML('afterend', buildAiSuggestionRow(tiers, {}, {
                        rowClass: 'saved-ai-suggestion-row pricing-ai-row',
                        title: 'Saved AI Suggestion',
                    }));
                });
            }

            function fetchAiSuggestion(btn, options) {
                options = options || {};
                const silent = options.silent === true;
                const force = options.force === true;

                const detailId = btn.getAttribute('data-detail-id');
                const table = btn.closest('table.asad');

                if (!detailId || !table) {
                    return;
                }

                const tierValues = collectTierValuesFromTable(table);
                const payloadHash = getPayloadHash(tierValues);
                const currentState = stateByDetailId[detailId] || {};

                if (!force) {
                    if (!hasReadyCalculatedPrices(tierValues)) {
                        return;
                    }

                    if (currentState.inFlight) {
                        return;
                    }

                    if (
                        currentState.hash === payloadHash &&
                        table.querySelector('tr.ai-suggestion-row')
                    ) {
                        return;
                    }
                }

                if (force || table.querySelector('tr.ai-suggestion-row')) {
                    removeAiRows(table);
                }

                stateByDetailId[detailId] = {
                    inFlight: true,
                    hash: payloadHash,
                    hasRow: false,
                };

                const originalHtml = btn.innerHTML;
                if (!silent) {
                    btn.disabled = true;
                    btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i>';
                }

                $.ajax({
                    url: '/admin/us-customer-order-latests/details/' + detailId + '/predict-tiers',
                    method: 'POST',
                    contentType: 'application/json',
                    data: JSON.stringify({
                        quantities: tierValues.quantities,
                        calculated_unit_costs: tierValues.calculated_unit_costs,
                        running_meter: tierValues.running_meter,
                    }),
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                        'Accept': 'application/json',
                    },
                })
                    .done(function(response) {
                        if (!response || !response.success) {
                            if (!silent) {
                                toastr.error((response && response.message) ? response.message : 'AI prediction failed.');
                            }
                            return;
                        }

                        const data = response.data || {};
                        const tiers = data.tiers || [];
                        updateAiSuggestionInput(table, tiers);
                        const suggestedRow = table.querySelector('tr.suggested');

                        if (!suggestedRow) {
                            if (!silent) {
                                toastr.error('Could not find pricing row to append AI suggestion.');
                            }
                            return;
                        }

                        suggestedRow.insertAdjacentHTML('afterend', buildAiSuggestionRow(tiers, data));
                        stateByDetailId[detailId].hasRow = true;
                    })
                    .fail(function(xhr) {
                        if (!silent) {
                            let message = 'AI prediction request failed.';
                            if (xhr.responseJSON && xhr.responseJSON.message) {
                                message = xhr.responseJSON.message;
                            }
                            toastr.error(message);
                        }
                    })
                    .always(function() {
                        if (stateByDetailId[detailId]) {
                            stateByDetailId[detailId].inFlight = false;
                            stateByDetailId[detailId].hasRow = !!table.querySelector('tr.ai-suggestion-row');
                        }

                        if (!silent) {
                            btn.disabled = false;
                            btn.innerHTML = originalHtml;
                        }
                    });
            }

            function insertAiSuggestionRowV2(table, tiers, meta) {
                const html = buildAiSuggestionRow(tiers, meta || {}, {
                    rowClass: 'ai-suggestion-row-v2 pricing-ai-row pricing-ai-row-v2',
                    title: 'AI Suggestion v2',
                });

                const existingV1 = table.querySelector('tr.ai-suggestion-row, tr.saved-ai-suggestion-row');
                if (existingV1) {
                    existingV1.insertAdjacentHTML('afterend', html);
                    return;
                }

                const suggestedRow = table.querySelector('tr.suggested');
                if (suggestedRow) {
                    suggestedRow.insertAdjacentHTML('afterend', html);
                }
            }

            function fetchAiSuggestionV2(btn, options) {
                options = options || {};
                const silent = options.silent === true;
                const force = options.force === true;

                const detailId = btn.getAttribute('data-detail-id');
                const table = btn.closest('table.asad');

                if (!detailId || !table) {
                    return;
                }

                const tierValues = collectTierValuesFromTable(table);
                const payloadHash = getPayloadHash(tierValues);
                const currentState = stateByDetailIdV2[detailId] || {};

                if (!force) {
                    if (!hasReadyCalculatedPrices(tierValues)) {
                        return;
                    }

                    if (currentState.inFlight) {
                        return;
                    }

                    if (
                        currentState.hash === payloadHash &&
                        table.querySelector('tr.ai-suggestion-row-v2')
                    ) {
                        return;
                    }
                }

                if (force || table.querySelector('tr.ai-suggestion-row-v2')) {
                    removeAiRowsV2(table);
                }

                stateByDetailIdV2[detailId] = {
                    inFlight: true,
                    hash: payloadHash,
                    hasRow: false,
                };

                const originalHtml = btn.innerHTML;
                if (!silent) {
                    btn.disabled = true;
                    btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i>';
                }

                $.ajax({
                    url: '/admin/us-customer-order-latests/details/' + detailId + '/predict-tiers-v2',
                    method: 'POST',
                    contentType: 'application/json',
                    data: JSON.stringify({
                        quantities: tierValues.quantities,
                        calculated_unit_costs: tierValues.calculated_unit_costs,
                        running_meter: tierValues.running_meter,
                    }),
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                        'Accept': 'application/json',
                    },
                })
                    .done(function(response) {
                        if (!response || !response.success) {
                            if (!silent) {
                                toastr.error((response && response.message) ? response.message : 'AI v2 prediction failed.');
                            }
                            return;
                        }

                        const data = response.data || {};
                        const tiers = data.tiers || [];

                        if (!table.querySelector('tr.suggested')) {
                            if (!silent) {
                                toastr.error('Could not find pricing row to append AI v2 suggestion.');
                            }
                            return;
                        }

                        // Do NOT touch .ai-price-suggestions-input — that belongs to v1 only.
                        insertAiSuggestionRowV2(table, tiers, data);
                        stateByDetailIdV2[detailId].hasRow = true;
                    })
                    .fail(function(xhr) {
                        if (!silent) {
                            let message = 'AI v2 prediction request failed.';
                            if (xhr.responseJSON && xhr.responseJSON.message) {
                                message = xhr.responseJSON.message;
                            }
                            toastr.error(message);
                        }
                    })
                    .always(function() {
                        if (stateByDetailIdV2[detailId]) {
                            stateByDetailIdV2[detailId].inFlight = false;
                            stateByDetailIdV2[detailId].hasRow = !!table.querySelector('tr.ai-suggestion-row-v2');
                        }

                        if (!silent) {
                            btn.disabled = false;
                            btn.innerHTML = originalHtml;
                        }
                    });
            }

            function autoFetchAll() {
                document.querySelectorAll('.ai-predict-tiers-btn').forEach(function(btn) {
                    fetchAiSuggestion(btn, { silent: true });
                });
            }

            function autoFetchAllV2() {
                document.querySelectorAll('.ai-predict-tiers-v2-btn').forEach(function(btn) {
                    fetchAiSuggestionV2(btn, { silent: true });
                });
            }

            function handleCalculatedPricesUpdated(tr) {
                const tables = new Set();

                if (tr) {
                    tr.querySelectorAll('table.asad').forEach(function(table) {
                        tables.add(table);
                    });

                    const closestTable = tr.closest('table.asad');
                    if (closestTable) {
                        tables.add(closestTable);
                    }
                } else {
                    document.querySelectorAll('table.asad .ai-predict-tiers-btn, table.asad .ai-predict-tiers-v2-btn').forEach(function(btn) {
                        const table = btn.closest('table.asad');
                        if (table) {
                            tables.add(table);
                        }
                    });
                }

                tables.forEach(function(table) {
                    const btn = table.querySelector('.ai-predict-tiers-btn');
                    if (btn) {
                        fetchAiSuggestion(btn, { silent: true });
                    }
                    const btnV2 = table.querySelector('.ai-predict-tiers-v2-btn');
                    if (btnV2) {
                        fetchAiSuggestionV2(btnV2, { silent: true });
                    }
                });
            }

            function applyAiTierPriceToSuggested(aiInput) {
                if (!isAiTierClickEnabled()) {
                    return;
                }

                const tier = aiInput.getAttribute('data-tier');
                const rawValue = String(aiInput.value || '').replace(/,/g, '').trim();
                if (!tier || rawValue === '') {
                    return;
                }

                const parsedValue = parseFloat(rawValue);
                if (!Number.isFinite(parsedValue) || parsedValue <= 0) {
                    return;
                }

                const table = aiInput.closest('table.asad');
                if (!table) {
                    return;
                }

                const suggestedInput = table.querySelector('input.sugested-main-price[data-number="' + tier + '"]')
                    || table.querySelector('.unit_cost' + tier);
                if (!suggestedInput || suggestedInput.disabled || suggestedInput.readOnly) {
                    return;
                }

                suggestedInput.value = parsedValue.toFixed(3);

                if (typeof jQuery !== 'undefined') {
                    jQuery(suggestedInput).trigger('keyup').trigger('input').trigger('change');
                } else {
                    suggestedInput.dispatchEvent(new Event('input', { bubbles: true }));
                    suggestedInput.dispatchEvent(new Event('change', { bubbles: true }));
                }

                if (typeof window.updateReferralPrices === 'function') {
                    window.updateReferralPrices();
                }
            }

            function hookCalculatedPriceUpdates() {
                if (typeof window.updateQueryPrices !== 'function' || window.updateQueryPrices.__aiPricingHooked) {
                    return;
                }

                const originalUpdateQueryPrices = window.updateQueryPrices;
                window.updateQueryPrices = function(QueryData, _TR) {
                    originalUpdateQueryPrices.apply(this, arguments);
                    setTimeout(function() {
                        handleCalculatedPricesUpdated(_TR || null);
                    }, 50);
                };
                window.updateQueryPrices.__aiPricingHooked = true;
            }

            window.AiPricingSuggestion = {
                autoFetchAll: autoFetchAll,
                autoFetchAllV2: autoFetchAllV2,
                handleCalculatedPricesUpdated: handleCalculatedPricesUpdated,
                fetch: fetchAiSuggestion,
                fetchV2: fetchAiSuggestionV2,
            };

            document.addEventListener('click', function(e) {
                const aiTierInput = e.target.closest('.ai-tier-price');
                if (aiTierInput) {
                    if (!isAiTierClickEnabled()) {
                        return;
                    }

                    e.preventDefault();
                    e.stopPropagation();
                    applyAiTierPriceToSuggested(aiTierInput);
                    return;
                }

                const btnV2 = e.target.closest('.ai-predict-tiers-v2-btn');
                if (btnV2) {
                    if (btnV2.disabled) {
                        return;
                    }
                    e.preventDefault();
                    e.stopPropagation();
                    fetchAiSuggestionV2(btnV2, { force: true });
                    return;
                }

                const btn = e.target.closest('.ai-predict-tiers-btn');
                if (!btn || btn.disabled) {
                    return;
                }

                e.preventDefault();
                e.stopPropagation();
                fetchAiSuggestion(btn, { force: true });
            }, true);

            function initAutoAiPricing() {
                hookCalculatedPriceUpdates();
                renderSavedAiSuggestions();
                autoFetchAll();
                autoFetchAllV2();
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initAutoAiPricing);
            } else {
                initAutoAiPricing();
            }

            setTimeout(initAutoAiPricing, 300);
            setTimeout(hookCalculatedPriceUpdates, 800);
        })();
    </script>
    @endpush
@endonce
