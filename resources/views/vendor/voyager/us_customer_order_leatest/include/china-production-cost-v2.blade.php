@if (checkUserRoles('admin', 'it_department') && $order_detail->type == 2 && !in_array($order_detail->image, rollProductIds()))
    <button type="button"
            class="btn btn-xs btn-primary china-predict-pouch-v2-btn"
            style="margin-left: 8px; vertical-align: middle;"
            data-detail-id="{{ $order_detail->id }}"
            title="Fetch China AI Pricing (V2)">
        <i class="fa fa-magic"></i> Get Price
    </button>
@endif

@once
    <style>
        tr.china-production-cost-row-v2 td {
            background: #f5e9ff !important;
            border-top: 1px dashed #a855f7 !important;
        }

        tr.china-production-cost-row-v2 h3 {
            color: #6b21a8;
            font-size: 18px;
        }

        tr.china-production-cost-row-v2 .china-tier-price-v2 {
            background: #f3e8ff !important;
            font-weight: 700;
            color: #581c87;
            text-align: center;
        }

        tr.china-production-cost-row-v2 .china-tier-percent-wrap-v2 {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 3px;
            margin-bottom: 4px;
            font-size: 10px;
            line-height: 1.2;
            color: #7c3aed;
            font-weight: 600;
        }

        tr.china-production-cost-row-v2 .china-ai-premium-percent-v2 {
            width: 52px;
            height: 22px;
            padding: 0 4px;
            border: 1px solid #d8b4fe;
            border-radius: 4px;
            background: #fff;
            color: #6b21a8;
            font-size: 10px;
            font-weight: 700;
            text-align: center;
        }

        tr.china-production-cost-row-v2 .china-ai-premium-percent-v2:focus {
            outline: none;
            border-color: #a855f7;
            box-shadow: 0 0 0 2px rgba(168, 85, 247, 0.2);
        }

        tr.china-production-cost-row-v2 .china-meta-v2 {
            font-size: 11px;
            font-weight: 500;
            color: #7e22ce;
            margin-left: 6px;
        }
    </style>
    @push('javascript')
    <script>
        (function() {
            const stateByDetailId = {};
            const ALL_TIERS = [1, 2, 3];
            const PREMIUM_PRICING_JS = @json(asset('assets/custom/js/premium-pricing.js'));

            function escapeHtml(value) {
                return String(value ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
            }

            // Load premium helpers only if the page did not already include premium-pricing.js
            function ensurePremiumPricingLoaded() {
                if (typeof window.getPercentageOfPrice === 'function' && typeof window.getPercentagePrice === 'function') {
                    return Promise.resolve(true);
                }

                if (window.__premiumPricingLoadPromise) {
                    return window.__premiumPricingLoadPromise;
                }

                window.__premiumPricingLoadPromise = new Promise(function(resolve) {
                    // Re-check in case another script finished while we were queuing
                    if (typeof window.getPercentageOfPrice === 'function' && typeof window.getPercentagePrice === 'function') {
                        resolve(true);
                        return;
                    }

                    const existing = document.querySelector('script[data-premium-pricing="1"]');
                    if (existing) {
                        existing.addEventListener('load', function() { resolve(true); });
                        existing.addEventListener('error', function() { resolve(false); });
                        // If already loaded somehow
                        if (typeof window.getPercentageOfPrice === 'function') {
                            resolve(true);
                        }
                        return;
                    }

                    const script = document.createElement('script');
                    script.src = PREMIUM_PRICING_JS;
                    script.async = false;
                    script.setAttribute('data-premium-pricing', '1');
                    script.onload = function() {
                        resolve(typeof window.getPercentageOfPrice === 'function');
                    };
                    script.onerror = function() {
                        console.warn('premium-pricing.js failed to load; using 50% floor only');
                        resolve(false);
                    };
                    document.head.appendChild(script);
                });

                return window.__premiumPricingLoadPromise;
            }

            function collectShipmentCostsFromTable(table) {
                const shipments = [];
                ALL_TIERS.forEach(function(tier) {
                    const shipInput = table.querySelector('.shipment-per-unit-' + tier)
                        || table.querySelector('.shipment-cost.shipment-per-unit-' + tier);
                    const raw = shipInput ? String(shipInput.value).replace(/,/g, '').trim() : '';
                    const ship = raw === '' ? 0 : parseFloat(raw);
                    shipments.push(Number.isFinite(ship) ? ship : 0);
                });
                return shipments;
            }

            function collectTierValuesFromTable(table) {
                const quantities = [];
                const calculatedUnitCosts = [];
                const printingMachines = [];
                const runningMeters = [];
                let hasRunningMeterInputs = false;

                ALL_TIERS.forEach(function(tier) {
                    const qtyInput = table.querySelector('.qty' + tier + '_main')
                        || table.querySelector('.qty_main' + tier);
                    const costInput = table.querySelector('.calculated-unit-price[data-number="' + tier + '"]')
                        || table.querySelector('.total_sku' + tier);
                    const printMachineInput = table.querySelector('.print-machine-' + tier);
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
                    printingMachines.push(printMachineInput ? printMachineInput.value : 'digital');
                    runningMeters.push(
                        Number.isFinite(runningMeter) ? Number(runningMeter.toFixed(3)) : null
                    );
                    hasRunningMeterInputs = hasRunningMeterInputs || !!runningMeterInput;
                });

                return {
                    quantities: quantities,
                    calculated_unit_costs: calculatedUnitCosts,
                    printing_machines: printingMachines,
                    shipment_costs: collectShipmentCostsFromTable(table),
                };
            }

            function getPayloadHash(tierValues) {
                return JSON.stringify({
                    quantities: tierValues.quantities || [],
                    calculated_unit_costs: tierValues.calculated_unit_costs || [],
                    printing_machines: tierValues.printing_machines || [],
                    shipment_costs: tierValues.shipment_costs || [],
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

            function removeChinaRowsV2(table) {
                table.querySelectorAll('tr.china-production-cost-row-v2').forEach(function(row) {
                    row.remove();
                });
            }

            function findChinaInsertRowV2(table, btn) {
                // Place v2 rows under existing China AI v1 result rows when present.
                const v1Rows = table.querySelectorAll('tr.china-production-cost-row');
                if (v1Rows.length) {
                    return v1Rows[v1Rows.length - 1];
                }

                if (btn) {
                    const btnRow = btn.closest('tr.china-ai-anchor-row') || btn.closest('tr');
                    if (btnRow) {
                        return btnRow;
                    }
                }

                const anchor = table.querySelector('tr.china-ai-anchor-row');
                if (anchor) {
                    return anchor;
                }

                const chinaRows = table.querySelectorAll('tr.china-pricing-row');
                for (let i = 0; i < chinaRows.length; i++) {
                    if ((chinaRows[i].textContent || '').indexOf('China Unit Cost') !== -1) {
                        return chinaRows[i];
                    }
                }

                return table.querySelector('tr.product-cost-row');
            }

            function resolveChinaAiPremiumPercentV2(baseTotal) {
                const MIN_PREMIUM = 50;
                let percentage = null;

                if (typeof window.getPercentageOfPrice === 'function' && baseTotal != null && Number.isFinite(baseTotal)) {
                    percentage = window.getPercentageOfPrice(baseTotal);
                }

                percentage = percentage != null && Number.isFinite(Number(percentage))
                    ? Number(percentage)
                    : MIN_PREMIUM;

                return Math.max(percentage, MIN_PREMIUM);
            }

            function applyChinaAiPremiumV2(amount, percent) {
                if (typeof window.getPercentagePrice === 'function') {
                    return window.getPercentagePrice(amount, percent);
                }
                return amount + (amount * (percent / 100));
            }

            function buildChinaProductionCostRowsV2(tiers, meta, table, premiumOverrides) {
                const shipmentCosts = collectShipmentCostsFromTable(table || document.createElement('table'));
                premiumOverrides = premiumOverrides || {};
                const metaParts = [];
                if (meta.confidence) {
                    //metaParts.push('confidence: ' + meta.confidence);
                }
                if (meta.model) {
                    //metaParts.push(meta.model);
                }
                if (meta.model_version) {
                    //metaParts.push('v' + meta.model_version);
                }
                if (meta.currency) {
                    //metaParts.push(meta.currency);
                }
                const metaHtml = metaParts.length
                    ? '<span class="china-meta-v2">(' + escapeHtml(metaParts.join(' � ')) + ')</span>'
                    : '';

                function tierCell(value, extras) {
                    extras = extras || {};
                    const percentEditor = extras.editablePercent
                        ? (
                            '<div class="china-tier-percent-wrap-v2">' +
                                '<input type="number" class="china-ai-premium-percent-v2" ' +
                                'data-tier="' + escapeHtml(extras.tier || '') + '" ' +
                                'min="0" step="any" ' +
                                'value="' + escapeHtml(extras.premiumPercent) + '" ' +
                                'title="Edit China AI premium %">' +
                                '<span>% applied</span>' +
                            '</div>'
                        )
                        : '';

                    return (
                        '<div class="col-md-2 col-xs-2 col-sm-2">' +
                            percentEditor +
                            '<input type="text" class="form-control china-tier-price-v2 ' + escapeHtml(extras.inputClass || '') + '" readonly ' +
                            'data-tier="' + escapeHtml(extras.tier || '') + '" ' +
                            'data-quantity="' + escapeHtml(extras.quantity != null ? extras.quantity : '') + '" ' +
                            'data-printing-machine="' + escapeHtml(extras.machine || '') + '" ' +
                            'data-weight-kg="' + escapeHtml(extras.weightKg || '') + '" ' +
                            'data-unit-price="' + escapeHtml(extras.unitPrice || '') + '" ' +
                            'data-shipment-cost="' + escapeHtml(extras.shipmentCost || '') + '" ' +
                            'data-unit-with-shipment="' + escapeHtml(extras.unitWithShipment || '') + '" ' +
                            'data-premium-percent="' + escapeHtml(extras.premiumPercent || '') + '" ' +
                            'data-unit-price-premium="' + escapeHtml(extras.unitPremium || '') + '" ' +
                            'data-total-price="' + escapeHtml(extras.totalPrice || '') + '" ' +
                            'value="' + escapeHtml(value) + '" placeholder="Tier ' + escapeHtml(extras.tier || '') + '" ' +
                            'title="' + escapeHtml(extras.title || '') + '">' +
                        '</div>'
                    );
                }

                const unitCells = [];
                const unitShipCells = [];
                const premiumCells = [];
                const totalCells = [];

                for (let t = 1; t <= 3; t++) {
                    const tierData = tiers[t - 1] || null;
                    const qty = tierData && tierData.quantity != null ? Number(tierData.quantity) : null;
                    const unitRaw = tierData && tierData.predicted_unit_price != null
                        ? Number(tierData.predicted_unit_price)
                        : null;
                    const shipRaw = shipmentCosts[t - 1] != null ? Number(shipmentCosts[t - 1]) : 0;
                    const shipCost = Number.isFinite(shipRaw) ? shipRaw : 0;
                    const machine = tierData && tierData.printing_machine
                        ? String(tierData.printing_machine)
                        : '';
                    const weightKg = tierData && tierData.weight_kg != null
                        ? Number(tierData.weight_kg).toFixed(1)
                        : '';

                    const unitPrice = unitRaw != null && Number.isFinite(unitRaw)
                        ? unitRaw.toFixed(4)
                        : '';

                    const unitWithShipRaw = unitRaw != null && Number.isFinite(unitRaw)
                        ? unitRaw + shipCost
                        : null;
                    const unitWithShip = unitWithShipRaw != null
                        ? unitWithShipRaw.toFixed(4)
                        : '';

                    let premiumPercent = 50;
                    let unitPremiumRaw = null;
                    let totalPremiumRaw = null;

                    if (unitWithShipRaw != null) {
                        const hasQty = qty != null && Number.isFinite(qty) && qty > 0;
                        const baseTotal = hasQty ? (unitWithShipRaw * qty) : unitWithShipRaw;

                        if (premiumOverrides[t] != null && Number.isFinite(Number(premiumOverrides[t]))) {
                            premiumPercent = Number(premiumOverrides[t]);
                        } else {
                            premiumPercent = resolveChinaAiPremiumPercentV2(baseTotal);
                        }

                        if (hasQty) {
                            totalPremiumRaw = applyChinaAiPremiumV2(baseTotal, premiumPercent);
                            unitPremiumRaw = totalPremiumRaw / qty;
                        } else {
                            unitPremiumRaw = applyChinaAiPremiumV2(unitWithShipRaw, premiumPercent);
                            totalPremiumRaw = null;
                        }
                    }

                    const unitPremium = unitPremiumRaw != null
                        ? unitPremiumRaw.toFixed(4)
                        : '';
                    const totalPremium = totalPremiumRaw != null
                        ? Math.round(totalPremiumRaw).toString()
                        : '';

                    const extrasBase = {
                        tier: t,
                        quantity: qty != null && Number.isFinite(qty) ? qty : '',
                        machine: machine,
                        weightKg: weightKg,
                        unitPrice: unitPrice,
                        shipmentCost: shipCost.toFixed(4),
                        unitWithShipment: unitWithShip,
                        premiumPercent: premiumPercent,
                        unitPremium: unitPremium,
                        totalPrice: totalPremium,
                    };

                    unitCells.push(tierCell(unitPrice, Object.assign({}, extrasBase, {
                        title: unitPrice !== '' ? ('AI Unit: $' + unitPrice) : '',
                    })));
                    unitShipCells.push(tierCell(unitWithShip, Object.assign({}, extrasBase, {
                        title: unitWithShip !== ''
                            ? ('AI Unit $' + unitPrice + ' + Ship $' + shipCost.toFixed(4) + ' = $' + unitWithShip)
                            : '',
                        inputClass: 'china-ai-unit-with-ship-v2',
                    })));
                    premiumCells.push(tierCell(unitPremium, Object.assign({}, extrasBase, {
                        title: unitPremium !== ''
                            ? ('(AI+Ship) + ' + premiumPercent + '%: $' + unitPremium)
                            : '',
                        editablePercent: unitWithShip !== '',
                        inputClass: 'china-ai-premium-unit-v2',
                    })));
                    totalCells.push(tierCell(totalPremium, Object.assign({}, extrasBase, {
                        title: totalPremium !== ''
                            ? ('AI Total + ' + premiumPercent + '%: $' + totalPremium)
                            : '',
                        inputClass: 'china-ai-total-price-v2',
                    })));
                }

                function rowHtml(label, cells, withMeta, rowClass) {
                    return (
                        '<tr class="china-production-cost-row-v2 ' + escapeHtml(rowClass || '') + '">' +
                            '<td>' +
                                '<div class="col-md-12">' +
                                    '<div class="row">' +
                                        '<div class="col-md-6 col-xs-6 col-sm-6">' +
                                            '<h3 style="display:flex;justify-content:end;align-items:center;font-size:20px;margin:0;">' +
                                                escapeHtml(label) +
                                                (withMeta ? metaHtml : '') +
                                            '</h3>' +
                                        '</div>' +
                                        cells.join('') +
                                    '</div>' +
                                '</div>' +
                            '</td>' +
                        '</tr>'
                    );
                }

                return (
                    rowHtml('China AI Unit Cost v2', unitCells, true, '') +
                    rowHtml('China AI Unit Cost with Shipment v2', unitShipCells, false, '') +
                    rowHtml('China AI Final Unit Cost v2', premiumCells, false, 'china-ai-premium-row-v2') +
                    rowHtml('China AI Total Price v2', totalCells, false, 'china-ai-total-row-v2')
                );
            }

            function recalculateChinaAiTierPremiumV2(table, tier, percent) {
                const premiumInput = table.querySelector(
                    'tr.china-ai-premium-row-v2 .china-ai-premium-unit-v2[data-tier="' + tier + '"]'
                );
                const totalInput = table.querySelector(
                    'tr.china-ai-total-row-v2 .china-ai-total-price-v2[data-tier="' + tier + '"]'
                );
                const percentInput = table.querySelector(
                    'tr.china-ai-premium-row-v2 .china-ai-premium-percent-v2[data-tier="' + tier + '"]'
                );

                if (!premiumInput) {
                    return;
                }

                const unitWithShip = parseFloat(premiumInput.getAttribute('data-unit-with-shipment'));
                const qty = parseFloat(premiumInput.getAttribute('data-quantity'));
                if (!Number.isFinite(unitWithShip)) {
                    return;
                }

                const hasQty = Number.isFinite(qty) && qty > 0;
                const baseTotal = hasQty ? (unitWithShip * qty) : unitWithShip;
                const totalPremiumRaw = applyChinaAiPremiumV2(baseTotal, percent);
                const unitPremiumRaw = hasQty ? (totalPremiumRaw / qty) : totalPremiumRaw;
                const unitPremium = unitPremiumRaw.toFixed(4);
                const totalPremium = hasQty ? Math.round(totalPremiumRaw).toString() : '';

                premiumInput.value = unitPremium;
                premiumInput.setAttribute('data-premium-percent', percent);
                premiumInput.setAttribute('data-unit-price-premium', unitPremium);
                premiumInput.setAttribute('data-total-price', totalPremium);
                premiumInput.title = '(AI+Ship) + ' + percent + '%: $' + unitPremium;

                if (totalInput) {
                    totalInput.value = totalPremium;
                    totalInput.setAttribute('data-premium-percent', percent);
                    totalInput.setAttribute('data-unit-price-premium', unitPremium);
                    totalInput.setAttribute('data-total-price', totalPremium);
                    totalInput.title = totalPremium !== ''
                        ? ('AI Total + ' + percent + '%: $' + totalPremium)
                        : '';
                }

                if (percentInput) {
                    percentInput.value = percent;
                }

                const btn = table.querySelector('.china-predict-pouch-v2-btn');
                const detailId = btn ? btn.getAttribute('data-detail-id') : null;
                if (detailId) {
                    stateByDetailId[detailId] = stateByDetailId[detailId] || {};
                    stateByDetailId[detailId].premiumOverrides = stateByDetailId[detailId].premiumOverrides || {};
                    stateByDetailId[detailId].premiumOverrides[tier] = percent;
                }
            }

            function fetchChinaPouchPriceV2(btn, options) {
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
                        table.querySelector('tr.china-production-cost-row-v2')
                    ) {
                        return;
                    }
                } else if (currentState.inFlight) {
                    return;
                }

                if (force || table.querySelector('tr.china-production-cost-row-v2')) {
                    removeChinaRowsV2(table);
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
                    url: '/admin/us-customer-order-latests/details/' + detailId + '/predict-pouch-price-v2',
                    method: 'POST',
                    contentType: 'application/json',
                    data: JSON.stringify({
                        quantities: tierValues.quantities,
                        calculated_unit_costs: tierValues.calculated_unit_costs,
                        printing_machines: tierValues.printing_machines,
                    }),
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                        'Accept': 'application/json',
                    },
                })
                    .done(function(response) {
                        if (!response || !response.success) {
                            if (!silent) {
                                toastr.error((response && response.message) ? response.message : 'China AI v2 prediction failed.');
                            }
                            return;
                        }

                        const data = response.data || {};
                        const tiers = data.tiers || [];
                        const insertAfter = findChinaInsertRowV2(table, btn);

                        if (!insertAfter) {
                            if (!silent) {
                                toastr.error('Could not find row to append China AI v2 Production Cost.');
                            }
                            return;
                        }

                        // Avoid duplicate rows if a previous request finished late
                        stateByDetailId[detailId].tiers = tiers;
                        stateByDetailId[detailId].meta = data;
                        ensurePremiumPricingLoaded().then(function() {
                            const insertRow = findChinaInsertRowV2(table, btn);
                            if (!insertRow) {
                                return;
                            }
                            removeChinaRowsV2(table);
                            insertRow.insertAdjacentHTML(
                                'afterend',
                                buildChinaProductionCostRowsV2(
                                    tiers,
                                    data,
                                    table,
                                    (stateByDetailId[detailId] && stateByDetailId[detailId].premiumOverrides) || {}
                                )
                            );
                            stateByDetailId[detailId].hasRow = true;
                        });
                    })
                    .fail(function(xhr) {
                        if (!silent) {
                            let message = 'China AI v2 prediction request failed.';
                            if (xhr.responseJSON && xhr.responseJSON.message) {
                                message = xhr.responseJSON.message;
                            }
                            toastr.error(message);
                        }
                    })
                    .always(function() {
                        if (stateByDetailId[detailId]) {
                            stateByDetailId[detailId].inFlight = false;
                            stateByDetailId[detailId].hasRow = !!table.querySelector('tr.china-production-cost-row-v2');
                        }

                        if (!silent) {
                            btn.disabled = false;
                            btn.innerHTML = originalHtml;
                        }
                    });
            }

            function autoFetchAllV2(options) {
                options = options || {};
                document.querySelectorAll('.china-predict-pouch-v2-btn').forEach(function(btn) {
                    fetchChinaPouchPriceV2(btn, {
                        silent: options.silent !== false,
                        force: options.force === true,
                    });
                });
            }

            function handleCalculatedPricesUpdatedV2(tr) {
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
                    document.querySelectorAll('table.asad .china-predict-pouch-v2-btn').forEach(function(btn) {
                        const table = btn.closest('table.asad');
                        if (table) {
                            tables.add(table);
                        }
                    });
                }

                tables.forEach(function(table) {
                    if (!isChinaAiVersionActiveV2(table, 'v2')) {
                        return;
                    }
                    const btn = table.querySelector('.china-predict-pouch-v2-btn');
                    if (btn) {
                        fetchChinaPouchPriceV2(btn, { silent: true });
                    }
                });
            }

            function isChinaAiVersionActiveV2(table, version) {
                const selectEl = table
                    ? table.querySelector('.china-ai-version-select')
                    : document.querySelector('.china-ai-version-select');
                if (!selectEl) {
                    return version === 'v2';
                }
                return (selectEl.value === 'v1' ? 'v1' : 'v2') === version;
            }

            function hookCalculatedPriceUpdatesV2() {
                if (typeof window.updateQueryPrices !== 'function' || window.updateQueryPrices.__chinaPricingV2Hooked) {
                    return;
                }

                const originalUpdateQueryPrices = window.updateQueryPrices;
                window.updateQueryPrices = function(QueryData, _TR) {
                    originalUpdateQueryPrices.apply(this, arguments);
                    setTimeout(function() {
                        handleCalculatedPricesUpdatedV2(_TR || null);
                    }, 80);
                };
                window.updateQueryPrices.__chinaPricingV2Hooked = true;
            }

            window.ChinaProductionCostSuggestionV2 = {
                autoFetchAll: autoFetchAllV2,
                handleCalculatedPricesUpdated: handleCalculatedPricesUpdatedV2,
                fetch: fetchChinaPouchPriceV2,
            };

            document.addEventListener('click', function(e) {
                const btn = e.target.closest('.china-predict-pouch-v2-btn');
                if (!btn || btn.disabled) {
                    return;
                }

                e.preventDefault();
                e.stopPropagation();
                // Always refetch latest prediction on click
                fetchChinaPouchPriceV2(btn, { force: true, silent: false });
            }, true);

            document.addEventListener('change', function(e) {
                const printSelect = e.target.closest('select[class*="print-machine-"], select[name^="print_machine"]');
                if (!printSelect) {
                    return;
                }

                const table = printSelect.closest('table.asad');
                if (!table) {
                    return;
                }

                if (!isChinaAiVersionActiveV2(table, 'v2')) {
                    return;
                }

                const btn = table.querySelector('.china-predict-pouch-v2-btn');
                if (!btn) {
                    return;
                }

                fetchChinaPouchPriceV2(btn, { force: true, silent: true });
            }, true);

            function rebuildChinaRowsFromCacheV2(table) {
                const btn = table.querySelector('.china-predict-pouch-v2-btn');
                if (!btn) {
                    return;
                }
                const detailId = btn.getAttribute('data-detail-id');
                const state = stateByDetailId[detailId];
                if (!state || !state.tiers) {
                    return;
                }
                ensurePremiumPricingLoaded().then(function() {
                    const insertAfter = findChinaInsertRowV2(table, btn);
                    if (!insertAfter) {
                        return;
                    }
                    removeChinaRowsV2(table);
                    insertAfter.insertAdjacentHTML(
                        'afterend',
                        buildChinaProductionCostRowsV2(
                            state.tiers,
                            state.meta || {},
                            table,
                            state.premiumOverrides || {}
                        )
                    );
                    state.hasRow = true;
                    state.hash = getPayloadHash(collectTierValuesFromTable(table));
                });
            }

            document.addEventListener('input', function(e) {
                const shipInput = e.target.closest('.shipment-per-unit-1, .shipment-per-unit-2, .shipment-per-unit-3, .shipment-cost');
                if (shipInput) {
                    const table = shipInput.closest('table.asad');
                    if (!table || !table.querySelector('tr.china-production-cost-row-v2')) {
                        return;
                    }
                    rebuildChinaRowsFromCacheV2(table);
                    return;
                }

                const percentInput = e.target.closest('.china-ai-premium-percent-v2');
                if (!percentInput) {
                    return;
                }

                const table = percentInput.closest('table.asad');
                if (!table) {
                    return;
                }

                const tier = percentInput.getAttribute('data-tier');
                let percent = parseFloat(String(percentInput.value).replace(/,/g, '').trim());
                if (!Number.isFinite(percent) || percent < 0) {
                    percent = 0;
                }

                recalculateChinaAiTierPremiumV2(table, tier, percent);
            }, true);

            // Prevent Enter from submitting parent forms while editing China AI %
            document.addEventListener('keydown', function(e) {
                if (e.key !== 'Enter') {
                    return;
                }
                if (!e.target.closest('.china-ai-premium-percent-v2')) {
                    return;
                }
                e.preventDefault();
                e.target.blur();
            }, true);

            function initAutoChinaPricingV2() {
                hookCalculatedPriceUpdatesV2();
                // Default: auto-load predicted China prices
                autoFetchAllV2({ silent: true, force: false });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initAutoChinaPricingV2);
            } else {
                initAutoChinaPricingV2();
            }

            // Retry after price fields settle
            setTimeout(function() {
                autoFetchAllV2({ silent: true, force: false });
            }, 350);
            setTimeout(function() {
                autoFetchAllV2({ silent: true, force: false });
            }, 1200);
            setTimeout(hookCalculatedPriceUpdatesV2, 850);
        })();
    </script>
    @endpush
@endonce
