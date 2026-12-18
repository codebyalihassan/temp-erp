@extends('voyager::master')

@section('page_title', 'Unique Sizes by Product')

@section('css')
<style>
    .unique-sizes-wrap {
        max-width: 1200px;
        margin: 0 auto;
        padding: 24px 20px;
        font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
    }
    .unique-sizes-title {
        font-size: 1.5rem;
        font-weight: 600;
        color: #1a1a2e;
        margin-bottom: 8px;
        letter-spacing: -0.02em;
    }
    .unique-sizes-meta {
        font-size: 0.875rem;
        color: #64748b;
        margin-bottom: 20px;
    }
    .unique-sizes-actions {
        margin-bottom: 24px;
        display: flex;
        align-items: center;
        gap: 16px;
        flex-wrap: wrap;
    }
    .btn-print {
        background: #2563eb;
        color: #fff;
        border: none;
        padding: 10px 20px;
        border-radius: 8px;
        font-weight: 500;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        box-shadow: 0 1px 3px rgba(37, 99, 235, 0.3);
    }
    .btn-print:hover { background: #1d4ed8; color: #fff; }
    .mode-tabs {
        display: flex;
        gap: 4px;
        background: #f1f5f9;
        padding: 4px;
        border-radius: 10px;
    }
    .mode-tabs label {
        padding: 8px 16px;
        border-radius: 8px;
        font-size: 0.875rem;
        font-weight: 500;
        cursor: pointer;
        color: #64748b;
        transition: all 0.2s;
    }
    .mode-tabs input { display: none; }
    .mode-tabs input:checked + label {
        background: #fff;
        color: #1e293b;
        box-shadow: 0 1px 2px rgba(0,0,0,0.06);
    }
    .product-card {
        background: #fff;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        overflow: hidden;
        margin-bottom: 24px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.06);
    }
    .product-card:last-child { margin-bottom: 0; }
    .product-card-header {
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
        color: #fff;
        padding: 16px 20px;
        font-weight: 600;
        font-size: 1.1rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
    }
    .product-card-header .product-name { letter-spacing: -0.01em; }
    .product-card-header .product-id {
        font-size: 0.8rem;
        opacity: 0.85;
        font-weight: 500;
    }
    .product-card-header .product-header-right {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .btn-collapse {
        background: rgba(255,255,255,0.2);
        color: #fff;
        border: 1px solid rgba(255,255,255,0.4);
        padding: 4px 10px;
        border-radius: 6px;
        font-size: 0.75rem;
        font-weight: 500;
        cursor: pointer;
        white-space: nowrap;
    }
    .btn-collapse:hover {
        background: rgba(255,255,255,0.3);
        color: #fff;
    }
    .product-card.collapsed .product-card-body { display: none; }
    .product-card-body { padding: 20px; }
    .sizes-block { margin-bottom: 24px; }
    .sizes-block:last-child { margin-bottom: 0; }
    .sizes-block-title {
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
        margin-bottom: 10px;
    }
    .sizes-table-wrap {
        overflow-x: auto;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        background: #fff;
    }
    .sizes-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.9375rem;
    }
    .sizes-table thead {
        background: #f8fafc;
        border-bottom: 2px solid #e2e8f0;
    }
    .sizes-table th {
        text-align: left;
        padding: 10px 14px;
        font-weight: 600;
        color: #334155;
    }
    .sizes-table th.col-orders { text-align: right; width: 120px; }
    .sizes-table td {
        padding: 10px 14px;
        border-bottom: 1px solid #f1f5f9;
        color: #475569;
    }
    .sizes-table tbody tr:last-child td { border-bottom: none; }
    .sizes-table tbody tr:hover { background: #f8fafc; }
    .sizes-table .size-cell { font-family: ui-monospace, monospace; }
    .sizes-table .orders-cell { text-align: right; font-weight: 600; color: #0f172a; }
    .unique-sizes-empty {
        text-align: center;
        padding: 48px 24px;
        color: #64748b;
        font-size: 1rem;
    }
    .unique-sizes-filters {
        display: flex;
        align-items: center;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 20px;
        padding: 16px;
        background: #f8fafc;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
    }
    .unique-sizes-filters label {
        font-size: 0.875rem;
        font-weight: 500;
        color: #475569;
    }
    .unique-sizes-filters select {
        min-width: 140px;
        padding: 8px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        font-size: 0.875rem;
        background: #fff;
    }
    .mode-exact-only .sizes-block.rounded,
    .mode-rounded-only .sizes-block.exact { display: none !important; }
    @media print {
        body * { visibility: hidden; }
        .unique-sizes-print-area,
        .unique-sizes-print-area * { visibility: visible; }
        .unique-sizes-print-area {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            padding: 0;
            margin: 0;
            background: #fff;
        }
        .unique-sizes-actions { display: none !important; }
        .unique-sizes-filters { display: none !important; }
        .btn-collapse { display: none !important; }
        .product-card {
            break-inside: avoid;
            page-break-inside: avoid;
            border: 1px solid #d1d5db;
            box-shadow: none;
            margin-bottom: 20px;
        }
        .product-card-header {
            background: #1e293b !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .mode-tabs { display: none !important; }
        .sizes-block { display: block !important; }
        .sizes-table th, .sizes-table td { border: 1px solid #e5e7eb; }
        .sizes-table thead { background: #f3f4f6 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    }
</style>
@endsection

@section('page_header')
    <div class="row" style="padding-bottom: 0">
        <div class="col-md-12">
            <p class="page-title">
                <i class="voyager-list"></i> Unique Sizes by Product
            </p>
        </div>
    </div>
@endsection

@section('content')
    <div class="container-fluid unique-sizes-print-area">
        <div class="unique-sizes-wrap">
            <h1 class="unique-sizes-title">Unique Sizes by Product</h1>
            <p class="unique-sizes-meta">Generated on {{ now()->format('F j, Y \a\t g:i A') }}</p>

            <form method="get" action="{{ request()->url() }}" class="unique-sizes-filters no-print" id="unique-sizes-filter-form">
                <label for="filter-year">Year</label>
                <select name="year" id="filter-year">
                    <option value="">All years</option>
                    @foreach($years ?? [] as $y)
                        <option value="{{ $y }}" {{ (isset($selectedYear) && $selectedYear == $y) ? 'selected' : '' }}>{{ $y }}</option>
                    @endforeach
                </select>
                <label for="filter-product">Product</label>
                <select name="product" id="filter-product">
                    <option value="">All products</option>
                    @foreach($products ?? [] as $id => $label)
                        <option value="{{ $id }}" {{ (isset($selectedProduct) && $selectedProduct == $id) ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </form>

            <div class="unique-sizes-actions">
                <button type="button" class="btn-print" onclick="window.print();">
                    <i class="voyager-print"></i> Print
                </button>
                <div class="mode-tabs">
                    <input type="radio" name="size-mode" id="mode-both" value="both" checked>
                    <label for="mode-both">Both</label>
                    <input type="radio" name="size-mode" id="mode-exact" value="exact">
                    <label for="mode-exact">Exact dimensions</label>
                    <input type="radio" name="size-mode" id="mode-rounded" value="rounded">
                    <label for="mode-rounded">Rounded (2 decimals)</label>
                </div>
            </div>

            @if(empty($report))
                <div class="product-card">
                    <div class="unique-sizes-empty">No order details with dimensions found.</div>
                </div>
            @else
                @foreach($report as $item)
                    @php
                        $product = $item['product'];
                        $productLabel = $product ? (optional($product)->img_name ?? optional($product)->name ?? 'Product #' . $product->id) : 'Unknown product';
                    @endphp
                    <div class="product-card" data-product-card>
                        <div class="product-card-header">
                            <span class="product-name">{{ $productLabel }}</span>
                            <span class="product-header-right">
                                <span class="product-id">
                                    @if($product)
                                        {{-- ID: {{ $product->id }} · --}}
                                    @endif
                                    No. of sizes: {{ count($item['exact']) }} (exact), {{ count($item['rounded']) }} (rounded)
                                </span>
                                <button type="button" class="btn-collapse" data-collapse-toggle aria-label="Collapse">Collapse</button>
                            </span>
                        </div>
                        <div class="product-card-body">
                            <div class="sizes-block exact">
                                <div class="sizes-block-title">Exact dimensions (unique)</div>
                                <div class="sizes-table-wrap">
                                    <table class="sizes-table">
                                        <thead>
                                            <tr>
                                                <th>Size</th>
                                                <th class="col-orders">No. of orders</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($item['exact'] as $size => $count)
                                                <tr>
                                                    <td class="size-cell">{{ $size }}</td>
                                                    <td class="orders-cell">{{ number_format($count) }}</td>
                                                </tr>
                                            @empty
                                                <tr><td colspan="2" style="color:#64748b;">—</td></tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <div class="sizes-block rounded">
                                <div class="sizes-block-title">Rounded to 2 decimals (unique)</div>
                                <div class="sizes-table-wrap">
                                    <table class="sizes-table">
                                        <thead>
                                            <tr>
                                                <th>Size</th>
                                                <th class="col-orders">No. of orders</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($item['rounded'] as $size => $count)
                                                <tr>
                                                    <td class="size-cell">{{ $size }}</td>
                                                    <td class="orders-cell">{{ number_format($count) }}</td>
                                                </tr>
                                            @empty
                                                <tr><td colspan="2" style="color:#64748b;">—</td></tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            @endif
        </div>
    </div>
@endsection

@section('javascript')
<script>
(function() {
    var wrap = document.querySelector('.unique-sizes-wrap');
    if (!wrap) return;

    // Instant filter on change (no Apply button)
    var form = document.getElementById('unique-sizes-filter-form');
    var filterYear = document.getElementById('filter-year');
    var filterProduct = document.getElementById('filter-product');
    if (form && filterYear) filterYear.addEventListener('change', function() { form.submit(); });
    if (form && filterProduct) filterProduct.addEventListener('change', function() { form.submit(); });

    var both = document.getElementById('mode-both');
    var exact = document.getElementById('mode-exact');
    var rounded = document.getElementById('mode-rounded');
    function updateMode() {
        wrap.classList.remove('mode-exact-only', 'mode-rounded-only');
        if (exact && exact.checked) wrap.classList.add('mode-exact-only');
        if (rounded && rounded.checked) wrap.classList.add('mode-rounded-only');
    }
    if (both) both.addEventListener('change', updateMode);
    if (exact) exact.addEventListener('change', updateMode);
    if (rounded) rounded.addEventListener('change', updateMode);

    // Collapse / Expand per product card
    wrap.querySelectorAll('[data-collapse-toggle]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var card = this.closest('[data-product-card]');
            if (!card) return;
            var isCollapsed = card.classList.toggle('collapsed');
            this.textContent = isCollapsed ? 'Expand' : 'Collapse';
            this.setAttribute('aria-label', isCollapsed ? 'Expand' : 'Collapse');
        });
    });
})();
</script>
@endsection
