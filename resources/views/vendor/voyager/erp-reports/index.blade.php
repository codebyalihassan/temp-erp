@extends('voyager::master')

@section('page_title', 'ERP Reports')

@section('page_header')
    <div class="container-fluid">
        <h1 class="page-title"><i class="voyager-bar-chart"></i> ERP Reports</h1>
    </div>
@stop

@section('css')
    <style>
        .erp-page { background: linear-gradient(180deg, #f4f7fb 0%, #eef2f7 100%); min-height: calc(100vh - 70px); }
        .erp-page .panel-bordered { border: 0; box-shadow: none; background: transparent; }
        .erp-page .panel-body { padding: 0; }
        .erp-filter-card {
            background: #fff;
            border-radius: 18px;
            padding: 20px 22px 16px;
            margin-bottom: 20px;
            box-shadow: 0 10px 40px rgba(15, 23, 42, .06);
            border: 1px solid rgba(226, 232, 240, .9);
        }
        .erp-hint { color: #64748b; font-size: 13px; margin: 0 0 16px; }
        .erp-filter-row {
            display: flex;
            flex-wrap: nowrap;
            gap: 12px;
            align-items: flex-end;
        }
        .erp-field {
            flex: 1 1 0;
            min-width: 0;
            max-width: none;
        }
        .erp-field.erp-field-wide { flex: 1.15 1 0; }
        .erp-field.erp-field-actions {
            flex: 0 0 auto;
        }
        .erp-field label {
            display: block;
            height: 16px;
            line-height: 16px;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: #64748b;
            margin: 0 0 8px;
        }
        .erp-pills {
            display: flex;
            flex-wrap: nowrap;
            align-items: center;
            height: 44px;
            background: #f1f5f9;
            border-radius: 999px;
            padding: 4px;
            gap: 2px;
            box-sizing: border-box;
        }
        .erp-pill {
            flex: 1;
            border: 0;
            background: transparent;
            color: #475569;
            font-weight: 700;
            font-size: 12px;
            height: 36px;
            padding: 0 12px;
            border-radius: 999px;
            cursor: pointer;
            white-space: nowrap;
        }
        .erp-pill.is-active {
            background: #fff;
            color: #0f172a;
            box-shadow: 0 4px 14px rgba(15, 23, 42, .12);
        }
        .erp-pill[data-value="china"].is-active { background: #fff1f2; color: #be123c; }
        .erp-pill[data-value="usa"].is-active { background: #eff6ff; color: #1d4ed8; }
        .erp-pill[data-value="yes"].is-active { background: #ecfdf5; color: #047857; }
        .erp-pill[data-value="no"].is-active { background: #fff7ed; color: #c2410c; }
        .erp-field select {
            display: block;
            width: 100%;
            height: 44px;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            background: #f8fafc;
            padding: 0 12px;
            font-weight: 600;
            color: #0f172a;
            box-shadow: none;
        }
        .erp-page .select2-container { width: 100% !important; }
        .erp-page .select2-container .select2-selection--single {
            height: 44px !important;
            border: 1px solid #e2e8f0 !important;
            border-radius: 12px !important;
            background: #f8fafc !important;
        }
        .erp-page .select2-container .select2-selection--single .select2-selection__rendered {
            line-height: 42px !important;
            padding-left: 14px !important;
            color: #0f172a !important;
            font-weight: 600;
        }
        .erp-page .select2-container .select2-selection--single .select2-selection__arrow {
            height: 42px !important;
            right: 8px;
        }
        .erp-custom-dates {
            display: none;
            gap: 12px;
            width: 100%;
            margin-top: 4px;
        }
        .erp-custom-dates.is-open { display: flex; flex-wrap: wrap; }
        .erp-custom-dates .erp-field { max-width: 220px; }
        .erp-custom-dates input {
            height: 44px;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 0 14px;
            background: #f8fafc;
            width: 100%;
        }
        .erp-apply {
            height: 44px;
            border: 0;
            border-radius: 12px;
            padding: 0 22px;
            font-weight: 800;
            background: linear-gradient(135deg, #0ea5e9, #2563eb);
            color: #fff;
            box-shadow: 0 8px 18px rgba(37, 99, 235, .28);
        }
        .erp-filter-actions { display: flex; gap: 8px; align-items: center; }
        .erp-export {
            height: 44px;
            line-height: 44px;
            border: 1px solid #cbd5e1;
            border-radius: 12px;
            padding: 0 16px;
            font-weight: 700;
            background: #fff;
            color: #334155;
        }
        .erp-card .cmp { margin-top: 6px; font-size: 12px; font-weight: 700; }
        .erp-card .cmp.up { color: #047857; }
        .erp-card .cmp.down { color: #be123c; }
        .erp-card .cmp.flat { color: #94a3b8; }
        .erp-cards { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px; }
        .erp-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 18px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, .05);
        }
        .erp-card.clickable { cursor: pointer; }
        .erp-card.clickable:hover { border-color: #38bdf8; transform: translateY(-1px); }
        .erp-card .lbl { font-size: 12px; text-transform: uppercase; color: #64748b; font-weight: 700; letter-spacing: .04em; }
        .erp-card .val { font-size: 26px; font-weight: 800; color: #0f172a; margin-top: 6px; }
        .erp-card .sub { color: #475569; margin-top: 4px; font-size: 13px; }
        .erp-money-row {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 10px;
        }
        .erp-money {
            display: inline-flex;
            flex-direction: column;
            min-width: 110px;
            padding: 8px 10px;
            border-radius: 12px;
            font-size: 12px;
        }
        .erp-money span { font-size: 11px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; opacity: .85; }
        .erp-money strong { font-size: 15px; font-weight: 800; margin-top: 2px; }
        .erp-money.billed { background: #eff6ff; color: #1d4ed8; }
        .erp-money.paid { background: #ecfdf5; color: #047857; }
        .erp-money.due { background: #fff1f2; color: #be123c; }
        .erp-money.pcs { background: #f5f3ff; color: #6d28d9; }
        .erp-money.weight { background: #fff7ed; color: #c2410c; }
        .erp-money .cmp { margin: 4px 0 0; font-size: 11px; font-weight: 700; }
        .erp-split { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px; }
        .erp-bar { height: 8px; background: #e2e8f0; border-radius: 99px; overflow: hidden; margin-top: 10px; display: flex; }
        .erp-bar span { display: block; height: 100%; }
        .erp-bar .china { background: #fb7185; }
        .erp-bar .usa { background: #60a5fa; }
        .erp-bar .ok { background: #34d399; }
        .erp-bar .no { background: #fdba74; }
        .erp-top { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px; }
        .erp-panel { background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 16px; }
        .erp-panel h3 { margin: 0 0 12px; font-size: 16px; font-weight: 700; display: flex; align-items: center; justify-content: space-between; }
        .erp-trend-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 8px;
        }
        .erp-trend-head h3 { margin: 0; }
        .erp-grain {
            display: flex;
            background: #f1f5f9;
            border-radius: 999px;
            padding: 3px;
            gap: 2px;
        }
        .erp-grain-btn {
            border: 0;
            background: transparent;
            color: #475569;
            font-weight: 700;
            font-size: 12px;
            height: 30px;
            padding: 0 12px;
            border-radius: 999px;
            cursor: pointer;
        }
        .erp-grain-btn.is-active {
            background: #fff;
            color: #0f172a;
            box-shadow: 0 4px 12px rgba(15, 23, 42, .1);
        }
        .erp-chart-wrap {
            position: relative;
            height: 130px;
            max-height: 130px;
            width: 100%;
        }
        .erp-chart-wrap canvas {
            width: 100% !important;
            height: 130px !important;
        }
        .erp-rank { width: 100%; }
        .erp-rank th, .erp-rank td { padding: 8px; border-bottom: 1px solid #f1f5f9; }
        .erp-limit { margin-left: 8px; width: auto; display: inline-block; }
        .erp-pager { display: flex; justify-content: space-between; align-items: center; margin-top: 12px; }
        .erp-search { width: 220px; margin-bottom: 12px; height: 36px; border-radius: 8px; border: 1px solid #e2e8f0; padding: 0 10px; }
        .erp-legend {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            padding: 10px 12px;
            border-radius: 8px;
            margin-bottom: 12px;
            font-size: 13px;
        }
        .erp-legend .legend-row { display: flex; gap: 16px; flex-wrap: wrap; margin-top: 8px; }
        .erp-legend .legend-item { display: flex; align-items: center; gap: 6px; }
        .dot { display: inline-block; width: 12px; height: 12px; border-radius: 50%; margin: 0 2px; vertical-align: middle; }
        .dot.green { background: #28a745; }
        .dot.yellow { background: #ffc107; }
        .dot.red { background: #dc3545; }
        .erp-paid { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 700; }
        .erp-paid.ok { background: #ecfdf5; color: #047857; }
        .erp-paid.part { background: #fff7ed; color: #c2410c; }
        .erp-paid.no { background: #fef2f2; color: #be123c; }
        @media (max-width: 1199px) {
            .erp-split, .erp-top { grid-template-columns: 1fr 1fr; }
        }
        @media (max-width: 767px) {
            .erp-cards, .erp-split, .erp-top { grid-template-columns: 1fr; }
            .erp-field { max-width: none; }
        }
        .erp-month-row {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 16px;
            padding-bottom: 16px;
            border-bottom: 1px solid #eef2f7;
        }
        .erp-year-wrap { max-width: 90px; }
        .erp-year-wrap select {
            height: 42px;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            font-weight: 700;
            color: #0f172a;
            width: 100%;
        }
        .erp-month-selector {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }
        .erp-month-btn {
            padding: 0.55rem 0;
            width: 48px;
            text-align: center;
            border-radius: 10px;
            font-size: 0.82rem;
            font-weight: 700;
            cursor: pointer;
            border: 1px solid transparent;
            color: #475569;
            background: #e2eef8;
        }
        .erp-month-btn:hover { background: #edf2f7; }
        .erp-month-btn.active {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            color: #fff;
            box-shadow: 0 6px 14px rgba(37, 99, 235, .28);
        }
        .erp-month-btn.erp-other-btn {
            width: auto;
            padding: 0.55rem 14px;
        }
        .erp-date-field { display: none; }
        .erp-date-field.is-open { display: block; }
    </style>
@stop

@section('content')
    <div class="page-content container-fluid erp-page">
        <div class="panel panel-bordered">
            <div class="panel-body">
                <form id="erp-filters" class="erp-filter-card" onsubmit="return false;">
                    <div class="erp-month-row">
                        <div class="erp-year-wrap">
                            <select id="erp-year">
                                @php $currentYear = date('Y'); @endphp
                                @foreach (range($currentYear, 2019, -1) as $year)
                                    <option value="{{ $year }}" @if ($year == $currentYear) selected @endif>{{ $year }}</option>
                                @endforeach
                            </select>
                        </div>
                        @php $selectedMonth = (int) date('n'); @endphp
                        @php $months = ['','Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']; @endphp
                        <div class="erp-month-selector" id="erp-month-selector">
                            @foreach ($months as $key => $val)
                                @if ($key != 0)
                                    <button type="button" data-value="{{ $key }}"
                                        class="erp-month-btn @if ($selectedMonth == $key) active @endif">{{ $val }}</button>
                                @endif
                            @endforeach
                            <button type="button" class="erp-month-btn erp-other-btn" id="erp-other-dates">Other</button>
                        </div>
                    </div>
                    <div class="erp-filter-row">
                        <div class="erp-field erp-field-wide">
                            <label>Region</label>
                            <div class="erp-pills" id="filter-region" data-value="all">
                                <button type="button" class="erp-pill is-active" data-value="all">All</button>
                                <button type="button" class="erp-pill" data-value="china">China</button>
                                <button type="button" class="erp-pill" data-value="usa">USA</button>
                            </div>
                        </div>
                        <div class="erp-field erp-field-wide">
                            <label>Approved or not</label>
                            <div class="erp-pills" id="filter-approved" data-value="">
                                <button type="button" class="erp-pill is-active" data-value="">All</button>
                                <button type="button" class="erp-pill" data-value="yes">Approved</button>
                                <button type="button" class="erp-pill" data-value="no">Not approved</button>
                            </div>
                        </div>
                        <div class="erp-field">
                            <label>Category</label>
                            <select id="filter-category" class="form-control">
                                <option value="">All categories</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="erp-field">
                            <label>Product</label>
                            <select id="filter-product" class="form-control" disabled>
                                <option value="">Choose a category first</option>
                                @foreach($products as $product)
                                    <option value="{{ $product->id }}" data-type="{{ $product->type }}">{{ $product->img_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="erp-field erp-date-field" id="erp-date-field">
                            <label>Dates</label>
                            <select id="filter-date" class="form-control">
                                @foreach(array_keys(dateFilters()) as $filter)
                                    @if(in_array($filter, ['last_5_days', 'last_10_days', 'last_15_days'], true))
                                        @continue
                                    @endif
                                    <option value="{{ $filter }}" @if($filter === 'this_month') selected @endif>
                                        {{ ucwords(str_replace('_', ' ', $filter)) }}
                                    </option>
                                @endforeach
                                <option value="custom">Pick my own dates</option>
                            </select>
                        </div>
                    </div>
                    <div class="erp-custom-dates" id="custom-dates">
                        <div class="erp-field">
                            <label>Start date</label>
                            <input type="date" id="filter-from-date">
                        </div>
                        <div class="erp-field">
                            <label>End date</label>
                            <input type="date" id="filter-to-date">
                        </div>
                    </div>
                </form>

                <div class="erp-cards">
                    <div class="erp-card clickable" data-modal="invoices">
                        <div class="lbl">Invoices</div>
                        <div class="val" id="stat-invoice-count">—</div>
                        <div class="cmp" id="cmp-invoices"></div>
                        <div class="erp-money-row">
                            <div class="erp-money billed"><span>Billed</span><strong id="stat-invoice-total">—</strong></div>
                            <div class="erp-money paid"><span>Received</span><strong id="stat-invoice-paid">—</strong></div>
                            <div class="erp-money due"><span>Still due</span><strong id="stat-invoice-unpaid">—</strong></div>
                        </div>
                    </div>
                    <div class="erp-card clickable" data-modal="orders">
                        <div class="lbl">Orders</div>
                        <div class="val" id="stat-order-count">—</div>
                        <div class="cmp" id="cmp-orders"></div>
                        <div class="erp-money-row">
                            <div class="erp-money pcs">
                                <span>Pieces</span>
                                <strong id="stat-pcs">—</strong>
                                <div class="cmp" id="cmp-pcs"></div>
                            </div>
                            <div class="erp-money weight">
                                <span>Weight</span>
                                <strong id="stat-weight">—</strong>
                                <div class="cmp" id="cmp-weight"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="erp-split">
                    <div class="erp-panel">
                        <h3>China and USA</h3>
                        <div class="sub">How orders split between plants</div>
                        <div class="erp-bar" id="region-bar"><span class="china" style="width:50%"></span><span class="usa" style="width:50%"></span></div>
                        <div class="sub" style="margin-top:10px" id="region-stats">—</div>
                    </div>
                    <div class="erp-panel">
                        <h3>In production?</h3>
                        <div class="sub">Green = already sent to production. Orange = not sent yet.</div>
                        <div class="erp-bar" id="approval-bar"><span class="ok" style="width:50%"></span><span class="no" style="width:50%"></span></div>
                        <div class="sub" style="margin-top:10px" id="approval-stats">—</div>
                    </div>
                </div>

                <div class="erp-panel" style="margin-bottom:16px">
                    <div class="erp-trend-head">
                        <div>
                            <h3 id="erp-trend-title">Orders Graph</h3>
                            {{-- <div class="sub" style="margin:4px 0 0">Blue = number of orders. Orange = weight.</div> --}}
                        </div>
                        {{-- <div class="erp-grain" id="erp-trend-grain" data-value="auto">
                            <button type="button" class="erp-grain-btn is-active" data-value="auto">Auto</button>
                            <button type="button" class="erp-grain-btn" data-value="week">Week</button>
                            <button type="button" class="erp-grain-btn" data-value="month">Month</button>
                            <button type="button" class="erp-grain-btn" data-value="year">Year</button>
                        </div> --}}
                    </div>
                    <div class="erp-chart-wrap">
                        <canvas id="erp-trend"></canvas>
                    </div>
                </div>

                <div class="erp-top">
                    <div class="erp-panel">
                        <h3>
                            Products with the highest quantity
                            <select id="limit-count" class="form-control erp-limit">
                                <option value="3" selected>Top 3</option>
                                <option value="5">Top 5</option>
                                <option value="10">Top 10</option>
                            </select>
                        </h3>
                        <table class="erp-rank">
                            <thead><tr><th>#</th><th>Product</th><th>Pieces</th><th>Orders</th></tr></thead>
                            <tbody id="top-count-body"><tr><td colspan="4">Click Show results.</td></tr></tbody>
                        </table>
                    </div>
                    <div class="erp-panel">
                        <h3>
                            Heaviest products
                            <select id="limit-weight" class="form-control erp-limit">
                                <option value="3" selected>Top 3</option>
                                <option value="5">Top 5</option>
                                <option value="10">Top 10</option>
                            </select>
                        </h3>
                        <table class="erp-rank">
                            <thead><tr><th>#</th><th>Product</th><th>Weight</th><th>Orders</th></tr></thead>
                            <tbody id="top-weight-body"><tr><td colspan="4">Click Show results.</td></tr></tbody>
                        </table>
                    </div>
                </div>
                <div class="erp-panel">
                    <h3>
                        Customers who paid the most
                        <select id="limit-customers" class="form-control erp-limit">
                            <option value="3" selected>Top 3</option>
                            <option value="5">Top 5</option>
                            <option value="10">Top 10</option>
                        </select>
                    </h3>
                    <table class="erp-rank">
                        <thead><tr><th>#</th><th>Customer</th><th>Orders</th><th>Pieces</th><th>Weight</th><th>Paid</th></tr></thead>
                        <tbody id="top-customer-body"><tr><td colspan="6">Click Show results.</td></tr></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="erp-modal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title" id="erp-modal-title">Details</h4>
                </div>
                <div class="modal-body">
                    {{-- <div class="erp-legend" id="erp-modal-legend" style="display:none;">
                        <strong>Each colored dot is one order on that invoice.</strong>
                        <div class="legend-row">
                            <div class="legend-item"><span class="dot red"></span> <span><strong>Red:</strong> Work order not created yet</span></div>
                            <div class="legend-item"><span class="dot yellow"></span> <span><strong>Yellow:</strong> Work order created</span></div>
                            <div class="legend-item"><span class="dot green"></span> <span><strong>Green:</strong> Order sent to production</span></div>
                        </div>
                    </div> --}}
                    <table id="erp-modal-table" class="table table-striped table-hover" style="width:100%">
                        <thead></thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@stop

@section('javascript')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
    <script>
        var summaryUrl = @json(route('admin.erp-reports.summary'));
        var invoicesUrl = @json(route('admin.erp-reports.invoices'));
        var ordersUrl = @json(route('admin.erp-reports.orders'));
        var topUrl = @json(route('admin.erp-reports.top-products'));
        var customersUrl = @json(route('admin.erp-reports.top-customers'));
        var exportUrl = @json(route('admin.erp-reports.export'));
        var modalType = 'invoices';
        var trendChart = null;
        var modalTable = null;

        function money(v) {
            return '$' + Number(v || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
        function num(v) {
            return Number(v || 0).toLocaleString();
        }
        function comparedText(cur, prev) {
            if (prev === null || prev === undefined) {
                return { text: '', cls: 'flat' };
            }
            if (!prev && !cur) {
                return { text: 'Same as last time', cls: 'flat' };
            }
            var pct = prev ? Math.round(((cur - prev) / prev) * 100) : 100;
            if (Math.abs(pct) < 1) {
                return { text: 'About the same as last time', cls: 'flat' };
            }
            if (pct > 0) {
                return { text: pct + '% more than last time', cls: 'up' };
            }
            return { text: Math.abs(pct) + '% less than last time', cls: 'down' };
        }
        function setCompare(id, cur, prev) {
            var d = comparedText(cur, prev);
            $('#' + id).attr('class', 'cmp ' + d.cls).text(d.text);
        }
        function isOtherDates() {
            return $('#erp-other-dates').hasClass('active');
        }
        function filters() {
            var payload = {
                region: $('#filter-region').attr('data-value') || 'all',
                category_id: $('#filter-category').val(),
                product_id: $('#filter-product').val(),
                approved: $('#filter-approved').attr('data-value') || '',
            };
            if (isOtherDates()) {
                payload.date_mode = 'other';
                payload.date_filter = $('#filter-date').val() || 'this_month';
                payload.from_date = $('#filter-from-date').val();
                payload.to_date = $('#filter-to-date').val();
            } else {
                payload.date_mode = 'month';
                payload.year = $('#erp-year').val();
                var monthBtn = $('#erp-month-selector .erp-month-btn.active').not('#erp-other-dates');
                if (monthBtn.length) {
                    payload.month = monthBtn.data('value');
                }
            }
            payload.trend_group = $('#erp-trend-grain').attr('data-value') || 'auto';
            return payload;
        }
        function productMatcher(params, data) {
            if (!data || !data.id) {
                return data;
            }
            var type = $('#filter-category').val();
            var optionType = data.element ? $(data.element).data('type') : '';
            if (type && String(optionType) !== String(type)) {
                return null;
            }
            if ($.trim(params.term || '') === '') {
                return data;
            }
            if ((data.text || '').toLowerCase().indexOf(params.term.toLowerCase()) > -1) {
                return data;
            }
            return null;
        }
        function initSelect2() {
            if (!$.fn.select2) {
                return;
            }
            var opts = { width: '100%', dropdownParent: $(document.body) };
            $('#filter-category').select2($.extend({}, opts, { placeholder: 'All categories', allowClear: true }));
            $('#filter-product').select2($.extend({}, opts, { placeholder: 'Choose a category first', allowClear: true, matcher: productMatcher }));
            $('#filter-date').select2(opts);
            $('#filter-product').prop('disabled', true).trigger('change.select2');
        }
        function toggleCustomDates() {
            $('#custom-dates').toggleClass('is-open', isOtherDates() && $('#filter-date').val() === 'custom');
            syncCustomDates();
        }
        function toggleOtherDates(useOther) {
            $('#erp-other-dates').toggleClass('active', useOther);
            if (useOther) {
                $('#erp-month-selector .erp-month-btn').not('#erp-other-dates').removeClass('active');
            }
            $('#erp-date-field').toggleClass('is-open', useOther);
            toggleCustomDates();
        }
        function syncCustomDates() {
            var from = $('#filter-from-date').val();
            var to = $('#filter-to-date').val();
            if (from) {
                $('#filter-to-date').attr('min', from);
                if (to && to < from) {
                    $('#filter-to-date').val(from);
                    to = from;
                }
            } else {
                $('#filter-to-date').removeAttr('min');
            }
            if (to) {
                $('#filter-from-date').attr('max', to);
                if (from && from > to) {
                    $('#filter-from-date').val(to);
                }
            } else {
                $('#filter-from-date').removeAttr('max');
            }
        }
        function filterProductsByCategory() {
            var type = $('#filter-category').val();
            $('#filter-product').val(null);
            if (!type) {
                $('#filter-product').prop('disabled', true).trigger('change.select2');
                return;
            }
            $('#filter-product').prop('disabled', false).trigger('change.select2');
        }
        function renderTrend(points) {
            var canvas = document.getElementById('erp-trend');
            if (!canvas || typeof Chart === 'undefined') {
                return;
            }
            var ctx = canvas.getContext('2d');
            if (trendChart) trendChart.destroy();
            var labels = (points || []).map(function (p) { return p.label || p.week; });
            trendChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [
                        { label: 'Orders', data: (points || []).map(function (p) { return p.orders; }), borderColor: '#2563eb', backgroundColor: 'rgba(37,99,235,.12)', tension: .3, fill: true },
                        { label: 'Weight', data: (points || []).map(function (p) { return p.weight; }), borderColor: '#f59e0b', tension: .3, yAxisID: 'y1' }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: false,
                    plugins: {
                        legend: { position: 'right', labels: { boxWidth: 10, font: { size: 11 } } }
                    },
                    elements: { point: { radius: 3 } },
                    scales: {
                        x: { ticks: { font: { size: 10 }, maxRotation: 0, autoSkip: true, maxTicksLimit: 12 } },
                        y: { beginAtZero: true, ticks: { font: { size: 10 } } },
                        y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, ticks: { font: { size: 10 } } }
                    }
                }
            });
        }
        function loadSummary() {
            $.get(summaryUrl, filters(), function (res) {
                var c = res.current || {};
                var p = res.previous;
                $('#stat-invoice-count').text(num(c.invoices));
                setCompare('cmp-invoices', c.invoices, p ? p.invoices : null);
                $('#stat-invoice-total').text(money(c.invoice_total));
                $('#stat-invoice-paid').text(money(c.paid));
                $('#stat-invoice-unpaid').text(money(c.unpaid));
                $('#stat-order-count').text(num(c.orders));
                setCompare('cmp-orders', c.orders, p ? p.orders : null);
                $('#stat-pcs').text(num(c.pcs));
                setCompare('cmp-pcs', c.pcs, p ? p.pcs : null);
                $('#stat-weight').text(num(c.weight));
                setCompare('cmp-weight', c.weight, p ? p.weight : null);
                var ch = (c.regions && c.regions.china) || { orders: 0, pcs: 0, weight: 0 };
                var us = (c.regions && c.regions.usa) || { orders: 0, pcs: 0, weight: 0 };
                var tot = (ch.orders + us.orders) || 1;
                $('#region-bar .china').css('width', (ch.orders / tot * 100) + '%');
                $('#region-bar .usa').css('width', (us.orders / tot * 100) + '%');
                $('#region-stats').html('China: ' + ch.orders + ' orders, ' + num(ch.pcs) + ' pieces<br>USA: ' + us.orders + ' orders, ' + num(us.pcs) + ' pieces');
                var ap = c.approved || 0;
                var nap = c.not_approved || 0;
                var at = (ap + nap) || 1;
                $('#approval-bar .ok').css('width', (ap / at * 100) + '%');
                $('#approval-bar .no').css('width', (nap / at * 100) + '%');
                $('#approval-stats').text(ap + ' sent to production, ' + nap + ' not sent yet');
                $('#erp-trend-title').text(c.trend_title || 'By week');
                renderTrend(c.trend || []);
            });
        }
        function renderTop(target, rows, kind) {
            if (!rows.length) {
                $(target).html('<tr><td colspan="4">No data.</td></tr>');
                return;
            }
            $(target).html(rows.map(function (row, i) {
                if (kind === 'weight') {
                    return '<tr><td>' + (i + 1) + '</td><td>' + (row.name || '-') + '</td><td>' + num(row.weight) + '</td><td>' + row.orders + '</td></tr>';
                }
                return '<tr><td>' + (i + 1) + '</td><td>' + (row.name || '-') + '</td><td>' + num(row.pcs) + '</td><td>' + row.orders + '</td></tr>';
            }).join(''));
        }
        function loadTops() {
            $.get(topUrl, $.extend(filters(), { by: 'count', limit: $('#limit-count').val() }), function (res) {
                renderTop('#top-count-body', res.data || [], 'count');
            });
            $.get(topUrl, $.extend(filters(), { by: 'weight', limit: $('#limit-weight').val() }), function (res) {
                renderTop('#top-weight-body', res.data || [], 'weight');
            });
            $.get(customersUrl, $.extend(filters(), { limit: $('#limit-customers').val() }), function (res) {
                var rows = res.data || [];
                if (!rows.length) {
                    $('#top-customer-body').html('<tr><td colspan="6">No data.</td></tr>');
                    return;
                }
                $('#top-customer-body').html(rows.map(function (row, i) {
                    return '<tr><td>' + (i + 1) + '</td><td>' + (row.name || '-') + '</td><td>' + row.orders + '</td><td>' + num(row.pcs) + '</td><td>' + num(row.weight) + '</td><td>' + money(row.paid) + '</td></tr>';
                }).join(''));
            });
        }
        function paidBadge(label) {
            var payClass = label === 'Paid' ? 'ok' : (label === 'Part paid' ? 'part' : 'no');
            return '<span class="erp-paid ' + payClass + '">' + (label || '') + '</span>';
        }
        function dotsHtml(dots) {
            if (!dots || !dots.length) {
                return '—';
            }
            return dots.map(function (c) { return '<span class="dot ' + c + '"></span>'; }).join('');
        }
        function destroyModalTable() {
            if (modalTable) {
                modalTable.destroy();
                modalTable = null;
                $('#erp-modal-table').empty();
            }
        }
        function refLink(data, type, row) {
            var text = row.ref || row.id || '';
            if (!row.url) {
                return text;
            }
            return '<a href="' + row.url + '" target="_blank" rel="noopener">' + text + '</a>';
        }
        function openModalTable() {
            destroyModalTable();
            var isOrders = modalType === 'orders';
            $('#erp-modal-title').text(isOrders ? 'Orders' : 'Invoices');
            $('#erp-modal-legend').show();
            var columns = isOrders ? [
                { data: 'ref', title: 'Order', defaultContent: '', render: refLink },
                { data: 'customer', title: 'Customer', defaultContent: '—' },
                { data: 'product', title: 'Product', defaultContent: '—' },
                { data: 'qty', title: 'Pieces', defaultContent: '0' },
                { data: 'weight', title: 'Weight', render: function (d) { return num(d); } },
                { data: 'dot', title: '', orderable: false, searchable: false, render: function (d) { return '<span class="dot ' + (d || 'red') + '"></span>'; } }
            ] : [
                { data: 'ref', title: 'Invoice', defaultContent: '', render: refLink },
                { data: 'customer', title: 'Customer', defaultContent: '—' },
                { data: 'paid_label', title: 'Payment', orderable: false, render: function (d) { return paidBadge(d); } },
                { data: 'total', title: 'Billed', render: function (d) { return money(d); } },
                { data: 'paid', title: 'Received', render: function (d) { return money(d); } },
                { data: 'dots', title: 'Orders', orderable: false, searchable: false, render: function (d) { return dotsHtml(d); } }
            ];
            modalTable = $('#erp-modal-table').DataTable({
                processing: true,
                serverSide: true,
                searching: true,
                pageLength: 10,
                lengthMenu: [10, 25, 50],
                ordering: false,
                autoWidth: false,
                columns: columns,
                language: {
                    search: 'Search:',
                    lengthMenu: 'Show _MENU_ records',
                    info: 'Showing _START_ to _END_ of _TOTAL_ records',
                    infoEmpty: 'No records',
                    paginate: { previous: 'Previous', next: 'Next' }
                },
                ajax: {
                    url: isOrders ? ordersUrl : invoicesUrl,
                    data: function (d) {
                        $.extend(d, filters());
                    }
                }
            });
        }
        function applyAll() {
            if (isOtherDates() && $('#filter-date').val() === 'custom') {
                var from = $('#filter-from-date').val();
                var to = $('#filter-to-date').val();
                if (from && to) {
                    var fromDate = new Date(from);
                    var toDate = new Date(to);
                    var minFrom = new Date(toDate);
                    minFrom.setDate(minFrom.getDate() - 29);
                    if (fromDate > minFrom) {
                        $('#filter-from-date').val(minFrom.toISOString().slice(0, 10));
                    }
                }
            }
            loadSummary();
            loadTops();
        }
        var applyTimer = null;
        function scheduleApply() {
            clearTimeout(applyTimer);
            applyTimer = setTimeout(applyAll, 80);
        }

        $(function () {
            initSelect2();
            $('.erp-pills').on('click', '.erp-pill', function () {
                var $group = $(this).closest('.erp-pills');
                $group.find('.erp-pill').removeClass('is-active');
                $(this).addClass('is-active');
                $group.attr('data-value', $(this).attr('data-value'));
                scheduleApply();
            });
            $('#filter-category').on('change', function () {
                filterProductsByCategory();
                scheduleApply();
            });
            $('#filter-product').on('change', scheduleApply);
            $('#filter-date').on('change', function () {
                toggleCustomDates();
                scheduleApply();
            });
            $('#filter-from-date, #filter-to-date').on('change', function () {
                syncCustomDates();
                scheduleApply();
            });
            $('#erp-year').on('change', function () {
                $('#erp-month-selector .erp-month-btn').removeClass('active');
                toggleOtherDates(false);
                scheduleApply();
            });
            $('#erp-month-selector').on('click', '.erp-month-btn', function () {
                if ($(this).is('#erp-other-dates')) {
                    toggleOtherDates(true);
                    scheduleApply();
                    return;
                }
                $('#erp-month-selector .erp-month-btn').removeClass('active');
                $(this).addClass('active');
                toggleOtherDates(false);
                scheduleApply();
            });
            toggleOtherDates(false);
            toggleCustomDates();
            $('#erp-trend-grain').on('click', '.erp-grain-btn', function () {
                $('#erp-trend-grain .erp-grain-btn').removeClass('is-active');
                $(this).addClass('is-active');
                $('#erp-trend-grain').attr('data-value', $(this).attr('data-value'));
                loadSummary();
            });
            $('#limit-count, #limit-weight, #limit-customers').on('change', loadTops);
            $('.erp-card.clickable').on('click', function () {
                modalType = $(this).data('modal');
                $('#erp-modal').modal('show');
                openModalTable();
            });
            $('#erp-modal').on('hidden.bs.modal', destroyModalTable);
            applyAll();
        });
    </script>
@stop
