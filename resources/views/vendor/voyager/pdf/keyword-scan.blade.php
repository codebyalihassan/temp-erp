{{-- OCR keyword scan modal. Admins can run/re-run scans (.kw-scan-btn). QC on the productions browse (production role), artwork_qc, and admins can open the stored report (.kw-report-btn). --}}
@if (checkUserRoles('admin', 'artwork_qc', 'developer', 'production'))
    <style>
        #kwScanModal .modal-dialog { width: 1150px; max-width: 96%; }
        #kwScanModal .kw-layout { display: flex; gap: 20px; align-items: flex-start; }
        #kwScanModal .kw-preview { flex: 0 0 38%; max-width: 38%; max-height: 66vh; overflow-y: auto; background: #f1f3f6; border: 1px solid #e3e8ee; border-radius: 8px; padding: 10px; position: sticky; top: 0; }
        #kwScanModal .kw-results { flex: 1 1 auto; min-width: 0; }
        @media (max-width: 800px) {
            #kwScanModal .kw-layout { flex-direction: column; }
            #kwScanModal .kw-preview { flex: none; max-width: 100%; width: 100%; max-height: 40vh; position: static; }
        }
        .kw-preview .kw-pv-title { font-size: 11px; text-transform: uppercase; letter-spacing: .5px; color: #8a96a3; margin: 0 0 8px; display: flex; justify-content: space-between; }
        .kw-preview .kw-pv-title a { text-transform: none; letter-spacing: 0; }
        .kw-preview canvas, .kw-preview img { display: block; width: 100%; height: auto; background: #fff; box-shadow: 0 1px 4px rgba(0,0,0,.18); margin-bottom: 10px; border-radius: 2px; }
        .kw-preview .kw-pv-page { font-size: 11px; color: #8a96a3; text-align: center; margin: -4px 0 10px; }
        .kw-preview .kw-pv-msg { text-align: center; color: #6b7785; font-size: 12px; padding: 30px 6px; }
        #kwScanModal .modal-header { border-bottom: 0; padding: 18px 24px 8px; }
        #kwScanModal .modal-title { font-size: 18px; font-weight: 600; color: #2c3e50; }
        #kwScanModal .modal-title small { display: block; margin-top: 4px; font-size: 12px; color: #8a96a3; font-weight: 400; word-break: break-all; }
        #kwScanModal .modal-body { padding: 8px 24px 16px; max-height: 70vh; overflow-y: auto; }
        #kwScanModal .modal-footer { border-top: 1px solid #eef1f4; display: flex; align-items: center; justify-content: space-between; }
        #kwScanModal .kw-meta { font-size: 12px; color: #8a96a3; text-align: left; }

        .kw-banner { display: flex; align-items: center; gap: 14px; padding: 14px 18px; border-radius: 8px; margin-bottom: 16px; }
        .kw-banner .kw-icon { width: 38px; height: 38px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 20px; font-weight: 700; color: #fff; flex: 0 0 38px; }
        .kw-banner .kw-head { font-size: 16px; font-weight: 600; margin: 0; }
        .kw-banner .kw-sub { font-size: 12px; margin: 2px 0 0; opacity: .85; }
        .kw-banner.kw-bad { background: #fdecea; color: #b71c1c; border: 1px solid #f5c6c2; }
        .kw-banner.kw-bad .kw-icon { background: #e53935; }
        .kw-banner.kw-ok { background: #e8f5e9; color: #1b5e20; border: 1px solid #c3e6c8; }
        .kw-banner.kw-ok .kw-icon { background: #43a047; }
        .kw-banner.kw-warn { background: #fff8e1; color: #8a6100; border: 1px solid #ffe49c; }
        .kw-banner.kw-warn .kw-icon { background: #f5a623; }

        .kw-chips { margin-bottom: 18px; }
        .kw-chip { display: inline-block; padding: 4px 11px; margin: 0 6px 6px 0; border-radius: 14px; font-size: 12px; font-weight: 600; }
        .kw-chip.found { background: #e53935; color: #fff; }
        .kw-chip.clear { background: #eef1f4; color: #6b7785; }
        .kw-chip .n { background: rgba(255,255,255,.28); border-radius: 9px; padding: 0 6px; margin-left: 4px; }

        .kw-card { border: 1px solid #e3e8ee; border-left: 4px solid #e53935; border-radius: 6px; margin-bottom: 14px; background: #fff; }
        .kw-card-head { display: flex; justify-content: space-between; align-items: center; padding: 10px 14px; background: #fafbfc; border-bottom: 1px solid #eef1f4; }
        .kw-card-head .kw-name { font-size: 15px; font-weight: 700; text-transform: uppercase; color: #2c3e50; letter-spacing: .3px; }
        .kw-card-head .kw-total { font-size: 12px; color: #fff; background: #e53935; border-radius: 10px; padding: 2px 10px; }
        .kw-ctx { padding: 10px 14px; border-bottom: 1px dashed #eef1f4; font-size: 13px; line-height: 1.55; color: #44505c; display: flex; justify-content: space-between; gap: 12px; }
        .kw-ctx:last-child { border-bottom: 0; }
        .kw-ctx .kw-text { font-family: Consolas, Menlo, monospace; word-break: break-word; }
        .kw-ctx mark { background: #ffe066; color: #000; padding: 1px 3px; border-radius: 3px; font-weight: 700; }
        .kw-ctx .kw-times { flex: 0 0 auto; align-self: flex-start; font-size: 11px; color: #6b7785; background: #eef1f4; border-radius: 10px; padding: 2px 8px; white-space: nowrap; }
        .kw-loading { text-align: center; padding: 40px 0; color: #6b7785; }
        .kw-loading .fa { font-size: 30px; display: block; margin-bottom: 10px; }
        .kw-loading .kw-pages { display: block; margin-top: 6px; font-size: 15px; font-weight: 600; color: #2c3e50; }
        .kw-loading .kw-flag { display: block; margin-top: 8px; font-size: 14px; font-weight: 700; }
        .kw-loading .kw-flag.yes { color: #b71c1c; }
        .kw-loading .kw-flag.no { color: #1b5e20; }
    </style>

    <div class="modal fade" id="kwScanModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title">
                        Artwork Keyword Scan
                        <small id="kwScanSerial"></small>
                    </h4>
                </div>
                <div class="modal-body">
                    <div class="kw-layout">
                        <div class="kw-preview" id="kwPreview"></div>
                        <div class="kw-results" id="kwScanBody"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <div class="kw-meta" id="kwScanMeta"></div>
                    <div>
                        @if (checkUserRoles('admin'))
                            <button type="button" class="btn btn-warning" id="kwScanRefresh">Re-scan</button>
                        @endif
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var currentUrl = null;
            var scanPoll = null;

            function esc(s) {
                var d = document.createElement('div');
                d.textContent = s == null ? '' : s;
                return d.innerHTML;
            }

            var previewToken = 0;
            var PDFJS_VER = '3.11.174';
            function loadPdfJs() {
                return new Promise(function (resolve, reject) {
                    if (window.pdfjsLib) { resolve(window.pdfjsLib); return; }
                    var s = document.createElement('script');
                    s.src = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/' + PDFJS_VER + '/pdf.min.js';
                    s.onload = function () {
                        window.pdfjsLib.GlobalWorkerOptions.workerSrc =
                            'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/' + PDFJS_VER + '/pdf.worker.min.js';
                        resolve(window.pdfjsLib);
                    };
                    s.onerror = reject;
                    document.head.appendChild(s);
                });
            }

            function renderPreview(artworkUrl) {
                var box = document.getElementById('kwPreview');
                var token = ++previewToken;

                if (!/^https?:\/\//i.test(artworkUrl || '')) {
                    box.innerHTML = '<div class="kw-pv-msg">No artwork preview available.</div>';
                    return;
                }

                var path = artworkUrl.split('?')[0].toLowerCase();
                var title = '<p class="kw-pv-title"><span>Artwork</span><a href="' + esc(artworkUrl) +
                    '" target="_blank" rel="noopener noreferrer">Open full size</a></p>';

                if (/\.(png|jpe?g|gif|webp|bmp)$/.test(decodeURIComponent(path))) {
                    box.innerHTML = title + '<a href="' + esc(artworkUrl) + '" target="_blank" rel="noopener noreferrer"><img src="' + esc(artworkUrl) + '" alt="Artwork"></a>';
                    return;
                }

                box.innerHTML = title + '<div class="kw-pv-msg"><i class="fa fa-spinner fa-spin"></i> Loading artwork preview...</div>';

                loadPdfJs()
                    .then(function (pdfjsLib) { return pdfjsLib.getDocument({ url: artworkUrl }).promise; })
                    .then(function (doc) {
                        if (token !== previewToken) return;
                        box.innerHTML = title;

                        var dpr = Math.min(window.devicePixelRatio || 1, 1.5);
                        var targetWidth = Math.max(box.clientWidth - 20, 300) * dpr;

                        // Pages are drawn lazily (only when scrolled into view) so big PDFs stay light.
                        var observer = ('IntersectionObserver' in window) ? new IntersectionObserver(function (entries) {
                            entries.forEach(function (entry) {
                                if (!entry.isIntersecting) return;
                                observer.unobserve(entry.target);
                                drawPage(entry.target);
                            });
                        }, { root: box, rootMargin: '300px 0px' }) : null;

                        function drawPage(canvas) {
                            if (token !== previewToken || canvas._drawn) return;
                            canvas._drawn = true;
                            doc.getPage(canvas._pageNo).then(function (page) {
                                var viewport = page.getViewport({ scale: canvas.width / page.getViewport({ scale: 1 }).width });
                                return page.render({ canvasContext: canvas.getContext('2d'), viewport: viewport }).promise;
                            });
                        }

                        var chain = Promise.resolve();
                        for (var n = 1; n <= doc.numPages; n++) {
                            (function (pageNo) {
                                chain = chain.then(function () {
                                    if (token !== previewToken) return;
                                    return doc.getPage(pageNo).then(function (page) {
                                        if (token !== previewToken) return;
                                        var base = page.getViewport({ scale: 1 });
                                        var canvas = document.createElement('canvas');
                                        canvas.id = 'kwPage' + pageNo;
                                        canvas.width = Math.round(targetWidth);
                                        canvas.height = Math.round(targetWidth * base.height / base.width);
                                        canvas._pageNo = pageNo;
                                        box.appendChild(canvas);

                                        var label = document.createElement('div');
                                        label.className = 'kw-pv-page';
                                        label.textContent = doc.numPages > 1 ? 'Page ' + pageNo + ' of ' + doc.numPages : '';
                                        box.appendChild(label);

                                        if (observer) { observer.observe(canvas); } else { drawPage(canvas); }
                                    });
                                });
                            })(n);
                        }
                        return chain;
                    })
                    .catch(function () {
                        if (token !== previewToken) return;
                        box.innerHTML = title + '<div class="kw-pv-msg">Preview could not be loaded.<br>Use "Open full size" to view the artwork.</div>';
                    });
            }

            function banner(cls, icon, head, sub) {
                return '<div class="kw-banner ' + cls + '"><div class="kw-icon">' + icon + '</div><div>' +
                    '<p class="kw-head">' + head + '</p><p class="kw-sub">' + sub + '</p></div></div>';
            }

            // "Page 2, 3" links that scroll the artwork preview to that page.
            function pageLinks(pages, long) {
                var links = (pages || []).map(function (p) {
                    return '<a href="#" class="kw-goto" data-page="' + Number(p) + '" style="color:inherit;text-decoration:underline;">' + Number(p) + '</a>';
                }).join(', ');
                return (long ? (pages.length > 1 ? 'Pages ' : 'Page ') : 'p. ') + links;
            }

            function render(result) {
                var matches = result.matches || [];
                var found = {};
                matches.forEach(function (m) { found[m.keyword.toLowerCase()] = m; });
                var html = '';

                if (!result.text_length) {
                    html += banner('kw-warn', '!', 'No text could be read from this artwork',
                        'OCR returned nothing, so the result cannot be trusted. Check the file and re-scan.');
                } else if (!matches.length) {
                    html += banner('kw-ok', '&#10003;', 'No restricted keywords found',
                        'The artwork was read successfully and none of the listed keywords appear in it.');
                } else {
                    var total = matches.reduce(function (sum, m) { return sum + m.count; }, 0);
                    html += banner('kw-bad', '!', matches.length + ' restricted keyword' + (matches.length > 1 ? 's' : '') + ' found',
                        total + ' occurrence' + (total > 1 ? 's' : '') + ' in total. Review the highlighted text below.');
                }

                html += '<div class="kw-chips">';
                (result.keywords_checked || []).forEach(function (k) {
                    var m = found[k.toLowerCase()];
                    html += m
                        ? '<span class="kw-chip found">' + esc(k) + '<span class="n">' + m.count + '</span></span>'
                        : '<span class="kw-chip clear">' + esc(k) + ' &middot; not found</span>';
                });
                html += '</div>';

                matches.forEach(function (m) {
                    html += '<div class="kw-card"><div class="kw-card-head"><span class="kw-name">' + esc(m.keyword) +
                        '</span><span class="kw-total">' + m.count + ' occurrence' + (m.count > 1 ? 's' : '') +
                        (result.total_pages > 1 ? ' &middot; ' + pageLinks(m.pages, true) : '') + '</span></div>';
                    (m.contexts || []).forEach(function (c) {
                        html += '<div class="kw-ctx"><div class="kw-text">' +
                            (c.leading ? '&hellip;' : '') + esc(c.before) + '<mark>' + esc(c.hit) + '</mark>' + esc(c.after) +
                            (c.trailing ? '&hellip;' : '') + '</div><span class="kw-times">' +
                            (c.count > 1 ? '&times; ' + c.count + ' times' : '') +
                            (result.total_pages > 1 ? (c.count > 1 ? ' &middot; ' : '') + pageLinks(c.pages, false) : '') +
                            '</span></div>';
                    });
                    html += '</div>';
                });

                var failedPages = result.failed_pages || [];
                if (failedPages.length) {
                    html = banner('kw-warn', '!', failedPages.length + ' page' + (failedPages.length > 1 ? 's' : '') + ' could not be read',
                        'Page ' + failedPages.join(', ') + ' timed out and ' + (failedPages.length > 1 ? 'were' : 'was') + ' skipped. Every other page was checked.') +
                        '<div style="height:14px"></div>' + html;
                }

                if (result.pages_read < result.total_pages) {
                    html = banner('kw-warn', '!', 'Only ' + result.pages_read + ' of ' + result.total_pages + ' pages were scanned',
                        'The page limit (max_pages in config/artwork_keywords.php) was reached. Remaining pages were not checked.') +
                        '<div style="height:14px"></div>' + html;
                }

                document.getElementById('kwScanBody').innerHTML = html;
                document.getElementById('kwScanMeta').innerHTML = 'Scanned at ' + esc(result.scanned_at) +
                    '<br>' + esc(String(result.pages_read)) + ' of ' + esc(String(result.total_pages)) + ' page(s) read &middot; ' +
                    esc(String(result.text_length)) + ' characters';
            }

            function progressHtml(p) {
                var read = p && p.pages_read ? p.pages_read : 0;
                var total = p && p.total_pages ? p.total_pages : 0;
                var pages = total
                    ? (read + ' of ' + total + ' pages scanned')
                    : (read ? (read + ' pages scanned') : 'Starting scan...');
                var flagged = p && p.flagged && p.keywords && p.keywords.length;
                var flag = flagged
                    ? '<span class="kw-flag yes">Flag found: ' + esc(p.keywords.join(', ')) + '</span>'
                    : '<span class="kw-flag no">No flag yet</span>';
                return '<div class="kw-loading"><i class="fa fa-spinner fa-spin"></i><span class="kw-pages">' +
                    esc(pages) + '</span>' + flag + '</div>';
            }

            function runScan(url, refresh) {
                if (scanPoll) { clearInterval(scanPoll); scanPoll = null; }
                document.getElementById('kwScanMeta').innerHTML = '';
                document.getElementById('kwScanBody').innerHTML = progressHtml(null);
                var progressUrl = String(url || '').split('?')[0].replace(/\/$/, '') + '/progress';
                scanPoll = setInterval(function () {
                    fetch(progressUrl, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                        .then(function (r) { return r.json(); })
                        .then(function (b) {
                            if (!scanPoll || !b) return;
                            document.getElementById('kwScanBody').innerHTML = progressHtml(b);
                        })
                        .catch(function () {});
                }, 1500);

                fetch(url + (refresh ? '?refresh=1' : ''), {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin'
                })
                    .then(function (r) { return r.json().then(function (j) { return {ok: r.ok, body: j}; }); })
                    .then(function (res) {
                        if (scanPoll) { clearInterval(scanPoll); scanPoll = null; }
                        if (!res.ok || !res.body.success) {
                            document.getElementById('kwScanBody').innerHTML =
                                banner('kw-warn', '!', 'Scan failed', esc(res.body.message || 'Please try again.'));
                            return;
                        }
                        render(res.body.result);
                    })
                    .catch(function () {
                        if (scanPoll) { clearInterval(scanPoll); scanPoll = null; }
                        // The browser gave up waiting, but the scan keeps running.
                        // Keep reading the stored report until it finishes.
                        var reportUrl = String(url || '').split('?')[0].replace(/\/$/, '') + '/report';
                        loadReport(reportUrl, 0);
                    });
            }

            // Stored report (created automatically after sales-rep approval).
            var reportToken = 0;
            function loadReport(url, attempt) {
                var token = ++reportToken;
                var body = document.getElementById('kwScanBody');
                if (!attempt) {
                    document.getElementById('kwScanMeta').innerHTML = '';
                    body.innerHTML = '<div class="kw-loading"><i class="fa fa-spinner fa-spin"></i>Loading report...</div>';
                }

                fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                    .then(function (r) { return r.json().then(function (j) { return {ok: r.ok, body: j}; }); })
                    .then(function (res) {
                        if (token !== reportToken) return;
                        var b = res.body;
                        if (!res.ok || !b.success) {
                            body.innerHTML = banner('kw-warn', '!', 'Could not load report', esc(b.message || 'Please try again.'));
                        } else if (b.status === 'completed' && b.result) {
                            render(b.result);
                        } else if (b.status === 'pending' || b.status === 'processing') {
                            body.innerHTML = b.progress
                                ? progressHtml(b.progress)
                                : banner('kw-warn', '&hellip;', 'Scan in progress',
                                    'The artwork is still being read by OCR. This page refreshes automatically.');
                            if ((attempt || 0) < 450 && document.getElementById('kwScanModal').classList.contains('in')) {
                                setTimeout(function () {
                                    if (token === reportToken) loadReport(url, (attempt || 0) + 1);
                                }, 2000);
                            } else if (token === reportToken) {
                                body.innerHTML = banner('kw-warn', '!', 'Scan is still running',
                                    'This artwork has a lot of pages. Close this and open the button again in a minute for the report.');
                            }
                        } else if (b.status === 'failed') {
                            body.innerHTML = banner('kw-warn', '!', 'Scan failed', esc(b.error || 'The artwork could not be scanned.'));
                        } else {
                            body.innerHTML = banner('kw-warn', '?', 'Not scanned yet',
                                'No keyword scan exists for this artwork. It is created automatically after the sales rep approves.');
                        }
                    })
                    .catch(function () {
                        if (token !== reportToken) return;
                        body.innerHTML = banner('kw-warn', '!', 'Could not load report', 'Network or server error.');
                    });
            }

            function rememberFlagClick(btn, name) {
                if (!name || !btn.parentNode || btn.parentNode.querySelector('.kw-flag-by')) return;
                var line = document.createElement('div');
                line.className = 'kw-flag-by';
                line.style.cssText = 'font-size:11px;margin-top:2px;font-weight:600;color:#333;';
                line.textContent = name;
                btn.parentNode.appendChild(line);
            }

            function notifyFlagClick(btn) {
                var ack = btn.getAttribute('data-ack-url');
                if (!ack || btn.getAttribute('data-ack-sent') === '1' || btn.getAttribute('data-ack-sending') === '1') return;
                btn.setAttribute('data-ack-sending', '1');
                fetch(ack, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    credentials: 'same-origin'
                }).then(function (r) {
                    return r.json().then(function (b) { return { ok: r.ok, body: b }; });
                }).then(function (res) {
                    btn.removeAttribute('data-ack-sending');
                    if (!res.ok || !res.body || !res.body.success) return;
                    btn.setAttribute('data-ack-sent', '1');
                    if (res.body.name) rememberFlagClick(btn, res.body.name);
                }).catch(function () {
                    btn.removeAttribute('data-ack-sending');
                });
            }

            function scanningLabel(b) {
                var read = b && b.pages_read ? b.pages_read : 0;
                var total = b && b.total_pages ? b.total_pages : 0;
                if (total) return read + '/' + total;
                if (read) return String(read);
                return '…';
            }

            function finishScanningButton(btn, b) {
                if (!btn || !btn.classList.contains('kw-scanning')) return;
                var flag = btn.parentNode ? btn.parentNode.querySelector('.kw-scan-flag') : null;
                btn.classList.remove('kw-scanning');

                if (b.status === 'failed') {
                    btn.className = 'btn btn-xs btn-warning kw-report-btn';
                    btn.innerHTML = 'Scan failed';
                    if (flag) flag.parentNode.removeChild(flag);
                    return;
                }

                if (b.flagged && b.keywords && b.keywords.length) {
                    btn.className = 'btn btn-xs btn-danger kw-report-btn';
                    btn.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Flagged';
                    var progressUrl = btn.getAttribute('data-progress-url') || '';
                    if (progressUrl) btn.setAttribute('data-ack-url', progressUrl.replace(/\/progress$/, '') + '?ack=1');
                    if (flag) {
                        flag.style.color = '#b71c1c';
                        flag.textContent = b.keywords.join(', ');
                    }
                    return;
                }

                btn.className = 'btn btn-xs btn-success kw-report-btn';
                btn.innerHTML = '<i class="fas fa-check"></i> Scan Done';
                if (flag) flag.parentNode.removeChild(flag);
            }

            function paintScanningButton(btn, b) {
                if (!btn || !b) return;
                if (b.status === 'completed' || b.status === 'failed') {
                    finishScanningButton(btn, b);
                    return;
                }
                var label = btn.querySelector('.kw-scan-label');
                if (label) label.textContent = scanningLabel(b);
                var flag = btn.parentNode ? btn.parentNode.querySelector('.kw-scan-flag') : null;
                if (!flag) return;
                if (b.flagged && b.keywords && b.keywords.length) {
                    flag.style.color = '#b71c1c';
                    flag.textContent = b.keywords.join(', ');
                } else {
                    flag.style.color = '#1b5e20';
                    flag.textContent = 'No flag yet';
                }
            }

            setInterval(function () {
                var buttons = document.querySelectorAll('.kw-scanning');
                Array.prototype.forEach.call(buttons, function (btn) {
                    if (btn.getAttribute('data-progress-busy') === '1') return;
                    var url = btn.getAttribute('data-progress-url');
                    if (!url) return;
                    btn.setAttribute('data-progress-busy', '1');
                    fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                        .then(function (r) { return r.json(); })
                        .then(function (b) { paintScanningButton(btn, b); })
                        .catch(function () {})
                        .then(function () { btn.removeAttribute('data-progress-busy'); });
                });
            }, 2000);

            document.addEventListener('click', function (e) {
                var rep = e.target.closest('.kw-report-btn');
                if (rep) {
                    if (scanPoll) { clearInterval(scanPoll); scanPoll = null; }
                    if (rep.classList.contains('btn-danger')) notifyFlagClick(rep);
                    currentUrl = rep.getAttribute('data-scan-url') || null;
                    var refreshBtn = document.getElementById('kwScanRefresh');
                    if (refreshBtn) { refreshBtn.style.display = currentUrl ? '' : 'none'; }
                    document.getElementById('kwScanSerial').textContent = rep.getAttribute('data-serial') || '';
                    $('#kwScanModal').modal('show');
                    renderPreview(rep.getAttribute('data-artwork'));
                    loadReport(rep.getAttribute('data-url'), 0);
                    return;
                }
                var btn = e.target.closest('.kw-scan-btn');
                if (btn) {
                    reportToken++; // stop any report polling
                    var rb = document.getElementById('kwScanRefresh');
                    if (rb) { rb.style.display = ''; }
                    currentUrl = btn.getAttribute('data-url');
                    document.getElementById('kwScanSerial').textContent = btn.getAttribute('data-serial') || '';
                    $('#kwScanModal').modal('show');
                    renderPreview(btn.getAttribute('data-artwork'));
                    runScan(currentUrl, false);
                    return;
                }
                var goto = e.target.closest('.kw-goto');
                if (goto) {
                    e.preventDefault();
                    var target = document.getElementById('kwPage' + goto.getAttribute('data-page'));
                    var pv = document.getElementById('kwPreview');
                    if (target && pv) {
                        pv.scrollTo({ top: target.offsetTop - pv.offsetTop - 30, behavior: 'smooth' });
                    }
                    return;
                }
                if (e.target.id === 'kwScanRefresh' && currentUrl) {
                    reportToken++;
                    runScan(currentUrl, true);
                }
            });
        })();
    </script>
@endif
