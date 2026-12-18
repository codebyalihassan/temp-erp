@if (checkUserRoles('it_department') && $order_detail->type == 2)
    <button type="button"
            class="btn btn-xs btn-primary china-predict-pouch-btn"
            style="margin-left: 8px; vertical-align: middle;"
            data-detail-id="{{ $order_detail->id }}"
            title="Fetch AI China production cost">
        <i class="fa fa-magic"></i> China AI
    </button>
@endif

@once
    <style>
        tr.china-production-cost-row td {
            background: #f5e9ff !important;
            border-top: 1px dashed #a855f7 !important;
        }

        tr.china-production-cost-row h3 {
            color: #6b21a8;
            font-size: 18px;
        }

        tr.china-production-cost-row .china-tier-price {
            background: #f3e8ff !important;
            font-weight: 700;
            color: #581c87;
            text-align: center;
        }

        tr.china-production-cost-row .china-tier-total {
            display: block;
            margin-top: 4px;
            font-size: 11px;
            color: #7c3aed;
            text-align: center;
        }

        tr.china-production-cost-row .china-meta {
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
                const printingMachines = [];

                ALL_TIERS.forEach(function(tier) {
                    const qtyInput = table.querySelector('.qty' + tier + '_main')
                        || table.querySelector('.qty_main' + tier);
                    const costInput = table.querySelector('.calculated-unit-price[data-number="' + tier + '"]')
                        || table.querySelector('.total_sku' + tier);
                    const printMachineInput = table.querySelector('.print-machine-' + tier);

                    const qtyRaw = qtyInput ? String(qtyInput.value).replace(/,/g, '').trim() : '';
                    const costRaw = costInput ? String(costInput.value).replace(/,/g, '').trim() : '';

                    const qty = qtyRaw === '' ? 0 : parseInt(qtyRaw, 10);
                    const cost = costRaw === '' ? null : parseFloat(costRaw);

                    quantities.push(Number.isFinite(qty) ? qty : 0);
                    calculatedUnitCosts.push(Number.isFinite(cost) ? Number(cost.toFixed(3)) : null);
                    printingMachines.push(printMachineInput ? printMachineInput.value : 'digital');
                });

                return {
                    quantities: quantities,
                    calculated_unit_costs: calculatedUnitCosts,
                    printing_machines: printingMachines,
                };
            }

            function getPayloadHash(tierValues) {
                return JSON.stringify({
                    quantities: tierValues.quantities || [],
                    calculated_unit_costs: tierValues.calculated_unit_costs || [],
                    printing_machines: tierValues.printing_machines || [],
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

            function removeChinaRows(table) {
                table.querySelectorAll('tr.china-production-cost-row').forEach(function(row) {
                    row.remove();
                });
            }

            function findChinaInsertRow(table, btn) {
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

            function buildChinaProductionCostRow(tiers, meta) {
                const tierCells = [];
                for (let t = 1; t <= 3; t++) {
                    const tierData = tiers[t - 1] || null;
                    const unitPrice = tierData && tierData.predicted_unit_price != null
                        ? Number(tierData.predicted_unit_price).toFixed(4)
                        : '';
                    const totalPrice = tierData && tierData.predicted_total_price != null
                        ? Number(tierData.predicted_total_price).toFixed(2)
                        : '';
                    const machine = tierData && tierData.printing_machine
                        ? String(tierData.printing_machine)
                        : '';
                    const weightKg = tierData && tierData.weight_kg != null
                        ? Number(tierData.weight_kg).toFixed(1)
                        : '';

                    const subParts = [];
                    if (totalPrice !== '') {
                        subParts.push('Total: $' + totalPrice);
                    }

                    tierCells.push(
                        '<div class="col-md-2 col-xs-2 col-sm-2">' +
                            '<input type="text" class="form-control china-tier-price" readonly ' +
                            'data-tier="' + t + '" ' +
                            'data-quantity="' + escapeHtml(tierData && tierData.quantity != null ? tierData.quantity : '') + '" ' +
                            'data-printing-machine="' + escapeHtml(machine) + '" ' +
                            'data-weight-kg="' + escapeHtml(weightKg) + '" ' +
                            'data-total-price="' + escapeHtml(totalPrice) + '" ' +
                            'value="' + escapeHtml(unitPrice) + '" placeholder="Tier ' + t + '" ' +
                            'title="' + escapeHtml(subParts.join(' • ')) + '">' +
                            (subParts.length
                                ? '<span class="china-tier-total">' + escapeHtml(subParts.join(' • ')) + '</span>'
                                : '') +
                        '</div>'
                    );
                }

                const metaParts = [];
                if (meta.confidence) {
                    metaParts.push('confidence: ' + meta.confidence);
                }
                if (meta.model) {
                    metaParts.push(meta.model);
                }
                if (meta.model_version) {
                    metaParts.push('v' + meta.model_version);
                }
                if (meta.currency) {
                    metaParts.push(meta.currency);
                }

                return (
                    '<tr class="china-production-cost-row">' +
                        '<td>' +
                            '<div class="col-md-12">' +
                                '<div class="row">' +
                                    '<div class="col-md-6 col-xs-6 col-sm-6">' +
                                        '<h3 style="display:flex;justify-content:end;align-items:center;font-size:20px;margin:0;">' +
                                            'China AI Predicted Cost' +
                                            (metaParts.length
                                                ? '<span class="china-meta">(' + escapeHtml(metaParts.join(' • ')) + ')</span>'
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

            function fetchChinaPouchPrice(btn, options) {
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
                        table.querySelector('tr.china-production-cost-row')
                    ) {
                        return;
                    }
                } else if (currentState.inFlight) {
                    return;
                }

                if (force || table.querySelector('tr.china-production-cost-row')) {
                    removeChinaRows(table);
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
                    url: '/admin/us-customer-order-latests/details/' + detailId + '/predict-pouch-price',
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
                                toastr.error((response && response.message) ? response.message : 'China AI prediction failed.');
                            }
                            return;
                        }

                        const data = response.data || {};
                        const tiers = data.tiers || [];
                        const insertAfter = findChinaInsertRow(table, btn);

                        if (!insertAfter) {
                            if (!silent) {
                                toastr.error('Could not find row to append China Production Cost.');
                            }
                            return;
                        }

                        // Avoid duplicate rows if a previous request finished late
                        removeChinaRows(table);
                        insertAfter.insertAdjacentHTML('afterend', buildChinaProductionCostRow(tiers, data));
                        stateByDetailId[detailId].hasRow = true;
                    })
                    .fail(function(xhr) {
                        if (!silent) {
                            let message = 'China AI prediction request failed.';
                            if (xhr.responseJSON && xhr.responseJSON.message) {
                                message = xhr.responseJSON.message;
                            }
                            toastr.error(message);
                        }
                    })
                    .always(function() {
                        if (stateByDetailId[detailId]) {
                            stateByDetailId[detailId].inFlight = false;
                            stateByDetailId[detailId].hasRow = !!table.querySelector('tr.china-production-cost-row');
                        }

                        if (!silent) {
                            btn.disabled = false;
                            btn.innerHTML = originalHtml;
                        }
                    });
            }

            function autoFetchAll(options) {
                options = options || {};
                document.querySelectorAll('.china-predict-pouch-btn').forEach(function(btn) {
                    fetchChinaPouchPrice(btn, {
                        silent: options.silent !== false,
                        force: options.force === true,
                    });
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
                    document.querySelectorAll('table.asad .china-predict-pouch-btn').forEach(function(btn) {
                        const table = btn.closest('table.asad');
                        if (table) {
                            tables.add(table);
                        }
                    });
                }

                tables.forEach(function(table) {
                    const btn = table.querySelector('.china-predict-pouch-btn');
                    if (btn) {
                        fetchChinaPouchPrice(btn, { silent: true });
                    }
                });
            }

            function hookCalculatedPriceUpdates() {
                if (typeof window.updateQueryPrices !== 'function' || window.updateQueryPrices.__chinaPricingHooked) {
                    return;
                }

                const originalUpdateQueryPrices = window.updateQueryPrices;
                window.updateQueryPrices = function(QueryData, _TR) {
                    originalUpdateQueryPrices.apply(this, arguments);
                    setTimeout(function() {
                        handleCalculatedPricesUpdated(_TR || null);
                    }, 80);
                };
                window.updateQueryPrices.__chinaPricingHooked = true;
            }

            window.ChinaProductionCostSuggestion = {
                autoFetchAll: autoFetchAll,
                handleCalculatedPricesUpdated: handleCalculatedPricesUpdated,
                fetch: fetchChinaPouchPrice,
            };

            document.addEventListener('click', function(e) {
                const btn = e.target.closest('.china-predict-pouch-btn');
                if (!btn || btn.disabled) {
                    return;
                }

                e.preventDefault();
                e.stopPropagation();
                // Always refetch latest prediction on click
                fetchChinaPouchPrice(btn, { force: true, silent: false });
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

                const btn = table.querySelector('.china-predict-pouch-btn');
                if (!btn) {
                    return;
                }

                fetchChinaPouchPrice(btn, { force: true, silent: true });
            }, true);

            function initAutoChinaPricing() {
                hookCalculatedPriceUpdates();
                // Default: auto-load predicted China prices
                autoFetchAll({ silent: true, force: false });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initAutoChinaPricing);
            } else {
                initAutoChinaPricing();
            }

            // Retry after price fields settle
            setTimeout(function() {
                autoFetchAll({ silent: true, force: false });
            }, 350);
            setTimeout(function() {
                autoFetchAll({ silent: true, force: false });
            }, 1200);
            setTimeout(hookCalculatedPriceUpdates, 850);
        })();
    </script>
    @endpush
@endonce
