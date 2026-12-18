@extends('voyager::master')

@section('css')
    <style>
        :root {
            --pfm-primary: #2563eb;
            --pfm-primary-soft: #eff6ff;
            --pfm-border: #e5e7eb;
            --pfm-header-bg: linear-gradient(180deg, #f8fafc 0%, #eef2f7 100%);
            --pfm-col-header: linear-gradient(180deg, #475569 0%, #334155 100%);
        }

        .pfm-toolbar {
            display: flex;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
            margin-bottom: 18px;
            padding: 14px 16px;
            background: var(--pfm-header-bg);
            border: 1px solid var(--pfm-border);
            border-radius: 10px;
        }

        .pfm-toolbar label {
            font-weight: 600;
            margin: 0;
            color: #374151;
            font-size: 13px;
        }

        .pfm-toolbar select {
            min-width: 260px;
            border-radius: 8px !important;
        }

        #pfm-summary {
            font-size: 12px;
            color: #6b7280 !important;
            background: #fff;
            padding: 4px 10px;
            border-radius: 20px;
            border: 1px solid var(--pfm-border);
        }

        .pfm-empty {
            text-align: center;
            color: #9ca3af;
            padding: 48px 20px;
            font-size: 14px;
        }

        .pfm-product-card {
            border: 1px solid var(--pfm-border);
            border-radius: 12px;
            margin-bottom: 14px;
            background: #fff;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06);
            transition: box-shadow 0.2s ease;
        }

        .pfm-product-card:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }

        .pfm-product-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 16px;
            background: linear-gradient(90deg, #fafbfc 0%, #fff 100%);
            border-bottom: 1px solid var(--pfm-border);
            cursor: pointer;
            user-select: none;
        }

        .pfm-product-header h4 {
            margin: 0;
            font-size: 15px;
            font-weight: 700;
            color: #111827;
            line-height: 1.3;
        }

        .pfm-product-meta {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            min-width: 180px;
            flex-shrink: 0;
        }

        .pfm-badge {
            display: inline-flex;
            align-items: center;
            padding: 3px 9px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 0.2px;
        }

        .pfm-badge-default {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #bbf7d0;
        }

        .pfm-badge-custom {
            background: #ffedd5;
            color: #c2410c;
            border: 1px solid #fed7aa;
        }

        .pfm-product-body {
            display: none;
            padding: 0;
            background: #fafbfc;
        }

        .pfm-product-card.open .pfm-product-body {
            display: block;
        }

        .pfm-product-card.open .pfm-chevron {
            transform: rotate(180deg);
        }

        .pfm-chevron {
            color: #9ca3af;
            transition: transform 0.2s ease;
            font-size: 12px;
            padding: 4px;
        }

        .pfm-attr-grid {
            display: flex;
            flex-direction: row;
            align-items: stretch;
            overflow-x: auto;
            padding: 10px 12px 12px;
            gap: 8px;
            scrollbar-width: thin;
            scrollbar-color: #cbd5e1 transparent;
        }

        .pfm-attr-grid::-webkit-scrollbar {
            height: 6px;
        }

        .pfm-attr-grid::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 3px;
        }

        .pfm-attr-column {
            flex: 1 0 108px;
            min-width: 96px;
            max-width: 130px;
            display: flex;
            flex-direction: column;
            background: #fff;
            border: 1px solid var(--pfm-border);
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
        }

        .pfm-attr-header {
            font-size: 9px;
            font-weight: 700;
            color: #fff;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            text-align: center;
            padding: 8px 6px;
            background: var(--pfm-col-header);
            line-height: 1.25;
            word-break: break-word;
            min-height: 36px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        .pfm-attr-count {
            display: block;
            font-size: 8px;
            font-weight: 500;
            opacity: 0.75;
            margin-top: 2px;
            letter-spacing: 0;
            text-transform: none;
        }

        .pfm-attr-body {
            display: flex;
            flex-direction: column;
            flex: 1;
        }

        .pfm-finish-cell {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 4px;
            padding: 7px 5px;
            border-bottom: 1px solid #f1f5f9;
            text-align: center;
            cursor: pointer;
            transition: background 0.15s ease, color 0.15s ease;
            position: relative;
            margin: 0;
        }

        .pfm-finish-cell:last-child {
            border-bottom: none;
        }

        .pfm-finish-cell:hover:not(.locked) {
            background: #f8fafc;
        }

        .pfm-finish-cell.is-selected {
            background: var(--pfm-primary-soft);
        }

        .pfm-finish-cell.is-selected:hover:not(.locked) {
            background: #dbeafe;
        }

        .pfm-finish-cell input[type="checkbox"] {
            position: absolute;
            opacity: 0;
            width: 0;
            height: 0;
            pointer-events: none;
        }

        .pfm-finish-check {
            width: 16px;
            height: 16px;
            border: 2px solid #cbd5e1;
            border-radius: 4px;
            background: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.15s ease;
            flex-shrink: 0;
        }

        .pfm-finish-check i {
            font-size: 9px;
            color: #fff;
            opacity: 0;
            transform: scale(0.5);
            transition: all 0.15s ease;
        }

        .pfm-finish-cell.is-selected .pfm-finish-check {
            background: var(--pfm-primary);
            border-color: var(--pfm-primary);
        }

        .pfm-finish-cell.is-selected .pfm-finish-check i {
            opacity: 1;
            transform: scale(1);
        }

        .pfm-finish-name {
            font-size: 10px;
            font-weight: 500;
            line-height: 1.25;
            color: #374151;
            word-break: break-word;
            hyphens: auto;
        }

        .pfm-finish-cell.is-selected .pfm-finish-name {
            color: #1e40af;
            font-weight: 600;
        }

        .pfm-finish-cell.locked {
            opacity: 0.65;
            cursor: not-allowed;
            background: #f9fafb;
        }

        .pfm-finish-cell.locked .pfm-finish-check {
            background: #e5e7eb;
            border-color: #d1d5db;
        }

        .pfm-loader {
            text-align: center;
            padding: 40px;
            color: #6b7280;
        }

        .pfm-product-thumb {
            width: 38px;
            height: 38px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid #fff;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.12);
        }

        .pfm-actions {
            display: flex;
            gap: 6px;
            flex-shrink: 0;
            align-items: center;
        }

        .pfm-actions .btn {
            font-size: 11px;
            padding: 4px 10px;
            border-radius: 6px;
            font-weight: 600;
        }

        .pfm-actions .btn-success {
            background: #16a34a;
            border-color: #16a34a;
        }

        .pfm-actions .btn-warning {
            background: #f59e0b;
            border-color: #f59e0b;
            color: #fff;
        }

        .pfm-view-toggle {
            display: inline-flex;
            border: 1px solid var(--pfm-border);
            border-radius: 8px;
            overflow: hidden;
            background: #fff;
        }

        .pfm-view-toggle button {
            border: none;
            background: transparent;
            padding: 6px 14px;
            font-size: 12px;
            font-weight: 600;
            color: #6b7280;
            cursor: pointer;
        }

        .pfm-view-toggle button.active {
            background: var(--pfm-primary);
            color: #fff;
        }

        .pfm-finish-card .pfm-attr-header {
            background: linear-gradient(180deg, #1e40af 0%, #1e3a8a 100%);
        }

        .pfm-finish-card-header .pfm-attr-name {
            font-size: 10px;
            opacity: 0.85;
            font-weight: 500;
            text-transform: uppercase;
        }

        .pfm-finish-card-header h4 {
            margin: 0;
            font-size: 14px;
            font-weight: 700;
            color: #111827;
        }

        .pfm-product-cell {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 4px;
            padding: 7px 5px;
            border-bottom: 1px solid #f1f5f9;
            text-align: center;
            cursor: pointer;
            transition: background 0.15s ease;
            margin: 0;
            min-width: 72px;
        }

        .pfm-product-cell:hover:not(.locked) {
            background: #f8fafc;
        }

        .pfm-product-cell.is-selected {
            background: var(--pfm-primary-soft);
        }

        .pfm-product-cell input[type="checkbox"] {
            position: absolute;
            opacity: 0;
            width: 0;
            height: 0;
        }

        .pfm-product-name {
            font-size: 9px;
            font-weight: 500;
            line-height: 1.2;
            color: #374151;
            word-break: break-word;
        }

        .pfm-product-cell.is-selected .pfm-product-name {
            color: #1e40af;
            font-weight: 600;
        }

        /* Finish view — row-wise: attribute sections, finish rows, products wrap */
        .pfm-finish-view-panel {
            border: 1px solid var(--pfm-border);
            border-radius: 12px;
            background: #fafbfc;
            padding: 10px 12px 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06);
            overflow-x: hidden;
            width: 100%;
        }

        .pfm-finish-rows {
            display: flex;
            flex-direction: column;
            gap: 14px;
            width: 100%;
        }

        .pfm-attr-section {
            background: #fff;
            border: 1px solid var(--pfm-border);
            border-radius: 10px;
            overflow: hidden;
        }

        .pfm-attr-section-header {
            font-size: 10px;
            font-weight: 700;
            color: #fff;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            text-align: center;
            padding: 8px 10px;
            background: var(--pfm-col-header);
            line-height: 1.25;
        }

        .pfm-finish-row {
            border-bottom: 1px solid #eef2f7;
            padding: 8px 10px 10px;
        }

        .pfm-finish-row:last-child {
            border-bottom: none;
        }

        .pfm-finish-row-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 6px;
        }

        .pfm-finish-row-name {
            font-size: 11px;
            font-weight: 700;
            color: #1e293b;
            line-height: 1.3;
        }

        .pfm-finish-row-meta {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-shrink: 0;
        }

        .pfm-finish-row-meta .pfm-finish-count {
            font-size: 9px;
            color: #64748b;
            font-weight: 600;
            min-width: 28px;
            text-align: right;
        }

        .pfm-finish-row-actions {
            display: flex;
            gap: 3px;
        }

        .pfm-finish-row-actions button {
            font-size: 8px;
            padding: 1px 5px;
            border-radius: 3px;
        }

        .pfm-finish-products {
            display: flex;
            flex-direction: column;
            gap: 4px;
            width: 100%;
        }

        .pfm-finish-product-line {
            display: flex;
            gap: 4px;
            width: 100%;
        }

        .pfm-product-chip {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: 1 1 0;
            min-width: 0;
            min-height: 26px;
            padding: 4px 6px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            background: #fff;
            cursor: pointer;
            transition: all 0.15s ease;
            margin: 0;
        }

        .pfm-product-chip:hover:not(.locked) {
            border-color: #94a3b8;
            background: #f8fafc;
        }

        .pfm-product-chip.is-selected {
            background: var(--pfm-primary);
            border-color: var(--pfm-primary);
            color: #fff;
        }

        .pfm-product-chip input[type="checkbox"] {
            position: absolute;
            opacity: 0;
            width: 0;
            height: 0;
        }

        .pfm-chip-name {
            font-size: 9px;
            font-weight: 600;
            line-height: 1.2;
            text-align: center;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            width: 100%;
        }

        .pfm-product-chip.locked {
            opacity: 0.5;
            cursor: not-allowed;
        }
    </style>
@stop

@section('page_header')
    <p class="page-title">
        <i class="voyager-list"></i>
        Product Finish Manager
    </p>
@stop

@section('content')
    <div class="page-content container-fluid">
        <div class="panel panel-bordered">
            <div class="panel-body">
                <div class="pfm-toolbar">
                    <label for="category_id">Category</label>
                    <select id="category_id" class="form-control select2">
                        <option value="">Select Category</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                    <div class="pfm-view-toggle">
                        <button type="button" id="pfm-view-product" class="active">By Product</button>
                        <button type="button" id="pfm-view-finish">By Finish</button>
                    </div>
                    <span id="pfm-summary" class="text-muted"></span>
                </div>

                <div id="pfm-loader" class="pfm-loader" style="display:none;">
                    <i class="fa fa-spinner fa-spin fa-2x"></i>
                    <p>Loading products and finishes...</p>
                </div>

                <div id="pfm-empty" class="pfm-empty">
                    Select a category to view products and their finishes.
                </div>

                <div id="pfm-products"></div>
            </div>
        </div>
    </div>
@stop

@section('javascript')
    <script>
        $(document).ready(function () {
            const $categorySelect = $('#category_id');
            const productsContainer = document.getElementById('pfm-products');
            const loader = document.getElementById('pfm-loader');
            const emptyState = document.getElementById('pfm-empty');
            const summary = document.getElementById('pfm-summary');

            let finishesByAttribute = {};
            let allFinishIds = [];
            let productsData = [];
            let viewMode = 'product';

            $('#pfm-view-product').on('click', function () {
                setViewMode('product');
            });

            $('#pfm-view-finish').on('click', function () {
                setViewMode('finish');
            });

            function setViewMode(mode) {
                viewMode = mode;
                $('#pfm-view-product').toggleClass('active', mode === 'product');
                $('#pfm-view-finish').toggleClass('active', mode === 'finish');
                if (productsData.length) {
                    renderCurrentView();
                }
            }

            function renderCurrentView() {
                if (viewMode === 'finish') {
                    renderFinishes(productsData);
                } else {
                    renderProducts(productsData);
                }
            }

            $categorySelect.on('change select2:select', function () {
                const categoryId = $(this).val();
                if (!categoryId) {
                    resetView();
                    return;
                }
                loadCategoryData(categoryId);
            });

            function resetView() {
                productsContainer.innerHTML = '';
                summary.textContent = '';
                emptyState.style.display = 'block';
                emptyState.textContent = 'Select a category to view products and their finishes.';
            }

            function loadCategoryData(categoryId) {
                loader.style.display = 'block';
                emptyState.style.display = 'none';
                productsContainer.innerHTML = '';
                summary.textContent = '';

                $.ajax({
                    url: '{{ route('admin.product-finish-manager.category-data') }}',
                    method: 'GET',
                    data: { category_id: categoryId },
                    dataType: 'json',
                })
                    .done(function (response) {
                        if (!response || response.status !== 'success') {
                            toastr.error((response && response.message) ? response.message : 'Failed to load data.');
                            resetView();
                            return;
                        }

                        finishesByAttribute = response.finishes_by_attribute || {};
                        allFinishIds = response.all_finish_ids || [];
                        productsData = Array.isArray(response.products)
                            ? response.products
                            : Object.values(response.products || {});

                        renderCurrentView();
                        summary.textContent = `${productsData.length} product(s), ${allFinishIds.length} finish(es)`;
                    })
                    .fail(function (xhr) {
                        let message = 'Failed to load category data.';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            message = xhr.responseJSON.message;
                        }
                        toastr.error(message);
                        resetView();
                    })
                    .always(function () {
                        loader.style.display = 'none';
                    });
            }

            function renderProducts(products) {
                if (!products.length) {
                    emptyState.style.display = 'block';
                    emptyState.textContent = 'No active products found for this category.';
                    return;
                }

                emptyState.style.display = 'none';
                productsContainer.innerHTML = products.map(buildProductCard).join('');
            }

            function buildProductCard(product) {
                const selectedSet = new Set((product.selected_finish_ids || []).map(Number));
                const badgeClass = product.has_custom_finishes ? 'pfm-badge-custom' : 'pfm-badge-default';
                const badgeText = product.has_custom_finishes ? 'Custom finishes' : 'All finishes (default)';
                const imageHtml = product.image && product.image !== 'null'
                    ? `<img src="{{ asset('storage') }}/${product.image}" class="pfm-product-thumb" alt="">`
                    : '';

                let attributesHtml = '';
                Object.keys(finishesByAttribute).forEach(function (attributeName) {
                    const finishes = finishesByAttribute[attributeName] || [];
                    if (!finishes.length) {
                        return;
                    }

                    const finishCells = finishes.map(function (finish) {
                        const finishId = Number(finish.id);
                        const isChecked = selectedSet.has(finishId);
                        const checked = isChecked ? 'checked' : '';
                        const locked = finish.locked ? 'locked' : '';
                        const disabled = finish.locked ? 'disabled' : '';
                        const selectedClass = isChecked ? 'is-selected' : '';
                        return `
                            <label class="pfm-finish-cell ${locked} ${selectedClass}" for="finish-${product.id}-${finishId}">
                                <input type="checkbox"
                                       class="pfm-finish-checkbox"
                                       data-product-id="${product.id}"
                                       data-finish-id="${finishId}"
                                       id="finish-${product.id}-${finishId}"
                                       ${checked} ${disabled}>
                                <span class="pfm-finish-check"><i class="fa fa-check"></i></span>
                                <span class="pfm-finish-name">${escapeHtml(finish.name)}</span>
                            </label>
                        `;
                    }).join('');

                    attributesHtml += `
                        <div class="pfm-attr-column">
                            <div class="pfm-attr-header">
                                ${escapeHtml(attributeName)}
                                <span class="pfm-attr-count">${finishes.length} option${finishes.length !== 1 ? 's' : ''}</span>
                            </div>
                            <div class="pfm-attr-body">${finishCells}</div>
                        </div>
                    `;
                });

                if (!attributesHtml) {
                    attributesHtml = '<p class="text-muted" style="font-size:10px;margin:8px 12px;">No finishes found.</p>';
                } else {
                    attributesHtml = `<div class="pfm-attr-grid">${attributesHtml}</div>`;
                }

                return `
                    <div class="pfm-product-card open" data-product-id="${product.id}">
                        <div class="pfm-product-header">
                            <div class="pfm-product-meta">
                                ${imageHtml}
                                <h4>${escapeHtml(product.img_name || ('Product #' + product.id))}</h4>
                                <span class="pfm-badge ${badgeClass}">${badgeText}</span>
                            </div>
                            <div class="pfm-actions">
                                <button type="button" class="btn btn-xs btn-success pfm-select-all" data-product-id="${product.id}">Select All</button>
                                <button type="button" class="btn btn-xs btn-warning pfm-clear-custom" data-product-id="${product.id}">Reset</button>
                                <i class="fa fa-chevron-down pfm-chevron"></i>
                            </div>
                        </div>
                        <div class="pfm-product-body">${attributesHtml}</div>
                    </div>
                `;
            }

            function renderFinishes(products) {
                if (!products.length) {
                    emptyState.style.display = 'block';
                    emptyState.textContent = 'No active products found for this category.';
                    return;
                }

                emptyState.style.display = 'none';

                let sectionsHtml = '';
                Object.keys(finishesByAttribute).forEach(function (attributeName) {
                    const finishes = finishesByAttribute[attributeName] || [];
                    if (!finishes.length) {
                        return;
                    }

                    const finishRows = finishes.map(function (finish) {
                        return buildFinishBlock(finish, products);
                    }).join('');

                    sectionsHtml += `
                        <div class="pfm-attr-section">
                            <div class="pfm-attr-section-header">${escapeHtml(attributeName)}</div>
                            ${finishRows}
                        </div>
                    `;
                });

                productsContainer.innerHTML = sectionsHtml
                    ? `<div class="pfm-finish-view-panel"><div class="pfm-finish-rows">${sectionsHtml}</div></div>`
                    : '<p class="text-muted pfm-empty">No finishes found.</p>';
            }

            const PRODUCTS_PER_ROW = 5;

            function chunkProducts(list, size) {
                const chunks = [];
                for (let i = 0; i < list.length; i += size) {
                    chunks.push(list.slice(i, i + size));
                }
                return chunks;
            }

            function buildFinishBlock(finish, products) {
                const finishId = Number(finish.id);
                const locked = finish.locked ? 'locked' : '';
                const disabled = finish.locked ? 'disabled' : '';
                let selectedCount = 0;

                const productLines = chunkProducts(products, PRODUCTS_PER_ROW).map(function (rowProducts) {
                    const chips = rowProducts.map(function (product) {
                        const productId = Number(product.id);
                        const isChecked = (product.selected_finish_ids || []).map(Number).includes(finishId);
                        if (isChecked) {
                            selectedCount++;
                        }
                        const checked = isChecked ? 'checked' : '';
                        const selectedClass = isChecked ? 'is-selected' : '';
                        const name = product.img_name || ('Product #' + productId);

                        return `
                            <label class="pfm-product-chip pfm-finish-cell ${locked} ${selectedClass}"
                                   for="prod-${finishId}-${productId}"
                                   title="${escapeHtml(name)}">
                                <input type="checkbox"
                                       class="pfm-finish-checkbox"
                                       data-product-id="${productId}"
                                       data-finish-id="${finishId}"
                                       id="prod-${finishId}-${productId}"
                                       ${checked} ${disabled}>
                                <span class="pfm-chip-name">${escapeHtml(name)}</span>
                            </label>
                        `;
                    }).join('');

                    return `<div class="pfm-finish-product-line">${chips}</div>`;
                }).join('');

                return `
                    <div class="pfm-finish-row" data-finish-id="${finishId}">
                        <div class="pfm-finish-row-head">
                            <div class="pfm-finish-row-name">${escapeHtml(finish.name)}</div>
                            <div class="pfm-finish-row-meta">
                                <span class="pfm-finish-count">${selectedCount}/${products.length}</span>
                                <div class="pfm-finish-row-actions">
                                    <button type="button" class="btn btn-xs btn-success pfm-finish-select-all" data-finish-id="${finishId}" ${disabled}>All</button>
                                    <button type="button" class="btn btn-xs btn-warning pfm-finish-reset" data-finish-id="${finishId}" ${disabled}>None</button>
                                </div>
                            </div>
                        </div>
                        <div class="pfm-finish-products">${productLines}</div>
                    </div>
                `;
            }

            productsContainer.addEventListener('click', function (event) {
                const header = event.target.closest('.pfm-product-header');
                if (header && !event.target.closest('.pfm-actions')) {
                    header.closest('.pfm-product-card').classList.toggle('open');
                    return;
                }

                const selectAllBtn = event.target.closest('.pfm-select-all');
                if (selectAllBtn) {
                    event.stopPropagation();
                    bulkUpdate(parseInt(selectAllBtn.dataset.productId, 10), allFinishIds);
                    return;
                }

                const resetBtn = event.target.closest('.pfm-clear-custom');
                if (resetBtn) {
                    event.stopPropagation();
                    bulkUpdate(parseInt(resetBtn.dataset.productId, 10), allFinishIds, true);
                    return;
                }

                const finishSelectAllBtn = event.target.closest('.pfm-finish-select-all');
                if (finishSelectAllBtn) {
                    event.stopPropagation();
                    bulkUpdateFinish(parseInt(finishSelectAllBtn.dataset.finishId, 10), productsData.map(p => p.id));
                    return;
                }

                const finishResetBtn = event.target.closest('.pfm-finish-reset');
                if (finishResetBtn) {
                    event.stopPropagation();
                    bulkUpdateFinish(parseInt(finishResetBtn.dataset.finishId, 10), []);
                }
            });

            productsContainer.addEventListener('change', function (event) {
                const checkbox = event.target.closest('.pfm-finish-checkbox');
                if (!checkbox || checkbox.disabled) {
                    return;
                }

                const cell = checkbox.closest('.pfm-finish-cell, .pfm-product-cell, .pfm-product-chip');
                if (cell) {
                    cell.classList.toggle('is-selected', checkbox.checked);
                }

                toggleFinish(
                    parseInt(checkbox.dataset.productId, 10),
                    parseInt(checkbox.dataset.finishId, 10),
                    checkbox.checked,
                    checkbox
                );
            });

            function toggleFinish(productId, finishId, selected, checkbox) {
                checkbox.disabled = true;
                const cell = checkbox.closest('.pfm-finish-cell, .pfm-product-cell, .pfm-product-chip');

                $.post('{{ route('admin.product-finish-manager.toggle') }}', {
                    _token: '{{ csrf_token() }}',
                    product_id: productId,
                    finish_id: finishId,
                    selected: selected ? 1 : 0,
                })
                    .done(function (response) {
                        if (response.status !== 'success') {
                            checkbox.checked = !selected;
                            if (cell) {
                                cell.classList.toggle('is-selected', checkbox.checked);
                            }
                            toastr.error(response.message || 'Update failed.');
                            return;
                        }

                        applyProductUpdate(productId, response.selected_finish_ids || [], response.has_custom_finishes);
                        toastr.success(response.message);
                    })
                    .fail(function (xhr) {
                        checkbox.checked = !selected;
                        if (cell) {
                            cell.classList.toggle('is-selected', checkbox.checked);
                        }
                        toastr.error((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Update failed.');
                    })
                    .always(function () {
                        checkbox.disabled = false;
                    });
            }

            function bulkUpdate(productId, targetFinishIds, resetDefault = false) {
                const payloadIds = resetDefault ? allFinishIds : targetFinishIds;

                $.post('{{ route('admin.product-finish-manager.sync') }}', {
                    _token: '{{ csrf_token() }}',
                    product_id: productId,
                    selected_finish_ids: payloadIds,
                })
                    .done(function (response) {
                        if (response.status !== 'success') {
                            toastr.error(response.message || 'Update failed.');
                            return;
                        }
                        applyProductUpdate(productId, response.selected_finish_ids || [], response.has_custom_finishes);
                        toastr.success(response.message);
                    })
                    .fail(function (xhr) {
                        toastr.error((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Update failed.');
                    });
            }

            function bulkUpdateFinish(finishId, selectedProductIds) {
                $.post('{{ route('admin.product-finish-manager.sync-finish-products') }}', {
                    _token: '{{ csrf_token() }}',
                    finish_id: finishId,
                    selected_product_ids: selectedProductIds,
                })
                    .done(function (response) {
                        if (response.status !== 'success') {
                            toastr.error(response.message || 'Update failed.');
                            return;
                        }
                        Object.keys(response.updated_products || {}).forEach(function (productId) {
                            const data = response.updated_products[productId];
                            applyProductUpdate(parseInt(productId, 10), data.selected_finish_ids, data.has_custom_finishes);
                        });
                        toastr.success(response.message);
                    })
                    .fail(function (xhr) {
                        toastr.error((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Update failed.');
                    });
            }

            function applyProductUpdate(productId, selectedFinishIds, hasCustomFinishes) {
                const product = productsData.find(function (p) { return Number(p.id) === Number(productId); });
                if (product) {
                    product.selected_finish_ids = selectedFinishIds;
                    product.has_custom_finishes = hasCustomFinishes;
                }
                updateProductSelection(productId, selectedFinishIds, hasCustomFinishes);
                updateFinishSelection(productId, selectedFinishIds);
            }

            function updateFinishSelection(productId, selectedFinishIds) {
                const selectedSet = new Set((selectedFinishIds || []).map(Number));
                productsContainer.querySelectorAll(`.pfm-finish-checkbox[data-product-id="${productId}"]`).forEach(function (checkbox) {
                    const finishId = parseInt(checkbox.dataset.finishId, 10);
                    const isSelected = selectedSet.has(finishId);
                    checkbox.checked = isSelected;
                    const cell = checkbox.closest('.pfm-finish-cell, .pfm-product-cell, .pfm-product-chip');
                    if (cell) {
                        cell.classList.toggle('is-selected', isSelected);
                    }
                });

                productsContainer.querySelectorAll('.pfm-finish-row[data-finish-id]').forEach(function (block) {
                    const finishId = parseInt(block.dataset.finishId, 10);
                    const total = productsData.length;
                    let count = 0;
                    productsData.forEach(function (p) {
                        if ((p.selected_finish_ids || []).map(Number).includes(finishId)) {
                            count++;
                        }
                    });
                    const countEl = block.querySelector('.pfm-finish-count');
                    if (countEl) {
                        countEl.textContent = `${count}/${total}`;
                    }
                });
            }

            function syncCellStates(card, selectedFinishIds) {
                const selectedSet = new Set((selectedFinishIds || []).map(Number));
                card.querySelectorAll('.pfm-finish-cell').forEach(function (cell) {
                    const checkbox = cell.querySelector('.pfm-finish-checkbox');
                    if (!checkbox) {
                        return;
                    }
                    const finishId = parseInt(checkbox.dataset.finishId, 10);
                    const isSelected = selectedSet.has(finishId);
                    checkbox.checked = isSelected;
                    cell.classList.toggle('is-selected', isSelected);
                });
            }

            function updateProductSelection(productId, selectedFinishIds, hasCustomFinishes) {
                const card = productsContainer.querySelector(`.pfm-product-card[data-product-id="${productId}"]`);
                if (!card) {
                    return;
                }

                syncCellStates(card, selectedFinishIds);

                const badge = card.querySelector('.pfm-badge');
                if (badge) {
                    badge.className = `pfm-badge ${hasCustomFinishes ? 'pfm-badge-custom' : 'pfm-badge-default'}`;
                    badge.textContent = hasCustomFinishes ? 'Custom finishes' : 'All finishes (default)';
                }
            }

            function escapeHtml(value) {
                return String(value || '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
            }
        });
    </script>
@stop
