@extends('voyager::master')

@php
    $formatQty = function ($value) {
        $number = (float) $value;

        if (abs($number - round($number)) < 0.0001) {
            return number_format($number, 0);
        }

        return rtrim(rtrim(number_format($number, 2, '.', ''), '0'), '.');
    };

    $formatAmount = function ($value, $decimals = 4) {
        return number_format((float) $value, $decimals);
    };

    $prettyTable = function ($table) {
        if (preg_match('/^dulux_(\d{4})_(\d{2})$/', (string) $table, $matches)) {
            return date('M Y', mktime(0, 0, 0, (int) $matches[2], 1, (int) $matches[1]));
        }

        return $table;
    };

    $poType = $poType ?? ($nonNumericPo ? 'non_numeric' : 'all');
    $productType = $productType ?? (!empty($runningMeterProducts) ? 'running_meter' : 'all');
    $verificationFilter = $verificationFilter ?? 'all';
    $rowType = $rowType ?? 'all';
    $categoryFilter = (string) ($categoryFilter ?? 'all');
    $searchDimensions = trim((string) ($searchDimensions ?? ''));
    $categoryCounts = $categoryCounts ?? [];
    $filterCounts = $filterCounts ?? [];
    $hasActiveFilters = $searchPo !== ''
        || $searchDimensions !== ''
        || $selectedTable !== 'all'
        || $poType !== 'all'
        || $productType !== 'all'
        || $verificationFilter !== 'all'
        || $rowType !== 'all'
        || $categoryFilter !== 'all'
        || !empty($advancedFilters);
    $filterReturnFields = [
        'return_table' => $selectedTable,
        'return_po' => $searchPo,
        'return_dimensions' => $searchDimensions,
        'return_po_type' => $poType,
        'return_product_type' => $productType,
        'return_verification' => $verificationFilter,
        'return_row_type' => $rowType,
        'return_subcategory' => $categoryFilter,
    ];
    $poTypeOptions = [
        'all' => 'All',
        'numeric' => 'Numeric',
        'non_numeric' => 'Non-numeric',
    ];
    $productTypeOptions = [
        'all' => 'All',
        'running_meter' => 'Running meter',
        'non_running_meter' => 'Non running meter',
    ];
    $verificationOptions = [
        'all' => 'All',
        'verified' => 'Verified',
        'unverified' => 'Unverified',
    ];
    $rowTypeOptions = [
        'all' => 'All',
        'split' => 'Split',
        'combined' => 'Combined',
        'running_meter_updated' => 'Qty updated',
    ];
@endphp

@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0">
            <div class="col-md-12">
                <p class="page-title">
                    <i class="voyager-dollar"></i>
                    DULUX Order Pricing
                </p>
            </div>
        </div>
    </div>
@stop

@section('css')
    <style>
        .dulux-page { color: #1e293b; }
        .dulux-page .alert { border-radius: 10px; border: 0; box-shadow: 0 8px 20px rgba(15, 23, 42, .06); }
        .dulux-hero,
        .dulux-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, .05);
            margin-bottom: 18px;
        }
        .dulux-hero {
            display: flex;
            justify-content: space-between;
            gap: 18px;
            align-items: flex-start;
            padding: 20px 22px;
            background: linear-gradient(135deg, #0f766e 0%, #115e59 55%, #0f172a 100%);
            color: #fff;
            border: 0;
        }
        .dulux-hero h2 {
            margin: 0 0 6px;
            font-size: 24px;
            font-weight: 700;
            color: #fff;
        }
        .dulux-hero p { margin: 0; color: rgba(255,255,255,.82); font-size: 13px; }
        .dulux-hero-actions { display: flex; flex-wrap: wrap; gap: 8px; justify-content: flex-end; }
        .dulux-hero .form-inline { display: inline-flex; align-items: center; gap: 8px; margin: 0; }
        .dulux-hero select.form-control {
            height: 36px;
            border-radius: 8px;
            border: 0;
            min-width: 210px;
        }
        .dulux-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 36px;
            padding: 0 14px;
            border-radius: 8px;
            border: 0;
            font-weight: 600;
            font-size: 13px;
            line-height: 1;
            box-shadow: none;
        }
        .dulux-btn i { font-size: 14px; }
        .dulux-btn-light { background: rgba(255,255,255,.14); color: #fff; }
        .dulux-btn-light:hover { background: rgba(255,255,255,.22); color: #fff; }
        .dulux-btn-success { background: #10b981; color: #fff; }
        .dulux-btn-success:hover { background: #059669; color: #fff; }
        .dulux-btn-warning { background: #f59e0b; color: #111827; }
        .dulux-btn-warning:hover { background: #d97706; color: #111827; }
        .dulux-btn-info { background: #0ea5e9; color: #fff; }
        .dulux-btn-info:hover { background: #0284c7; color: #fff; }
        .dulux-btn-primary { background: #0f766e; color: #fff; }
        .dulux-btn-primary:hover { background: #0d9488; color: #fff; }
        .dulux-btn-ghost {
            background: #fff;
            color: #334155;
            border: 1px solid #cbd5e1;
        }
        .dulux-btn-ghost:hover { background: #f8fafc; color: #0f172a; }
        .dulux-btn-danger { background: #ef4444; color: #fff; }
        .dulux-btn-sm { height: 32px; padding: 0 10px; font-size: 12px; }
        .dulux-page .btn { margin-right: 0; }
        .dulux-hero .form-control { margin: 0; }
        #duluxLogModal .modal-content,
        #duluxSplitModal .modal-content,
        #duluxRunningMeterModal .modal-content,
        #duluxPricingFilesModal .modal-content {
            border-radius: 14px;
            overflow: hidden;
            border: 0;
            box-shadow: 0 20px 50px rgba(15, 23, 42, .2);
        }
        #duluxLogModal .modal-header,
        #duluxSplitModal .modal-header,
        #duluxRunningMeterModal .modal-header,
        #duluxPricingFilesModal .modal-header {
            background: #0f766e;
            color: #fff;
            border: 0;
        }
        #duluxLogModal .modal-title,
        #duluxSplitModal .modal-title,
        #duluxRunningMeterModal .modal-title,
        #duluxPricingFilesModal .modal-title { color: #fff; }
        #duluxLogModal .close,
        #duluxSplitModal .close,
        #duluxRunningMeterModal .close,
        #duluxPricingFilesModal .close { color: #fff; opacity: .85; }
        .dulux-card-body { padding: 18px 20px 20px; }
        .dulux-card-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 16px;
        }
        .dulux-card-head h3 {
            margin: 0;
            font-size: 16px;
            font-weight: 700;
            color: #0f172a;
        }
        .dulux-card-head span { color: #64748b; font-size: 12px; }
        .dulux-filter-grid {
            display: grid;
            grid-template-columns: minmax(200px, 260px) minmax(220px, 320px) minmax(220px, 1fr);
            gap: 12px;
            align-items: end;
            margin-bottom: 16px;
        }
        .dulux-field label {
            display: block;
            margin-bottom: 6px;
            font-size: 12px;
            font-weight: 700;
            color: #475569;
            letter-spacing: .02em;
            text-transform: uppercase;
        }
        .dulux-field .form-control,
        .dulux-filter-row .form-control {
            height: 38px;
            border-radius: 10px;
            border-color: #dbe3ee;
            box-shadow: none;
        }
        .dulux-field .form-control:focus,
        .dulux-filter-row .form-control:focus {
            border-color: #14b8a6;
            box-shadow: 0 0 0 3px rgba(20, 184, 166, .15);
        }
        .dulux-filter-actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .dulux-seg-groups {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 14px;
        }
        .dulux-seg-label {
            display: block;
            margin-bottom: 7px;
            font-size: 12px;
            font-weight: 700;
            color: #475569;
            text-transform: uppercase;
        }
        .dulux-seg {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 6px;
        }
        .dulux-seg-item {
            margin: 0;
            font-weight: 600;
            cursor: pointer;
        }
        .dulux-seg-item input { display: none; }
        .dulux-seg-item span {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            min-height: 30px;
            padding: 0 10px;
            border-radius: 8px;
            color: #475569;
            font-size: 12px;
            background: transparent;
        }
        .dulux-seg-item em {
            font-style: normal;
            background: #e2e8f0;
            color: #334155;
            border-radius: 999px;
            padding: 1px 6px;
            font-size: 10px;
            font-weight: 700;
        }
        .dulux-seg-item.is-on span {
            background: #0f766e;
            color: #fff;
        }
        .dulux-seg-item.is-on em { background: rgba(255,255,255,.2); color: #fff; }
        .dulux-advanced { margin-top: 4px; }
        .dulux-filter-row {
            display: flex;
            gap: 8px;
            align-items: center;
            margin-bottom: 8px;
            flex-wrap: wrap;
        }
        .dulux-stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 18px;
        }
        .dulux-stat {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 14px 16px;
            box-shadow: 0 8px 20px rgba(15, 23, 42, .04);
        }
        .dulux-stat b {
            display: block;
            font-size: 22px;
            line-height: 1.15;
            color: #0f172a;
            margin-bottom: 4px;
        }
        .dulux-stat span { color: #64748b; font-size: 12px; font-weight: 600; }
        .dulux-stat.is-teal b { color: #0f766e; }
        .dulux-stat.is-amber b { color: #c2410c; }
        .dulux-stat.is-green b { color: #15803d; }
        .dulux-stat.is-slate b { color: #334155; }
        .dulux-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 12px;
        }
        .dulux-toolbar-left,
        .dulux-toolbar-right { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .dulux-count {
            color: #64748b;
            font-size: 12px;
            font-weight: 600;
            background: #f1f5f9;
            border-radius: 999px;
            padding: 6px 10px;
        }
        .dulux-page .table-responsive {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            overflow: hidden;
        }
        .dulux-page table.dataTable,
        .dulux-page table.table {
            margin: 0 !important;
            font-size: 12px;
        }
        .dulux-page table thead th {
            background: #f8fafc;
            color: #334155;
            font-weight: 700;
            border-bottom: 1px solid #e2e8f0 !important;
            white-space: nowrap;
        }
        .dulux-page #dulux-order-pricing-table tbody tr.is-verified { background: #f0fdf4; }
        .dulux-page #dulux-order-pricing-table tbody tr.is-running { box-shadow: inset 3px 0 0 #f59e0b; }
        .dulux-page #dulux-order-pricing-table tbody tr.is-split { box-shadow: inset 3px 0 0 #0ea5e9; }
        .dulux-page #dulux-order-pricing-table tbody tr.is-verified.is-running,
        .dulux-page #dulux-order-pricing-table tbody tr.is-verified.is-split { background: #f0fdf4; }
        .dulux-po { font-weight: 700; color: #0f172a; }
        .dulux-po-meta { color: #64748b; font-size: 11px; margin-top: 2px; }
        .dulux-usd-unit-cost {
            color: #2563eb;
            font-weight: 700;
            margin-left: 4px;
            white-space: nowrap;
        }
        .dulux-badges { display: flex; flex-wrap: wrap; gap: 4px; }
        .dulux-badge {
            display: inline-flex;
            align-items: center;
            border-radius: 999px;
            padding: 3px 8px;
            font-size: 11px;
            font-weight: 700;
            line-height: 1.2;
        }
        .dulux-badge-ok { background: #dcfce7; color: #166534; }
        .dulux-badge-muted { background: #e2e8f0; color: #475569; }
        .dulux-badge-warn { background: #ffedd5; color: #9a3412; }
        .dulux-badge-info { background: #e0f2fe; color: #075985; }
        .dulux-actions { display: flex; flex-wrap: wrap; gap: 4px; }
        .dulux-actions .btn,
        .dulux-actions form { margin: 0; }
        .dulux-actions .btn {
            border-radius: 7px;
            font-weight: 600;
        }
        .dulux-empty {
            padding: 28px 12px;
            color: #64748b;
            text-align: center;
        }
        .dulux-page .dataTables_wrapper .dataTables_filter input,
        .dulux-page .dataTables_wrapper .dataTables_length select {
            border-radius: 8px;
            border-color: #dbe3ee;
            height: 32px;
        }
        .dulux-page .dataTables_wrapper .dataTables_paginate .paginate_button.current {
            background: #0f766e !important;
            color: #fff !important;
            border: 0 !important;
            border-radius: 6px;
        }
        .dulux-ajax-content {
            position: relative;
            min-height: 180px;
        }
        .dulux-loading-overlay {
            display: none;
            position: absolute;
            inset: 0;
            z-index: 50;
            align-items: flex-start;
            justify-content: center;
            padding-top: 90px;
            border-radius: 14px;
            background: rgba(248, 250, 252, 0.82);
            backdrop-filter: blur(1px);
        }
        .dulux-ajax-content.is-loading .dulux-loading-overlay {
            display: flex;
        }
        .dulux-browse-ajax-content.is-loading {
            pointer-events: none;
        }
        .dulux-loading-box {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 12px 18px;
            border: 1px solid #dbe3ee;
            border-radius: 10px;
            background: #fff;
            color: #334155;
            font-weight: 700;
            box-shadow: 0 8px 25px rgba(15, 23, 42, 0.12);
        }
        .dulux-loading-spinner {
            width: 18px;
            height: 18px;
            border: 2px solid #ccfbf1;
            border-top-color: #0f766e;
            border-radius: 50%;
            animation: dulux-spin 0.7s linear infinite;
        }
        @keyframes dulux-spin {
            to { transform: rotate(360deg); }
        }
        @media (max-width: 1200px) {
            .dulux-seg-groups,
            .dulux-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .dulux-filter-grid { grid-template-columns: 1fr; }
            .dulux-hero { flex-direction: column; }
        }
        @media (max-width: 767px) {
            .dulux-seg-groups,
            .dulux-stats { grid-template-columns: 1fr; }
        }
    </style>
@stop

@section('content')
    <div class="page-content browse container-fluid dulux-page">
        <div id="dulux-browse-ajax-content" class="dulux-browse-ajax-content {{ $deferBrowseData ? 'is-loading' : '' }}" aria-busy="{{ $deferBrowseData ? 'true' : 'false' }}">
        <div class="row">
            <div class="col-md-12">
                @if (session('dulux_import_error'))
                    <div class="alert alert-danger">{{ session('dulux_import_error') }}</div>
                @endif

                @if (session('dulux_combine_error'))
                    <div class="alert alert-danger">{{ session('dulux_combine_error') }}</div>
                @endif

                @if (session('dulux_split_error'))
                    <div class="alert alert-danger">{{ session('dulux_split_error') }}</div>
                @endif

                @if (session('dulux_split_result'))
                    <div class="alert alert-success">{{ session('dulux_split_result') }}</div>
                @endif

                @if (session('dulux_running_meter_error'))
                    <div class="alert alert-danger">{{ session('dulux_running_meter_error') }}</div>
                @endif

                @if (session('dulux_running_meter_result'))
                    <div class="alert alert-success">{{ session('dulux_running_meter_result') }}</div>
                @endif

                @if (session('dulux_verify_result'))
                    <div class="alert alert-success">{{ session('dulux_verify_result') }}</div>
                @endif

                @if (session('dulux_combine_result'))
                    <div class="alert alert-success">
                        DULUX combines updated: {{ number_format(session('dulux_combine_result.rows')) }} rows from
                        {{ number_format(session('dulux_combine_result.tables')) }} monthly tables using RMB/USD rate {{ session('dulux_combine_result.rate') }}.
                    </div>
                @endif

                @if (session('dulux_import_results'))
                    <div class="dulux-card">
                        <div class="dulux-card-body">
                            <div class="dulux-card-head">
                                <h3>Last import result</h3>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-condensed table-bordered" style="margin-bottom: 0;">
                                    <thead>
                                        <tr>
                                            <th>File</th>
                                            <th>Table</th>
                                            <th>Status</th>
                                            <th class="text-right">Raw Rows</th>
                                            <th class="text-right">Merged POs</th>
                                            <th class="text-right">Skipped</th>
                                            <th>Mapped Columns</th>
                                            <th>Message</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach (session('dulux_import_results') as $result)
                                            <tr>
                                                <td>{{ $result['file'] }}</td>
                                                <td><code>{{ $result['table'] }}</code></td>
                                                <td>
                                                    @if ($result['status'] === 'imported')
                                                        <span class="dulux-badge dulux-badge-ok">Imported</span>
                                                    @else
                                                        <span class="dulux-badge dulux-badge-warn">Failed</span>
                                                    @endif
                                                </td>
                                                <td class="text-right">{{ number_format($result['raw_rows']) }}</td>
                                                <td class="text-right">{{ number_format($result['merged_rows']) }}</td>
                                                <td class="text-right">{{ number_format($result['skipped_rows']) }}</td>
                                                <td style="font-size: 12px;">
                                                    @if (!empty($result['mapped_columns']))
                                                        PO: {{ $result['mapped_columns']['po'] ?? 'N/A' }},
                                                        Qty: {{ $result['mapped_columns']['qty'] ?? 'N/A' }},
                                                        Unit: {{ $result['mapped_columns']['unit_cost'] ?? 'N/A' }},
                                                        Total: {{ $result['mapped_columns']['total'] ?? 'N/A' }}
                                                    @else
                                                        N/A
                                                    @endif
                                                </td>
                                                <td>{{ $result['message'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                @endif

                <div class="dulux-hero">
                    <div>
                        <h2>Pricing workspace</h2>
                        <p>Import monthly files, filter running meter and verification status, then split or update rows before combining totals. RMB/USD {{ $usdRate }}.</p>
                    </div>
                    <div class="dulux-hero-actions">
                        <form method="post" action="{{ route('admin.dulux-order-pricing.import') }}"
                            class="form-inline"
                            onsubmit="return confirm('Are you sure you want to import the selected DULUX file(s)?');">
                            @csrf
                            <select name="file" class="form-control">
                                <option value="all">All files in public/dulux</option>
                                @foreach ($sourceFiles as $file)
                                    <option value="{{ $file['name'] }}">
                                        {{ $file['name'] }} -> {{ $prettyTable($file['table']) }}
                                    </option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn dulux-btn dulux-btn-success">
                                <i class="voyager-upload"></i> Import
                            </button>
                        </form>
                        <form method="post" action="{{ route('admin.dulux-order-pricing.update-combines') }}"
                            class="form-inline"
                            onsubmit="return confirm('Are you sure you want to rebuild all DULUX combines?');">
                            @csrf
                            <button type="submit" class="btn dulux-btn dulux-btn-warning">
                                <i class="voyager-refresh"></i> Update Combines
                            </button>
                        </form>
                        <a href="{{ route('admin.dulux-order-pricing.download-pricing-data', array_filter([
                            'product_id' => ($categoryFilter ?? 'all') !== 'all' ? $categoryFilter : null,
                        ])) }}" class="btn dulux-btn dulux-btn-info" id="dulux-download-data-btn">
                            <i class="voyager-download"></i> Download Data
                        </a>
                        <a href="{{ route('admin.dulux-order-pricing.china-ledger') }}" class="btn dulux-btn dulux-btn-light">
                            <i class="voyager-book"></i> China Ledger
                        </a>
                        <button type="button" class="btn dulux-btn dulux-btn-primary" data-toggle="modal" data-target="#duluxPricingFilesModal">
                            <i class="voyager-download"></i> Download Pricing Files
                        </button>
                    </div>
                </div>

                <div id="dulux-ajax-content" class="dulux-ajax-content {{ $deferBrowseData ? 'is-loading' : '' }}" aria-busy="{{ $deferBrowseData ? 'true' : 'false' }}">
                    <div class="dulux-loading-overlay" role="status" aria-live="polite">
                        <div class="dulux-loading-box">
                            <span class="dulux-loading-spinner" aria-hidden="true"></span>
                            <span class="dulux-loading-text">Loading DULUX pricing data...</span>
                        </div>
                    </div>

                <div class="dulux-card">
                    <div class="dulux-card-body">
                        <form method="get" action="{{ route('admin.dulux-order-pricing.index') }}" id="dulux-filter-form">
                            <div class="dulux-card-head">
                                <div>
                                    <h3>Filters</h3>
                                    <span>Filter by product sub category on the order number, or use the chips for running meter, verified, split and combined rows.</span>
                                </div>
                                <div class="dulux-filter-actions">
                                    <button type="button" class="btn dulux-btn dulux-btn-ghost" id="add-dulux-filter">
                                        <i class="voyager-plus"></i> Add column filter
                                    </button>
                                    @if ($hasActiveFilters)
                                        <a href="{{ route('admin.dulux-order-pricing.index') }}" class="btn dulux-btn dulux-btn-ghost dulux-ajax-reset">Reset</a>
                                    @endif
                                    <button type="submit" class="btn dulux-btn dulux-btn-primary">
                                        <i class="voyager-search"></i> Apply
                                    </button>
                                </div>
                            </div>

                            <div class="dulux-filter-grid">
                                <div class="dulux-field">
                                    <label for="dulux-table-filter">Table</label>
                                    <select name="table" id="dulux-table-filter" class="form-control">
                                        <option value="all" @if ($selectedTable === 'all') selected @endif>All imported tables</option>
                                        @foreach ($tables as $table)
                                            <option value="{{ $table }}" @if ($selectedTable === $table) selected @endif>
                                                {{ $prettyTable($table) }} ({{ $table }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="dulux-field">
                                    <label for="dulux-category-filter">Sub category</label>
                                    <select name="subcategory" id="dulux-category-filter" class="form-control">
                                        <option value="all" @if ($categoryFilter === 'all') selected @endif>All sub categories</option>
                                        @foreach ($pricingFileTypes as $fileType)
                                            @php
                                                $subcategoryGroup = ($pricingSubcategories ?? collect())->where('type', $fileType->id);
                                            @endphp
                                            @if ($subcategoryGroup->isNotEmpty())
                                                <optgroup label="{{ $fileType->name }}">
                                                    @foreach ($subcategoryGroup as $subcategory)
                                                        <option value="{{ $subcategory->id }}" @if ($categoryFilter === (string) $subcategory->id) selected @endif>
                                                            {{ $subcategory->img_name }} — {{ number_format((int) ($categoryCounts[$subcategory->id] ?? 0)) }}
                                                        </option>
                                                    @endforeach
                                                </optgroup>
                                            @endif
                                        @endforeach
                                        @php
                                            $listedTypeIds = $pricingFileTypes->pluck('id')->map(function ($id) {
                                                return (int) $id;
                                            })->all();
                                            $otherSubcategories = ($pricingSubcategories ?? collect())->filter(function ($subcategory) use ($listedTypeIds) {
                                                return !in_array((int) $subcategory->type, $listedTypeIds, true);
                                            });
                                        @endphp
                                        @if ($otherSubcategories->isNotEmpty())
                                            <optgroup label="Other">
                                                @foreach ($otherSubcategories as $subcategory)
                                                    <option value="{{ $subcategory->id }}" @if ($categoryFilter === (string) $subcategory->id) selected @endif>
                                                        {{ $subcategory->img_name }} — {{ number_format((int) ($categoryCounts[$subcategory->id] ?? 0)) }}
                                                    </option>
                                                @endforeach
                                            </optgroup>
                                        @endif
                                    </select>
                                </div>
                                <div class="dulux-field">
                                    <label for="dulux-po-filter">Search order / PO</label>
                                    <input type="text" name="po" id="dulux-po-filter" value="{{ $searchPo }}" class="form-control" placeholder="Search by PO or order text">
                                </div>
                                <div class="dulux-field">
                                    <label for="dulux-dimensions-filter">Dimensions</label>
                                    <input type="text" name="dimensions" id="dulux-dimensions-filter" value="{{ $searchDimensions }}" class="form-control" placeholder="Exact, e.g. 4 x 6">
                                </div>
                            </div>

                            <div class="dulux-seg-groups">
                                <div>
                                    <span class="dulux-seg-label">PO type</span>
                                    <div class="dulux-seg">
                                        @foreach ($poTypeOptions as $value => $label)
                                            <label class="dulux-seg-item {{ $poType === $value ? 'is-on' : '' }}">
                                                <input type="radio" name="po_type" value="{{ $value }}" @if ($poType === $value) checked @endif>
                                                <span>{{ $label }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                                <div>
                                    <span class="dulux-seg-label">Product</span>
                                    <div class="dulux-seg">
                                        @foreach ($productTypeOptions as $value => $label)
                                            <label class="dulux-seg-item {{ $productType === $value ? 'is-on' : '' }}">
                                                <input type="radio" name="product_type" value="{{ $value }}" @if ($productType === $value) checked @endif>
                                                <span>
                                                    {{ $label }}
                                                    @if ($value !== 'all')
                                                        <em>{{ number_format((int) ($filterCounts[$value] ?? 0)) }}</em>
                                                    @endif
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                                <div>
                                    <span class="dulux-seg-label">Status</span>
                                    <div class="dulux-seg">
                                        @foreach ($verificationOptions as $value => $label)
                                            <label class="dulux-seg-item {{ $verificationFilter === $value ? 'is-on' : '' }}">
                                                <input type="radio" name="verification" value="{{ $value }}" @if ($verificationFilter === $value) checked @endif>
                                                <span>
                                                    {{ $label }}
                                                    @if ($value !== 'all')
                                                        <em>{{ number_format((int) ($filterCounts[$value] ?? 0)) }}</em>
                                                    @endif
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                                <div>
                                    <span class="dulux-seg-label">Row type</span>
                                    <div class="dulux-seg">
                                        @foreach ($rowTypeOptions as $value => $label)
                                            <label class="dulux-seg-item {{ $rowType === $value ? 'is-on' : '' }}">
                                                <input type="radio" name="row_type" value="{{ $value }}" @if ($rowType === $value) checked @endif>
                                                <span>
                                                    {{ $label }}
                                                    @if ($value !== 'all')
                                                        <em>{{ number_format((int) ($filterCounts[$value] ?? 0)) }}</em>
                                                    @endif
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            <div id="dulux-advanced-filters" class="dulux-advanced">
                                @foreach ($advancedFilters as $index => $filter)
                                    <div class="dulux-filter-row">
                                        <select name="filters[{{ $index }}][column]" class="form-control" style="width:150px;">
                                            @foreach (['po' => 'PO', 'qty' => 'Qty', 'unit_cost' => 'Unit Cost', 'unit_price_total' => 'Unit Price Total', 'total' => 'Total', 'year' => 'Year', 'month' => 'Month', 'source_file' => 'Source File', 'merged_rows' => 'Merged Rows'] as $value => $label)
                                                <option value="{{ $value }}" @if ($filter['column'] === $value) selected @endif>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <select name="filters[{{ $index }}][condition]" class="form-control" style="width:140px;">
                                            @foreach (['contains' => 'Contains', 'equal' => 'Equal to', 'greater_than' => 'Greater than', 'less_than' => 'Less than'] as $value => $label)
                                                <option value="{{ $value }}" @if ($filter['condition'] === $value) selected @endif>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <input type="text" name="filters[{{ $index }}][value]"
                                            value="{{ $filter['value'] }}" class="form-control"
                                            placeholder="Value" style="width:150px;">
                                        <button type="button" class="btn dulux-btn dulux-btn-danger dulux-btn-sm remove-dulux-filter" title="Remove filter">&times;</button>
                                    </div>
                                @endforeach
                            </div>
                        </form>
                    </div>
                </div>

                <div class="dulux-stats">
                    <div class="dulux-stat is-teal">
                        <b>{{ number_format($sourceFiles->count()) }}</b>
                        <span>Source files</span>
                    </div>
                    <div class="dulux-stat is-green">
                        <b>{{ number_format($tables->count()) }}</b>
                        <span>Imported tables</span>
                    </div>
                    <div class="dulux-stat is-slate">
                        <b>{{ number_format($summary['orders']) }}</b>
                        <span>PO rows in view</span>
                    </div>
                    <div class="dulux-stat is-amber">
                        <b>{{ number_format($summary['total'], 2) }}</b>
                        <span>Selected scope total</span>
                    </div>
                    <div class="dulux-stat is-green">
                        <b>{{ number_format($summary['verified'] ?? 0) }}</b>
                        <span>Verified in view</span>
                    </div>
                    <div class="dulux-stat is-slate">
                        <b>{{ number_format($summary['unverified'] ?? 0) }}</b>
                        <span>Unverified in view</span>
                    </div>
                    <div class="dulux-stat is-amber">
                        <b>{{ number_format($summary['running_meter'] ?? 0) }}</b>
                        <span>Running meter in view</span>
                    </div>
                    <div class="dulux-stat is-teal">
                        <b>{{ number_format($summary['non_running_meter'] ?? 0) }}</b>
                        <span>Non running meter in view</span>
                    </div>
                </div>

                <div class="dulux-card">
                    <div class="dulux-card-body">
                        <div class="dulux-toolbar">
                            <div class="dulux-toolbar-left">
                                <button type="button" class="btn dulux-btn dulux-btn-success dulux-btn-sm" id="dulux-verify-selected">
                                    <i class="voyager-check"></i> Verify selected
                                </button>
                                <button type="button" class="btn dulux-btn dulux-btn-ghost dulux-btn-sm" id="dulux-unverify-selected">
                                    Unverify selected
                                </button>
                                <span class="dulux-count" id="dulux-verify-selected-count">0 selected</span>
                            </div>
                            <div class="dulux-toolbar-right">
                                <span class="dulux-count">{{ number_format($rows->count()) }} rows shown</span>
                            </div>
                        </div>
                        <form method="post" action="{{ route('admin.dulux-order-pricing.set-verification') }}" id="dulux-verify-form" style="display:none;">
                            @csrf
                            <input type="hidden" name="verified" id="dulux-verify-form-verified" value="1">
                            @foreach ($filterReturnFields as $name => $value)
                                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                            @endforeach
                            <div id="dulux-verify-form-rows"></div>
                        </form>
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover" id="dulux-order-pricing-table">
                                <thead>
                                    <tr>
                                        <th>
                                            <input type="checkbox" id="dulux-verify-select-all" title="Select all">
                                        </th>
                                        <th>Table</th>
                                        <th>PO</th>
                                        <th>Product</th>
                                        <th>Dimensions</th>
                                        <th>Status</th>
                                        <th class="text-right">Qty</th>
                                        <th class="text-right">Unit Cost</th>
                                        <th class="text-right">Unit Price Total</th>
                                        <th class="text-right">Total</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($rows as $index => $row)
                                        @php
                                            $rawRows = json_decode($row->raw_rows ?? '[]', true);
                                            $rawRows = is_array($rawRows) ? $rawRows : [];
                                            $logUrl = route('admin.dulux-order-pricing.logs', [
                                                'table' => $row->table_name,
                                                'id' => $row->id,
                                            ]);
                                        @endphp
                                        <tr class="@if (!empty($row->is_verified)) is-verified @endif @if (!empty($row->is_running_meter)) is-running @endif @if (!empty($row->is_split)) is-split @endif">
                                            <td>
                                                <input type="checkbox" class="dulux-verify-row" value="{{ $row->verification_key }}">
                                            </td>
                                            <td>{{ $prettyTable($row->table_name) }}</td>
                                            <td>
                                                <div class="dulux-po">{{ $row->po }}</div>
                                                @if (!empty($row->is_split))
                                                    <div class="dulux-po-meta">from {{ $row->split_from }}</div>
                                                @elseif (!empty($row->is_running_meter_updated))
                                                    <div class="dulux-po-meta">qty/price updated</div>
                                                @endif
                                            </td>
                                            <td>
                                                @if (!empty($row->product_category))
                                                    {{ $row->product_category }}
                                                @elseif (!empty($row->product_category_missing))
                                                    <span class="text-muted">Not found</span>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td style="white-space: nowrap;">
                                                {{ !empty($row->dimensions) ? $row->dimensions : '—' }}
                                            </td>
                                            <td>
                                                <div class="dulux-badges">
                                                    @if (!empty($row->is_verified))
                                                        <span class="dulux-badge dulux-badge-ok">Verified</span>
                                                    @else
                                                        <span class="dulux-badge dulux-badge-muted">Unverified</span>
                                                    @endif
                                                    @if (!empty($row->is_running_meter))
                                                        <span class="dulux-badge dulux-badge-warn">Running meter</span>
                                                    @endif
                                                    @if (!empty($row->is_split))
                                                        <span class="dulux-badge dulux-badge-info">Split</span>
                                                    @elseif (!empty($row->can_split))
                                                        <span class="dulux-badge dulux-badge-info">Combined</span>
                                                    @endif
                                                    @if (!empty($row->is_running_meter_updated))
                                                        <span class="dulux-badge dulux-badge-ok">Updated</span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="text-right">{{ $formatQty($row->qty) }}</td>
                                            <td class="text-right">
                                                {{ number_format((float) $row->unit_cost, 6) }}
                                                @php
                                                    $usdUnitCost = ((float) ($usdRate ?? 0)) > 0
                                                        ? ((float) $row->unit_cost) / (float) $usdRate
                                                        : 0;
                                                @endphp
                                                <span class="dulux-usd-unit-cost">({{ number_format($usdUnitCost, 6) }})</span>
                                            </td>
                                            <td class="text-right">{{ number_format((float) $row->unit_price_total, 4) }}</td>
                                            <td class="text-right">{{ number_format((float) $row->total, 4) }}</td>
                                            <td>
                                                <div class="dulux-actions">
                                                @if (count($rawRows))
                                                    <button type="button" class="btn btn-xs btn-primary dulux-log-open" data-url="{{ $logUrl }}" data-po="{{ $row->split_from ?: $row->po }}" data-source="{{ $row->source_file }}">
                                                        View Logs
                                                    </button>
                                                @endif
                                                @if (!empty($row->can_split))
                                                    <button type="button"
                                                        class="btn btn-xs btn-warning dulux-split-open"
                                                        data-url="{{ $logUrl }}"
                                                        data-table="{{ $row->table_name }}"
                                                        data-id="{{ $row->id }}"
                                                        data-po="{{ $row->po }}"
                                                        data-qty="{{ $row->qty }}"
                                                        data-unit-cost="{{ $row->unit_cost }}"
                                                        data-total="{{ $row->total }}"
                                                        data-orders="{{ implode(',', preg_split('/\s*\+\s*/', (string) $row->po) ?: []) }}">
                                                        Split Orders
                                                    </button>
                                                @endif
                                                @if (!empty($row->is_split) && !empty($row->is_split_primary))
                                                    <button type="button"
                                                        class="btn btn-xs btn-warning dulux-split-open"
                                                        data-url="{{ $logUrl }}"
                                                        data-table="{{ $row->table_name }}"
                                                        data-id="{{ $row->id }}"
                                                        data-po="{{ $row->split_from }}"
                                                        data-qty="{{ $row->original_qty }}"
                                                        data-unit-cost="{{ $row->original_unit_cost }}"
                                                        data-total="{{ $row->original_total }}"
                                                        data-orders="{{ implode(',', preg_split('/\s*\+\s*/', (string) $row->split_from) ?: []) }}"
                                                        data-splits='@json($row->split_parts ?? [])'>
                                                        Edit Split
                                                    </button>
                                                    <form method="post" action="{{ route('admin.dulux-order-pricing.unsplit') }}"
                                                        onsubmit="return confirm('Remove this split and show the combined PO again?');">
                                                        @csrf
                                                        <input type="hidden" name="table" value="{{ $row->table_name }}">
                                                        <input type="hidden" name="original_po" value="{{ $row->split_from }}">
                                                        <button type="submit" class="btn btn-xs btn-default">Undo Split</button>
                                                    </form>
                                                @endif
                                                @if (!empty($row->can_update_running_meter))
                                                    <button type="button"
                                                        class="btn btn-xs btn-success dulux-running-meter-open"
                                                        data-url="{{ $logUrl }}"
                                                        data-table="{{ $row->table_name }}"
                                                        data-id="{{ $row->id }}"
                                                        data-po="{{ $row->po }}"
                                                        data-qty="{{ $row->qty }}"
                                                        data-unit-cost="{{ $row->unit_cost }}"
                                                        data-additional="{{ $row->running_meter_additional ?? 0 }}"
                                                        data-total="{{ $row->total }}">
                                                        {{ !empty($row->is_running_meter_updated) ? 'Edit Qty / Price' : 'Update Qty / Price' }}
                                                    </button>
                                                    @if (!empty($row->is_running_meter_updated))
                                                        <form method="post" action="{{ route('admin.dulux-order-pricing.reset-running-meter') }}"
                                                            onsubmit="return confirm('Remove this running meter qty/price update?');">
                                                            @csrf
                                                            <input type="hidden" name="table" value="{{ $row->table_name }}">
                                                            <input type="hidden" name="original_po" value="{{ $row->po }}">
                                                            <button type="submit" class="btn btn-xs btn-default">Undo Update</button>
                                                        </form>
                                                    @endif
                                                @endif
                                                <form method="post" action="{{ route('admin.dulux-order-pricing.set-verification') }}"
                                                    class="dulux-row-verification-form"
                                                    data-action="{{ !empty($row->is_verified) ? 'unverify' : 'verify' }}"
                                                    data-po="{{ $row->po }}">
                                                    @csrf
                                                    <input type="hidden" name="rows[]" value="{{ $row->verification_key }}">
                                                    <input type="hidden" name="verified" value="{{ !empty($row->is_verified) ? 0 : 1 }}">
                                                    @foreach ($filterReturnFields as $name => $value)
                                                        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                                                    @endforeach
                                                    @if (!empty($row->is_verified))
                                                        <button type="submit" class="btn btn-xs btn-default">Unverify</button>
                                                    @else
                                                        <button type="submit" class="btn btn-xs btn-success">Verify</button>
                                                    @endif
                                                </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="11" class="dulux-empty">
                                                No DULUX pricing rows match the current filters.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-12">
                <div class="dulux-card">
                    <div class="dulux-card-body">
                        <div class="dulux-card-head">
                            <div>
                                <h3>DULUX Combines</h3>
                                <span>Combined totals from imported monthly tables. RMB/USD {{ $usdRate }}.</span>
                            </div>
                        </div>
                        <div class="dulux-stats">
                            <div class="dulux-stat is-teal">
                                <b>{{ number_format($combineSummary['orders']) }}</b>
                                <span>Combined POs</span>
                            </div>
                            <div class="dulux-stat is-slate">
                                <b>{{ $formatQty($combineSummary['qty']) }}</b>
                                <span>Total qty</span>
                            </div>
                            <div class="dulux-stat is-amber">
                                <b>{{ $formatAmount($combineSummary['total_after'], 2) }}</b>
                                <span>RMB total after</span>
                            </div>
                            <div class="dulux-stat is-green">
                                <b>{{ $formatAmount($combineSummary['usd_total'], 2) }}</b>
                                <span>USD total</span>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered table-hover" id="dulux-combines-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>PO</th>
                                        <th class="text-right">Qty</th>
                                        <th class="text-right">Unit Cost Before</th>
                                        <th class="text-right">Total Before</th>
                                        <th class="text-right">Additional</th>
                                        <th class="text-right">Unit Cost After</th>
                                        <th class="text-right">Total After</th>
                                        <th class="text-right">USD Unit Cost</th>
                                        <th class="text-right">USD Total</th>
                                        <th>Comments</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($combineRows as $index => $row)
                                        <tr>
                                            <td>{{ $index + 1 }}</td>
                                            <td class="dulux-po">{{ $row->po }}</td>
                                            <td class="text-right">{{ $formatQty($row->qty) }}</td>
                                            <td class="text-right">{{ $formatAmount($row->unit_cost_before, 6) }}</td>
                                            <td class="text-right">{{ $formatAmount($row->total_total_before, 4) }}</td>
                                            <td class="text-right">{{ $formatAmount($row->additinal, 4) }}</td>
                                            <td class="text-right">{{ $formatAmount($row->unit_cost_after, 6) }}</td>
                                            <td class="text-right">{{ $formatAmount($row->total_after, 4) }}</td>
                                            <td class="text-right">{{ $formatAmount($row->usd_unit_cost, 6) }}</td>
                                            <td class="text-right">{{ $formatAmount($row->usd_total, 4) }}</td>
                                            <td>{{ $row->comments }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="11" class="dulux-empty">
                                                No combined rows found. Import files and run Update Combines.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        </div>
    </div>

    <div class="modal fade" id="duluxPricingFilesModal" tabindex="-1" role="dialog" aria-labelledby="duluxPricingFilesModalTitle">
        <div class="modal-dialog modal-lg" role="document" style="width: 96%; max-width: 1000px;">
            <div class="modal-content">
                <form method="get" action="{{ route('admin.dulux-order-pricing.download-pricing-file') }}" target="_blank" id="dulux-pricing-files-form">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                        <h4 class="modal-title" id="duluxPricingFilesModalTitle">Download Pricing Files</h4>
                    </div>
                    <div class="modal-body">
                        <p class="text-muted" style="margin-bottom: 12px;">
                            Select a duration, then download one file type — or tick multiple types and use
                            <strong>Download Combined CSV</strong> for a single file covering that date range.
                        </p>

                        <div class="row" style="margin-bottom: 18px;">
                            <div class="col-md-4">
                                <label for="dulux-pricing-duration">Duration</label>
                                <select name="duration" id="dulux-pricing-duration" class="form-control" required>
                                    <option value="last_30_days">Last 30 days</option>
                                    <option value="last_90_days">Last 90 days</option>
                                    <option value="last_6_months">Last 6 months</option>
                                    <option value="last_12_months" selected>Last 12 months</option>
                                    <option value="current_year">Current year</option>
                                    <option value="all_time">All time</option>
                                    <option value="custom">Custom date range</option>
                                </select>
                            </div>
                            <div id="dulux-pricing-custom-dates" style="display:none;">
                                <div class="col-md-4">
                                    <label for="dulux-pricing-from-date">From date</label>
                                    <input type="date" name="from_date" id="dulux-pricing-from-date" class="form-control"
                                           value="{{ now()->subYear()->format('Y-m-d') }}">
                                </div>
                                <div class="col-md-4">
                                    <label for="dulux-pricing-to-date">To date</label>
                                    <input type="date" name="to_date" id="dulux-pricing-to-date" class="form-control"
                                           value="{{ now()->format('Y-m-d') }}">
                                </div>
                            </div>
                        </div>

                        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:10px;flex-wrap:wrap;">
                            <div class="text-muted" style="font-size:13px;">
                                <span id="dulux-pricing-selected-count">0</span> file type(s) selected for combined download
                            </div>
                            <div>
                                <button type="button" class="btn btn-default btn-sm" id="dulux-pricing-select-all">Select all</button>
                                <button type="button" class="btn btn-default btn-sm" id="dulux-pricing-clear-all">Clear</button>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered table-hover" style="margin-bottom: 0;">
                                <thead>
                                    <tr>
                                        <th style="width: 56px; text-align:center;">
                                            <input type="checkbox" id="dulux-pricing-check-all" title="Select all">
                                        </th>
                                        <th style="width: 90px;">Type ID</th>
                                        <th>File Type</th>
                                        <th style="width: 190px;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($pricingFileTypes as $fileType)
                                        <tr>
                                            <td style="text-align:center;">
                                                <input type="checkbox"
                                                       class="dulux-pricing-type-check"
                                                       name="file_type_ids[]"
                                                       value="{{ $fileType->id }}">
                                            </td>
                                            <td>{{ $fileType->id }}</td>
                                            <td>
                                                <strong>{{ $fileType->name }}</strong>
                                                @if ($fileType->alt_name)
                                                    <small class="text-muted">({{ $fileType->alt_name }})</small>
                                                @endif
                                            </td>
                                            <td>
                                                <button type="submit"
                                                        name="file_type_id"
                                                        value="{{ $fileType->id }}"
                                                        class="btn dulux-btn dulux-btn-success dulux-btn-sm dulux-pricing-single-download">
                                                    <i class="voyager-download"></i> Download CSV
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="dulux-empty">No file types are configured.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="modal-footer" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
                        <button type="submit"
                                name="combine"
                                value="1"
                                id="dulux-pricing-combined-download"
                                class="btn dulux-btn dulux-btn-info"
                                disabled>
                            <i class="voyager-download"></i> Download Combined CSV
                        </button>
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="duluxLogModal" tabindex="-1" role="dialog" aria-labelledby="duluxLogModalTitle">
        <div class="modal-dialog modal-lg" role="document" style="width: 96%; max-width: 1400px;">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title" id="duluxLogModalTitle" style="font-size: 20px;">DULUX Row Logs</h4>
                </div>
                <div class="modal-body">
                    <h5 style="margin-top: 0;">Order info</h5>
                    <div class="table-responsive" style="margin-bottom: 18px;">
                        <table class="table table-bordered" style="font-size: 13px; margin-bottom: 0;">
                            <thead>
                                <tr>
                                    <th>Order</th>
                                    <th>Product</th>
                                    <th>Sub category</th>
                                    <th>Material</th>
                                    <th>Dimensions</th>
                                    <th>Finishes</th>
                                    <th>Microns</th>
                                    <th class="text-right">Customer Qty</th>
                                    <th class="text-right">Order Qty</th>
                                    <th class="text-right">Packed Qty</th>
                                </tr>
                            </thead>
                            <tbody id="dulux-log-order-info">
                                <tr>
                                    <td colspan="10" class="text-center text-muted">No order selected.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <h5>Row logs</h5>
                    <div class="table-responsive">
                        <table class="table table-bordered" style="font-size: 14px; margin-bottom: 0;">
                            <thead>
                                <tr>
                                    <th>Source Row</th>
                                    <th>PO</th>
                                    <th class="text-right">Qty</th>
                                    <th class="text-right">Unit Cost</th>
                                    <th class="text-right">Unit Price Total</th>
                                    <th>Type</th>
                                    <th>Counts In Qty</th>
                                    <th>Actual Source Row</th>
                                </tr>
                            </thead>
                            <tbody id="dulux-log-modal-rows">
                                <tr>
                                    <td colspan="8" class="text-center text-muted">No logs selected.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="duluxSplitModal" tabindex="-1" role="dialog" aria-labelledby="duluxSplitModalTitle">
        <div class="modal-dialog modal-lg" role="document" style="width: 96%; max-width: 1500px;">
            <div class="modal-content">
                <form method="post" action="{{ route('admin.dulux-order-pricing.split') }}">
                    @csrf
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                        <h4 class="modal-title" id="duluxSplitModalTitle">Split Combined PO</h4>
                    </div>
                    <div class="modal-body">
                        <h5 style="margin-top: 0;">Original row logs</h5>
                        <div class="table-responsive" style="margin-bottom: 18px;">
                            <table class="table table-bordered" style="font-size: 13px; margin-bottom: 0;">
                                <thead>
                                    <tr>
                                        <th>Source Row</th>
                                        <th>PO</th>
                                        <th class="text-right">Qty</th>
                                        <th class="text-right">Unit Cost</th>
                                        <th class="text-right">Unit Price Total</th>
                                        <th>Type</th>
                                        <th>Counts In Qty</th>
                                        <th>Actual Source Row</th>
                                    </tr>
                                </thead>
                                <tbody id="dulux-split-log-rows">
                                    <tr>
                                        <td colspan="8" class="text-center text-muted">No logs selected.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <h5>Split calculation</h5>
                        <p class="text-muted" id="dulux-split-original" style="margin-bottom: 12px;"></p>
                        <input type="hidden" name="table" id="dulux-split-table">
                        <input type="hidden" name="id" id="dulux-split-id">
                        <div class="table-responsive">
                            <table class="table table-bordered" style="margin-bottom: 0; font-size: 13px;">
                                <thead>
                                    <tr>
                                        <th>Order</th>
                                        <th>Dimensions</th>
                                        <th>Product</th>
                                        <th>Sub category</th>
                                        <th>Material</th>
                                        <th>Finishes</th>
                                        <th>Microns</th>
                                        <th class="text-right">Order Qty</th>
                                        <th class="text-right">Packed Qty</th>
                                        <th class="text-right">Qty</th>
                                        <th class="text-right">Unit Cost</th>
                                        <th class="text-right">Additional</th>
                                        <th class="text-right">Line Total</th>
                                    </tr>
                                </thead>
                                <tbody id="dulux-split-rows"></tbody>
                                <tfoot>
                                    <tr id="dulux-split-totals-row" style="font-weight: 700; background: #f5f5f5;">
                                        <td>Total</td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td class="text-right" id="dulux-split-total-order-qty">—</td>
                                        <td class="text-right" id="dulux-split-total-packed-qty">—</td>
                                        <td class="text-right" id="dulux-split-total-qty">0</td>
                                        <td></td>
                                        <td></td>
                                        <td class="text-right" id="dulux-split-total-line">0.0000</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning">Save Split</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="duluxRunningMeterModal" tabindex="-1" role="dialog" aria-labelledby="duluxRunningMeterModalTitle">
        <div class="modal-dialog modal-lg" role="document" style="width: 96%; max-width: 1200px;">
            <div class="modal-content">
                <form method="post" action="{{ route('admin.dulux-order-pricing.update-running-meter') }}" id="dulux-running-meter-form">
                    @csrf
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                        <h4 class="modal-title" id="duluxRunningMeterModalTitle">Update Running Meter Qty / Price</h4>
                    </div>
                    <div class="modal-body">
                        <h5 style="margin-top: 0;">Original row logs</h5>
                        <div class="table-responsive" style="margin-bottom: 18px;">
                            <table class="table table-bordered" style="font-size: 13px; margin-bottom: 0;">
                                <thead>
                                    <tr>
                                        <th>Source Row</th>
                                        <th>PO</th>
                                        <th class="text-right">Qty</th>
                                        <th class="text-right">Unit Cost</th>
                                        <th class="text-right">Unit Price Total</th>
                                        <th>Type</th>
                                        <th>Counts In Qty</th>
                                        <th>Actual Source Row</th>
                                    </tr>
                                </thead>
                                <tbody id="dulux-running-meter-log-rows">
                                    <tr>
                                        <td colspan="8" class="text-center text-muted">No logs selected.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <h5>Order info</h5>
                        <div class="table-responsive" style="margin-bottom: 18px;">
                            <table class="table table-bordered" style="font-size: 13px; margin-bottom: 0;">
                                <thead>
                                    <tr>
                                        <th>Order</th>
                                        <th>Product</th>
                                        <th>Sub category</th>
                                        <th>Material</th>
                                        <th>Dimensions</th>
                                        <th>Finishes</th>
                                        <th>Microns</th>
                                        <th class="text-right">Customer Qty</th>
                                        <th class="text-right">Order Qty</th>
                                        <th class="text-right">Packed Qty</th>
                                    </tr>
                                </thead>
                                <tbody id="dulux-running-meter-order-info">
                                    <tr>
                                        <td colspan="10" class="text-center text-muted">Loading order info...</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <h5>Update qty and unit cost</h5>
                        <p class="text-muted" id="dulux-running-meter-original" style="margin-bottom: 12px;"></p>
                        <input type="hidden" name="table" id="dulux-running-meter-table">
                        <input type="hidden" name="id" id="dulux-running-meter-id">
                        <div class="table-responsive">
                            <table class="table table-bordered" style="margin-bottom: 0; font-size: 13px;">
                                <thead>
                                    <tr>
                                        <th>PO</th>
                                        <th class="text-right">Qty</th>
                                        <th class="text-right">Unit Cost</th>
                                        <th class="text-right">Additional</th>
                                        <th class="text-right">Line Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td id="dulux-running-meter-po-label"></td>
                                        <td>
                                            <input type="number" step="any" min="0" required class="form-control" name="qty" id="dulux-running-meter-qty">
                                        </td>
                                        <td>
                                            <input type="number" step="any" min="0" required class="form-control" name="unit_cost" id="dulux-running-meter-unit-cost">
                                        </td>
                                        <td>
                                            <input type="number" step="any" class="form-control" name="additional" id="dulux-running-meter-additional" value="0">
                                        </td>
                                        <td class="text-right" id="dulux-running-meter-line-total">0.0000</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <label style="display:inline-flex;align-items:center;gap:6px;margin:16px 0 0;font-weight:normal;">
                            <input type="checkbox" name="verified" value="1" id="dulux-running-meter-verified">
                            Mark as verified
                        </label>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">Save Qty / Price</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@stop

@section('javascript')
    @parent
    <script>
        $(function () {
            let duluxDataRequest = null;

            function updatePricingFileDateFields() {
                const isCustom = $('#dulux-pricing-duration').val() === 'custom';
                $('#dulux-pricing-custom-dates').toggle(isCustom);
                $('#dulux-pricing-from-date, #dulux-pricing-to-date')
                    .prop('disabled', !isCustom)
                    .prop('required', isCustom);
            }

            function updatePricingFileTypeSelection() {
                const $checks = $('.dulux-pricing-type-check');
                const selected = $checks.filter(':checked').length;
                const total = $checks.length;
                $('#dulux-pricing-selected-count').text(selected);
                $('#dulux-pricing-combined-download').prop('disabled', selected < 1);
                $('#dulux-pricing-check-all').prop('checked', total > 0 && selected === total);
                $('#dulux-pricing-check-all').prop('indeterminate', selected > 0 && selected < total);
            }

            $(document).on('change', '#dulux-pricing-duration', updatePricingFileDateFields);
            $(document).on('change', '.dulux-pricing-type-check', updatePricingFileTypeSelection);
            $(document).on('change', '#dulux-pricing-check-all', function () {
                $('.dulux-pricing-type-check').prop('checked', $(this).is(':checked'));
                updatePricingFileTypeSelection();
            });
            $(document).on('click', '#dulux-pricing-select-all', function () {
                $('.dulux-pricing-type-check').prop('checked', true);
                updatePricingFileTypeSelection();
            });
            $(document).on('click', '#dulux-pricing-clear-all', function () {
                $('.dulux-pricing-type-check').prop('checked', false);
                updatePricingFileTypeSelection();
            });
            $(document).on('click', '.dulux-pricing-single-download', function () {
                // Single-type download should not send multi-select ids.
                $('.dulux-pricing-type-check').prop('disabled', true);
                setTimeout(function () {
                    $('.dulux-pricing-type-check').prop('disabled', false);
                }, 500);
            });
            $(document).on('click', '#dulux-pricing-combined-download', function (e) {
                if ($('.dulux-pricing-type-check:checked').length < 1) {
                    e.preventDefault();
                    alert('Select at least one file type for the combined download.');
                }
            });
            $('#duluxPricingFilesModal').on('shown.bs.modal', function () {
                updatePricingFileDateFields();
                updatePricingFileTypeSelection();
            });
            updatePricingFileDateFields();
            updatePricingFileTypeSelection();

            $(document).on('click', '#add-dulux-filter', function () {
                let index = 0;
                $('#dulux-advanced-filters [name]').each(function () {
                    const match = String($(this).attr('name') || '').match(/^filters\[(\d+)\]/);
                    if (match) {
                        index = Math.max(index, Number(match[1]) + 1);
                    }
                });
                const row = ''
                    + '<div class="dulux-filter-row">'
                    + '<select name="filters[' + index + '][column]" class="form-control" style="width:150px;">'
                    + '<option value="po">PO</option>'
                    + '<option value="qty">Qty</option>'
                    + '<option value="unit_cost">Unit Cost</option>'
                    + '<option value="unit_price_total">Unit Price Total</option>'
                    + '<option value="total">Total</option>'
                    + '<option value="year">Year</option>'
                    + '<option value="month">Month</option>'
                    + '<option value="source_file">Source File</option>'
                    + '<option value="merged_rows">Merged Rows</option>'
                    + '</select>'
                    + '<select name="filters[' + index + '][condition]" class="form-control" style="width:140px;">'
                    + '<option value="contains">Contains</option>'
                    + '<option value="equal">Equal to</option>'
                    + '<option value="greater_than">Greater than</option>'
                    + '<option value="less_than">Less than</option>'
                    + '</select>'
                    + '<input type="text" name="filters[' + index + '][value]" class="form-control" '
                    + 'placeholder="Value" style="width:150px;">'
                    + '<button type="button" class="btn dulux-btn dulux-btn-danger dulux-btn-sm remove-dulux-filter" title="Remove filter">&times;</button>'
                    + '</div>';

                $('#dulux-advanced-filters').append(row);
            });

            $(document).on('click', '.remove-dulux-filter', function () {
                $(this).closest('.dulux-filter-row').remove();
            });

                                            $(document).on('change', '#dulux-filter-form select[name="table"], #dulux-filter-form select[name="subcategory"], #dulux-filter-form input[type="radio"]', function () {
                $(this.form).trigger('submit');
            });

            function initializeDuluxTables() {
                window.duluxPricingTable = null;

                const $pricingTable = $('#dulux-order-pricing-table');
                if ($.fn.DataTable && $pricingTable.length && !$pricingTable.find('tbody .dulux-empty').length) {
                    window.duluxPricingTable = $pricingTable.DataTable({
                        pageLength: 25,
                        columnDefs: [
                            { orderable: false, targets: [0, 8] }
                        ],
                        order: []
                    });
                }

                const $combineTable = $('#dulux-combines-table');
                if ($.fn.DataTable && $combineTable.length && !$combineTable.find('tbody .dulux-empty').length) {
                    $combineTable.DataTable();
                }
            }

            function destroyDuluxTables() {
                if (!$.fn.DataTable) {
                    return;
                }

                if ($.fn.dataTable.isDataTable('#dulux-order-pricing-table')) {
                    $('#dulux-order-pricing-table').DataTable().destroy();
                }
                if ($.fn.dataTable.isDataTable('#dulux-combines-table')) {
                    $('#dulux-combines-table').DataTable().destroy();
                }
                window.duluxPricingTable = null;
            }

            function refreshDuluxData(url, updateHistory) {
                const $browseContent = $('#dulux-browse-ajax-content');
                const $content = $('#dulux-ajax-content');
                if (!$browseContent.length || !$content.length) {
                    window.location.href = url;
                    return;
                }

                if (duluxDataRequest) {
                    duluxDataRequest.abort();
                }

                $content.children('.dulux-ajax-error').remove();
                $browseContent.addClass('is-loading').attr('aria-busy', 'true');
                $content.addClass('is-loading').attr('aria-busy', 'true');
                $content.find('.dulux-loading-text').text('Refreshing DULUX pricing data...');

                const request = $.ajax({
                    url: url,
                    method: 'GET',
                    dataType: 'html'
                }).done(function (html) {
                    const $response = $('<div>').append($.parseHTML(html, document, true));
                    const $newBrowseContent = $response.find('#dulux-browse-ajax-content').first();

                    if (!$newBrowseContent.length) {
                        $browseContent.removeClass('is-loading').attr('aria-busy', 'false');
                        $content.removeClass('is-loading').attr('aria-busy', 'false');
                        $content.prepend(
                            '<div class="alert alert-danger dulux-ajax-error">Unable to refresh DULUX pricing data. Please reload the page.</div>'
                        );
                        return;
                    }

                    destroyDuluxTables();
                    $browseContent.html($newBrowseContent.html())
                        .removeClass('is-loading')
                        .attr('aria-busy', 'false');
                    initializeDuluxTables();
                    updateDuluxVerifyCount();

                    if (updateHistory && window.history && window.history.pushState) {
                        window.history.pushState({ duluxBrowse: true }, '', url);
                    }
                }).fail(function (xhr, status) {
                    if (status === 'abort') {
                        return;
                    }

                    $browseContent.removeClass('is-loading').attr('aria-busy', 'false');
                    $('#dulux-ajax-content').removeClass('is-loading').attr('aria-busy', 'false');
                    $content.prepend(
                        '<div class="alert alert-danger dulux-ajax-error">Unable to refresh DULUX pricing data. Please try again.</div>'
                    );
                }).always(function () {
                    if (duluxDataRequest === request) {
                        duluxDataRequest = null;
                    }
                });
                duluxDataRequest = request;
            }

            const downloadDataBaseUrl = @json(route('admin.dulux-order-pricing.download-pricing-data'));

            function syncDownloadDataLink() {
                const $btn = $('#dulux-download-data-btn');
                if (!$btn.length) {
                    return;
                }
                const subcategory = String($('#dulux-category-filter').val() || 'all');
                if (subcategory && subcategory !== 'all') {
                    $btn.attr('href', downloadDataBaseUrl + '?product_id=' + encodeURIComponent(subcategory));
                } else {
                    $btn.attr('href', downloadDataBaseUrl);
                }
            }

            $(document).on('submit', '#dulux-filter-form', function (event) {
                event.preventDefault();
                const $form = $(this);
                const query = $form.serialize();
                const url = $form.attr('action') + (query ? '?' + query : '');
                syncDownloadDataLink();
                refreshDuluxData(url, true);
            });

            $(document).on('change', '#dulux-category-filter', function () {
                syncDownloadDataLink();
            });

            $(document).on('click', '.dulux-ajax-reset', function (event) {
                event.preventDefault();
                refreshDuluxData($(this).attr('href'), true);
                $('#dulux-download-data-btn').attr('href', downloadDataBaseUrl);
            });

            $(window).on('popstate.duluxBrowse', function () {
                refreshDuluxData(window.location.href, false);
            });

            initializeDuluxTables();

            @if ($deferBrowseData)
            refreshDuluxData(window.location.href, false);
            @endif

            function escapeHtml(value) {
                return $('<div>').text(value == null ? '' : value).html();
            }

            function formatQty(value) {
                const number = Number(value);

                if (!Number.isFinite(number)) {
                    return 'N/A';
                }

                if (Math.abs(number - Math.round(number)) < 0.0001) {
                    return Math.round(number).toLocaleString();
                }

                return number.toLocaleString(undefined, {
                    maximumFractionDigits: 2
                });
            }

            function formatNumber(value, decimals) {
                const number = Number(value);

                if (!Number.isFinite(number)) {
                    return 'N/A';
                }

                return number.toLocaleString(undefined, {
                    minimumFractionDigits: decimals,
                    maximumFractionDigits: decimals
                });
            }

            function logTypeLabel(log) {
                const qty = Number(log.qty);
                let type = '<span class="label label-default">Product qty</span>';

                if (log.type === 'Additional charge') {
                    type = Number.isFinite(qty) && qty < 1
                        ? '<span class="label label-info">Adjustment</span>'
                        : '<span class="label label-warning">Additional charge</span>';
                }

                return type;
            }

            function logRowsHtml(logs) {
                if (!logs.length) {
                    return '<tr><td colspan="8" class="text-center text-muted">No logs found.</td></tr>';
                }

                return logs.map(function (log) {
                    return '<tr>'
                        + '<td>' + escapeHtml(log.row_number) + '</td>'
                        + '<td>' + escapeHtml(log.po) + '</td>'
                        + '<td class="text-right">' + formatQty(log.qty) + '</td>'
                        + '<td class="text-right">' + formatNumber(log.unit_cost, 6) + '</td>'
                        + '<td class="text-right">' + formatNumber(log.unit_price_total, 4) + '</td>'
                        + '<td>' + logTypeLabel(log) + '</td>'
                        + '<td>' + (log.counts_in_qty ? 'Yes' : 'No') + '</td>'
                        + '<td style="max-width: 520px; white-space: normal;">' + escapeHtml(log.source_text) + '</td>'
                        + '</tr>';
                }).join('');
            }

            function updateDuluxSplitTotals() {
                let totalQty = 0;
                let totalLine = 0;
                let totalOrderQty = 0;
                let totalPackedQty = 0;
                let hasOrderQty = false;
                let hasPackedQty = false;

                $('#dulux-split-rows .dulux-split-order-row').each(function () {
                    const $row = $(this);
                    const qty = Number($row.find('.dulux-split-qty').val()) || 0;
                    const unitCost = Number($row.find('.dulux-split-unit-cost').val()) || 0;
                    const additional = Number($row.find('.dulux-split-additional').val()) || 0;
                    totalQty += qty;
                    totalLine += (qty * unitCost) + additional;

                    const orderQty = Number($row.find('.dulux-split-order-qty').attr('data-value'));
                    if (Number.isFinite(orderQty)) {
                        totalOrderQty += orderQty;
                        hasOrderQty = true;
                    }

                    const packedQty = Number($row.find('.dulux-split-packed-qty').attr('data-value'));
                    if (Number.isFinite(packedQty)) {
                        totalPackedQty += packedQty;
                        hasPackedQty = true;
                    }
                });

                $('#dulux-split-total-qty').text(formatQty(totalQty));
                $('#dulux-split-total-line').text(formatNumber(totalLine, 4));
                $('#dulux-split-total-order-qty').text(hasOrderQty ? formatQty(totalOrderQty) : '—');
                $('#dulux-split-total-packed-qty')
                    .text(hasPackedQty ? formatQty(totalPackedQty) : '—')
                    .css(hasPackedQty && totalPackedQty > 0 ? { color: 'green', fontWeight: 'bold' } : { color: '', fontWeight: '' });
            }

            function duluxSplitLineTotal($row) {
                const qty = Number($row.find('.dulux-split-qty').val()) || 0;
                const unitCost = Number($row.find('.dulux-split-unit-cost').val()) || 0;
                const additional = Number($row.find('.dulux-split-additional').val()) || 0;
                $row.find('.dulux-split-line-total').text(formatNumber((qty * unitCost) + additional, 4));
                updateDuluxSplitTotals();
            }

            function splitStatText(value) {
                if (value == null || value === '') {
                    return '—';
                }

                return escapeHtml(value);
            }

            function orderInfoRowsHtml(stats) {
                const entries = Object.keys(stats || {});

                if (!entries.length) {
                    return '<tr><td colspan="10" class="text-center text-muted">No order info found.</td></tr>';
                }

                return entries.map(function (po) {
                    const stat = stats[po] || {};

                    return '<tr>'
                        + '<td><strong>' + escapeHtml(po) + '</strong></td>'
                        + '<td>' + splitStatText(stat.product) + '</td>'
                        + '<td>' + splitStatText(stat.subcategory) + '</td>'
                        + '<td>' + splitStatText(stat.material) + '</td>'
                        + '<td style="white-space: nowrap;">' + splitStatText(stat.dimensions) + '</td>'
                        + '<td>' + splitStatText(stat.finishes) + '</td>'
                        + '<td class="text-right">' + splitStatText(stat.microns) + '</td>'
                        + '<td class="text-right">' + (stat.customer_qty != null && stat.customer_qty !== '' ? formatQty(stat.customer_qty) : '—') + '</td>'
                        + '<td class="text-right">' + (stat.order_qty != null && stat.order_qty !== '' ? formatQty(stat.order_qty) : '—') + '</td>'
                        + '<td class="text-right">' + (stat.packed_qty != null && stat.packed_qty !== '' ? formatQty(stat.packed_qty) : '—') + '</td>'
                        + '</tr>';
                }).join('');
            }

            function applySplitOrderStats(stats) {
                stats = stats || {};

                $('#dulux-split-rows .dulux-split-order-row').each(function () {
                    const $row = $(this);
                    const po = String($row.attr('data-po') || '');
                    const stat = stats[po] || {};
                    const $orderQty = $row.find('.dulux-split-order-qty');
                    const $packedQty = $row.find('.dulux-split-packed-qty');

                    $row.find('.dulux-split-dimensions').html(splitStatText(stat.dimensions));
                    $row.find('.dulux-split-product').html(splitStatText(stat.product));
                    $row.find('.dulux-split-category').html(splitStatText(stat.subcategory));
                    $row.find('.dulux-split-material').html(splitStatText(stat.material));
                    $row.find('.dulux-split-finishes').html(splitStatText(stat.finishes));
                    $row.find('.dulux-split-microns').html(splitStatText(stat.microns));

                    if (stat.order_qty != null && stat.order_qty !== '') {
                        $orderQty.attr('data-value', stat.order_qty)
                            .attr('title', 'Click to fill Qty')
                            .css({ cursor: 'pointer' })
                            .text(formatQty(stat.order_qty));
                    } else {
                        $orderQty.removeAttr('data-value').removeAttr('title').css({ cursor: '' }).text('—');
                    }

                    if (stat.packed_qty != null && stat.packed_qty !== '') {
                        $packedQty.attr('data-value', stat.packed_qty)
                            .attr('title', 'Click to fill Qty')
                            .css({
                                cursor: 'pointer',
                                color: Number(stat.packed_qty) > 0 ? 'green' : '',
                                fontWeight: Number(stat.packed_qty) > 0 ? 'bold' : ''
                            })
                            .text(formatQty(stat.packed_qty));
                    } else {
                        $packedQty.removeAttr('data-value').removeAttr('title').text('—')
                            .css({ cursor: '', color: '', fontWeight: '' });
                    }
                });

                updateDuluxSplitTotals();
            }

            $(document).on('click', '.dulux-log-open', function () {
                const $button = $(this);
                const url = $button.data('url');

                $('#duluxLogModalTitle').text('DULUX Row Logs - PO ' + ($button.data('po') || '') + ' - ' + ($button.data('source') || ''));
                $('#dulux-log-order-info').html('<tr><td colspan="10" class="text-center text-muted">Loading order info...</td></tr>');
                $('#dulux-log-modal-rows').html('<tr><td colspan="8" class="text-center text-muted">Loading logs...</td></tr>');
                $('#duluxLogModal').modal('show');

                $.getJSON(url)
                    .done(function (response) {
                        const logs = Array.isArray(response.logs) ? response.logs : [];

                        $('#duluxLogModalTitle').text('DULUX Row Logs - PO ' + (response.po || '') + ' - ' + (response.source_file || ''));
                        $('#dulux-log-order-info').html(orderInfoRowsHtml(response.order_stats || {}));
                        $('#dulux-log-modal-rows').html(logRowsHtml(logs));
                    })
                    .fail(function () {
                        $('#dulux-log-order-info').html('<tr><td colspan="10" class="text-center text-danger">Unable to load order info.</td></tr>');
                        $('#dulux-log-modal-rows').html('<tr><td colspan="8" class="text-center text-danger">Unable to load logs.</td></tr>');
                    });
            });

            $(document).on('click', '.dulux-split-open', function () {
                const $button = $(this);
                const orders = String($button.data('orders') || '')
                    .split(',')
                    .map(function (value) { return $.trim(value); })
                    .filter(Boolean);
                let existing = $button.attr('data-splits');
                let existingMap = {};

                try {
                    const parsed = existing ? JSON.parse(existing) : [];
                    if (Array.isArray(parsed)) {
                        parsed.forEach(function (part) {
                            if (part && part.po) {
                                existingMap[String(part.po)] = part;
                            }
                        });
                    }
                } catch (e) {
                    existingMap = {};
                }

                const originalQty = $button.data('qty');
                const originalUnitCost = $button.data('unit-cost');
                const originalTotal = $button.data('total');

                $('#duluxSplitModalTitle').text('Split Combined PO ' + ($button.data('po') || ''));
                $('#dulux-split-original').text(
                    'Original combined row — Qty: ' + formatQty(originalQty)
                    + ', Unit cost: ' + formatNumber(originalUnitCost, 6)
                    + ', Total: ' + formatNumber(originalTotal, 4)
                    + '. Enter qty and unit cost for each order.'
                );
                $('#dulux-split-table').val($button.data('table'));
                $('#dulux-split-id').val($button.data('id'));
                $('#dulux-split-log-rows').html('<tr><td colspan="8" class="text-center text-muted">Loading logs...</td></tr>');

                let pendingOrderStats = null;
                const logsUrl = $button.data('url');
                if (logsUrl) {
                    $.getJSON(logsUrl)
                        .done(function (response) {
                            $('#dulux-split-log-rows').html(logRowsHtml(Array.isArray(response.logs) ? response.logs : []));
                            pendingOrderStats = response.order_stats || {};
                            applySplitOrderStats(pendingOrderStats);
                        })
                        .fail(function () {
                            $('#dulux-split-log-rows').html('<tr><td colspan="8" class="text-center text-danger">Unable to load logs.</td></tr>');
                            pendingOrderStats = {};
                            applySplitOrderStats({});
                        });
                } else {
                    $('#dulux-split-log-rows').html('<tr><td colspan="8" class="text-center text-muted">No logs found.</td></tr>');
                    pendingOrderStats = {};
                    applySplitOrderStats({});
                }

                const html = orders.map(function (po, index) {
                    const saved = existingMap[po] || {};
                    const qty = saved.qty != null ? saved.qty : '';
                    const unitCost = saved.unit_cost != null ? saved.unit_cost : originalUnitCost;
                    const additional = saved.additional != null ? saved.additional : 0;

                    return '<tr class="dulux-split-order-row" data-po="' + escapeHtml(po) + '">'
                        + '<td><input type="hidden" name="orders[' + index + '][po]" value="' + escapeHtml(po) + '"><strong>' + escapeHtml(po) + '</strong></td>'
                        + '<td class="dulux-split-dimensions text-muted" style="white-space: nowrap;">...</td>'
                        + '<td class="dulux-split-product text-muted" style="max-width: 180px;"></td>'
                        + '<td class="dulux-split-category text-muted" style="max-width: 140px;"></td>'
                        + '<td class="dulux-split-material text-muted" style="max-width: 180px;"></td>'
                        + '<td class="dulux-split-finishes text-muted" style="max-width: 220px;"></td>'
                        + '<td class="dulux-split-microns text-muted text-right"></td>'
                        + '<td class="text-right dulux-split-order-qty text-muted">...</td>'
                        + '<td class="text-right dulux-split-packed-qty text-muted">...</td>'
                        + '<td><input type="number" step="any" min="0" required class="form-control dulux-split-qty" name="orders[' + index + '][qty]" value="' + escapeHtml(qty) + '"></td>'
                        + '<td><input type="number" step="any" min="0" required class="form-control dulux-split-unit-cost" name="orders[' + index + '][unit_cost]" value="' + escapeHtml(unitCost) + '"></td>'
                        + '<td><input type="number" step="any" class="form-control dulux-split-additional" name="orders[' + index + '][additional]" value="' + escapeHtml(additional) + '"></td>'
                        + '<td class="text-right dulux-split-line-total">0.0000</td>'
                        + '</tr>';
                }).join('');

                $('#dulux-split-rows').html(html);
                if (pendingOrderStats) {
                    applySplitOrderStats(pendingOrderStats);
                }
                $('#dulux-split-rows .dulux-split-order-row').each(function () {
                    duluxSplitLineTotal($(this));
                });
                $('#duluxSplitModal').modal('show');
            });

            $(document).on('input', '.dulux-split-qty, .dulux-split-unit-cost, .dulux-split-additional', function () {
                duluxSplitLineTotal($(this).closest('tr'));
            });

            $(document).on('click', '.dulux-split-order-qty, .dulux-split-packed-qty', function () {
                const value = $(this).attr('data-value');
                if (value == null || value === '') {
                    return;
                }

                const $row = $(this).closest('tr.dulux-split-order-row');
                const $qty = $row.find('.dulux-split-qty');
                $qty.val(value).trigger('input').focus();
            });

            function updateRunningMeterLineTotal() {
                const qty = Number($('#dulux-running-meter-qty').val()) || 0;
                const unitCost = Number($('#dulux-running-meter-unit-cost').val()) || 0;
                const additional = Number($('#dulux-running-meter-additional').val()) || 0;
                $('#dulux-running-meter-line-total').text(formatNumber((qty * unitCost) + additional, 4));
            }

            $(document).on('click', '.dulux-running-meter-open', function () {
                const $button = $(this);
                const po = String($button.data('po') || '');
                const url = $button.data('url');

                $('#duluxRunningMeterModalTitle').text('Update Running Meter Qty / Price - PO ' + po);
                $('#dulux-running-meter-original').text(
                    'Current row: Qty ' + formatQty($button.data('qty')) +
                    ', Unit Cost ' + formatNumber($button.data('unit-cost'), 6) +
                    ', Total ' + formatNumber($button.data('total'), 4)
                );
                $('#dulux-running-meter-table').val($button.data('table'));
                $('#dulux-running-meter-id').val($button.data('id'));
                $('#dulux-running-meter-po-label').text(po);
                $('#dulux-running-meter-qty').val($button.data('qty'));
                $('#dulux-running-meter-unit-cost').val($button.data('unit-cost'));
                $('#dulux-running-meter-additional').val($button.data('additional') || 0);
                $('#dulux-running-meter-verified').prop('checked', false);
                $('#dulux-running-meter-log-rows').html('<tr><td colspan="8" class="text-center text-muted">Loading logs...</td></tr>');
                $('#dulux-running-meter-order-info').html('<tr><td colspan="10" class="text-center text-muted">Loading order info...</td></tr>');
                updateRunningMeterLineTotal();
                $('#duluxRunningMeterModal').modal('show');

                if (url) {
                    $.getJSON(url)
                        .done(function (response) {
                            $('#dulux-running-meter-log-rows').html(logRowsHtml(Array.isArray(response.logs) ? response.logs : []));
                            $('#dulux-running-meter-order-info').html(orderInfoRowsHtml(response.order_stats || {}));
                        })
                        .fail(function () {
                            $('#dulux-running-meter-log-rows').html('<tr><td colspan="8" class="text-center text-danger">Unable to load logs.</td></tr>');
                            $('#dulux-running-meter-order-info').html('<tr><td colspan="10" class="text-center text-danger">Unable to load order info.</td></tr>');
                        });
                }
            });

            $(document).on('input', '#dulux-running-meter-qty, #dulux-running-meter-unit-cost, #dulux-running-meter-additional', function () {
                updateRunningMeterLineTotal();
            });

            function duluxVerifyCheckboxes() {
                if (window.duluxPricingTable) {
                    return $(window.duluxPricingTable.$('.dulux-verify-row'));
                }

                return $('.dulux-verify-row');
            }

            function updateDuluxVerifyCount() {
                const count = duluxVerifyCheckboxes().filter(':checked').length;
                $('#dulux-verify-selected-count').text(count + ' selected');
            }

            function submitDuluxVerification(verified) {
                const selected = duluxVerifyCheckboxes().filter(':checked');
                if (!selected.length) {
                    alert('Select at least one row first.');
                    return;
                }

                const action = verified ? 'verify' : 'unverify';
                const rowLabel = selected.length === 1 ? 'row' : 'rows';
                if (!window.confirm('Are you sure you want to ' + action + ' ' + selected.length + ' selected ' + rowLabel + '?')) {
                    return;
                }

                const $rows = $('#dulux-verify-form-rows');
                $rows.empty();
                selected.each(function () {
                    $rows.append($('<input>', {
                        type: 'hidden',
                        name: 'rows[]',
                        value: this.value
                    }));
                });
                $('#dulux-verify-form-verified').val(verified ? '1' : '0');
                $('#dulux-verify-form').trigger('submit');
            }

            $(document).on('submit', '.dulux-row-verification-form', function (event) {
                const $form = $(this);
                const action = String($form.data('action') || 'verify');
                const po = String($form.data('po') || 'this row');

                if (!window.confirm('Are you sure you want to ' + action + ' PO ' + po + '?')) {
                    event.preventDefault();
                }
            });

            $(document).on('submit', '#dulux-running-meter-form', function (event) {
                if (!$('#dulux-running-meter-verified').is(':checked')) {
                    return;
                }

                const po = String($('#dulux-running-meter-po-label').text() || 'this row');
                if (!window.confirm('Save the qty/price update and verify PO ' + po + '?')) {
                    event.preventDefault();
                }
            });

            $(document).on('change', '#dulux-verify-select-all', function () {
                duluxVerifyCheckboxes().prop('checked', this.checked);
                updateDuluxVerifyCount();
            });

            $(document).on('change', '.dulux-verify-row', function () {
                updateDuluxVerifyCount();
            });

            $(document).on('click', '#dulux-verify-selected', function () {
                submitDuluxVerification(true);
            });

            $(document).on('click', '#dulux-unverify-selected', function () {
                submitDuluxVerification(false);
            });

            updateDuluxVerifyCount();
        });
    </script>
@stop
