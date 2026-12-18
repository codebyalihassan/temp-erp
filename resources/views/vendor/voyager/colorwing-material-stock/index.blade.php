@extends('voyager::master')

@section('css')
    <style>
        .cw-top {
            margin: 8px 15px 0;
        }
        .cw-top .page-title {
            margin: 0;
            padding: 0;
            font-size: 26px;
            font-weight: 700;
            letter-spacing: -0.03em;
            color: #172033;
            line-height: 1.2;
        }
        .cw-lead {
            max-width: 760px;
            margin: 6px 0 0;
            color: #667085;
            font-size: 14px;
            line-height: 1.5;
        }
        .cw-page {
            padding-bottom: 28px;
        }
        .cw-alert {
            margin-bottom: 16px;
            border: 1px solid #fecdca;
            background: #fef3f2;
            color: #912018;
            border-radius: 10px;
            padding: 12px 14px;
        }
        .cw-layout {
            display: grid;
            grid-template-columns: minmax(440px, 1.05fr) minmax(380px, 0.95fr);
            gap: 18px;
            align-items: start;
        }
        .cw-card {
            background: #fff;
            border: 1px solid #e6e8ee;
            border-radius: 14px;
            box-shadow: 0 1px 2px rgba(16, 24, 40, 0.04);
        }
        .cw-card-pad {
            padding: 18px 18px 20px;
        }
        .cw-label {
            display: block;
            margin: 0 0 6px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: #667085;
        }
        .cw-page .form-control {
            height: 42px;
            border: 1px solid #d0d5dd;
            border-radius: 8px;
            box-shadow: none;
            color: #172033;
        }
        .cw-page textarea.form-control {
            height: auto;
            min-height: 220px;
            resize: vertical;
            font-family: Consolas, "Courier New", monospace;
            font-size: 13px;
            line-height: 1.45;
            background: #f8fafc;
            color: #1d2939;
        }
        .cw-page .select2-container--default .select2-selection--single {
            height: 42px;
            border: 1px solid #d0d5dd;
            border-radius: 8px;
        }
        .cw-page .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 40px;
            padding-left: 12px;
            color: #172033;
        }
        .cw-page .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 40px;
        }
        .cw-summary {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin: 16px 0 4px;
        }
        .cw-chip {
            min-width: 120px;
            flex: 1 1 140px;
            background: #f8fafc;
            border: 1px solid #e6e8ee;
            border-radius: 10px;
            padding: 8px 10px;
        }
        .cw-chip span {
            display: block;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: #667085;
        }
        .cw-chip strong {
            display: block;
            margin-top: 2px;
            font-size: 14px;
            color: #172033;
            font-weight: 600;
            word-break: break-word;
        }
        .cw-fields {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
            margin-top: 16px;
        }
        .cw-field {
            background: #fbfcfd;
            border: 1px solid #eef0f4;
            border-radius: 12px;
            padding: 12px;
        }
        .cw-stock {
            margin-top: 12px;
            border-radius: 10px;
            overflow: hidden;
            border: 1px solid #e6e8ee;
            background: #fff;
        }
        .cw-metrics {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0;
        }
        .cw-metric {
            padding: 8px 10px;
            border-bottom: 1px solid #eef0f4;
        }
        .cw-metric:nth-child(odd) {
            border-right: 1px solid #eef0f4;
        }
        .cw-metric:last-child:nth-child(odd) {
            grid-column: 1 / -1;
            border-right: 0;
        }
        .cw-metric span,
        .cw-left span {
            display: block;
            font-size: 11px;
            color: #667085;
        }
        .cw-metric strong,
        .cw-left strong {
            font-variant-numeric: tabular-nums;
            font-size: 14px;
            color: #172033;
            font-weight: 700;
        }
        .cw-metric em,
        .cw-left em {
            margin-left: 3px;
            font-style: normal;
            font-weight: 600;
            font-size: 11px;
            color: #98a2b3;
        }
        .cw-left {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 10px 12px;
        }
        .cw-left small {
            display: inline-block;
            margin-top: 2px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.03em;
            text-transform: uppercase;
        }
        .cw-left strong {
            font-size: 22px;
            letter-spacing: -0.03em;
        }
        .cw-stock.is-ok .cw-left { background: #ecfdf3; color: #067647; }
        .cw-stock.is-ok .cw-left strong,
        .cw-stock.is-ok .cw-left small { color: #067647; }
        .cw-stock.is-warn .cw-left { background: #fffaeb; }
        .cw-stock.is-warn .cw-left strong,
        .cw-stock.is-warn .cw-left small { color: #b54708; }
        .cw-stock.is-bad .cw-left { background: #fef3f2; }
        .cw-stock.is-bad .cw-left strong,
        .cw-stock.is-bad .cw-left small { color: #b42318; }
        .cw-note {
            margin: 0;
            padding: 8px 12px 10px;
            font-size: 12px;
            color: #667085;
            background: #fff;
        }
        .cw-wa {
            margin-top: 18px;
            padding-top: 16px;
            border-top: 1px solid #eef0f4;
        }
        .cw-wa-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 8px;
        }
        .cw-copy {
            background: #128C7E;
            border: 1px solid #0e6f64;
            color: #fff;
            border-radius: 8px;
            font-weight: 700;
            padding: 7px 12px;
        }
        .cw-copy:hover,
        .cw-copy:focus {
            background: #0e6f64;
            color: #fff;
        }
        .cw-plan-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 14px 16px;
            border-bottom: 1px solid #eef0f4;
        }
        .cw-plan-head .cw-label {
            margin: 0;
            font-size: 14px;
            letter-spacing: 0;
            text-transform: none;
            color: #172033;
        }
        .cw-open {
            border-radius: 8px;
            border: 1px solid #d0d5dd;
            background: #fff;
            color: #344054;
            font-weight: 600;
        }
        .cw-empty {
            margin: 28px 18px 36px;
            padding: 28px 16px;
            text-align: center;
            color: #667085;
            border: 1px dashed #d0d5dd;
            border-radius: 12px;
            background: #fbfcfd;
        }
        .cw-empty i {
            display: block;
            margin-bottom: 8px;
            font-size: 22px;
            color: #98a2b3;
        }
        .cw-frame {
            display: block;
            width: 100%;
            height: calc(100vh - 210px);
            min-height: 640px;
            border: 0;
            background: #f8fafc;
        }
        .cw-loading {
            color: #667085;
            font-size: 13px;
        }
        @media (max-width: 860px) {
            .cw-layout,
            .cw-fields {
                grid-template-columns: 1fr;
            }
            .cw-frame {
                height: 70vh;
                min-height: 480px;
            }
        }
    </style>
@stop

@section('page_header')
    <div class="cw-top">
        <p class="page-title">ColorWing Material Stock</p>
        <p class="cw-lead">
            Select a Print247 order, then lamination and material. Left is stock in hand, after printing, the job on the machine, printed stock not posted, and this order.
        </p>
    </div>
@stop

@section('content')
    <div class="page-content browse container-fluid cw-page">
        @if($error)
            <div class="cw-alert">{{ $error }}</div>
        @endif

        <div class="cw-layout">
            <div class="cw-card cw-card-pad">
                <label class="cw-label" for="order-select">Print247 order no</label>
                <select id="order-select" class="form-control"></select>

                <div id="material-box" style="display: none;">
                    <div class="cw-summary" id="order-picked"></div>

                    <div class="cw-fields">
                        <div class="cw-field">
                            <label class="cw-label" for="primary-material">Lamination</label>
                            <select id="primary-material" class="form-control js-material" data-target="primary-stock">
                                <option value="">Select lamination</option>
                                @foreach($primary as $item)
                                    <option value="{{ $item['id'] }}" data-width="{{ (int) ($item['width'] ?? 0) }}">{{ $item['name'] }}{{ !empty($item['width']) ? ' — ' . $item['width'] . ' mm' : '' }}</option>
                                @endforeach
                            </select>
                            <div id="primary-stock"></div>
                        </div>
                        <div class="cw-field">
                            <label class="cw-label" for="secondary-material">Material</label>
                            <select id="secondary-material" class="form-control js-material" data-target="secondary-stock">
                                <option value="">Select material</option>
                                @foreach($secondary as $item)
                                    <option value="{{ $item['id'] }}" data-width="{{ (int) ($item['width'] ?? 0) }}">{{ $item['name'] }}{{ !empty($item['width']) ? ' — ' . $item['width'] . ' mm' : '' }}</option>
                                @endforeach
                            </select>
                            <div id="secondary-stock"></div>
                        </div>
                    </div>

                    <div class="cw-wa" id="whatsapp-box">
                        <div class="cw-wa-head">
                            <label class="cw-label" for="whatsapp-text" style="margin:0;">WhatsApp message</label>
                            <button type="button" class="btn cw-copy" id="copy-whatsapp">
                                <i class="fab fa-whatsapp"></i> Copy for WhatsApp
                            </button>
                        </div>
                        <textarea id="whatsapp-text" class="form-control" rows="12" readonly></textarea>
                    </div>
                </div>
            </div>

            <div class="cw-card" id="plan-box">
                <div class="cw-plan-head">
                    <label class="cw-label" id="plan-title">Cw - Digital plan</label>
                    <a href="#" target="_blank" rel="noopener" class="btn cw-open" id="plan-open" style="display:none;">Open in new tab</a>
                </div>
                <div id="plan-none" class="cw-empty">
                    <i class="fas fa-file-pdf"></i>
                    Select an order to see its Cw - Digital plan.
                </div>
                <iframe id="plan-frame" class="cw-frame" style="display:none;" title="Cw - Digital plan"></iframe>
            </div>
        </div>
    </div>
@stop

@section('javascript')
    <script>
        var cwPrimary = @json($primary);
        var cwSecondary = @json($secondary);
        var cwById = {};
        cwPrimary.concat(cwSecondary).forEach(function (row) { cwById[String(row.id)] = row; });
        var cwOrder = null;
        var cwWhatsapp = null;
        var cwMeterSeq = 0;

        function cwNum(value) {
            return Number(value || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
        function cwEsc(value) {
            return String(value == null ? '' : value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }
        function cwDash(value) {
            var text = (value === null || value === undefined) ? '' : String(value).trim();
            return text !== '' ? text : '-';
        }
        function cwWidthFromName(name) {
            var text = String(name || '').replace(/\s+—\s+\d+\s*mm\s*$/i, '');
            var mm = text.match(/(\d{3,4})\s*mm/i);
            if (mm) return Number(mm[1]);
            var rolls = [500, 510, 600, 620, 630, 640, 707, 745, 760, 770, 785, 800, 820, 830, 850];
            var nums = text.match(/\d{3,4}/g) || [];
            for (var i = 0; i < nums.length; i++) {
                var n = Number(nums[i]);
                if (rolls.indexOf(n) !== -1) return n;
            }
            return 0;
        }
        function cwItemWidth(selectId) {
            var el = document.getElementById(selectId);
            if (!el || !el.value) return 0;
            var opt = el.options[el.selectedIndex];
            var fromOption = opt ? Number(opt.getAttribute('data-width') || 0) : 0;
            if (fromOption > 0) return fromOption;
            var stock = cwById[String(el.value)];
            var width = stock ? Number(stock.width || 0) : 0;
            if (width > 0) return width;
            return cwWidthFromName(opt ? opt.text : '');
        }
        function cwSelectedRollWidth() {
            var widths = [];
            var primary = cwItemWidth('primary-material');
            var secondary = cwItemWidth('secondary-material');
            if (primary > 0) widths.push(primary);
            if (secondary > 0) widths.push(secondary);
            if (!widths.length) return 0;
            return Math.min.apply(null, widths);
        }
        function cwSelectedName(id) {
            var el = document.getElementById(id);
            if (!el || !el.value) return '';
            return el.options[el.selectedIndex].text.trim().replace(/\s+—\s+\d+\s*mm\s*$/i, '');
        }
        // Material line is always the order's own material. Primary / Secondary lines below it
        // come from the Lamination / Material selects.
        function cwMaterialLine() {
            return cwDash(cwWhatsapp && cwWhatsapp.material);
        }
        function cwLeft(selectId) {
            var el = document.getElementById(selectId);
            if (!el || !el.value) return null;
            var stock = cwById[String(el.value)];
            if (!stock) return null;
            var orderMeters = cwOrder ? Number(cwOrder.meters || 0) : 0;
            var take = (cwOrder && cwOrder.already_counted) ? 0 : orderMeters;
            return Number(stock.available) - take;
        }
        function cwMark(left) {
            if (left === null || isNaN(left)) return '';
            if (left < 0) return ' ❌';
            if (left > 10000) return ' ✅';
            return ' ⚠️';
        }
        function cwNamedLine(label, selectId) {
            var name = cwSelectedName(selectId);
            return '*' + label + ':* ' + (name || '-') + cwMark(cwLeft(selectId));
        }
        function cwWriteWhatsapp() {
            var box = document.getElementById('whatsapp-text');
            if (!box || !cwWhatsapp) return;
            var lines = [
                '*Order # ' + cwDash(cwWhatsapp.order_no) + '*',
                '*Company Name:* ' + cwDash(cwWhatsapp.company),
                '',
                '*Product:* ' + cwDash(cwWhatsapp.product),
                '*Dimensions:* ' + cwDash(cwWhatsapp.dimensions),
                '*No of SKU:* ' + cwDash(cwWhatsapp.sku),
                '*Material:* ' + cwMaterialLine(),
                cwNamedLine('Primary', 'primary-material'),
                cwNamedLine('Secondary', 'secondary-material'),
                '*Finishings:* ' + cwDash(cwWhatsapp.finishings)
            ];
            if (cwWhatsapp.thickness) lines.push('*Thickness:* ' + cwWhatsapp.thickness);
            lines.push('*Qty:* ' + cwDash(cwWhatsapp.qty));
            if (cwWhatsapp.qr_serial) lines.push('*Qr Serial:* ' + cwWhatsapp.qr_serial);
            box.value = lines.join('\n');
        }
        function cwMetric(label, value, unit) {
            return '<div class="cw-metric"><span>' + cwEsc(label) + '</span><strong>' + cwNum(value) + '<em>' + cwEsc(unit) + '</em></strong></div>';
        }
        function cwPaint(select) {
            var box = document.getElementById(select.getAttribute('data-target'));
            var stock = cwById[String(select.value)];
            if (!box) return;
            if (!stock) {
                box.innerHTML = '';
                return;
            }
            var unit = stock.unit || 'm';
            var orderMeters = cwOrder ? Number(cwOrder.meters || 0) : 0;
            var already = cwOrder && cwOrder.already_counted;
            var take = already ? 0 : orderMeters;
            var narrow = cwOrder && cwOrder.meter_basis === 'too_narrow' && !already;
            var left = Number(stock.available) - (narrow ? 0 : take);
            var status = narrow ? 'bad' : (left < 0 ? 'bad' : (left > 10000 ? 'ok' : 'warn'));
            var statusLabel = narrow ? 'No fit' : (left < 0 ? 'Short' : (left > 10000 ? 'Enough' : 'Tight'));
            var note = '';
            if (already) {
                note = '<p class="cw-note">This order is already in the printing numbers above.</p>';
            } else if (narrow) {
                note = '<p class="cw-note">' + cwEsc(cwOrder.roll_width) + ' mm roll cannot fit this bag. Plan roll is ' + cwEsc(cwOrder.plan_width) + ' mm.</p>';
            } else if (cwOrder && cwOrder.meter_basis === 'roll') {
                note = '<p class="cw-note">Running meter recalculated for the ' + cwEsc(cwOrder.roll_width) + ' mm roll. Plan roll is ' + cwEsc(cwOrder.plan_width) + ' mm.</p>';
            }
            var thisOrder = narrow
                ? '<div class="cw-metric"><span>This order</span><strong>—</strong></div>'
                : cwMetric('This order', take, unit);
            var rollWidth = cwItemWidth(select.id);
            var widthMetric = rollWidth
                ? '<div class="cw-metric"><span>Roll width</span><strong>' + cwEsc(rollWidth) + '<em>mm</em></strong></div>'
                : '';
            box.innerHTML = '<div class="cw-stock is-' + status + '">'
                + '<div class="cw-metrics">'
                + widthMetric
                + cwMetric('Stock in hand', stock.stock_in_hand, unit)
                + cwMetric('In printing', stock.printing, unit)
                + cwMetric('On machine', stock.current, unit)
                + cwMetric('Printed, not posted', stock.printed, unit)
                + thisOrder
                + '</div>'
                + '<div class="cw-left"><div><span>Left</span><small>' + statusLabel + '</small></div><strong>' + (narrow ? '—' : cwNum(left) + '<em>' + cwEsc(unit) + '</em>') + '</strong></div>'
                + note
                + '</div>';
        }
        function cwChip(label, value) {
            return '<div class="cw-chip"><span>' + cwEsc(label) + '</span><strong>' + cwEsc(value) + '</strong></div>';
        }
        function cwMeterText() {
            if (!cwOrder) return '-';
            if (cwOrder.meter_basis === 'too_narrow') {
                return (cwOrder.roll_width || '') + ' mm is too narrow';
            }
            var text = cwNum(cwOrder.meters) + ' m';
            if (cwOrder.meter_basis === 'roll' && cwOrder.roll_width) {
                return text + ' · ' + cwOrder.roll_width + ' mm';
            }
            if (cwOrder.plan_width) {
                return text + ' · plan ' + cwOrder.plan_width + ' mm';
            }
            return text;
        }
        function cwRenderOrder() {
            var html = cwChip('Order', cwOrder.order_no || '-');
            if (cwOrder.customer) html += cwChip('Customer', cwOrder.customer);
            if (cwOrder.plan_ref) html += cwChip('Plan', cwOrder.plan_ref);
            html += cwChip('This order', cwMeterText());
            document.getElementById('order-picked').innerHTML = html;
        }
        function cwApplyUse(use, keepWhatsapp) {
            cwOrder.meters = use.meters;
            cwOrder.plan_meters = use.plan_meters != null ? use.plan_meters : cwOrder.plan_meters;
            cwOrder.plan_width = use.plan_width;
            cwOrder.roll_width = use.roll_width;
            cwOrder.meter_basis = use.meter_basis || 'plan';
            if (!keepWhatsapp) {
                cwOrder.already_counted = use.already_counted;
                cwOrder.plan_ref = use.plan_ref;
                cwOrder.cw_digital_plan = use.cw_digital_plan;
                if (use.whatsapp) cwWhatsapp = use.whatsapp;
            }
        }
        function cwRefreshMeters() {
            if (!cwOrder) return;
            var width = cwSelectedRollWidth();
            if (!width || width === Number(cwOrder.plan_width || 0)) {
                cwOrder.meters = cwOrder.plan_meters != null ? cwOrder.plan_meters : cwOrder.meters;
                cwOrder.roll_width = cwOrder.plan_width;
                cwOrder.meter_basis = 'plan';
                cwRenderOrder();
                document.querySelectorAll('.js-material').forEach(cwPaint);
                return;
            }
            var seq = ++cwMeterSeq;
            fetch(@json(route('admin.colorwing-material-stock.order-use')) + '?order_id=' + cwOrder.id + '&width=' + width, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            }).then(function (res) { return res.json(); }).then(function (use) {
                if (seq !== cwMeterSeq || !cwOrder) return;
                cwApplyUse(use, true);
                cwRenderOrder();
                document.querySelectorAll('.js-material').forEach(cwPaint);
            });
        }
        function cwShowPlan() {
            var plan = cwOrder ? cwOrder.cw_digital_plan : null;
            var frame = document.getElementById('plan-frame');
            var open = document.getElementById('plan-open');
            var none = document.getElementById('plan-none');
            document.getElementById('plan-title').textContent = 'Cw - Digital plan' + (plan && plan.ref ? ' ' + plan.ref : '');
            if (plan && plan.url) {
                frame.src = plan.url;
                frame.style.display = 'block';
                open.href = plan.url;
                open.style.display = 'inline-block';
                none.style.display = 'none';
            } else {
                frame.removeAttribute('src');
                frame.style.display = 'none';
                open.style.display = 'none';
                none.innerHTML = '<i class="fas fa-file-pdf"></i>No Cw - Digital plan found for this order.';
                none.style.display = 'block';
            }
        }
        function cwShowMaterials() {
            document.getElementById('material-box').style.display = 'block';
            cwShowPlan();
            cwRenderOrder();
            document.querySelectorAll('.js-material').forEach(cwPaint);
            if (!window.cwSelectReady) {
                $('#primary-material, #secondary-material').select2({ width: '100%' });
                $('#primary-material, #secondary-material').on('change', function () {
                    cwPaint(this);
                    cwWriteWhatsapp();
                    cwRefreshMeters();
                });
                window.cwSelectReady = true;
            }
            cwWriteWhatsapp();
        }
        function cwPick(row) {
            cwOrder = row;
            cwWhatsapp = null;
            document.getElementById('material-box').style.display = 'block';
            document.getElementById('order-picked').innerHTML = '<div class="cw-loading">Loading order…</div>';
            fetch(@json(route('admin.colorwing-material-stock.order-use')) + '?order_id=' + row.id, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            }).then(function (res) { return res.json(); }).then(function (use) {
                cwOrder.plan_meters = use.plan_meters != null ? use.plan_meters : use.meters;
                cwApplyUse(use, false);
                if (!cwWhatsapp) cwWhatsapp = { order_no: row.order_no, company: row.customer || '' };
                cwShowMaterials();
            }).catch(function () { cwShowMaterials(); });
        }
        $('#order-select').select2({
            width: '100%',
            placeholder: 'Select order number',
            allowClear: true,
            minimumInputLength: 0,
            ajax: {
                url: @json(route('admin.colorwing-material-stock.orders')),
                dataType: 'json',
                delay: 250,
                data: function (params) { return { q: params.term }; },
                processResults: function (rows) {
                    return {
                        results: (rows || []).map(function (row) {
                            return {
                                id: row.id,
                                text: row.order_no + (row.customer ? ' · ' + row.customer : ''),
                                order: row
                            };
                        })
                    };
                }
            }
        }).on('select2:select', function (e) {
            cwPick(e.params.data.order);
        });
        document.getElementById('copy-whatsapp').addEventListener('click', function () {
            var text = document.getElementById('whatsapp-text').value;
            if (!text) return;
            var button = this;
            var done = function (ok) {
                if (window.toastr) {
                    ok ? toastr.success('Order text copied') : toastr.error('Could not copy the order text');
                }
                if (!ok) return;
                var previous = button.innerHTML;
                button.innerHTML = 'Copied';
                setTimeout(function () { button.innerHTML = previous; }, 1400);
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(function () { done(true); }).catch(function () { done(false); });
            } else {
                done(false);
            }
        });
    </script>
@stop
