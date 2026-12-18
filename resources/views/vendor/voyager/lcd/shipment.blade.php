<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>TransitTrack Pro - Print247 Shipment LCD</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @keyframes pulse-slow {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.6; }
        }
        .animate-pulse-slow {
            animation: pulse-slow 3s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }
        ::-webkit-scrollbar { width: 4px; height: 4px; }
        ::-webkit-scrollbar-track { background: rgba(241, 245, 249, 0.8); }
        ::-webkit-scrollbar-thumb { background: rgba(99, 102, 241, 0.4); border-radius: 2px; }
        html, body { overflow: hidden; height: 100vh; margin: 0; }
    </style>
</head>
<body class="bg-slate-100 font-sans text-slate-800 h-full flex flex-col select-none">

    <div id="app" class="h-full flex flex-col justify-between p-3 gap-3 overflow-hidden">

        <header class="bg-white border border-slate-200 rounded-2xl px-4 py-2.5 flex justify-between items-center shadow-sm shrink-0">
            <div class="flex items-center space-x-3">
                <div class="bg-indigo-600 p-2 rounded-xl text-lg shadow-md shadow-indigo-500/20">
                    <i class="fa-solid fa-tv text-white"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="text-base font-bold tracking-wide text-slate-900">TRANSITTRACK 50" LCD WALLBOARD</h1>
                        <span class="bg-emerald-100 text-emerald-700 text-[10px] font-bold px-2.5 py-0.5 rounded-full border border-emerald-200 flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span> LIVE ERP
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-500">This month only · Synced from us_shipment_tracking · <span id="period-label">—</span></p>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <div class="hidden sm:flex items-center bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5 text-xs">
                    <span class="text-slate-500 mr-2">TODAY STATUS:</span>
                    <span id="header-today-value" class="font-mono font-bold text-indigo-600">0 Dispatched / 0 Delivered</span>
                </div>
                <div class="text-right">
                    <div id="current-date" class="text-xs bg-slate-50 px-3 py-1 rounded-xl text-slate-700 border border-slate-200 font-mono"></div>
                </div>
                <a href="{{ route('lcd-wallboard') }}" class="bg-slate-800 hover:bg-slate-900 text-white px-3 py-1.5 rounded-xl text-xs font-semibold shadow transition flex items-center gap-1.5">
                    <i class="fa-solid fa-display"></i> Marquee
                </a>
                <button onclick="toggleWallboardMode()" id="wallboard-btn" class="bg-indigo-600 hover:bg-indigo-700 text-white px-3 py-1.5 rounded-xl text-xs font-semibold shadow transition flex items-center gap-1.5">
                    <i class="fa-solid fa-expand"></i> Fullscreen
                </button>
            </div>
        </header>

        <section class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5 shrink-0">
            <div class="bg-white p-3 rounded-xl shadow-sm border border-slate-200 flex flex-col justify-between">
                <p class="text-[10px] font-semibold text-blue-600 uppercase tracking-wider">THIS MONTH SHIPPED</p>
                <div class="flex items-baseline justify-between mt-1">
                    <h3 id="stat-month-shipped" class="text-lg font-black text-blue-600 font-mono">0 Orders</h3>
                    <span class="text-[10px] text-slate-400 font-mono" id="stat-month-shipped-units">0 Trackings</span>
                </div>
            </div>
            <div class="bg-white p-3 rounded-xl shadow-sm border border-slate-200 flex flex-col justify-between">
                <p class="text-[10px] font-semibold text-emerald-600 uppercase tracking-wider">THIS MONTH DELIVERED</p>
                <div class="flex items-baseline justify-between mt-1">
                    <h3 id="stat-month-delivered" class="text-lg font-black text-emerald-600 font-mono">0 Orders</h3>
                    <span class="text-[10px] text-slate-400 font-mono" id="stat-month-delivered-units">0 Trackings</span>
                </div>
            </div>
            <div class="bg-white p-3 rounded-xl shadow-sm border border-slate-200 flex flex-col justify-between">
                <p class="text-[10px] font-semibold text-indigo-600 uppercase tracking-wider">ACTIVE IN TRANSIT</p>
                <div class="flex items-baseline justify-between mt-1">
                    <h3 id="stat-month-transit" class="text-lg font-black text-indigo-600 font-mono">0 Orders</h3>
                    <span class="text-[10px] text-slate-400 font-mono" id="stat-month-transit-units">0 Trackings</span>
                </div>
            </div>
            <div class="bg-white p-3 rounded-xl shadow-sm border border-slate-200 flex flex-col justify-between">
                <p class="text-[10px] font-semibold text-amber-600 uppercase tracking-wider">PARTIAL SHIPMENTS</p>
                <div class="flex items-baseline justify-between mt-1">
                    <h3 id="stat-month-partial" class="text-lg font-black text-amber-600 font-mono">0 Orders</h3>
                    <span class="text-[10px] text-slate-400 font-mono">Pending Qty</span>
                </div>
            </div>
            <div class="bg-white p-3 rounded-xl shadow-sm border border-slate-200 flex flex-col justify-between">
                <p class="text-[10px] font-semibold text-blue-500 uppercase tracking-wider">TODAY DISPATCHED</p>
                <div class="flex items-baseline justify-between mt-1">
                    <h3 id="stat-today-dispatch" class="text-lg font-black text-blue-500 font-mono">0 Orders</h3>
                    <span class="text-[10px] text-slate-400 font-mono" id="stat-today-dispatch-units">0 Trackings</span>
                </div>
            </div>
            <div class="bg-white p-3 rounded-xl shadow-sm border border-slate-200 flex flex-col justify-between">
                <p class="text-[10px] font-semibold text-emerald-500 uppercase tracking-wider">TODAY DELIVERED</p>
                <div class="flex items-baseline justify-between mt-1">
                    <h3 id="stat-today-delivered" class="text-lg font-black text-emerald-500 font-mono">0 Orders</h3>
                    <span class="text-[10px] text-slate-400 font-mono" id="stat-today-delivered-units">0 Trackings</span>
                </div>
            </div>
        </section>

        <main class="flex-1 grid grid-cols-1 lg:grid-cols-12 gap-3 min-h-0">
            <div class="lg:col-span-6 flex flex-col gap-2.5 min-h-0">
                <div class="bg-white p-3 rounded-2xl shadow-sm border border-slate-200 flex-1 flex flex-col min-h-0">
                    <div class="flex justify-between items-center mb-1 shrink-0">
                        <h3 class="font-bold text-xs text-slate-900 flex items-center gap-1.5">
                            <i class="fa-solid fa-chart-column text-indigo-600"></i> YEAR ORDERS <span class="text-[9px] text-slate-400 font-normal" id="year-chart-subtitle">(2026 · Monthly)</span>
                        </h3>
                        <span id="chart-peak-1" class="text-[10px] font-mono text-indigo-600 font-bold">Peak: 0 Orders</span>
                    </div>
                    <div class="relative w-full flex-1 min-h-[110px]">
                        <canvas id="yearChart"></canvas>
                    </div>
                </div>
                <div class="bg-white p-3 rounded-2xl shadow-sm border border-slate-200 flex-1 flex flex-col min-h-0">
                    <div class="flex justify-between items-center mb-1 shrink-0">
                        <h3 class="font-bold text-xs text-slate-900 flex items-center gap-1.5">
                            <i class="fa-solid fa-chart-line text-emerald-600"></i> DAILY DISPATCH <span class="text-[9px] text-slate-400 font-normal" id="daily-chart-subtitle">(This Month)</span>
                        </h3>
                        <span id="chart-peak-2" class="text-[10px] font-mono text-emerald-600 font-bold">Peak: 0 Orders</span>
                    </div>
                    <div class="relative w-full flex-1 min-h-[110px]">
                        <canvas id="dailyChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-6 grid grid-cols-1 md:grid-cols-2 gap-3 min-h-0">
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 flex flex-col min-h-0 overflow-hidden p-3 gap-2">
                    <div class="flex justify-between items-center shrink-0">
                        <h3 class="font-bold text-xs text-blue-700 flex items-center gap-1.5">
                            <i class="fa-solid fa-truck-fast"></i> THIS MONTH SHIPPED / ACTIVE
                        </h3>
                        <span id="shipped-count-badge" class="px-2 py-0.5 bg-blue-100 text-blue-700 rounded text-[9px] font-semibold border border-blue-200">0 Shipped</span>
                    </div>
                    <div class="relative shrink-0">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-2.5 text-slate-400 text-[11px]">
                            <i class="fa-solid fa-magnifying-glass"></i>
                        </span>
                        <input type="text" id="search-shipped" oninput="renderLists()" placeholder="Search shipped orders..." class="w-full pl-8 pr-2.5 py-1 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:ring-1 focus:ring-blue-500">
                    </div>
                    <div class="overflow-y-auto flex-1 rounded-xl border border-slate-200 bg-slate-50/50 p-1.5 space-y-1.5" id="shipped-orders-container"></div>
                </div>

                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 flex flex-col min-h-0 overflow-hidden p-3 gap-2">
                    <div class="flex justify-between items-center shrink-0">
                        <h3 class="font-bold text-xs text-emerald-700 flex items-center gap-1.5">
                            <i class="fa-solid fa-circle-check"></i> THIS MONTH DELIVERED
                        </h3>
                        <span id="delivered-count-badge" class="px-2 py-0.5 bg-emerald-100 text-emerald-700 rounded text-[9px] font-semibold border border-emerald-200">0 Delivered</span>
                    </div>
                    <div class="relative shrink-0">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-2.5 text-slate-400 text-[11px]">
                            <i class="fa-solid fa-magnifying-glass"></i>
                        </span>
                        <input type="text" id="search-delivered" oninput="renderLists()" placeholder="Search delivered orders..." class="w-full pl-8 pr-2.5 py-1 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                    </div>
                    <div class="overflow-y-auto flex-1 rounded-xl border border-slate-200 bg-slate-50/50 p-1.5 space-y-1.5" id="delivered-orders-container"></div>
                </div>
            </div>
        </main>

        <footer class="bg-white border border-slate-200 rounded-xl px-4 py-2 flex justify-between items-center shadow-sm shrink-0 text-xs">
            <div class="flex items-center space-x-2 min-w-0">
                <span class="bg-indigo-600 text-white text-[10px] font-bold px-2 py-0.5 rounded uppercase shrink-0">Latest LCD TX</span>
                <span id="footer-latest-tx" class="text-slate-700 font-mono text-[11px] truncate">Waiting for ERP sync…</span>
            </div>
            <div class="flex items-center gap-3 shrink-0">
                <span id="sync-stamp" class="text-slate-400 font-mono text-[10px]"></span>
                <span class="text-slate-500 font-mono text-[11px]">TransitTrack Pro Day Vision</span>
            </div>
        </footer>
    </div>

    <script>
        const DATA_URL = @json($dataUrl);
        const REFRESH_MS = 60000;
        let shipmentsShipped = [];
        let shipmentsDelivered = [];
        let isWallboardActive = false;
        let yearChartInstance = null;
        let dailyChartInstance = null;

        document.getElementById('current-date').innerText = new Date().toLocaleDateString('en-US', {
            timeZone: 'America/Chicago',
            weekday: 'long', month: 'short', day: 'numeric', year: 'numeric'
        }).toUpperCase() + ' · TX CT';

        function esc(s) {
            return String(s == null ? '' : s)
                .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
        }

        function renderLists() {
            const shippedContainer = document.getElementById('shipped-orders-container');
            const deliveredContainer = document.getElementById('delivered-orders-container');
            const searchShipped = (document.getElementById('search-shipped').value || '').toLowerCase();
            const searchDelivered = (document.getElementById('search-delivered').value || '').toLowerCase();

            const shippedList = shipmentsShipped.filter(s =>
                (s.id || '').toLowerCase().includes(searchShipped) ||
                (s.customer || '').toLowerCase().includes(searchShipped) ||
                (s.item || '').toLowerCase().includes(searchShipped)
            );
            const deliveredList = shipmentsDelivered.filter(s =>
                (s.id || '').toLowerCase().includes(searchDelivered) ||
                (s.customer || '').toLowerCase().includes(searchDelivered) ||
                (s.item || '').toLowerCase().includes(searchDelivered)
            );

            document.getElementById('shipped-count-badge').innerText = shippedList.length + ' Shipped';
            document.getElementById('delivered-count-badge').innerText = deliveredList.length + ' Delivered';

            shippedContainer.innerHTML = '';
            if (!shippedList.length) {
                shippedContainer.innerHTML = '<div class="p-3 text-center text-slate-400 text-xs">No active shipped orders</div>';
            } else {
                shippedList.forEach(s => {
                    const typeBadge = s.type === 'Complete'
                        ? 'bg-emerald-100 text-emerald-700 border-emerald-200'
                        : 'bg-amber-100 text-amber-700 border-amber-200';
                    const div = document.createElement('div');
                    div.className = 'bg-white p-2.5 rounded-xl border border-slate-200 flex justify-between items-center';
                    div.innerHTML = `
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5">
                                <span class="font-mono font-bold text-blue-600 text-[10px]">${esc(s.id)}</span>
                                <span class="px-1.5 py-0.2 rounded text-[8px] font-bold border ${typeBadge}">${esc(s.type)}</span>
                            </div>
                            <div class="font-semibold text-slate-800 text-[11px] truncate max-w-[160px]">${esc(s.customer)}</div>
                            <div class="text-[9px] text-slate-500 truncate max-w-[180px]">${esc(s.item)} (${esc(s.courier)})</div>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="font-mono font-bold text-slate-900 text-xs">${esc(s.qty)} Track</span>
                            <div class="text-[9px] text-blue-600 font-semibold">${esc(s.status)}</div>
                        </div>`;
                    shippedContainer.appendChild(div);
                });
            }

            deliveredContainer.innerHTML = '';
            if (!deliveredList.length) {
                deliveredContainer.innerHTML = '<div class="p-3 text-center text-slate-400 text-xs">No delivered orders found</div>';
            } else {
                deliveredList.forEach(s => {
                    const typeBadge = s.type === 'Complete'
                        ? 'bg-emerald-100 text-emerald-700 border-emerald-200'
                        : 'bg-amber-100 text-amber-700 border-amber-200';
                    const div = document.createElement('div');
                    div.className = 'bg-white p-2.5 rounded-xl border border-slate-200 flex justify-between items-center';
                    div.innerHTML = `
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5">
                                <span class="font-mono font-bold text-emerald-600 text-[10px]">${esc(s.id)}</span>
                                <span class="px-1.5 py-0.2 rounded text-[8px] font-bold border ${typeBadge}">${esc(s.type)}</span>
                            </div>
                            <div class="font-semibold text-slate-800 text-[11px] truncate max-w-[160px]">${esc(s.customer)}</div>
                            <div class="text-[9px] text-slate-500 truncate max-w-[180px]">${esc(s.item)} (${esc(s.courier)})</div>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="font-mono font-bold text-slate-900 text-xs">${esc(s.qty)} Track</span>
                            <div class="text-[9px] text-emerald-600 font-semibold">Delivered (${esc(s.date)})</div>
                        </div>`;
                    deliveredContainer.appendChild(div);
                });
            }
        }

        function applyKpis(k) {
            k = k || {};
            document.getElementById('stat-month-shipped').innerText = (k.month_shipped_orders || 0) + ' Orders';
            document.getElementById('stat-month-shipped-units').innerText = (k.month_shipped_units || 0) + ' Trackings';
            document.getElementById('stat-month-delivered').innerText = (k.month_delivered_orders || 0) + ' Orders';
            document.getElementById('stat-month-delivered-units').innerText = (k.month_delivered_units || 0) + ' Trackings';
            document.getElementById('stat-month-transit').innerText = (k.transit_orders || 0) + ' Orders';
            document.getElementById('stat-month-transit-units').innerText = (k.transit_units || 0) + ' Trackings';
            document.getElementById('stat-month-partial').innerText = (k.partial_orders || 0) + ' Orders';
            document.getElementById('stat-today-dispatch').innerText = (k.today_dispatch_orders || 0) + ' Orders';
            document.getElementById('stat-today-dispatch-units').innerText = (k.today_dispatch_units || 0) + ' Trackings';
            document.getElementById('stat-today-delivered').innerText = (k.today_delivered_orders || 0) + ' Orders';
            document.getElementById('stat-today-delivered-units').innerText = (k.today_delivered_units || 0) + ' Trackings';
            document.getElementById('header-today-value').innerText =
                (k.today_dispatch_orders || 0) + ' Dispatched / ' + (k.today_delivered_orders || 0) + ' Delivered';
        }

        function makeLineChart(canvasId, color, fill, labels) {
            const ctx = document.getElementById(canvasId).getContext('2d');
            return new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels || [],
                    datasets: [{
                        data: [],
                        borderColor: color,
                        backgroundColor: fill,
                        borderWidth: 2,
                        fill: true,
                        tension: 0.35,
                        pointRadius: 3,
                        pointHoverRadius: 3,
                        pointBackgroundColor: color,
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: { padding: { top: 16, right: 6 } },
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
                            offset: 1,
                            clamp: true,
                            clip: false,
                            color: color,
                            backgroundColor: 'rgba(255,255,255,0.92)',
                            borderColor: color,
                            borderWidth: 1,
                            borderRadius: 3,
                            padding: { top: 1, bottom: 0, left: 3, right: 3 },
                            font: { size: 8, weight: '800' },
                            formatter: function (value) {
                                const n = Number(value) || 0;
                                return n >= 1000 ? (n / 1000).toFixed(1) + 'k' : String(n);
                            }
                        }
                    },
                    scales: {
                        x: { display: true, grid: { color: 'rgba(226, 232, 240, 0.8)' }, ticks: { color: '#64748b', font: { size: 9 }, maxRotation: 0, autoSkip: true, maxTicksLimit: 16 } },
                        y: { display: false, grid: { color: 'rgba(226, 232, 240, 0.8)' }, beginAtZero: true }
                    }
                },
                plugins: [ChartDataLabels]
            });
        }

        function initCharts() {
            yearChartInstance = makeLineChart(
                'yearChart',
                '#4f46e5',
                'rgba(79, 70, 229, 0.08)',
                ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']
            );
            dailyChartInstance = makeLineChart(
                'dailyChart',
                '#16a34a',
                'rgba(22, 163, 74, 0.08)',
                []
            );
        }

        function applyCharts(yearTrend, dispatchTrend) {
            if (yearChartInstance && yearTrend) {
                yearChartInstance.data.labels = yearTrend.labels || yearChartInstance.data.labels;
                yearChartInstance.data.datasets[0].data = yearTrend.values || [];
                yearChartInstance.update('none');
                document.getElementById('chart-peak-1').innerText =
                    'Peak: ' + Number(yearTrend.peak || 0).toLocaleString() + ' Orders';
                const yearSub = document.getElementById('year-chart-subtitle');
                if (yearSub) yearSub.innerText = '(' + (yearTrend.year || new Date().getFullYear()) + ' · Monthly)';
            }
            if (dailyChartInstance && dispatchTrend) {
                dailyChartInstance.data.labels = dispatchTrend.labels || dailyChartInstance.data.labels;
                dailyChartInstance.data.datasets[0].data = dispatchTrend.values || [];
                dailyChartInstance.update('none');
                document.getElementById('chart-peak-2').innerText =
                    'Peak: ' + Number(dispatchTrend.peak || 0).toLocaleString() + ' Orders';
                const daySub = document.getElementById('daily-chart-subtitle');
                if (daySub) daySub.innerText = '(' + (dispatchTrend.month_label || 'This Month') + ' · Daily)';
            }
        }

        async function loadDashboard() {
            try {
                const res = await fetch(DATA_URL, { cache: 'no-store', headers: { 'Accept': 'application/json' } });
                const json = await res.json();
                if (!json.success) throw new Error(json.message || 'Load failed');
                shipmentsShipped = json.shipped || [];
                shipmentsDelivered = json.delivered || [];
                applyKpis(json.kpis);
                applyCharts(json.year_trend, json.dispatch_trend);
                renderLists();
                if (json.period_label) {
                    const pl = document.getElementById('period-label');
                    if (pl) pl.innerText = json.period_label;
                }
                document.getElementById('footer-latest-tx').innerText = json.latest_tx || 'No recent shipment activity';
                document.getElementById('sync-stamp').innerText = json.generated_at ? ('Synced ' + json.generated_at) : '';
            } catch (e) {
                console.warn('Shipment LCD sync failed', e);
                document.getElementById('footer-latest-tx').innerText = 'Unable to sync ERP shipments — retrying…';
            }
        }

        function toggleWallboardMode() {
            isWallboardActive = !isWallboardActive;
            const btn = document.getElementById('wallboard-btn');
            if (isWallboardActive) {
                btn.className = 'bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-1.5 rounded-xl text-xs font-semibold shadow transition flex items-center gap-1.5 animate-pulse';
                btn.innerHTML = '<i class="fa-solid fa-compress"></i> Exit Fullscreen';
                if (document.documentElement.requestFullscreen) {
                    document.documentElement.requestFullscreen().catch(function () {});
                }
            } else {
                btn.className = 'bg-indigo-600 hover:bg-indigo-700 text-white px-3 py-1.5 rounded-xl text-xs font-semibold shadow transition flex items-center gap-1.5';
                btn.innerHTML = '<i class="fa-solid fa-expand"></i> Fullscreen';
                if (document.exitFullscreen) document.exitFullscreen().catch(function () {});
            }
        }

        window.onload = function () {
            initCharts();
            loadDashboard();
            setInterval(loadDashboard, REFRESH_MS);
        };
    </script>
    @include('vendor.voyager.lcd.marquee-rotate', ['marqueeUrls' => $marqueeUrls ?? null])
</body>
</html>
