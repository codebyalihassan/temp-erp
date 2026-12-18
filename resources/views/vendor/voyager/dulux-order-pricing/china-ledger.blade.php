@extends('voyager::master')

@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0">
            <div class="col-md-12">
                <p class="page-title">
                    <i class="voyager-book"></i>
                    China Ledger Report
                </p>
            </div>
        </div>
    </div>
@stop

@section('css')
    <style>
        .china-ledger-page { color: #1e293b; }
        .china-ledger-hero,
        .china-ledger-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, .05);
            margin-bottom: 18px;
        }
        .china-ledger-hero {
            display: flex;
            justify-content: space-between;
            gap: 18px;
            align-items: flex-start;
            padding: 20px 22px;
            background: linear-gradient(135deg, #0f766e 0%, #115e59 55%, #0f172a 100%);
            color: #fff;
            border: 0;
        }
        .china-ledger-hero h2 { margin: 0 0 6px; font-size: 24px; font-weight: 700; color: #fff; }
        .china-ledger-hero p { margin: 0; color: rgba(255,255,255,.82); font-size: 13px; }
        .china-ledger-hero-actions { display: flex; flex-wrap: wrap; gap: 8px; }
        .china-ledger-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 36px;
            padding: 0 14px;
            border-radius: 8px;
            border: 0;
            font-weight: 600;
            font-size: 13px;
            background: rgba(255,255,255,.14);
            color: #fff;
            cursor: pointer;
        }
        .china-ledger-btn:hover { background: rgba(255,255,255,.22); color: #fff; text-decoration: none; }
        .china-ledger-btn:disabled { opacity: .6; cursor: not-allowed; }
        .china-ledger-btn-excel { background: #10b981; }
        .china-ledger-btn-excel:hover { background: #059669; color: #fff; }
        .china-ledger-card-body { padding: 18px 20px; }
        .china-ledger-filters {
            display: grid;
            grid-template-columns: 2fr 1.4fr auto;
            gap: 14px;
            align-items: end;
        }
        .china-ledger-filters label {
            display: block;
            margin-bottom: 6px;
            font-size: 12px;
            font-weight: 700;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: .04em;
        }
        .china-ledger-filters select.form-control {
            height: auto;
            min-height: 38px;
            border-radius: 10px;
        }
        .china-ledger-filters .select2-container {
            width: 100% !important;
        }
        .china-ledger-filters .select2-container--default .select2-selection--single,
        .china-ledger-filters .select2-container--default .select2-selection--multiple {
            min-height: 38px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
        }
        .china-ledger-filters .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 36px;
            padding-left: 12px;
            color: #1e293b;
        }
        .china-ledger-filters .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 36px;
        }
        .china-ledger-filters .select2-container--default .select2-selection--multiple .select2-selection__choice {
            background: #0f766e;
            border-color: #0f766e;
            color: #fff;
            border-radius: 6px;
        }
        .china-ledger-filters .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
            color: #ecfdf5;
            margin-right: 4px;
        }
        .china-ledger-actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .china-ledger-actions .btn {
            height: 38px;
            border-radius: 10px;
            font-weight: 600;
        }
        .china-ledger-summary {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 16px;
        }
        .china-ledger-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 12px;
            border-radius: 999px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            font-size: 13px;
            font-weight: 600;
        }
        .china-ledger-table-wrap { overflow-x: auto; position: relative; min-height: 120px; }
        .china-ledger-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1100px;
        }
        .china-ledger-table th,
        .china-ledger-table td {
            padding: 10px 12px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 13px;
            white-space: nowrap;
        }
        .china-ledger-table th {
            background: #f8fafc;
            color: #475569;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: .04em;
        }
        .china-ledger-badge {
            display: inline-flex;
            align-items: center;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
        }
        .china-ledger-badge.above { background: #dcfce7; color: #166534; }
        .china-ledger-badge.below { background: #fee2e2; color: #991b1b; }
        .china-ledger-badge.equal { background: #e2e8f0; color: #334155; }
        .china-ledger-badge.na { background: #fef3c7; color: #92400e; }
        .china-ledger-empty {
            padding: 28px 12px;
            text-align: center;
            color: #64748b;
        }
        .china-ledger-loading {
            display: none;
            position: absolute;
            inset: 0;
            background: rgba(255,255,255,.72);
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-weight: 600;
            color: #0f766e;
            z-index: 2;
        }
        .china-ledger-table-wrap.is-loading .china-ledger-loading { display: flex; }
        .china-ledger-spinner {
            width: 18px;
            height: 18px;
            border: 2px solid #99f6e4;
            border-top-color: #0f766e;
            border-radius: 50%;
            animation: china-ledger-spin .7s linear infinite;
        }
        @keyframes china-ledger-spin { to { transform: rotate(360deg); } }
        .china-ledger-flash {
            display: none;
            margin-bottom: 14px;
            padding: 10px 12px;
            border-radius: 10px;
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
            font-weight: 600;
        }
        @media (max-width: 900px) {
            .china-ledger-filters { grid-template-columns: 1fr; }
            .china-ledger-hero { flex-direction: column; }
        }
    </style>
@stop

@section('content')
    <div class="page-content browse container-fluid china-ledger-page"
         data-data-url="{{ route('admin.dulux-order-pricing.china-ledger.data') }}"
         data-excel-url="{{ route('admin.dulux-order-pricing.china-ledger.excel') }}"
         data-csrf="{{ csrf_token() }}">
        <div class="china-ledger-hero">
            <div>
                <h2>China ledger</h2>
                <p>
                    Pick imported DULUX month table(s) (e.g. Sep 2026 → dulux_2026_09), load those POs / order refs,
                    then compare China AI v2 final unit cost with the approved-tier sale unit cost.
                </p>
            </div>
            <div class="china-ledger-hero-actions">
                <button type="button" class="china-ledger-btn china-ledger-btn-excel" id="china-ledger-excel-btn" disabled>
                    <i class="voyager-download"></i> Export Excel
                </button>
                <a href="{{ route('admin.dulux-order-pricing.index') }}" class="china-ledger-btn">
                    <i class="voyager-angle-left"></i> Back to DULUX Pricing
                </a>
            </div>
        </div>

        <div class="china-ledger-card">
            <div class="china-ledger-card-body">
                <form id="china-ledger-form">
                    <div class="china-ledger-filters">
                        <div>
                            <label for="china-ledger-months">DULUX months</label>
                            <select id="china-ledger-months" name="months[]" class="form-control china-ledger-select2" multiple required>
                                @foreach ($monthOptions as $option)
                                    <option value="{{ $option['value'] }}">{{ $option['label'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="china-ledger-product">Product</label>
                            <select id="china-ledger-product" name="product_id" class="form-control china-ledger-select2">
                                <option value="">All products</option>
                                @foreach ($products as $product)
                                    <option value="{{ $product->id }}">{{ $product->img_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="china-ledger-actions">
                            <button type="submit" class="btn btn-primary" id="china-ledger-apply-btn">
                                Apply filters
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="china-ledger-card">
            <div class="china-ledger-card-body">
                <div class="china-ledger-flash" id="china-ledger-flash"></div>
                <div class="china-ledger-summary" id="china-ledger-summary" style="display:none;">
                    <span class="china-ledger-pill">Orders: <span data-k="orders">0</span></span>
                    <span class="china-ledger-pill">Above AI: <span data-k="above">0</span></span>
                    <span class="china-ledger-pill">Below AI: <span data-k="below">0</span></span>
                    <span class="china-ledger-pill">Equal: <span data-k="equal">0</span></span>
                    <span class="china-ledger-pill">AI unavailable: <span data-k="missing_ai">0</span></span>
                </div>

                <div class="china-ledger-table-wrap" id="china-ledger-table-wrap">
                    <div class="china-ledger-loading">
                        <span class="china-ledger-spinner"></span>
                        <span>Loading China ledger…</span>
                    </div>
                    <table class="china-ledger-table">
                        <thead>
                            <tr>
                                <th>Order No</th>
                                <th>Job Date</th>
                                <th>Product</th>
                                <th>Tier</th>
                                <th>China AI Unit Cost</th>
                                <th>AI + Shipment</th>
                                <th>Premium %</th>
                                <th>China AI Final</th>
                                <th>Sale Unit Cost</th>
                                <th>Delta</th>
                                <th>Vs China AI Final</th>
                            </tr>
                        </thead>
                        <tbody id="china-ledger-tbody">
                            <tr>
                                <td colspan="11" class="china-ledger-empty">Select one or more imported DULUX months, then apply filters.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@stop

@section('javascript')
    <script>
        (function () {
            const root = document.querySelector('.china-ledger-page');
            if (!root) return;

            const form = document.getElementById('china-ledger-form');
            const applyBtn = document.getElementById('china-ledger-apply-btn');
            const excelBtn = document.getElementById('china-ledger-excel-btn');
            const tbody = document.getElementById('china-ledger-tbody');
            const wrap = document.getElementById('china-ledger-table-wrap');
            const summary = document.getElementById('china-ledger-summary');
            const flash = document.getElementById('china-ledger-flash');
            const monthsSelect = document.getElementById('china-ledger-months');
            const productSelect = document.getElementById('china-ledger-product');
            const csrf = root.dataset.csrf;
            const dataUrl = root.dataset.dataUrl;
            const excelUrl = root.dataset.excelUrl;
            let lastPayload = null;

            if (window.jQuery && jQuery.fn.select2) {
                jQuery(monthsSelect).select2({
                    width: '100%',
                    placeholder: 'Search / select DULUX month(s)',
                    allowClear: true,
                    closeOnSelect: false,
                });
                jQuery(productSelect).select2({
                    width: '100%',
                    placeholder: 'Search / select product',
                    allowClear: true,
                });
            }

            const fmt = (value, decimals = 4) => {
                if (value === null || value === undefined || value === '') return '—';
                const n = Number(value);
                if (Number.isNaN(n)) return '—';
                return n.toLocaleString(undefined, {
                    minimumFractionDigits: decimals,
                    maximumFractionDigits: decimals,
                });
            };

            const badge = (comparison) => {
                const map = {
                    above: ['Above', 'above'],
                    below: ['Below', 'below'],
                    equal: ['Equal', 'equal'],
                };
                const [label, cls] = map[comparison] || ['N/A', 'na'];
                return `<span class="china-ledger-badge ${cls}">${label}</span>`;
            };

            const setLoading = (on) => {
                wrap.classList.toggle('is-loading', !!on);
                applyBtn.disabled = !!on;
                excelBtn.disabled = !!on || !lastPayload || !(lastPayload.rows || []).length;
            };

            const showError = (message) => {
                flash.style.display = 'block';
                flash.textContent = message || 'Something went wrong.';
            };

            const clearError = () => {
                flash.style.display = 'none';
                flash.textContent = '';
            };

            const formBody = () => {
                const body = new FormData(form);
                body.append('_token', csrf);
                return body;
            };

            const render = (payload) => {
                lastPayload = payload;
                const rows = payload.rows || [];
                const s = payload.summary || {};

                summary.style.display = 'flex';
                summary.querySelectorAll('[data-k]').forEach((el) => {
                    el.textContent = s[el.dataset.k] ?? 0;
                });

                if (!rows.length) {
                    tbody.innerHTML = `<tr><td colspan="11" class="china-ledger-empty">No matching production orders for POs in the selected DULUX month table(s).</td></tr>`;
                    excelBtn.disabled = true;
                    return;
                }

                tbody.innerHTML = rows.map((row) => `
                    <tr>
                        <td>${row.order_no ?? '—'}</td>
                        <td>${row.job_date ?? '—'}</td>
                        <td>${row.product ?? '—'}</td>
                        <td>T${row.approved_tier ?? '—'}</td>
                        <td>${fmt(row.china_ai_unit_cost)}</td>
                        <td>${fmt(row.china_ai_unit_cost_with_shipment)}</td>
                        <td>${fmt(row.premium_percent, 2)}</td>
                        <td>${fmt(row.china_ai_final_unit_cost)}</td>
                        <td>${fmt(row.sale_unit_cost)}</td>
                        <td>${fmt(row.delta)}</td>
                        <td>${badge(row.comparison)}</td>
                    </tr>
                `).join('');
                excelBtn.disabled = false;
            };

            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                clearError();
                setLoading(true);
                try {
                    const res = await fetch(dataUrl, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                        body: formBody(),
                    });
                    const json = await res.json();
                    if (!res.ok || json.status !== 'success') {
                        throw new Error(json.message || 'Unable to load ledger.');
                    }
                    render(json);
                } catch (err) {
                    showError(err.message);
                    excelBtn.disabled = true;
                    lastPayload = null;
                } finally {
                    setLoading(false);
                }
            });

            excelBtn.addEventListener('click', async () => {
                clearError();
                if (!form.checkValidity()) {
                    form.reportValidity();
                    return;
                }
                setLoading(true);
                try {
                    const res = await fetch(excelUrl, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/json',
                        },
                        body: formBody(),
                    });

                    const type = res.headers.get('Content-Type') || '';
                    if (!res.ok || type.includes('application/json')) {
                        const json = await res.json().catch(() => ({}));
                        throw new Error(json.message || 'Unable to export Excel.');
                    }

                    const blob = await res.blob();
                    const disposition = res.headers.get('Content-Disposition') || '';
                    const match = /filename="?([^"]+)"?/i.exec(disposition);
                    const filename = match ? match[1] : `china_ledger_${Date.now()}.xlsx`;
                    const url = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = filename;
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                    URL.revokeObjectURL(url);
                } catch (err) {
                    showError(err.message);
                } finally {
                    setLoading(false);
                }
            });
        })();
    </script>
@stop
