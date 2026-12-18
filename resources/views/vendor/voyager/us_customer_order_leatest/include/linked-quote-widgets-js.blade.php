{{-- Linked-quote Select2 widgets for price calculator (edit page uses customJs-query) --}}
<script>
(function ($) {
    if (typeof window.refreshLinkedQuoteWidgets === 'function') {
        $(function () { window.refreshLinkedQuoteWidgets(); });
        return;
    }

    function reindexLinkedQuoteFields() {
        $('#acc_table .count').each(function (index) {
            const $project = $(this);
            $project.find('.rfq-linked-quote').attr('data-project-index', index);
            $project.find('.linked-quote-count').each(function () {
                const childId = String($(this).data('child-id') || '');
                $(this).attr('name', childId ? 'linked_children[' + index + '][' + childId + ']' : '');
            });
        });
    }

    function destroyLinkedQuoteSelect2($select) {
        if ($select.hasClass('select2-hidden-accessible')) {
            $select.select2('destroy');
        }
    }

    function initLinkedQuoteSelect($select) {
        if (!$select.length || !$select.closest('#acc_table').length) {
            return;
        }
        if (!$.fn.select2) {
            $select.attr('size', Math.min(6, Math.max(3, $select.find('option').length)));
            return;
        }
        destroyLinkedQuoteSelect2($select);
        $select.select2({
            width: '100%',
            placeholder: $select.data('placeholder') || 'Type a quote reference or product name...',
            allowClear: true,
            closeOnSelect: false,
            matcher: function (params, item) {
                const term = $.trim(params.term || '').toLowerCase();
                if (!term || !item.id) {
                    return item;
                }
                const $option = $(item.element);
                const searchableText = [
                    $option.attr('data-quote-ref') || '',
                    $option.attr('data-label') || '',
                    item.text || ''
                ].join(' ').toLowerCase();
                return searchableText.indexOf(term) !== -1 ? item : null;
            },
            templateResult: function (item) {
                if (!item.id) {
                    return item.text;
                }
                const $option = $(item.element);
                const $result = $('<div class="linked-quote-option"></div>');
                $('<span class="linked-quote-option__ref"></span>')
                    .text($option.attr('data-quote-ref') || '')
                    .appendTo($result);
                $('<span class="linked-quote-option__label"></span>')
                    .text($option.attr('data-label') || item.text.replace(/\s+\(linked\)$/, ''))
                    .appendTo($result);
                if (item.disabled) {
                    $('<span class="linked-quote-option__locked">linked</span>').appendTo($result);
                }
                return $result;
            },
            templateSelection: function (item) {
                if (!item.id) {
                    return item.text;
                }
                const $option = $(item.element);
                const quoteRef = $option.attr('data-quote-ref') || '';
                const label = $option.attr('data-label') || item.text.replace(/\s+\(linked\)$/, '');
                return quoteRef ? (quoteRef + ' - ' + label) : label;
            }
        });
    }

    function updateLinkedQuoteStats($wrap) {
        const selectedCount = ($wrap.find('select.linked-quote-select').val() || []).length;
        $wrap.find('.rfq-linked-quote__stat--selected').text(selectedCount + ' selected');
    }

    function renderLinkedSelectedRows($wrap) {
        const $select = $wrap.find('select.linked-quote-select');
        const $list = $wrap.find('.rfq-linked-selected__list');
        const $panel = $wrap.find('.rfq-linked-selected');
        const previousCounts = {};
        $wrap.find('.rfq-linked-selected__row').each(function () {
            previousCounts[String($(this).data('id'))] = Math.max(1, parseInt($(this).find('.linked-quote-count').val(), 10) || 1);
        });
        const selectedIds = $select.val() || [];
        $list.empty();
        if (!selectedIds.length) {
            $panel.removeClass('is-visible');
            reindexLinkedQuoteFields();
            updateLinkedQuoteStats($wrap);
            return;
        }
        selectedIds.forEach(function (id) {
            const $option = $select.find('option[value="' + id + '"]');
            const label = $option.attr('data-label') || $option.text().replace(/\s+\(linked\)$/, '');
            const quoteRef = $option.attr('data-quote-ref') || '';
            const count = previousCounts[String(id)] || 1;
            const qty1 = $option.attr('data-qty1') || '0';
            const qty2 = $option.attr('data-qty2') || '0';
            const qty3 = $option.attr('data-qty3') || '0';
            $list.append(
                '<div class="rfq-linked-selected__row" data-id="' + id + '" data-qty1="' + qty1 + '" data-qty2="' + qty2 + '" data-qty3="' + qty3 + '">' +
                    '<div class="rfq-linked-selected__meta">' +
                        '<span class="rfq-linked-selected__name"></span>' +
                        '<span class="rfq-linked-selected__quote"></span>' +
                    '</div>' +
                    '<div class="rfq-linked-selected__count">' +
                        '<span>Qty</span>' +
                        '<input type="number" min="1" max="999999" step="1" class="linked-quote-count" data-child-id="' + id + '" value="' + count + '">' +
                    '</div>' +
                    '<button type="button" class="rfq-linked-selected__remove" title="Remove">&times;</button>' +
                '</div>'
            );
            const $row = $list.find('.rfq-linked-selected__row').last();
            $row.find('.rfq-linked-selected__name').text(label);
            $row.find('.rfq-linked-selected__quote').text(quoteRef);
        });
        $panel.addClass('is-visible');
        reindexLinkedQuoteFields();
        updateLinkedQuoteStats($wrap);
    }

    function syncLinkedQuoteOptions() {
        const selects = $('#acc_table select.linked-quote-select');
        const selectedIds = {};
        const parentIds = {};
        const selectedParentLabels = {};
        selects.each(function () {
            const $select = $(this);
            const values = $select.val() || [];
            const detailId = String($select.data('detail-id') || '0');
            const parentLabel = $select.closest('.rfq-linked-quote').attr('data-link-parent-label') || '';
            values.forEach(function (value) {
                if (value) {
                    selectedIds[String(value)] = true;
                    selectedParentLabels[String(value)] = parentLabel;
                }
            });
            if (detailId !== '0' && values.length) {
                parentIds[detailId] = true;
            }
        });
        selects.each(function () {
            const $select = $(this);
            const currentValues = ($select.val() || []).map(String);
            const currentDetailId = String($select.data('detail-id') || '0');
            const selectedAsChild = currentDetailId !== '0' && !!selectedIds[currentDetailId];
            $select.prop('disabled', selectedAsChild);
            $select.find('option').each(function () {
                if (!this.value) {
                    this.disabled = false;
                    return;
                }
                const ownerId = String(this.getAttribute('data-owner') || '0');
                const takenInDatabase = this.getAttribute('data-taken') === '1'
                    && ownerId !== '0'
                    && ownerId !== currentDetailId;
                const takenOnThisForm = !!selectedIds[this.value] && currentValues.indexOf(this.value) === -1;
                const parentOnThisForm = !!parentIds[this.value] && currentValues.indexOf(this.value) === -1;
                const blocked = takenInDatabase || takenOnThisForm || parentOnThisForm;
                this.disabled = blocked;
                const baseLabel = this.getAttribute('data-label') || this.textContent.replace(/\s+\(linked\)$/, '');
                this.setAttribute('data-label', baseLabel);
                this.textContent = blocked ? baseLabel + ' (linked)' : baseLabel;
            });
            if ($select.hasClass('select2-hidden-accessible')) {
                $select.trigger('change.select2');
            }
            const $wrap = $select.closest('.rfq-linked-quote');
            const $select2 = $wrap.find('.select2-container').first();
            const $dynamicNotice = $wrap.find('.rfq-linked-quote__dynamic-child-notice');
            const $projectRow = $wrap.closest('tr.count');
            if (selectedAsChild) {
                const parentLabel = selectedParentLabels[currentDetailId] || 'another project';
                $dynamicNotice.find('span').html(
                    'This project is linked to <strong>' + parentLabel + '</strong>. ' +
                    'Its suggested price is set to 0 — pricing applies on that parent project\'s Set Price.'
                );
                $dynamicNotice.show();
                $wrap.find('.rfq-linked-quote__title').text('Linked child');
                $wrap.find('.rfq-linked-quote__mode').text('read only');
                $wrap.find('.rfq-linked-quote__stat--selected').hide();
                $wrap.find('.rfq-linked-selected').removeClass('is-visible');
                $projectRow.attr('data-linked-child', '1');
                zeroLinkedChildSuggestedPrices($projectRow);
            } else {
                $dynamicNotice.hide();
                $wrap.find('.rfq-linked-quote__title').text('Linked quotes');
                $wrap.find('.rfq-linked-quote__mode').text('optional');
                $wrap.find('.rfq-linked-quote__stat--selected').show();
                if ($projectRow.attr('data-linked-child') !== '1') {
                    $projectRow.attr('data-linked-child', '0');
                }
            }
            if ($select2.length) {
                $select2.toggle(!selectedAsChild);
            } else {
                $select.toggle(!selectedAsChild);
            }
            updateLinkedQuoteStats($wrap);
        });
    }

    function zeroLinkedChildSuggestedPrices($row) {
        if (!$row || !$row.length) {
            return;
        }
        $row.find('input.sugested-main-price, input.suggested-unit-price, input.unit_cost1, input.unit_cost2, input.unit_cost3')
            .not('.calculated-unit-price, .total_sku1, .total_sku2, .total_sku3')
            .each(function () {
                $(this).val('0').prop('readonly', true).attr('title', 'Linked child — price applies on parent Set Price');
            });
        $row.find('input.price1_main, input.price2_main, input.price3_main, input.total-price').each(function () {
            $(this).val('0');
        });
    }

    function applyAllLinkedChildZeroPrices() {
        $('#acc_table tr.count[data-linked-child="1"]').each(function () {
            zeroLinkedChildSuggestedPrices($(this));
        });
    }

    window.refreshLinkedQuoteWidgets = function () {
        reindexLinkedQuoteFields();
        $('#acc_table select.linked-quote-select').each(function () {
            initLinkedQuoteSelect($(this));
            renderLinkedSelectedRows($(this).closest('.rfq-linked-quote'));
        });
        syncLinkedQuoteOptions();
    };

    $(document).on('change', 'select.linked-quote-select', function () {
        const $wrap = $(this).closest('.rfq-linked-quote');
        renderLinkedSelectedRows($wrap);
        syncLinkedQuoteOptions();
    });

    $(document).on('input change', '.linked-quote-count', function () {
        const $input = $(this);
        let value = parseInt($input.val(), 10);
        if (!value || value < 1) {
            $input.val(1);
        }
        reindexLinkedQuoteFields();
    });

    $(document).on('click', '.rfq-linked-selected__remove', function () {
        const $row = $(this).closest('.rfq-linked-selected__row');
        const id = String($row.data('id'));
        const $wrap = $row.closest('.rfq-linked-quote');
        const $select = $wrap.find('select.linked-quote-select');
        const nextValues = ($select.val() || []).filter(function (value) {
            return String(value) !== id;
        });
        $select.val(nextValues).trigger('change');
    });

    function findDetailRow(detailId) {
        let $row = $('#acc_table tr.count[data-id="' + detailId + '"]');
        if (!$row.length) {
            $row = $('#acc_table tr.count').filter(function () {
                return String($(this).data('id') || '') === String(detailId);
            });
        }
        return $row.first();
    }

    function readDetailUnit(detailId, tier, preferCalculated) {
        const $row = findDetailRow(detailId);
        if (!$row.length) {
            return null;
        }
        let raw = null;
        if (preferCalculated) {
            // Non-query: .total_skuN.calculated-unit-price
            // Query: .calculated-unit-price[data-number=N] (may use data-res before fill)
            let $calc = $row.find('input.calculated-unit-price[data-number="' + tier + '"]').first();
            if (!$calc.length) {
                $calc = $row.find('input.total_sku' + tier + '.calculated-unit-price, input.total_sku' + tier).first();
            }
            if (!$calc.length) {
                $calc = $row.find('input.calculated-unit-price').eq(tier - 1);
            }
            raw = $calc.val();
            if (raw === undefined || raw === null || raw === '') {
                raw = $calc.attr('data-res');
            }
            if (raw === undefined || raw === null || raw === '') {
                raw = $row.find('input.unit_cost' + tier).first().val();
            }
        } else {
            raw = $row.find('input.unit_cost' + tier).filter(function () {
                return $(this).val() !== '' && $(this).val() !== null;
            }).first().val();
            if (raw === undefined || raw === null || raw === '') {
                let $calc = $row.find('input.calculated-unit-price[data-number="' + tier + '"]').first();
                if (!$calc.length) {
                    $calc = $row.find('input.total_sku' + tier).first();
                }
                raw = $calc.val() || $calc.attr('data-res');
            }
        }
        if (raw === undefined || raw === null || raw === '') {
            return null;
        }
        const num = parseFloat(raw);
        return isNaN(num) ? null : num;
    }

    function readDetailQty(detailId, tier) {
        const $row = findDetailRow(detailId);
        if (!$row.length) {
            return 0;
        }
        let raw = $row.find('input.qty' + tier + '_main').first().val();
        if (raw === undefined || raw === null || raw === '') {
            raw = $row.find('input[name="qty' + tier + '[]"], input.qty' + tier).first().val();
        }
        const num = parseFloat(raw);
        return isNaN(num) ? 0 : num;
    }

    function formatMoney(value) {
        return (Math.round((value + Number.EPSILON) * 1000) / 1000).toFixed(3);
    }

    function parseBaseUnits($box) {
        let baseUnits = $box.attr('data-base-units');
        try {
            baseUnits = baseUnits ? JSON.parse(baseUnits) : ($box.data('baseUnits') || {});
        } catch (e) {
            baseUnits = $box.data('baseUnits') || {};
        }
        return baseUnits || {};
    }

    function readCalculatedUnitOnly(detailId, tier) {
        const $row = findDetailRow(detailId);
        if (!$row.length) {
            return null;
        }
        let $calc = $row.find('input.calculated-unit-price[data-number="' + tier + '"]').first();
        if (!$calc.length) {
            $calc = $row.find('input.total_sku' + tier + '.calculated-unit-price, input.total_sku' + tier).first();
        }
        if (!$calc.length) {
            $calc = $row.find('input.calculated-unit-price').eq(tier - 1);
        }
        let raw = $calc.val();
        if (raw === undefined || raw === null || raw === '') {
            raw = $calc.attr('data-res');
        }
        if (raw === undefined || raw === null || raw === '') {
            return null;
        }
        const num = parseFloat(raw);
        return isNaN(num) ? null : num;
    }

    window.refreshKitSetPrices = function () {
        $('.set-price-row, .rfq-set-price').each(function () {
            const $box = $(this);
            const parentId = String($box.attr('data-parent-detail-id') || $box.data('parent-detail-id') || '');
            if (!parentId) {
                return;
            }
            let children = $box.attr('data-children');
            try {
                children = children ? JSON.parse(children) : ($box.data('children') || []);
            } catch (e) {
                children = $box.data('children') || [];
            }
            if (!Array.isArray(children)) {
                children = [];
            }
            const baseUnits = parseBaseUnits($box);

            function resolveChildUnit(child, tier) {
                // Prefer live DOM calculated price when child project is on this page.
                let childUnit = readDetailUnit(child.id, tier, true);
                if (childUnit !== null && childUnit > 0) {
                    return childUnit;
                }
                // Cross-quote children are not on the page — use server-embedded units.
                if (child.units) {
                    if (child.units[tier] !== undefined && child.units[tier] !== null && child.units[tier] !== '') {
                        const embedded = parseFloat(child.units[tier]);
                        if (!isNaN(embedded)) {
                            return embedded;
                        }
                    }
                    if (child.units[String(tier)] !== undefined && child.units[String(tier)] !== null && child.units[String(tier)] !== '') {
                        const embedded = parseFloat(child.units[String(tier)]);
                        if (!isNaN(embedded)) {
                            return embedded;
                        }
                    }
                }
                // Keep an explicit on-page 0 only when no embedded unit exists.
                return childUnit;
            }

            for (let tier = 1; tier <= 3; tier++) {
                // Parent uses CALCULATED only — suggested changes must not move Set Price.
                let parentUnit = readCalculatedUnitOnly(parentId, tier);
                if (parentUnit === null) {
                    if (baseUnits[tier] !== undefined || baseUnits[String(tier)] !== undefined) {
                        parentUnit = parseFloat(baseUnits[tier] !== undefined ? baseUnits[tier] : baseUnits[String(tier)]);
                    }
                }
                if (parentUnit === null || isNaN(parentUnit)) {
                    parentUnit = 0;
                }
                if (parentUnit === null && children.length === 0) {
                    continue;
                }
                const parentQty = readDetailQty(parentId, tier);
                let childUnitSum = 0;
                let missingChild = false;
                const resolvedChildren = [];
                children.forEach(function (child) {
                    const count = Math.max(1, parseInt(child.count, 10) || 1);
                    const childUnit = resolveChildUnit(child, tier);
                    if (childUnit === null) {
                        missingChild = true;
                        return;
                    }
                    childUnitSum += childUnit * count;
                    resolvedChildren.push({
                        count: count,
                        unit: childUnit,
                        label: child.label || 'child'
                    });
                });

                if (missingChild) {
                    continue;
                }

                const setUnit = parentUnit + childUnitSum;
                const setTotal = setUnit * parentQty;
                $box.find('.set-price-unit-' + tier + ', [data-tier="' + tier + '"] [data-role="set-unit"]').each(function () {
                    if (this.tagName === 'INPUT') {
                        $(this).val(formatMoney(setUnit));
                    } else {
                        $(this).text(formatMoney(setUnit));
                    }
                });
                $box.find('.set-price-total-' + tier + ', [data-tier="' + tier + '"] [data-role="set-total"]').each(function () {
                    $(this).text(formatMoney(setTotal));
                });
                const shortBits = [formatMoney(parentUnit)];
                resolvedChildren.forEach(function (child) {
                    shortBits.push(formatMoney(child.unit) + '*' + child.count);
                });
                $box.find('[data-role="set-formula"][data-tier="' + tier + '"]').text(shortBits.join(' + '));
            }
        });
    };

    // Recalc Set Price from calculated/qty only — suggested edits are ignored.
    $(document).on('input change keyup', 'input.calculated-unit-price, input.total_sku1, input.total_sku2, input.total_sku3, input.qty1_main, input.qty2_main, input.qty3_main', function () {
        if (typeof window.refreshKitSetPrices === 'function') {
            window.refreshKitSetPrices();
        }
    });

    $(function () {
        window.refreshLinkedQuoteWidgets();
        applyAllLinkedChildZeroPrices();
        setTimeout(function () {
            applyAllLinkedChildZeroPrices();
            if (typeof window.refreshKitSetPrices === 'function') {
                window.refreshKitSetPrices();
            }
        }, 300);
    });
})(jQuery);
</script>
