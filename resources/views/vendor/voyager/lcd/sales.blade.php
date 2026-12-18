<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>SalesPulse Pro - Day Vision 50" LCD Office Wall Display</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        html, body {
            height: 100vh;
            width: 100vw;
            overflow: hidden;
            background-color: #f1f5f9;
            color: #0f172a;
            margin: 0;
            padding: 0;
            -webkit-font-smoothing: auto;
            -moz-osx-font-smoothing: auto;
            text-rendering: optimizeLegibility;
            font-smooth: never;
        }
        body, button, input, select, textarea {
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif !important;
        }
        /* Sharp readable wall text — no sub-pixel blur */
        .wall-text, .wall-text * {
            -webkit-font-smoothing: auto;
            text-shadow: none !important;
            filter: none !important;
        }
        .name-clip {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            max-width: 100%;
            display: inline-block;
            vertical-align: bottom;
        }
        ::-webkit-scrollbar {
            width: 6px;
        }
        ::-webkit-scrollbar-track {
            background: #e2e8f0;
        }
        ::-webkit-scrollbar-thumb {
            background: #94a3b8;
            border-radius: 4px;
        }
        .pulse-loading {
            opacity: 0.7;
        }
    </style>
</head>
<body class="wall-text h-screen w-screen flex flex-col justify-between p-2 select-none box-border">

    <header class="bg-white border border-slate-200 rounded-2xl px-5 py-2.5 flex items-center justify-between shadow-lg shrink-0">
        <div class="flex items-center space-x-3">
            <div class="w-9 h-9 rounded-xl bg-emerald-100 border border-emerald-300 flex items-center justify-center text-emerald-700 text-base">
                <i class="fa-solid fa-tv"></i>
            </div>
            <div>
                <div class="flex items-center space-x-2.5 flex-wrap">
                    <h1 class="text-base font-extrabold text-slate-900 tracking-wide uppercase">SalesPulse Live <span class="text-xs px-2 py-0.5 bg-emerald-100 text-emerald-800 rounded-full font-bold normal-case tracking-normal">Day Vision 50"</span></h1>
                    <span class="flex items-center text-xs text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-full font-bold border border-emerald-200">
                        <i class="fa-solid fa-circle text-[7px] mr-1.5 animate-pulse"></i> LIVE FEED ($ USD)
                    </span>
                </div>
                <p class="text-xs font-semibold text-slate-600 mt-0.5">Manager Office Wall Display • Zero Scroll 1-Page Layout</p>
            </div>
        </div>

        <div class="flex items-center space-x-5 text-right">
            <div class="hidden sm:block text-right px-3 py-1 rounded-xl bg-indigo-50 border border-indigo-200">
                <p class="text-xs font-semibold text-indigo-700 uppercase tracking-wide">Today Received</p>
                <p class="text-lg font-extrabold text-indigo-900 tabular-nums" id="header-today-received">—</p>
            </div>
            <div>
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide" id="wall-live-date">—</p>
                <p class="text-lg font-extrabold text-slate-900 tabular-nums" id="wall-live-clock">—</p>
                <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wide">Texas · CT</p>
            </div>
            <a href="{{ route('lcd-wallboard') }}" class="px-3 py-1.5 bg-slate-800 hover:bg-slate-900 text-white rounded-xl text-xs font-bold transition flex items-center space-x-2 shadow-sm">
                <i class="fa-solid fa-display"></i>
                <span>Marquee</span>
            </a>
            <button onclick="openExportModal()" class="hidden px-3 py-1.5 bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-800 rounded-xl text-sm font-bold transition items-center space-x-2 shadow-sm cursor-pointer">
                <i class="fa-solid fa-download text-emerald-600"></i>
                <span>Export Report</span>
            </button>
        </div>
    </header>

    <main class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2 shrink-0" id="kpi-row">
        <div class="bg-white border border-slate-200 rounded-2xl p-3.5 shadow-sm relative overflow-hidden flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs uppercase font-bold text-slate-700 tracking-wide">Total Sale ($)</p>
                    <span class="px-2 py-0.5 bg-teal-100 text-teal-800 rounded-lg text-xs font-bold tabular-nums shrink-0" id="kpi-sale-change">—</span>
                </div>
                <h2 class="text-2xl font-extrabold text-slate-900 mt-1 tabular-nums" id="kpi-sale">—</h2>
            </div>
            <div class="mt-2 pt-2 border-t border-slate-100 flex items-center justify-between text-xs text-slate-700 font-semibold">
                <span>Invoices: <strong class="text-slate-900 font-bold" id="kpi-sale-invoices">—</strong></span>
                <span class="text-teal-700 font-bold" id="kpi-sale-target">—</span>
            </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl p-3.5 shadow-sm relative overflow-hidden flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs uppercase font-bold text-slate-700 tracking-wide">Monthly Payments ($)</p>
                    <span class="px-2 py-0.5 bg-emerald-100 text-emerald-800 rounded-lg text-xs font-bold tabular-nums shrink-0" id="kpi-monthly-change">—</span>
                </div>
                <h2 class="text-2xl font-extrabold text-slate-900 mt-1 tabular-nums" id="kpi-monthly">—</h2>
            </div>
            <div class="mt-2 pt-2 border-t border-slate-100 flex items-center justify-between text-xs text-slate-700 font-semibold">
                <span>Payments: <strong class="text-slate-900 font-bold" id="kpi-monthly-invoices">—</strong></span>
                <span class="text-emerald-700 font-bold" id="kpi-monthly-target">—</span>
            </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl p-3.5 shadow-sm relative overflow-hidden flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs uppercase font-bold text-slate-700 tracking-wide">Today's Received ($)</p>
                    <span class="px-2 py-0.5 bg-indigo-100 text-indigo-800 rounded-lg text-xs font-bold tabular-nums shrink-0" id="kpi-today-invoices">—</span>
                </div>
                <h2 class="text-2xl font-extrabold text-slate-900 mt-1 tabular-nums" id="kpi-daily">—</h2>
            </div>
            <div class="mt-2 pt-2 border-t border-slate-100 flex items-center justify-between text-xs text-slate-700 font-semibold">
                <span>Today's Paid: <strong class="text-slate-900 font-bold" id="kpi-today-paid">—</strong></span>
                <span class="text-indigo-700 font-bold" id="kpi-today-created">—</span>
            </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl p-3.5 shadow-sm relative overflow-hidden flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs uppercase font-bold text-slate-700 tracking-wide">Reorders Rate</p>
                    <span class="px-2 py-0.5 bg-amber-100 text-amber-800 rounded-lg text-xs font-bold shrink-0">Repeat</span>
                </div>
                <h2 class="text-2xl font-extrabold text-slate-900 mt-1 tabular-nums" id="kpi-reorder-rate">—</h2>
            </div>
            <div class="mt-2 pt-2 border-t border-slate-100 flex items-center justify-between text-xs text-slate-700 font-semibold">
                <span>Repeat Buyers</span>
                <span class="text-amber-700 font-bold" id="kpi-repeat-buyers">—</span>
            </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl p-3.5 shadow-sm relative overflow-hidden flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs uppercase font-bold text-slate-700 tracking-wide">New vs Dead</p>
                    <span class="px-2 py-0.5 bg-rose-100 text-rose-800 rounded-lg text-xs font-bold shrink-0">Action</span>
                </div>
                <div class="flex items-baseline space-x-2 mt-1">
                    <h2 class="text-xl font-extrabold text-emerald-700 tabular-nums" id="kpi-new-customers">— <span class="text-xs font-semibold text-slate-600">New</span></h2>
                    <span class="text-slate-400 font-bold">/</span>
                    <h2 class="text-xl font-extrabold text-rose-700 tabular-nums" id="kpi-dead-customers">— <span class="text-xs font-semibold text-slate-600">Dead</span></h2>
                </div>
            </div>
            <div class="mt-2 pt-2 border-t border-slate-100 flex items-center justify-between text-xs text-slate-700 font-semibold">
                <span>Win-Back Ready</span>
                <span class="text-rose-700 font-bold" id="kpi-winback">—</span>
            </div>
        </div>
    </main>

    <section class="grid grid-cols-1 lg:grid-cols-12 gap-2 flex-1 min-h-0 my-1">

        <div class="lg:col-span-8 grid grid-cols-1 md:grid-cols-[1.75fr_1fr] gap-2 h-full min-h-0">

            <div class="flex flex-col gap-2 h-full min-h-0 min-w-0">
                <!-- Sale trend (half height) -->
                <div class="bg-white border border-slate-200 rounded-2xl px-2.5 py-2 shadow-sm flex flex-col h-1/2 min-h-0">
                    <div class="flex items-center justify-between mb-0.5 gap-2 shrink-0">
                        <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wide">
                            <i class="fa-solid fa-chart-line text-emerald-600 mr-1"></i> Sale Trend <span id="sale-trend-year" class="font-semibold normal-case tracking-normal text-slate-500"></span>
                        </h3>
                        <span class="text-xs text-emerald-700 font-bold tabular-nums shrink-0" id="sale-trend-peak">Peak: —</span>
                    </div>
                    <div class="relative w-full flex-1 min-h-0">
                        <canvas id="annualSalesChart" class="absolute inset-0 w-full h-full"></canvas>
                    </div>
                    <div class="pt-1 border-t border-slate-100 flex items-center justify-between text-xs text-slate-700 font-semibold shrink-0">
                        <span>Eligible invoices (created_at)</span>
                        <span class="text-emerald-700 font-bold" id="sale-trend-yoy">—</span>
                    </div>
                </div>

                <!-- Payment trend (half height) -->
                <div class="bg-white border border-slate-200 rounded-2xl px-2.5 py-2 shadow-sm flex flex-col h-1/2 min-h-0">
                    <div class="flex items-center justify-between mb-0.5 gap-2 shrink-0">
                        <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wide">
                            <i class="fa-solid fa-money-bill-wave text-indigo-600 mr-1"></i> Payment Trend <span id="payment-trend-year" class="font-semibold normal-case tracking-normal text-slate-500"></span>
                        </h3>
                        <span class="text-xs text-indigo-700 font-bold tabular-nums shrink-0" id="payment-trend-peak">Peak: —</span>
                    </div>
                    <div class="relative w-full flex-1 min-h-0">
                        <canvas id="annualPaymentChart" class="absolute inset-0 w-full h-full"></canvas>
                    </div>
                    <div class="pt-1 border-t border-slate-100 flex items-center justify-between text-xs text-slate-700 font-semibold shrink-0">
                        <span>Payments (commision_month)</span>
                        <span class="text-indigo-700 font-bold" id="payment-trend-yoy">—</span>
                    </div>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-3.5 shadow-sm flex flex-col justify-between h-full min-h-0 overflow-hidden min-w-0">
                <div class="flex items-center justify-between pb-2 border-b border-slate-100 shrink-0">
                    <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wide flex items-center">
                        <i class="fa-solid fa-trophy text-amber-500 mr-1.5"></i> Top 10 Sales Agents
                    </h3>
                    <span class="text-xs bg-amber-50 text-amber-800 px-2 py-0.5 rounded-md font-bold border border-amber-200" id="agents-metric-label">This Month Payment</span>
                </div>

                <div class="space-y-1.5 my-1.5 overflow-y-auto flex-1 pr-1 text-sm" id="top-agents-list">
                    <div class="text-center text-slate-400 py-4 pulse-loading text-sm">Loading agents…</div>
                </div>

                <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-xs text-slate-700 font-semibold shrink-0">
                    <span id="agents-active">Active Staff: —</span>
                    <span class="text-emerald-700 font-bold">Live Rankings</span>
                </div>
            </div>
        </div>

        <div class="lg:col-span-2 bg-white border border-slate-200 rounded-2xl p-3.5 shadow-sm flex flex-col justify-between h-full min-h-0">
            <div class="flex items-center justify-between mb-1 shrink-0">
                <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wide">Customer Ratios</h3>
                <span class="text-xs text-indigo-700 font-bold">Segment</span>
            </div>
            <div class="relative w-full flex-1 my-auto flex items-center justify-center min-h-0">
                <canvas id="compactSegmentChart"></canvas>
            </div>
            <div class="flex flex-col space-y-1 pt-2 border-t border-slate-100 text-[10px] text-slate-900 font-bold shrink-0 leading-tight" id="segment-legend">
                <span class="flex items-center justify-between gap-1"><span class="flex items-center min-w-0"><span class="w-2 h-2 rounded-full bg-indigo-600 mr-1.5 shrink-0"></span><span class="truncate">New (1st order)</span></span> <span class="font-bold tabular-nums shrink-0" id="seg-new-pct">—</span></span>
                <span class="flex items-center justify-between gap-1"><span class="flex items-center min-w-0"><span class="w-2 h-2 rounded-full bg-emerald-600 mr-1.5 shrink-0"></span><span class="truncate">Running (4m)</span></span> <span class="font-bold tabular-nums shrink-0" id="seg-running-pct">—</span></span>
                <span class="flex items-center justify-between gap-1"><span class="flex items-center min-w-0"><span class="w-2 h-2 rounded-full bg-rose-600 mr-1.5 shrink-0"></span><span class="truncate">Dead (&gt;4m)</span></span> <span class="font-bold tabular-nums shrink-0" id="seg-dead-pct">—</span></span>
                <span class="flex items-center justify-between gap-1"><span class="flex items-center min-w-0"><span class="w-2 h-2 rounded-full bg-amber-500 mr-1.5 shrink-0"></span><span class="truncate">Quote Recent</span></span> <span class="font-bold tabular-nums shrink-0" id="seg-quote-recent-pct">—</span></span>
                <span class="flex items-center justify-between gap-1"><span class="flex items-center min-w-0"><span class="w-2 h-2 rounded-full bg-slate-500 mr-1.5 shrink-0"></span><span class="truncate">Quote Lifetime</span></span> <span class="font-bold tabular-nums shrink-0" id="seg-quote-lifetime-pct">—</span></span>
            </div>
        </div>

        <div class="lg:col-span-2 bg-white border border-slate-200 rounded-2xl p-3.5 shadow-sm flex flex-col justify-between h-full min-h-0 overflow-hidden">
            <div class="flex items-center justify-between pb-2 border-b border-slate-100 shrink-0 gap-2">
                <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wide flex items-center">
                    <i class="fa-solid fa-file-invoice-dollar text-emerald-600 mr-1.5"></i> Latest Payments
                </h3>
                <span class="text-xs bg-slate-100 text-slate-800 px-2 py-0.5 rounded-md font-bold shrink-0">By received_at</span>
            </div>

            <div class="space-y-2 my-1.5 text-sm overflow-y-auto flex-1 pr-1" id="invoice-sidebar-list">
                <div class="text-center text-slate-400 py-4 pulse-loading text-sm">Loading payments…</div>
            </div>

            <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-xs text-slate-700 font-semibold shrink-0">
                <span>Auto-sync active</span>
                <span class="text-emerald-700 font-bold" id="invoice-fresh-count">—</span>
            </div>
        </div>

    </section>

    <footer class="bg-white border border-slate-200 rounded-2xl px-5 py-2.5 flex items-center justify-between shadow-lg shrink-0 gap-3">
        <div class="flex items-center space-x-3 min-w-0 flex-1">
            <span class="px-2 py-0.5 bg-emerald-600 text-white font-bold text-xs uppercase rounded-lg shadow-sm shrink-0">Latest TX</span>
            <span class="text-sm font-bold text-slate-900 truncate" id="wall-latest-tx" title="">Waiting for live feed…</span>
        </div>
        <div class="flex items-center space-x-3 shrink-0">
            <button onclick="triggerWinbackCampaign()" class="px-3 py-1.5 bg-rose-100 hover:bg-rose-200 border border-rose-300 text-rose-800 rounded-xl text-sm font-bold transition flex items-center space-x-1.5 cursor-pointer">
                <i class="fa-solid fa-bullhorn"></i>
                <span id="winback-btn-label">Trigger Win-Back SMS</span>
            </button>
            <span class="text-xs text-slate-500 font-semibold hidden sm:inline">SalesPulse Pro Day Vision</span>
        </div>
    </footer>

    <div id="exportModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white border border-slate-200 rounded-3xl max-w-md w-full p-6 shadow-2xl text-slate-900">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-5">
                <h3 class="text-base font-black"><i class="fa-solid fa-download text-emerald-600 mr-2"></i> Export Sales Reports</h3>
                <button onclick="closeExportModal()" class="w-7 h-7 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center transition cursor-pointer">
                    <i class="fa-solid fa-xmark font-bold"></i>
                </button>
            </div>
            <div class="space-y-3">
                <button onclick="executeExport('CSV')" class="w-full p-3.5 bg-slate-50 hover:bg-slate-100 border border-slate-200 rounded-2xl flex items-center justify-between transition group cursor-pointer">
                    <div class="flex items-center space-x-3">
                        <div class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center font-black">
                            <i class="fa-solid fa-file-csv text-base"></i>
                        </div>
                        <div class="text-left">
                            <p class="text-xs font-black text-slate-900 group-hover:text-emerald-700">Export CSV Spreadsheet</p>
                            <p class="text-[10px] font-bold text-slate-600">Download complete transaction history ($ USD)</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-chevron-right text-xs text-slate-500 group-hover:text-emerald-700 font-bold"></i>
                </button>

                <button onclick="executeExport('PDF')" class="w-full p-3.5 bg-slate-50 hover:bg-slate-100 border border-slate-200 rounded-2xl flex items-center justify-between transition group cursor-pointer">
                    <div class="flex items-center space-x-3">
                        <div class="w-9 h-9 rounded-xl bg-rose-100 text-rose-800 flex items-center justify-center font-black">
                            <i class="fa-solid fa-file-pdf text-base"></i>
                        </div>
                        <div class="text-left">
                            <p class="text-xs font-black text-slate-900 group-hover:text-rose-700">Export Executive PDF Summary</p>
                            <p class="text-[10px] font-bold text-slate-600">Printable monthly and daily breakdown</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-chevron-right text-xs text-slate-500 group-hover:text-rose-700 font-bold"></i>
                </button>

                <button onclick="window.print(); closeExportModal();" class="w-full p-3.5 bg-slate-50 hover:bg-slate-100 border border-slate-200 rounded-2xl flex items-center justify-between transition group cursor-pointer">
                    <div class="flex items-center space-x-3">
                        <div class="w-9 h-9 rounded-xl bg-indigo-100 text-indigo-800 flex items-center justify-center font-black">
                            <i class="fa-solid fa-print text-base"></i>
                        </div>
                        <div class="text-left">
                            <p class="text-xs font-black text-slate-900 group-hover:text-indigo-700">Direct Print Report</p>
                            <p class="text-[10px] font-bold text-slate-600">Send directly to store printer</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-chevron-right text-xs text-slate-500 group-hover:text-indigo-700 font-bold"></i>
                </button>
            </div>
        </div>
    </div>

    <div id="toast" class="fixed bottom-20 right-5 bg-white border border-slate-200 text-slate-900 px-5 py-3 rounded-2xl shadow-xl text-xs font-black z-50 transform translate-y-20 opacity-0 transition-all duration-300 flex items-center space-x-2">
        <i class="fa-solid fa-circle-check text-emerald-600 text-sm"></i>
        <span id="toast-msg">Action completed successfully!</span>
    </div>

    <script>
        const DATA_URL = @json(route('sales-dashboard.data'));
        const EXPORT_URL = @json(route('sales-dashboard.export'));
        const REFRESH_MS = 60000;

        let salesData = { invoices: [], deadCustomers: 0, kpis: {} };
        let saleChart = null;
        let paymentChart = null;
        let segmentChart = null;

        window.onload = function () {
            startLiveClock();
            initChartsEmpty();
            loadDashboard();
            setInterval(loadDashboard, REFRESH_MS);
        };

        function money(n) {
            n = Number(n) || 0;
            return '$' + n.toLocaleString('en-US', { maximumFractionDigits: 0 });
        }

        function moneyK(n) {
            n = Number(n) || 0;
            if (n >= 1000000) return '$' + (n / 1000000).toFixed(1) + 'M';
            if (n >= 1000) return '$' + (n / 1000).toFixed(0) + 'k';
            return money(n);
        }

        function pctLabel(v, prefix) {
            const n = Number(v) || 0;
            const sign = n > 0 ? '+' : '';
            return (prefix || '') + sign + n + '%';
        }

        function startLiveClock() {
            const tz = 'America/Chicago'; // Texas Central Time
            const tick = () => {
                const now = new Date();
                document.getElementById('wall-live-clock').innerText = now.toLocaleTimeString('en-US', {
                    timeZone: tz,
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: true
                });
                document.getElementById('wall-live-date').innerText = now.toLocaleDateString('en-US', {
                    timeZone: tz,
                    weekday: 'long',
                    month: 'long',
                    day: 'numeric',
                    year: 'numeric'
                });
            };
            tick();
            setInterval(tick, 1000);
        }

        function makeLineChart(canvasId, color, fill) {
            const ctx = document.getElementById(canvasId).getContext('2d');
            return new Chart(ctx, {
                type: 'line',
                data: {
                    labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                    datasets: [{
                        data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0],
                        borderColor: color,
                        backgroundColor: fill,
                        borderWidth: 2,
                        fill: true,
                        tension: 0.35,
                        pointRadius: 4,
                        pointHoverRadius: 4,
                        pointBackgroundColor: color,
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: { padding: { top: 18, right: 8 } },
                    plugins: {
                        legend: { display: false },
                        tooltip: { enabled: false },
                        datalabels: {
                            display: function (ctx) {
                                const v = Number(ctx.dataset.data[ctx.dataIndex] || 0);
                                return v > 0;
                            },
                            align: 'top',
                            anchor: 'end',
                            offset: 2,
                            clamp: true,
                            clip: false,
                            color: color,
                            backgroundColor: 'rgba(255,255,255,0.92)',
                            borderColor: color,
                            borderWidth: 1,
                            borderRadius: 4,
                            padding: { top: 2, bottom: 1, left: 4, right: 4 },
                            font: {
                                size: 9,
                                weight: '800',
                                family: '"Segoe UI", Tahoma, Geneva, Verdana, sans-serif'
                            },
                            formatter: function (value) {
                                return moneyK(value);
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            ticks: { font: { size: 10, weight: '600' }, color: '#1e293b', maxRotation: 0 }
                        },
                        y: {
                            grid: { color: '#e2e8f0' },
                            ticks: {
                                font: { size: 10, weight: '600' },
                                color: '#1e293b',
                                maxTicksLimit: 4,
                                callback: function (val) {
                                    if (val >= 1000000) return '$' + (val / 1000000) + 'M';
                                    if (val >= 1000) return '$' + (val / 1000) + 'k';
                                    return '$' + val;
                                }
                            }
                        }
                    }
                },
                plugins: [ChartDataLabels]
            });
        }

        function initChartsEmpty() {
            saleChart = makeLineChart('annualSalesChart', '#059669', 'rgba(5, 150, 105, 0.10)');
            paymentChart = makeLineChart('annualPaymentChart', '#4f46e5', 'rgba(79, 70, 229, 0.10)');

            const ctxSegment = document.getElementById('compactSegmentChart').getContext('2d');
            segmentChart = new Chart(ctxSegment, {
                type: 'doughnut',
                data: {
                    labels: ['New', 'Running', 'Dead', 'Quote Recent', 'Quote Lifetime'],
                    datasets: [{
                        data: [1, 1, 1, 1, 1],
                        backgroundColor: ['#4f46e5', '#059669', '#e11d48', '#f59e0b', '#64748b'],
                        borderWidth: 2,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function (ctx) {
                                    const v = Number(ctx.raw || 0);
                                    return ' ' + ctx.label + ': ' + v.toLocaleString();
                                }
                            }
                        }
                    },
                    cutout: '62%'
                }
            });
        }

        function loadDashboard() {
            document.getElementById('kpi-row').classList.add('pulse-loading');
            fetch(DATA_URL, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            })
                .then(r => {
                    if (!r.ok) throw new Error('HTTP ' + r.status);
                    return r.json();
                })
                .then(payload => {
                    if (!payload.success) throw new Error(payload.message || 'Failed');
                    applyDashboard(payload);
                })
                .catch(err => {
                    console.error(err);
                    showToast('Live feed refresh failed');
                })
                .finally(() => {
                    document.getElementById('kpi-row').classList.remove('pulse-loading');
                });
        }

        function applyDashboard(d) {
            const k = d.kpis || {};
            salesData.kpis = k;
            salesData.invoices = d.invoices || [];
            salesData.deadCustomers = k.dead_customers || 0;

            document.getElementById('kpi-sale').innerText = money(k.monthly_sale);
            document.getElementById('kpi-sale-change').innerText = pctLabel(k.monthly_sale_change_pct);
            document.getElementById('kpi-sale-invoices').innerText = (k.monthly_sale_invoices || 0) + ' Invoices';
            document.getElementById('kpi-sale-target').innerText = (k.monthly_sale_target_pct || 0) + '% Target';

            document.getElementById('kpi-monthly').innerText = money(k.monthly_revenue);
            document.getElementById('kpi-monthly-change').innerText = pctLabel(k.monthly_revenue_change_pct);
            document.getElementById('kpi-monthly-invoices').innerText = (k.monthly_invoices || 0) + ' Payments';
            document.getElementById('kpi-monthly-target').innerText = (k.monthly_target_pct || 0) + '% Target';

            document.getElementById('kpi-daily').innerText = money(k.today_received);
            document.getElementById('header-today-received').innerText = money(k.today_received);
            document.getElementById('kpi-today-invoices').innerText = (k.today_payment_count || k.today_invoices || 0) + ' Txns';
            document.getElementById('kpi-today-paid').innerText = money(k.today_received) + ' Received';
            document.getElementById('kpi-today-created').innerText = (k.today_created || 0) + ' Created';

            document.getElementById('kpi-reorder-rate').innerText = (k.reorder_rate || 0) + '%';
            document.getElementById('kpi-repeat-buyers').innerText = (k.repeat_buyers || 0) + ' Cust.';

            document.getElementById('kpi-new-customers').innerHTML = '+' + (k.new_customers || 0) + ' <span class="text-xs font-semibold text-slate-600">New</span>';
            document.getElementById('kpi-dead-customers').innerHTML = '-' + (k.dead_customers || 0) + ' <span class="text-xs font-semibold text-slate-600">Dead</span>';
            document.getElementById('kpi-winback').innerText = (k.dead_customers || 0) + ' Accounts';
            document.getElementById('winback-btn-label').innerText = 'Trigger Win-Back SMS (' + (k.dead_customers || 0) + ' Dead)';

            const t = d.trend || {};
            const yr = t.year ? '(' + t.year + ')' : '';
            document.getElementById('sale-trend-year').innerText = yr;
            document.getElementById('payment-trend-year').innerText = yr;

            const sale = t.sale || { values: t.values, peak: t.peak, yoy_pct: t.yoy_pct };
            const pay = t.payment || { values: t.values, peak: t.peak, yoy_pct: t.yoy_pct };

            document.getElementById('sale-trend-peak').innerText = 'Peak: ' + moneyK(sale.peak);
            document.getElementById('sale-trend-yoy').innerText = pctLabel(sale.yoy_pct) + ' YoY';
            document.getElementById('payment-trend-peak').innerText = 'Peak: ' + moneyK(pay.peak);
            document.getElementById('payment-trend-yoy').innerText = pctLabel(pay.yoy_pct) + ' YoY';

            if (saleChart && sale.values) {
                saleChart.data.labels = t.labels || saleChart.data.labels;
                saleChart.data.datasets[0].data = sale.values;
                saleChart.update('none');
            }
            if (paymentChart && pay.values) {
                paymentChart.data.labels = t.labels || paymentChart.data.labels;
                paymentChart.data.datasets[0].data = pay.values;
                paymentChart.update('none');
            }

            renderAgents(d.agents || {});
            renderSegments(d.segments || {});
            // Payments stream — only invoice_payment_heads by h.date (never invoice fallback)
            renderInvoices(d.today_payments || []);
            const latestEl = document.getElementById('wall-latest-tx');
            latestEl.innerText = d.latest_tx || 'No recent transactions';
            latestEl.title = d.latest_tx || '';
        }

        function renderAgents(agents) {
            const list = agents.list || [];
            const el = document.getElementById('top-agents-list');
            document.getElementById('agents-active').innerText = 'Active Staff: ' + (agents.active_staff || list.length);
            const metricLabel = document.getElementById('agents-metric-label');
            if (metricLabel) {
                metricLabel.innerText = agents.label || 'This Month Payment';
            }

            if (!list.length) {
                el.innerHTML = '<div class="text-center text-slate-400 py-4 text-sm">No payment data this month</div>';
                return;
            }

            el.innerHTML = list.map(function (a, i) {
                const bg = i === 0
                    ? 'bg-slate-50 px-2.5 py-2 rounded-lg border border-slate-200'
                    : 'bg-white px-2.5 py-2 rounded-lg border border-slate-100';
                const rankColor = i === 0 ? 'text-amber-600' : 'text-slate-500';
                const nameCls = i === 0 ? 'text-slate-900 font-extrabold' : 'text-slate-900 font-semibold';
                const payCount = a.orders ? ' <span class="text-slate-500 font-semibold text-xs">(' + a.orders + ' Pay)</span>' : '';
                const safeName = escapeHtml(a.name);
                return '<div class="' + bg + ' flex justify-between items-center gap-2">' +
                    '<div class="flex items-center min-w-0 flex-1 gap-1.5">' +
                    '<span class="' + rankColor + ' font-bold tabular-nums shrink-0">#' + a.rank + '</span>' +
                    '<span class="' + nameCls + ' name-clip" title="' + safeName + '">' + safeName + '</span>' +
                    '</div>' +
                    '<span class="text-emerald-700 font-extrabold tabular-nums shrink-0 text-sm">' + money(a.amount) + payCount + '</span>' +
                    '</div>';
            }).join('');
        }

        function renderSegments(seg) {
            const fmt = function (count, pct) {
                return Number(count || 0).toLocaleString() + ' · ' + (pct || 0) + '%';
            };
            document.getElementById('seg-new-pct').innerText = fmt(seg.new, seg.new_pct);
            document.getElementById('seg-running-pct').innerText = fmt(seg.running, seg.running_pct);
            document.getElementById('seg-dead-pct').innerText = fmt(seg.dead, seg.dead_pct);
            document.getElementById('seg-quote-recent-pct').innerText = fmt(seg.quote_recent, seg.quote_recent_pct);
            document.getElementById('seg-quote-lifetime-pct').innerText = fmt(seg.quote_lifetime_other != null ? seg.quote_lifetime_other : seg.quote_lifetime, seg.quote_lifetime_pct);
            if (segmentChart) {
                if (seg.labels) segmentChart.data.labels = seg.labels;
                // Chart slices are exclusive: Lifetime Other (excluding Recent) so pie doesn't double-count
                segmentChart.data.datasets[0].data = seg.values || [
                    seg.new || 0,
                    seg.running || 0,
                    seg.dead || 0,
                    seg.quote_recent || 0,
                    seg.quote_lifetime_other || 0
                ];
                segmentChart.update('none');
            }
        }

        function typeColor(type) {
            if (type === 'Payment') return 'text-emerald-700';
            if (type === 'Reorder') return 'text-emerald-700';
            if (type === 'VIP') return 'text-amber-700';
            return 'text-indigo-700';
        }

        function statusBadge(status) {
            const s = String(status || '').toLowerCase();
            if (s === 'paid' || s === 'succeeded') return 'bg-emerald-100 text-emerald-800';
            if (s === 'partially_paid' || s === 'part paid') return 'bg-amber-100 text-amber-800';
            if (s === 'overdue' || s === 'cancelled' || s === 'void') return 'bg-rose-100 text-rose-800';
            if (s === 'issued' || s === 'approved') return 'bg-indigo-100 text-indigo-800';
            if (s === 'draft') return 'bg-slate-100 text-slate-700';
            return 'bg-rose-100 text-rose-800';
        }

        function renderInvoices(rows) {
            const el = document.getElementById('invoice-sidebar-list');
            const isPayments = rows.length && (rows[0].type === 'Payment' || String(rows[0].id || '').indexOf('PAY-') === 0);
            document.getElementById('invoice-fresh-count').innerText = rows.length + (isPayments ? ' Payments' : ' Invoices');

            if (!rows.length) {
                el.innerHTML = '<div class="text-center text-slate-400 py-4 text-sm">No recent payments</div>';
                return;
            }

            el.innerHTML = rows.map(function (inv) {
                const label = inv.type === 'Payment'
                    ? ('succeeded' + (inv.payment_date || inv.received_at ? ' · ' + (inv.payment_date || inv.received_at) : ''))
                    : (inv.invoice_date
                        ? (String(inv.status || '').replace(/_/g, ' ') + ' · ' + inv.invoice_date)
                        : (inv.type === 'New' ? 'New Customer' : (inv.type === 'VIP' ? 'VIP Account' : inv.type)));
                const safeName = escapeHtml(inv.name);
                const badge = inv.type === 'Payment' ? statusBadge('succeeded') : statusBadge(inv.status);
                const statusText = inv.type === 'Payment' ? 'succeeded' : escapeHtml(String(inv.status || '').replace(/_/g, ' '));
                return '<div class="bg-slate-50 hover:bg-slate-100 px-2.5 py-2 rounded-xl border border-slate-200 flex items-center justify-between gap-2 transition">' +
                    '<div class="min-w-0 flex-1">' +
                    '<div class="flex items-center gap-2 min-w-0">' +
                    '<span class="font-extrabold ' + typeColor(inv.type) + ' shrink-0 text-sm">#' + escapeHtml(String(inv.id).replace(/^#?/, '')) + '</span>' +
                    '<span class="text-slate-900 font-bold text-sm name-clip" title="' + safeName + '">' + safeName + '</span>' +
                    '</div>' +
                    '<span class="text-xs text-slate-600 font-semibold">' + escapeHtml(label) + ' • ' + escapeHtml(inv.ago || '') + '</span>' +
                    '</div>' +
                    '<div class="text-right shrink-0">' +
                    '<p class="font-extrabold text-slate-900 text-sm tabular-nums">' + money(inv.amount) + '</p>' +
                    '<span class="text-xs px-1.5 py-0.5 ' + badge + ' rounded font-bold">' + statusText + '</span>' +
                    '</div></div>';
            }).join('');
        }

        function escapeHtml(str) {
            return String(str == null ? '' : str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function openExportModal() {
            document.getElementById('exportModal').classList.remove('hidden');
        }
        function closeExportModal() {
            document.getElementById('exportModal').classList.add('hidden');
        }

        function executeExport(type) {
            closeExportModal();
            if (type === 'CSV') {
                window.location.href = EXPORT_URL;
                showToast('CSV Report downloading ($ USD)!');
            } else {
                showToast('Executive PDF Report — opening print view');
                window.print();
            }
        }

        function triggerWinbackCampaign() {
            const n = salesData.deadCustomers || 0;
            showToast('Win-back list ready: ' + n + ' dead accounts (SMS dispatch from CRM).');
        }

        function showToast(message) {
            const toast = document.getElementById('toast');
            document.getElementById('toast-msg').innerText = message;
            toast.classList.remove('translate-y-20', 'opacity-0');
            setTimeout(() => {
                toast.classList.add('translate-y-20', 'opacity-0');
            }, 3500);
        }
    </script>
    @include('vendor.voyager.lcd.marquee-rotate')
</body>
</html>
