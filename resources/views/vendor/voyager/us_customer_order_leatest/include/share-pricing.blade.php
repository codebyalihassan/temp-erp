<script>
    function cleanNumberForWhatsapp(val) {
        if (val === null || val === undefined) return '';
        const raw = String(val).trim();
        if (!raw) return '';
        const normalized = raw.replace(/,/g, '');
        const num = Number(normalized);
        if (!Number.isFinite(num)) return raw;
        return num.toLocaleString(undefined, { maximumFractionDigits: 3 });
    }

    function compactQtyTotalForWhatsapp(val) {
        if (val === null || val === undefined) return '';
        const raw = String(val).trim();
        if (!raw) return '';
        const normalized = raw.replace(/,/g, '');
        const num = Number(normalized);
        if (!Number.isFinite(num)) return raw;

        const toShort = (v, suffix) => `${v.toFixed(1).replace(/\.0$/, '')}${suffix}`;
        if (Math.abs(num) >= 1000000) return toShort(num / 1000000, 'M');
        if (Math.abs(num) >= 1000) return toShort(num / 1000, 'K');
        return num.toLocaleString(undefined, { maximumFractionDigits: 3 });
    }

    function getProjectProductName(tr) {
        const projectNameInput = tr.querySelector('span.product-name');
        const projectName = projectNameInput?.textContent?.trim();
        if (projectName) return projectName;

        const skuNames = Array.from(tr.querySelectorAll('input.sku_name'))
            .map((i) => i.value?.trim())
            .filter((v) => v);

        if (!skuNames.length) return '';
        const firstFew = skuNames.slice(0, 3).join(', ');
        if (skuNames.length > 3) return `${firstFew} +${skuNames.length - 3} more`;
        return firstFew;
    }

    function getProjectDimensionsText(tr) {
        return tr.querySelector('.dimension_append')?.getAttribute('data-dimensions') || '-';
    }

    function getProjectMaterialText(tr) {
        const materialSelect =
            tr.querySelector('select.board_id') ||
            tr.querySelector('select.sinalite_material_option') ||
            tr.querySelector('select[name="board_id[]"]');

        if (!materialSelect) return '-';
        const selectedOption = materialSelect.options?.[materialSelect.selectedIndex];
        const text = selectedOption?.textContent?.trim();
        return text || '-';
    }

    function getProjectFinishingsText(tr) {
        const checkedInputs = Array.from(
            tr.querySelectorAll('input[name="all_finishing[]"]:checked')
        );
        if (!checkedInputs.length) return '-';

        const names = checkedInputs
            .map((input) => {
                const label = input.closest('label');
                const labelText = label?.textContent?.replace(/\s+/g, ' ').trim() || '';
                if (labelText) return labelText;
                const valueText = (input.value || '').toString().trim();
                return valueText;
            })
            .filter((name) => name && name !== 'on');

        return names.length ? names.join(', ') : '-';
    }

    function getCompanyNameForSharePricing() {
        const companySelect = document.querySelector('select.customer_id');
        if (!companySelect) return '-';
        const selectedOption = companySelect.options?.[companySelect.selectedIndex];
        const text = selectedOption?.textContent?.replace(/\s+/g, ' ').trim();
        return text || '-';
    }

    const padRightSharePricing = (str, width) => {
        const s = (str ?? '').toString();
        if (s.length > width) return `${s.slice(0, Math.max(0, width - 3))}...`;
        return s.padEnd(width, ' ');
    };

    const underscoreCellSharePricing = (width) => {
        return '___'.repeat(Math.ceil(width / 3)).slice(0, width);
    };

    function getProjectTierData(tr) {
        const tiers = [1, 2, 3];

        const tierData = tiers.map((tier) => {
            const weight_single = parseFloat(tr.querySelector(`input.weight_single`).value);
            const qty = parseInt(tr.querySelector(`input.qty${tier}_main`).value);
            const calculatedUnitPrice = parseFloat(tr.querySelector(`input.calculated-unit-price[data-number="${tier}"]`).value);
            const suggestedPriceInput = tr.querySelector(`input.sugested-main-price[data-number="${tier}"]`);
            const suggestedPrice = parseFloat(suggestedPriceInput?.value || 0);
            const perKgCost = weight_single == 0 ? 0 : Math.round((suggestedPrice / weight_single) * 1000);
            const totalPrice = parseInt(suggestedPrice * qty);

            return {
                tier,
                qty: compactQtyTotalForWhatsapp(qty) || '-',
                unitCost: cleanNumberForWhatsapp(calculatedUnitPrice) || '-',
                totalPrice: compactQtyTotalForWhatsapp(totalPrice) || '-',
                perKgCost: cleanNumberForWhatsapp(perKgCost) || '-',
                suggestedPrice: cleanNumberForWhatsapp(suggestedPrice) || '-',
            };
        });

        const selectedTierCheckboxes = Array.from(tr.querySelectorAll('.tier-checkbox-cascade'));
        let selectedTiers = selectedTierCheckboxes
            .filter((c) => c.checked)
            .map((c) => parseInt(c.value, 10))
            .filter((n) => tiers.includes(n));
        if (!selectedTiers.length) selectedTiers = tiers;
        selectedTiers.sort((a, b) => a - b);
        // console.log("tierData",tierData)

        return { tierData, selectedTiers };
    }

    function buildProjectTierTableMobile(tr) {
        const { tierData, selectedTiers } = getProjectTierData(tr);
        const getTierVal = (tier, key) => {
            const obj = tierData.find((t) => t.tier === tier);
            return obj?.[key] ?? '-';
        };

        // Mobile-friendly WhatsApp format (no wide table wrapping)
        const lines = selectedTiers.map((tier) => {
            return [
                `*Tier ${tier}*`,
                `Qty: ${getTierVal(tier, 'qty')}`,
                `Unit Cost: ${getTierVal(tier, 'unitCost')}`,
                `Total Price: ${getTierVal(tier, 'totalPrice')}`,
                `Per KG Cost: ${getTierVal(tier, 'perKgCost')}`,
            ].join('\n');
        });

        return lines.join('\n\n');
    }

    /**
     * @param {boolean} qtyOnly - if true, show tier header + QT row only (hide CC/SP/TP/KG pricing).
     */
    function buildProjectTierTablePc(tr, qtyOnly = false) {
        const orderType = parseInt(tr.querySelector('.type_main')?.value || '0', 10);
        const { tierData, selectedTiers } = getProjectTierData(tr);
        const wLabel = 3;
        const wCell = 8;

        const getTierVal = (tier, key) => {
            const obj = tierData.find((t) => t.tier === tier);
            return obj?.[key] ?? '-';
        };

        const headerLine = selectedTiers.length > 1 ? (
            `|${padRightSharePricing('', wLabel)}` +
            selectedTiers.map((t) => `|${padRightSharePricing(`T${t}`, wCell)}`).join('') +
            '|'
        ) : null;

        const borderLine =
            `|${underscoreCellSharePricing(wLabel)}` +
            selectedTiers.map(() => `|${underscoreCellSharePricing(wCell)}`).join('') +
            '|';

        const rowForKey = (label, key) => (
            `|${padRightSharePricing(label, wLabel)}` +
            selectedTiers.map((t) => `|${padRightSharePricing(getTierVal(t, key), wCell)}`).join('') +
            '|'
        );

        const lines = [];
        if (headerLine) lines.push(headerLine);
        lines.push(borderLine);
        lines.push(rowForKey('QT', 'qty'));
        if (!qtyOnly) {
            lines.push(rowForKey('CC', 'unitCost'));
            if (orderType == 1) lines.push(rowForKey('SP', 'suggestedPrice'));
            lines.push(rowForKey('TP', 'totalPrice'));
            lines.push(rowForKey('KG', 'perKgCost'));
        }
        return ['```', ...lines, '```'].join('\n');
    }

    function buildSingleProjectMessage(tr, projectNumber, format = 'mobile', omitPricing = false) {
        const productName = getProjectProductName(tr);
        const dimensions = getProjectDimensionsText(tr);
        const noOfSku = tr.querySelector('.no_of_sku')?.value?.toString().trim() || '-';
        const material = getProjectMaterialText(tr);
        const finishings = getProjectFinishingsText(tr);
        // omitPricing: hide CC/SP/TP/KG only; still show QT (quantities) per tier
        const tierTable = buildProjectTierTablePc(tr, omitPricing);

        const lines = [
            `Project ${projectNumber}:`,
            `*Product:* ${productName || '-'}`,
            `*Dimensions:* ${dimensions || '-'}`,
            `*No of SKU:* ${noOfSku}`,
            `*Material:* ${material}`,
            `*Finishings:* ${finishings}`,
            tierTable,
        ];
        return lines.join('\n');
    }

    const copyToClipboardSharePricing = async (text) => {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            await navigator.clipboard.writeText(text);
            return true;
        }

        const textarea = document.createElement('textarea');
        textarea.value = text;
        textarea.setAttribute('readonly', '');
        textarea.style.position = 'absolute';
        textarea.style.left = '-9999px';
        document.body.appendChild(textarea);
        textarea.select();
        const ok = document.execCommand('copy');
        document.body.removeChild(textarea);
        return ok;
    };

    function openSharePricingWhatsapp(phone, message) {
        if (typeof openWhatsapp === 'function') {
            openWhatsapp(phone, message);
        } else {
            const url = `https://wa.me/${phone}?text=${encodeURIComponent(message)}`;
            window.open(url, '_blank');
        }
    }

    function getDefaultSharePricingPhone() {
        const el = document.getElementById('share-pricing-recipients-json');
        if (!el) return '';
        try {
            const arr = JSON.parse(el.textContent);
            const first = Array.isArray(arr) ? arr[0] : null;
            const raw = first && (first.number != null ? first.number : first.phone);
            return raw ? String(raw).replace(/\D/g, '') : '';
        } catch (e) {
            return '';
        }
    }

    function normalizeWhatsappPhone(phone) {
        return String(phone || '').replace(/\D/g, '');
    }

    /** For this number only: copy query + product lines (no tier / pricing table). */
    const SHARE_PRICING_NO_PRICING_PHONE = '18323615772';

    function isSharePricingPhoneNoPricingOnly(normalizedPhone) {
        return String(normalizedPhone || '') === SHARE_PRICING_NO_PRICING_PHONE;
    }

    function handleSharePricingClick(btn, format, phone) {
        const quoteRefEl = document.getElementById('QuoteRef');
        const queryIdEl = document.getElementById('_query_id');
        const queryNumber = (quoteRefEl?.value || queryIdEl?.value || '-').toString().trim();
        const companyName = getCompanyNameForSharePricing();
        const targetPhone = normalizeWhatsappPhone(phone) || getDefaultSharePricingPhone();
        if (!targetPhone) {
            toastr.error('No WhatsApp number for this contact.');
            return;
        }

        const projectRows = Array.from(document.querySelectorAll('#acc_table tr.count'));
        if (!projectRows.length) {
            toastr.error('No projects found to share.');
            return;
        }

        const omitPricing = isSharePricingPhoneNoPricingOnly(targetPhone);
        const projectSections = projectRows.map((tr, index) =>
            buildSingleProjectMessage(tr, index + 1, format, omitPricing)
        );
        const message = [
            `*Query Number:* ${queryNumber || '-'}\n*Company Name:* ${companyName || '-'}`,
            ...projectSections,
        ].join('\n\n');

        const originalHtml = btn ? btn.innerHTML : '';
        copyToClipboardSharePricing(message).then(() => {
            if (btn) {
                btn.innerHTML = '<i class="fas fa-check"></i> Copied';
                btn.disabled = true;
            }
            openSharePricingWhatsapp(targetPhone, message);
            setTimeout(() => {
                if (btn) {
                    btn.innerHTML = originalHtml;
                    btn.disabled = false;
                }
            }, 2000);
        }).catch(() => {
            toastr.error('Copy failed. Please try again.');
        });
    }

    $(document).on('click', function(e) {
        if (!$(e.target).closest('.share-pricing-dropdown-wrap').length) {
            $('#share-pricing-menu').hide();
            $('#share-pricing-toggle-btn').attr('aria-expanded', 'false');
            $('.share-project-pricing-menu').hide();
            $('.share-project-pricing-toggle-btn').attr('aria-expanded', 'false');
        }
    });

    $(document).on('click', '#share-pricing-toggle-btn', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $('.share-project-pricing-menu').hide();
        $('.share-project-pricing-toggle-btn').attr('aria-expanded', 'false');
        const $menu = $('#share-pricing-menu');
        $menu.toggle();
        $(this).attr('aria-expanded', $menu.is(':visible'));
    });

    $(document).on('click', '.share-project-pricing-toggle-btn', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $('#share-pricing-menu').hide();
        $('#share-pricing-toggle-btn').attr('aria-expanded', 'false');
        const $menu = $(this).siblings('.share-project-pricing-menu');
        $('.share-project-pricing-menu').not($menu).hide();
        $('.share-project-pricing-toggle-btn').not(this).attr('aria-expanded', 'false');
        $menu.toggle();
        $(this).attr('aria-expanded', $menu.is(':visible'));
    });

    const SHARE_PRICING_MESSAGE_FORMAT = 'mobile';

    $(document).on('click', '.share-pricing-main-user', function(e) {
        e.preventDefault();
        $('#share-pricing-menu').hide();
        $('#share-pricing-toggle-btn').attr('aria-expanded', 'false');
        const phone = $(this).data('number') ?? $(this).data('phone');
        const toggleBtn = document.getElementById('share-pricing-toggle-btn');
        handleSharePricingClick(toggleBtn, SHARE_PRICING_MESSAGE_FORMAT, phone);
    });

    $(document).on('click', '.share-project-pricing-user', function(e) {
        e.preventDefault();
        e.stopPropagation();
        const $link = $(this);
        const phone = $link.data('number') ?? $link.data('phone');
        const projectNumber = String($link.data('project-number') || '1');
        const tr = $link.closest('tr.count')[0];
        if (!tr) {
            toastr.error('Project data not found.');
            return;
        }

        const $wrap = $link.closest('.share-project-pricing-wrap');
        $wrap.find('.share-project-pricing-menu').hide();
        $wrap.find('.share-project-pricing-toggle-btn').attr('aria-expanded', 'false');

        const targetPhone = normalizeWhatsappPhone(phone);
        if (!targetPhone) {
            toastr.error('No WhatsApp number for this contact.');
            return;
        }

        const quoteRefEl = document.getElementById('QuoteRef');
        const queryIdEl = document.getElementById('_query_id');
        const queryNumber = (quoteRefEl?.value || queryIdEl?.value || '-').toString().trim();
        const companyName = getCompanyNameForSharePricing();

        const omitPricing = isSharePricingPhoneNoPricingOnly(targetPhone);
        const message = [
            `*Query Number:* ${queryNumber || '-'}`,
            `*Company Name:* ${companyName || '-'}`,
            '',
            buildSingleProjectMessage(tr, projectNumber, SHARE_PRICING_MESSAGE_FORMAT, omitPricing),
        ].join('\n');

        const toggleBtn = $link.closest('.share-project-pricing-wrap').find('.share-project-pricing-toggle-btn')[0];
        const originalHtml = toggleBtn ? toggleBtn.innerHTML : '';
        copyToClipboardSharePricing(message).then(() => {
            if (toggleBtn) {
                toggleBtn.innerHTML = '<i class="fas fa-check"></i>';
                toggleBtn.disabled = true;
            }
            openSharePricingWhatsapp(targetPhone, message);
            setTimeout(() => {
                if (toggleBtn) {
                    toggleBtn.innerHTML = originalHtml;
                    toggleBtn.disabled = false;
                }
            }, 2000);
        }).catch(() => {
            toastr.error('Copy failed. Please try again.');
        });
    });

    // ===== Browse/status-button (AJAX) share: fetch pricing page HTML, build message, copy + WhatsApp =====
    function getCompanyNameForSharePricingFromDoc(doc) {
        const companySelect = doc.querySelector('select.customer_id');
        if (!companySelect) return '-';
        const selectedOption = companySelect.options?.[companySelect.selectedIndex];
        const text = selectedOption?.textContent?.replace(/\s+/g, ' ').trim();
        return text || '-';
    }

    function getQueryNumberForSharePricingFromDoc(doc) {
        const quoteRefEl = doc.getElementById('QuoteRef');
        const queryIdEl = doc.getElementById('_query_id') || doc.getElementById('query_id');
        return (quoteRefEl?.value || queryIdEl?.value || '-').toString().trim();
    }

    function buildAllProjectsMessageFromPricingDoc(doc, messageFormat, omitPricing = false) {
        const companyName = getCompanyNameForSharePricingFromDoc(doc);
        const queryNumber = getQueryNumberForSharePricingFromDoc(doc);
        const trs = Array.from(doc.querySelectorAll('tr.count'));
        if (!trs.length) return null;

        const projectsText = trs
            .map((tr, idx) => buildSingleProjectMessage(tr, String(idx + 1), messageFormat, omitPricing))
            .filter((t) => t && String(t).trim());

        if (!projectsText.length) return null;

        return [
            `*Query Number:* ${queryNumber || '-'}`,
            `*Company Name:* ${companyName || '-'}`,
            '',
            projectsText.join('\n\n')
        ].join('\n');
    }

    function parseHtmlToDocument(html) {
        const parser = new DOMParser();
        return parser.parseFromString(html, 'text/html');
    }

    /**
     * @param {boolean} qtyOnly - if true, QT row only (no CC/TP/KG pricing).
     */
    function buildTierTablePcFromPricingJsonTiers(tiersData, qtyOnly = false) {
        const wLabel = 3;
        const wCell = 8;
        const tiers = Object.keys(tiersData || {})
            .map((t) => parseInt(t, 10))
            .filter((n) => Number.isFinite(n))
            .sort((a, b) => a - b);
        if (!tiers.length) return '```' + '\n' + '```';

        const getTierVal = (tier, key) => {
            const obj = tiersData?.[tier];
            if (!obj) return '-';
            const v = obj[key];
            if (v === null || v === undefined || v === '') return '-';
            return String(v);
        };

        const headerLine = tiers.length > 1 ? (
            `|${padRightSharePricing('', wLabel)}` +
            tiers.map((t) => `|${padRightSharePricing(`T${t}`, wCell)}`).join('') +
            '|'
        ) : null;

        const borderLine =
            `|${underscoreCellSharePricing(wLabel)}` +
            tiers.map(() => `|${underscoreCellSharePricing(wCell)}`).join('') +
            '|';

        const rowForVals = (label, values) => (
            `|${padRightSharePricing(label, wLabel)}` +
            tiers.map((t) => `|${padRightSharePricing(values(t), wCell)}`).join('') +
            '|'
        );

        const lines = [];
        if (headerLine) lines.push(headerLine);
        lines.push(borderLine);

        lines.push(rowForVals('QT', (t) => compactQtyTotalForWhatsapp(getTierVal(t, 'quantity'))));
        if (!qtyOnly) {
            lines.push(rowForVals('CC', (t) => cleanNumberForWhatsapp(getTierVal(t, 'calculated_cost'))));
            lines.push(rowForVals('TP', (t) => compactQtyTotalForWhatsapp(getTierVal(t, 'total_price'))));
            lines.push(rowForVals('KG', (t) => cleanNumberForWhatsapp(getTierVal(t, 'final_cost_per_kg'))));
        }

        return ['```', ...lines, '```'].join('\n');
    }

    function buildAllProjectsMessageFromPricingJson(resp, omitPricing = false) {
        const data = resp?.data;
        const projects = Array.isArray(data?.projects) ? data.projects : [];
        if (!projects.length) return null;

        const queryNumber = (data?.query_number || '-').toString().trim();
        const companyName = (data?.company_name || '-').toString().trim();

        const projectSections = projects.map((p, idx) => {
            const projectNumber = idx + 1;
            const tierTable = buildTierTablePcFromPricingJsonTiers(p?.tiers || {}, omitPricing);
            const lines = [
                `Project ${projectNumber}:`,
                `*Product:* ${(p?.product || '-').toString().trim() || '-'}`,
                `*Dimensions:* ${(p?.dimension || '-').toString().trim() || '-'}`,
                `*No of SKU:* ${(p?.no_of_sku ?? '-').toString().trim() || '-'}`,
                `*Material:* ${(p?.material || '-').toString().trim() || '-'}`,
                `*Finishings:* ${(p?.finishes || '-').toString().trim() || '-'}`,
                tierTable,
            ];
            return lines.join('\n');
        });

        return [
            `*Query Number:* ${queryNumber || '-'}`,
            `*Company Name:* ${companyName || '-'}`,
            '',
            projectSections.join('\n\n')
        ].join('\n');
    }

    function buildAllProjectsSharePricingMessageFromPayload(payload, omitPricing = false) {
        if (payload && typeof payload === 'object' && payload.data) {
            return buildAllProjectsMessageFromPricingJson(payload, omitPricing);
        }

        const html = typeof payload === 'string' ? payload : (payload?.responseText || '');
        if (!html) {
            return null;
        }

        const doc = parseHtmlToDocument(html);
        return buildAllProjectsMessageFromPricingDoc(doc, SHARE_PRICING_MESSAGE_FORMAT, omitPricing);
    }

    function fetchAllProjectsSharePricingMessage(pricingUrl, omitPricing = false) {
        return $.get(pricingUrl).then(function(payload) {
            return buildAllProjectsSharePricingMessageFromPayload(payload, omitPricing);
        });
    }

    $(document).on('click', '.share-pricing-ajax-toggle-btn', function(e) {
        e.preventDefault();
        e.stopPropagation();

        $('#share-pricing-menu').hide();
        $('#share-pricing-toggle-btn').attr('aria-expanded', 'false');
        $('.share-project-pricing-menu').hide();
        $('.share-project-pricing-toggle-btn').attr('aria-expanded', 'false');

        const $btn = $(this);
        const $menu = $btn.siblings('.share-pricing-ajax-menu');
        $('.share-pricing-ajax-menu').not($menu).hide();
        $('.share-pricing-ajax-toggle-btn').not(this).attr('aria-expanded', 'false');
        $menu.toggle();
        $btn.attr('aria-expanded', $menu.is(':visible'));
    });

    $(document).on('click', '.share-pricing-ajax-user', function(e) {
        e.preventDefault();
        e.stopPropagation();

        const $link = $(this);
        const phone = $link.data('number') ?? $link.data('phone');
        const targetPhone = normalizeWhatsappPhone(phone);
        if (!targetPhone) {
            toastr.error('No WhatsApp number for this contact.');
            return;
        }

        const omitPricing = isSharePricingPhoneNoPricingOnly(targetPhone);

        const $wrap = $link.closest('.share-pricing-ajax-wrap');
        const pricingUrl = ($wrap.find('.share-pricing-ajax-toggle-btn').data('pricing-url') || '').toString();
        if (!pricingUrl) {
            toastr.error('Pricing URL not found.');
            return;
        }

        $wrap.find('.share-pricing-ajax-menu').hide();
        $wrap.find('.share-pricing-ajax-toggle-btn').attr('aria-expanded', 'false');

        const toggleBtn = $wrap.find('.share-pricing-ajax-toggle-btn')[0];
        const originalHtml = toggleBtn ? toggleBtn.innerHTML : '';
        if (toggleBtn) {
            toggleBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            toggleBtn.disabled = true;
        }

        $.get(pricingUrl)
            .done(function(payload) {
                const message = buildAllProjectsSharePricingMessageFromPayload(payload, omitPricing);
                if (!message) {
                    toastr.error('Unable to build pricing message.');
                    return;
                }

                copyToClipboardSharePricing(message).then(() => {
                    if (toggleBtn) {
                        toggleBtn.innerHTML = '<i class="fas fa-check"></i>';
                    }
                    openSharePricingWhatsapp(targetPhone, message);
                    setTimeout(() => {
                        if (toggleBtn) {
                            toggleBtn.innerHTML = originalHtml;
                            toggleBtn.disabled = false;
                        }
                    }, 2000);
                }).catch(() => {
                    toastr.error('Copy failed. Please try again.');
                });
            })
            .fail(function() {
                toastr.error('Failed to load pricing page.');
            })
            .always(function() {
                setTimeout(() => {
                    if (toggleBtn && toggleBtn.disabled) {
                        toggleBtn.innerHTML = originalHtml;
                        toggleBtn.disabled = false;
                    }
                }, 8000);
            });
    });
</script>
