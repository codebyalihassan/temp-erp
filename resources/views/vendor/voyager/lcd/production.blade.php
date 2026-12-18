<!DOCTYPE html>
<html lang="en" class="h-full overflow-hidden">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print247 Production Center</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        daybg: '#f8fafc',
                        daycard: '#ffffff',
                        dayborder: '#e2e8f0',
                        nightbg: '#020617',
                        nightcard: '#0f172a',
                        nightborder: '#1e293b'
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2"></script>
    <style>
        html, body { height: 100%; max-height: 100%; overflow: hidden; }
        body { font-family: 'Inter', sans-serif; }
        .mono-font { font-family: 'JetBrains Mono', monospace; }
        * { scrollbar-width: none; }
        *::-webkit-scrollbar { display: none; }
        .lcd-shell {
            height: 100vh;
            height: 100dvh;
            max-height: 100vh;
            max-height: 100dvh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }
        .lcd-main {
            flex: 1 1 auto;
            min-height: 0;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        .lcd-bottom {
            flex: 1 1 auto;
            min-height: 0;
            overflow: hidden;
        }
        .line-clamp-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
    </style>
</head>
<body class="bg-daybg dark:bg-nightbg text-slate-900 dark:text-slate-100 overflow-hidden transition-colors duration-300">

<div class="lcd-shell">
    <header class="shrink-0 bg-daycard dark:bg-slate-900 border-b border-dayborder dark:border-slate-800 px-4 py-2 flex justify-between items-center gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <div class="bg-blue-600 p-2 rounded-lg text-white shadow-md shadow-blue-600/25 shrink-0">
                <i class="fa-solid fa-globe text-lg"></i>
            </div>
            <div class="min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <h1 class="text-lg xl:text-xl font-black tracking-wider uppercase bg-gradient-to-r from-blue-700 to-indigo-700 dark:from-blue-400 dark:to-indigo-300 bg-clip-text text-transparent truncate">Print247 Production Center</h1>
                    <span class="bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 border border-emerald-500/20 text-[10px] font-bold px-2 py-0.5 rounded-full flex items-center gap-1 shrink-0">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span> LCD LIVE
                    </span>
                </div>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">Facility organogram · <span id="period-label">This Month</span></p>
            </div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <div class="hidden lg:flex items-center bg-slate-100 dark:bg-slate-950 p-0.5 rounded-lg border border-dayborder dark:border-slate-800">
                <button onclick="filterRegion('all')" id="btn-all" class="px-2.5 py-1 rounded-md text-[11px] font-bold bg-blue-600 text-white transition">All</button>
                <button onclick="filterRegion('China')" id="btn-China" class="px-2.5 py-1 rounded-md text-[11px] font-bold text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition">China</button>
                <button onclick="filterRegion('USA')" id="btn-USA" class="px-2.5 py-1 rounded-md text-[11px] font-bold text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition">USA</button>
                <button onclick="filterRegion('3rd Party')" id="btn-3rd Party" class="px-2.5 py-1 rounded-md text-[11px] font-bold text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition">3rd Party</button>
            </div>
            <button onclick="toggleTheme()" class="bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 px-2.5 py-1.5 rounded-lg text-xs font-semibold border border-dayborder dark:border-slate-700 flex items-center gap-1.5">
                <i id="theme-icon" class="fa-solid fa-moon text-indigo-600 dark:text-amber-400"></i>
                <span id="theme-text" class="hidden xl:inline">Night</span>
            </button>
            <div class="text-right hidden sm:block">
                <div id="live-clock" class="mono-font text-base font-bold text-slate-800 dark:text-slate-200 leading-none">00:00:00</div>
                <div id="live-date" class="text-[10px] text-slate-500 dark:text-slate-400">—</div>
                <div class="text-[9px] font-bold text-slate-400 uppercase tracking-wide">Texas · CT</div>
            </div>
            <button onclick="toggleFullscreen()" class="bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 px-2.5 py-1.5 rounded-lg text-xs font-semibold border border-dayborder dark:border-slate-700">
                <i class="fa-solid fa-expand"></i>
            </button>
            <a href="{{ route('lcd-wallboard') }}" class="bg-slate-800 hover:bg-slate-900 text-white px-2.5 py-1.5 rounded-lg text-xs font-semibold shadow-sm flex items-center gap-1.5">
                <i class="fa-solid fa-display"></i> Marquee
            </a>
            <button onclick="syncFromErp()" class="bg-blue-600 hover:bg-blue-500 text-white px-2.5 py-1.5 rounded-lg text-xs font-semibold shadow-sm flex items-center gap-1.5">
                <i id="sync-icon" class="fa-solid fa-rotate"></i> Sync
            </button>
        </div>
    </header>

    <main class="lcd-main px-3 py-2 max-w-[1920px] mx-auto w-full">
        <div class="shrink-0 grid grid-cols-5 gap-2">
            <div class="bg-daycard dark:bg-slate-900 border border-dayborder dark:border-slate-800 rounded-xl px-3 py-2 relative overflow-hidden">
                <p class="text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Active Facilities</p>
                <div class="flex items-baseline justify-between mt-1 gap-2">
                    <h3 class="text-2xl font-black mono-font text-slate-900 dark:text-white leading-none" id="kpi-total-facilities">—</h3>
                    <span class="text-[10px] text-emerald-700 dark:text-emerald-400 bg-emerald-500/10 px-1.5 py-0.5 rounded font-semibold" id="kpi-facilities-badge">—</span>
                </div>
                <div class="w-full bg-slate-200 dark:bg-slate-800 h-1 rounded-full mt-2 overflow-hidden">
                    <div class="bg-blue-600 h-full rounded-full" id="kpi-facilities-bar" style="width: 0%"></div>
                </div>
            </div>

            <div class="bg-daycard dark:bg-slate-900 border border-dayborder dark:border-slate-800 rounded-xl px-3 py-2 relative overflow-hidden">
                <p class="text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Highest Load Plant</p>
                <h3 class="text-lg font-black text-amber-700 dark:text-amber-400 truncate mt-1 leading-tight" id="kpi-bottleneck">—</h3>
                <p class="text-[10px] text-amber-700 dark:text-amber-400 mt-1.5 font-medium truncate" id="kpi-bottleneck-note">Loading…</p>
            </div>

            <div class="bg-daycard dark:bg-slate-900 border border-dayborder dark:border-slate-800 rounded-xl px-3 py-2 relative overflow-hidden">
                <p class="text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Orders / Weight</p>
                <div class="flex items-baseline justify-between mt-1 gap-2">
                    <h3 class="text-2xl font-black mono-font text-slate-900 dark:text-white leading-none" id="kpi-output">—</h3>
                    <span class="text-[10px] text-slate-500 dark:text-slate-400" id="kpi-output-unit">—</span>
                </div>
                <div class="w-full bg-slate-200 dark:bg-slate-800 h-1 rounded-full mt-2 overflow-hidden">
                    <div class="bg-emerald-600 h-full rounded-full" id="kpi-output-bar" style="width: 100%"></div>
                </div>
            </div>

            <div class="bg-daycard dark:bg-slate-900 border border-dayborder dark:border-slate-800 rounded-xl px-3 py-2 relative overflow-hidden">
                <p class="text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Period Sales</p>
                <div class="flex items-baseline justify-between mt-1 gap-2">
                    <h3 class="text-2xl font-black mono-font text-emerald-700 dark:text-emerald-400 leading-none" id="kpi-sales">—</h3>
                    <span class="text-[10px] text-slate-500 dark:text-slate-400" id="kpi-sales-avg">—</span>
                </div>
                <div class="w-full bg-slate-200 dark:bg-slate-800 h-1 rounded-full mt-2 overflow-hidden">
                    <div class="bg-emerald-600 h-full rounded-full" id="kpi-sales-bar" style="width: 0%"></div>
                </div>
            </div>

            <div class="bg-daycard dark:bg-slate-900 border border-dayborder dark:border-slate-800 rounded-xl px-3 py-2 relative overflow-hidden">
                <p class="text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Delivered / Closed</p>
                <div class="flex items-baseline justify-between mt-1 gap-2">
                    <h3 class="text-2xl font-black mono-font text-indigo-700 dark:text-indigo-400 leading-none" id="kpi-efficiency">—</h3>
                    <span class="text-[10px] text-slate-500 dark:text-slate-400 bg-slate-500/10 px-1.5 py-0.5 rounded font-semibold" id="kpi-efficiency-badge">—</span>
                </div>
                <div class="w-full bg-slate-200 dark:bg-slate-800 h-1 rounded-full mt-2 overflow-hidden">
                    <div class="bg-indigo-600 h-full rounded-full" id="kpi-efficiency-bar" style="width: 0%"></div>
                </div>
            </div>
        </div>

        <div class="lcd-bottom grid grid-cols-3 gap-2">
            <div class="col-span-2 bg-daycard dark:bg-slate-900 border border-dayborder dark:border-slate-800 rounded-xl p-3 flex flex-col min-h-0 overflow-hidden">
                <div class="flex justify-between items-center gap-2 shrink-0 mb-1.5">
                    <div class="min-w-0">
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white flex items-center gap-2">
                            <i class="fa-solid fa-building text-blue-600"></i> Facility Workload & Sales
                        </h2>
                        <p class="text-[10px] text-slate-500 dark:text-slate-400 truncate">Orders, sales, weight & share of period volume</p>
                    </div>
                    <span class="bg-blue-500/10 text-blue-700 dark:text-blue-400 text-[10px] font-semibold px-2 py-0.5 rounded-md border border-blue-500/20 shrink-0" id="facilities-active-badge">—</span>
                </div>

                <div class="shrink-0 overflow-hidden">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-dayborder dark:border-slate-800 text-slate-500 dark:text-slate-400 text-[10px] uppercase tracking-wider">
                                <th class="py-1 px-2">Hub</th>
                                <th class="py-1 px-2">Share</th>
                                <th class="py-1 px-2">Orders</th>
                                <th class="py-1 px-2">Sales</th>
                                <th class="py-1 px-2 text-right">Weight (kg)</th>
                            </tr>
                        </thead>
                        <tbody id="facilities-table-body" class="divide-y divide-dayborder dark:divide-slate-800/60 text-sm"></tbody>
                    </table>
                </div>

                <div class="mt-2 flex-1 min-h-0 flex flex-col overflow-hidden border-t border-dayborder dark:border-slate-800 pt-2">
                    <div class="flex justify-between items-center gap-2 shrink-0 mb-1">
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white flex items-center gap-2">
                            <i class="fa-solid fa-chart-column text-indigo-600"></i> 1-Year Facility Load
                        </h2>
                        <span class="text-[10px] text-slate-500 dark:text-slate-400 font-semibold" id="year-chart-label">Jan – Dec</span>
                    </div>
                    <div class="flex-1 min-h-0 relative">
                        <canvas id="year-load-chart"></canvas>
                    </div>
                </div>

                <div class="shrink-0 mt-1.5 bg-slate-50 dark:bg-slate-950/70 border border-dayborder dark:border-slate-800/80 rounded-lg px-3 py-1.5 flex items-start gap-2">
                    <div class="bg-amber-500/15 text-amber-700 dark:text-amber-400 p-1 rounded-md shrink-0">
                        <i class="fa-solid fa-lightbulb text-[10px]"></i>
                    </div>
                    <p class="text-[11px] text-slate-600 dark:text-slate-400 leading-snug line-clamp-2" id="insight-text">Loading live facility data…</p>
                </div>
            </div>

            <div class="flex flex-col gap-2 min-h-0 overflow-hidden">
                <div class="bg-daycard dark:bg-slate-900 border border-dayborder dark:border-slate-800 rounded-xl p-3 flex-1 min-h-0 overflow-hidden flex flex-col">
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white flex items-center gap-2 mb-2 shrink-0">
                        <i class="fa-solid fa-chart-pie text-emerald-600"></i> Status Mix
                    </h2>
                    <div class="space-y-1.5 flex-1 min-h-0 overflow-hidden" id="status-progress-list"></div>
                    <div class="mt-2 pt-2 border-t border-dayborder dark:border-slate-800 shrink-0">
                        <h3 class="text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1.5">Top Products</h3>
                        <div class="space-y-1" id="top-products-list"></div>
                    </div>
                    <div class="mt-2 pt-2 border-t border-dayborder dark:border-slate-800 shrink-0">
                        <h3 class="text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1.5">Current Hub Share</h3>
                        <div class="space-y-1.5" id="workload-summary-list"></div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer class="shrink-0 bg-daycard dark:bg-slate-900 border-t border-dayborder dark:border-slate-800 px-4 py-1.5 text-[10px] text-slate-500 flex justify-between items-center">
        <div>ERP LCD Command Center · <span id="generated-at">Syncing…</span></div>
        <div class="flex items-center gap-3">
            <span class="flex items-center gap-1"><i class="fa-solid fa-circle text-emerald-500 text-[7px]"></i> Live API</span>
            <span class="flex items-center gap-1"><i class="fa-solid fa-shield-halved text-blue-600"></i> 1-Page Broadcast</span>
        </div>
    </footer>
</div>

<script>
    const ERP_DATA_URL = @json($dataUrl);
    const MONTHLY_SALES_TARGET = 2000000;

    let facilitiesData = [];
    let categoriesData = [];
    let statusesData = [];
    let reportSummary = {};
    let analyticsData = null;
    let yearLoadChart = null;
    let currentFilter = 'all';

    function mapRegion(country, region, name) {
        const c = String(country || '').toLowerCase();
        const r = String(region || '').toLowerCase();
        const n = String(name || '').toLowerCase();
        if (c.includes('china') || r === 'china' || n.includes('shenzhen') || n.includes('wenzhou')) return 'China';
        if (c.includes('usa') || r === 'usa' || n.includes('colorwing') || n.includes('westcott') || n.includes('westcot')) return 'USA';
        if (c.includes('third') || r.includes('third') || n.includes('3rd') || n.includes('third')) return '3rd Party';
        return '3rd Party';
    }

    function money(n) {
        return '$' + Number(n || 0).toLocaleString('en-US', { maximumFractionDigits: 0 });
    }

    function num(n, digits) {
        return Number(n || 0).toLocaleString('en-US', {
            minimumFractionDigits: digits || 0,
            maximumFractionDigits: digits || 0
        });
    }

    function applyOrganogramPayload(payload) {
        if (!payload || !payload.success || !payload.data) return false;

        const data = payload.data;
        const root = data.root || {};
        const children = Array.isArray(root.children) ? root.children : [];
        const report = data.report || {};
        reportSummary = report.summary || {};
        categoriesData = report.categories || [];
        statusesData = report.statuses || [];
        analyticsData = report.analytics || null;

        const totalOrders = Number(reportSummary.orders || root.count || data.total_orders || 0) || 1;
        const maxOrders = Math.max(1, ...children.map(c => Number(c.count || 0)));
        const hasThird = children.some(c => mapRegion(c.country, c.region, c.name) === '3rd Party');

        const rows = children.map(c => {
            const orders = Number(c.count || 0);
            const sales = Number(c.sales || 0);
            const weight = Number(c.weight || 0);
            const share = Math.round((orders / totalOrders) * 100);
            const load = Math.round((orders / maxOrders) * 100);
            return {
                name: c.name + (c.country ? ' (' + c.country + ')' : ''),
                shortName: c.name,
                region: mapRegion(c.country, c.region, c.name),
                load, share, orders, sales,
                salesLabel: money(sales),
                weight,
                weightLabel: num(weight, 2),
                output: num(weight, 0) + ' kg'
            };
        });

        if (!hasThird) {
            rows.push({
                name: '3rd Party Partner Hubs',
                shortName: '3rd party',
                region: '3rd Party',
                load: 0, share: 0, orders: 0, sales: 0,
                salesLabel: '$0', weight: 0, weightLabel: '0.00', output: '0 kg'
            });
        }

        facilitiesData = rows.sort((a, b) => b.orders - a.orders);

        const periodName = (data.periods || []).find(p => p.id === data.selected_period);
        document.getElementById('period-label').innerText = periodName ? periodName.name : 'This Month';
        document.getElementById('generated-at').innerText = 'Synced ' + (data.generated_at || new Date().toLocaleString());

        updateKpis(data, root, totalOrders);
        renderFacilities();
        renderWorkloadSummary();
        renderStatuses();
        renderTopProducts();
        renderInsight();
        renderYearLoadChart();
        return true;
    }

    function updateKpis(data, root, totalOrders) {
        const active = facilitiesData.filter(f => f.orders > 0);
        const top = active[0] || facilitiesData[0];
        const sales = Number(reportSummary.sales || root.sales || 0);
        const weight = Number(reportSummary.weight || root.weight || 0);
        const avgSale = Number(reportSummary.avg_sale || (totalOrders ? sales / totalOrders : 0));
        const closed = statusesData
            .filter(s => /delivered/i.test(s.name))
            .reduce((sum, s) => sum + Number(s.orders || 0), 0);
        const closedPct = totalOrders ? Math.round((closed / totalOrders) * 1000) / 10 : 0;
        const salesTargetPct = Math.min(100, Math.round((sales / MONTHLY_SALES_TARGET) * 100));

        document.getElementById('kpi-total-facilities').innerText = active.length + ' Hubs';
        document.getElementById('kpi-facilities-badge').innerText = totalOrders + ' orders';
        document.getElementById('kpi-facilities-bar').style.width = Math.min(100, active.length * 20) + '%';
        document.getElementById('kpi-bottleneck').innerText = (top.shortName || top.name) + ' (' + top.share + '%)';
        document.getElementById('kpi-bottleneck-note').innerHTML =
            '<i class="fa-solid fa-circle-exclamation"></i> ' + top.orders + ' of ' + totalOrders + ' orders';
        document.getElementById('kpi-output').innerText = num(totalOrders);
        document.getElementById('kpi-output-unit').innerText = num(weight, 0) + ' kg';
        document.getElementById('kpi-sales').innerText = money(sales);
        document.getElementById('kpi-sales-avg').innerText = 'Avg ' + money(avgSale);
        document.getElementById('kpi-sales-bar').style.width = salesTargetPct + '%';
        document.getElementById('kpi-efficiency').innerText = closedPct + '%';
        document.getElementById('kpi-efficiency-badge').innerText = num(closed) + ' closed';
        document.getElementById('kpi-efficiency-bar').style.width = Math.min(100, closedPct) + '%';
        document.getElementById('facilities-active-badge').innerText = active.length + ' Active';
    }

    function filterRegion(region) {
        currentFilter = region;
        ['all', 'China', 'USA', '3rd Party'].forEach(r => {
            const btn = document.getElementById('btn-' + r);
            if (!btn) return;
            btn.className = r === region
                ? 'px-2.5 py-1 rounded-md text-[11px] font-bold bg-blue-600 text-white transition'
                : 'px-2.5 py-1 rounded-md text-[11px] font-bold text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition';
        });
        renderFacilities();
        renderWorkloadSummary();
        renderYearLoadChart();
    }

    function filteredFacilities() {
        return currentFilter === 'all'
            ? facilitiesData
            : facilitiesData.filter(f => f.region === currentFilter);
    }

    function renderFacilities() {
        const tbody = document.getElementById('facilities-table-body');
        tbody.innerHTML = '';

        filteredFacilities().forEach(fac => {
            const loadColor = fac.share >= 40 ? 'bg-amber-500' : 'bg-blue-600';
            const loadBadge = fac.share >= 40
                ? 'text-amber-700 dark:text-amber-400 bg-amber-500/10 border-amber-500/20 font-bold'
                : 'text-slate-800 dark:text-slate-200 bg-slate-100 dark:bg-slate-800';
            const regionBadgeColor = fac.region === 'China'
                ? 'bg-rose-500/10 text-rose-700 dark:text-rose-400 border-rose-500/20'
                : (fac.region === 'USA'
                    ? 'bg-indigo-500/10 text-indigo-700 dark:text-indigo-400 border-indigo-500/20'
                    : 'bg-purple-500/10 text-purple-700 dark:text-purple-400 border-purple-500/20');

            tbody.innerHTML += `
                <tr>
                    <td class="py-1 px-2">
                        <div class="font-bold text-slate-900 dark:text-slate-200 text-xs leading-tight">${fac.shortName || fac.name}</div>
                        <span class="inline-block text-[9px] font-bold px-1.5 py-0.5 rounded border ${regionBadgeColor}">${fac.region}</span>
                    </td>
                    <td class="py-1 px-2">
                        <div class="flex items-center gap-2">
                            <span class="mono-font text-[10px] px-1.5 py-0.5 rounded border ${loadBadge}">${fac.share}%</span>
                            <div class="w-16 bg-slate-200 dark:bg-slate-800 h-1.5 rounded-full overflow-hidden">
                                <div class="${loadColor} h-full rounded-full" style="width: ${fac.share}%"></div>
                            </div>
                        </div>
                    </td>
                    <td class="py-1 px-2 mono-font font-bold text-slate-800 dark:text-slate-300 text-xs">${fac.orders}</td>
                    <td class="py-1 px-2 mono-font font-bold text-emerald-700 dark:text-emerald-400 text-xs">${fac.salesLabel}</td>
                    <td class="py-1 px-2 text-right mono-font font-bold text-indigo-700 dark:text-indigo-400 text-xs">${fac.weightLabel}</td>
                </tr>
            `;
        });
    }

    function renderWorkloadSummary() {
        const container = document.getElementById('workload-summary-list');
        container.innerHTML = filteredFacilities().map(fac => `
            <div>
                <div class="flex justify-between text-[11px] font-medium mb-0.5">
                    <span class="text-slate-800 dark:text-slate-300 truncate">${fac.shortName || fac.name}</span>
                    <span class="mono-font shrink-0 ${fac.share >= 40 ? 'text-amber-700 dark:text-amber-400 font-bold' : 'text-slate-600 dark:text-slate-400'}">${fac.share}% · ${fac.orders}</span>
                </div>
                <div class="w-full bg-slate-200 dark:bg-slate-950 h-1.5 rounded-full overflow-hidden border border-dayborder dark:border-slate-800">
                    <div class="${fac.share >= 40 ? 'bg-amber-500' : 'bg-indigo-600'} h-full rounded-full" style="width: ${fac.share}%"></div>
                </div>
            </div>
        `).join('');
    }

    function renderStatuses() {
        const container = document.getElementById('status-progress-list');
        const total = Number(reportSummary.orders || 0) || 1;
        const colors = ['from-emerald-600 to-emerald-500', 'from-slate-700 to-slate-500', 'from-amber-500 to-amber-400', 'from-blue-600 to-indigo-500', 'from-lime-600 to-lime-500'];

        container.innerHTML = statusesData.slice(0, 5).map((s, i) => {
            const pct = Math.round((Number(s.orders || 0) / total) * 100);
            return `
                <div>
                    <div class="flex justify-between text-[10px] font-semibold mb-0.5 gap-2">
                        <span class="text-slate-600 dark:text-slate-400 truncate">${s.name} (${num(s.orders)})</span>
                        <span class="text-slate-800 dark:text-slate-200 font-bold shrink-0">${pct}% · ${money(s.sales)}</span>
                    </div>
                    <div class="w-full bg-slate-200 dark:bg-slate-800 h-2 rounded-full overflow-hidden border border-dayborder dark:border-slate-700">
                        <div class="bg-gradient-to-r ${colors[i % colors.length]} h-full rounded-full" style="width: ${pct}%"></div>
                    </div>
                </div>
            `;
        }).join('');
    }

    function renderTopProducts() {
        const container = document.getElementById('top-products-list');
        const colorClasses = [
            'text-emerald-700 dark:text-emerald-400',
            'text-blue-700 dark:text-blue-400',
            'text-indigo-700 dark:text-indigo-400',
            'text-amber-700 dark:text-amber-400'
        ];

        container.innerHTML = categoriesData.slice(0, 3).map((c, i) => `
            <div class="flex justify-between items-center bg-slate-50 dark:bg-slate-950/50 px-2 py-1 rounded-lg border border-dayborder dark:border-slate-800/60 gap-2">
                <span class="text-[11px] font-medium text-slate-800 dark:text-slate-300 truncate">${c.name}</span>
                <span class="mono-font text-[10px] font-bold shrink-0 ${colorClasses[i % colorClasses.length]}">${num(c.orders)} · ${money(c.sales)}</span>
            </div>
        `).join('');
    }

    function renderInsight() {
        const active = facilitiesData.filter(f => f.orders > 0);
        const top = active[0];
        const second = active[1];
        const usaOrders = active.filter(f => f.region === 'USA').reduce((s, f) => s + f.orders, 0);
        const el = document.getElementById('insight-text');

        if (!top) {
            el.innerText = 'No facility orders in the selected period.';
            return;
        }

        el.innerHTML = `
            <span class="text-amber-700 dark:text-amber-400 font-semibold">${top.shortName}</span>
            leads with <span class="font-semibold">${top.orders} orders</span> (${top.share}%) · ${top.salesLabel}.
            ${second ? `Next: <span class="text-blue-700 dark:text-blue-400 font-semibold">${second.shortName}</span> (${second.orders}).` : ''}
            USA hubs: ${usaOrders} · Top product: <span class="font-semibold">${(categoriesData[0] && categoriesData[0].name) || 'N/A'}</span>.
        `;
    }

    function chartTickColor() {
        return document.documentElement.classList.contains('dark') ? '#94a3b8' : '#64748b';
    }

    function chartGridColor() {
        return document.documentElement.classList.contains('dark') ? 'rgba(148, 163, 184, 0.15)' : 'rgba(148, 163, 184, 0.25)';
    }

    function renderYearLoadChart() {
        const canvas = document.getElementById('year-load-chart');
        if (!canvas || typeof Chart === 'undefined') return;

        const analytics = analyticsData || {};
        const labels = analytics.labels || ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        const source = Array.isArray(analytics.orders_datasets) ? analytics.orders_datasets : [];

        // Prefer main hubs; drop ghost / empty series
        const preferred = ['Shenzhen', 'Wenzhou', 'Colorwing', 'Westcott', '3rd party', '3rd Party'];
        let datasets = source
            .filter(ds => Array.isArray(ds.data) && ds.data.some(v => Number(v) > 0))
            .map(ds => ({
                label: ds.label,
                data: ds.data.map(v => Number(v || 0)),
                backgroundColor: ds.backgroundColor || '#0d9488',
                stack: 'facilities',
                borderWidth: 0,
                borderRadius: 2,
                barPercentage: 0.78,
                categoryPercentage: 0.82
            }));

        datasets.sort((a, b) => {
            const ai = preferred.findIndex(n => a.label.toLowerCase().includes(n.toLowerCase()));
            const bi = preferred.findIndex(n => b.label.toLowerCase().includes(n.toLowerCase()));
            return (ai === -1 ? 99 : ai) - (bi === -1 ? 99 : bi);
        });

        if (currentFilter !== 'all') {
            datasets = datasets.filter(ds => mapRegion('', '', ds.label) === currentFilter);
        }

        const year = analytics.year || new Date().getFullYear();
        const range = analytics.range_label || ('January ' + year + ' – December ' + year);
        document.getElementById('year-chart-label').innerText = range;

        const yMax = Number(analytics.y_max_orders || 0) || undefined;
        const tick = chartTickColor();
        const grid = chartGridColor();

        if (yearLoadChart) {
            yearLoadChart.destroy();
            yearLoadChart = null;
        }

        yearLoadChart = new Chart(canvas.getContext('2d'), {
            type: 'bar',
            data: { labels, datasets },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: { duration: 450 },
                layout: { padding: { top: 16 } },
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            boxWidth: 8,
                            boxHeight: 8,
                            usePointStyle: true,
                            pointStyle: 'rectRounded',
                            font: { size: 10, weight: '600' },
                            color: tick,
                            padding: 8
                        }
                    },
                    tooltip: { enabled: false },
                    datalabels: {
                        // Top of each month stack = total orders (LCD — no hover)
                        display: function (ctx) {
                            const lastVisible = ctx.chart.data.datasets.reduce(function (last, ds, i) {
                                const meta = ctx.chart.getDatasetMeta(i);
                                if (!meta.hidden && Number(ds.data[ctx.dataIndex] || 0) > 0) return i;
                                return last;
                            }, -1);
                            return ctx.datasetIndex === lastVisible;
                        },
                        align: 'end',
                        anchor: 'end',
                        offset: -2,
                        clamp: true,
                        clip: false,
                        color: tick,
                        backgroundColor: 'rgba(255,255,255,0.9)',
                        borderRadius: 3,
                        padding: { top: 1, bottom: 0, left: 3, right: 3 },
                        font: { size: 9, weight: '800' },
                        formatter: function (value, ctx) {
                            const total = ctx.chart.data.datasets.reduce(function (sum, ds, i) {
                                const meta = ctx.chart.getDatasetMeta(i);
                                if (meta.hidden) return sum;
                                return sum + Number(ds.data[ctx.dataIndex] || 0);
                            }, 0);
                            return total > 0 ? total.toLocaleString() : '';
                        }
                    }
                },
                scales: {
                    x: {
                        stacked: true,
                        grid: { display: false },
                        ticks: { color: tick, font: { size: 10, weight: '600' } }
                    },
                    y: {
                        stacked: true,
                        beginAtZero: true,
                        suggestedMax: yMax,
                        grid: { color: grid },
                        ticks: {
                            color: tick,
                            font: { size: 9, weight: '600' },
                            callback: function (value) {
                                return Number(value).toLocaleString();
                            }
                        }
                    }
                }
            },
            plugins: [ChartDataLabels]
        });
    }

    function toggleTheme() {
        const html = document.documentElement;
        const themeIcon = document.getElementById('theme-icon');
        const themeText = document.getElementById('theme-text');

        if (html.classList.contains('dark')) {
            html.classList.remove('dark');
            themeIcon.className = 'fa-solid fa-moon text-indigo-600 dark:text-amber-400';
            themeText.innerText = 'Night';
        } else {
            html.classList.add('dark');
            themeIcon.className = 'fa-solid fa-sun text-amber-500';
            themeText.innerText = 'Day';
        }
        if (analyticsData) renderYearLoadChart();
    }

    function updateClock() {
        const tz = 'America/Chicago'; // Texas Central Time
        const now = new Date();
        document.getElementById('live-clock').innerText = now.toLocaleTimeString('en-US', {
            timeZone: tz,
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: true
        });
        document.getElementById('live-date').innerText = now.toLocaleDateString('en-US', {
            timeZone: tz,
            weekday: 'short',
            year: 'numeric',
            month: 'short',
            day: 'numeric'
        });
    }

    function toggleFullscreen() {
        if (!document.fullscreenElement) {
            document.documentElement.requestFullscreen();
        } else if (document.exitFullscreen) {
            document.exitFullscreen();
        }
    }

    async function syncFromErp() {
        const icon = document.getElementById('sync-icon');
        icon.classList.add('fa-spin');
        try {
            const res = await fetch(ERP_DATA_URL, { cache: 'no-store', headers: { 'Accept': 'application/json' } });
            const json = await res.json();
            if (!applyOrganogramPayload(json)) {
                throw new Error(json.message || 'Invalid payload');
            }
        } catch (e) {
            console.warn('Live ERP sync failed.', e);
            const insight = document.getElementById('insight-text');
            if (insight && !facilitiesData.length) {
                insight.innerText = 'Unable to load facility data. Click Sync to retry.';
            }
        } finally {
            setTimeout(() => icon.classList.remove('fa-spin'), 400);
        }
    }

    window.onload = function () {
        setInterval(updateClock, 1000);
        updateClock();
        syncFromErp();
        setInterval(syncFromErp, 60000);
    };
</script>
@include('vendor.voyager.lcd.marquee-rotate')
</body>
</html>
