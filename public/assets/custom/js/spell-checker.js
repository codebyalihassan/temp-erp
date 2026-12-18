(function () {
    'use strict';

    const DEBUG = false;
    const EXTRACTION_URL = '/admin/visionapi/textextraction';
    const AI_AUDIT_URL = '/admin/visionapi/ai-audit';
    const GRAMMAR_URL = '/admin/visionapi/grammar-check';
    const SPELL_URL = '/admin/visionapi/spell-check';
    const FETCH_TIMEOUT_MS = 90000;
    const OCR_MAX_DIM = 2200;
    const ZOOM_DEBOUNCE_MS = 16;
    const RING_CIRCUMFERENCE = 326.73;
    let loaderPctTimer = null;

    const escapeHtmlMap = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };

    function log(level, message, data) {
        if (!DEBUG && level === 'debug') return;
        const fn = { error: console.error, warn: console.warn, info: console.info }[level] || console.log;
        fn(`[SpellChecker] ${message}`, data ?? '');
    }

    function escapeHtml(text) {
        return String(text).replace(/[&<>"']/g, m => escapeHtmlMap[m]);
    }

    function debounce(fn, ms) {
        let timer;
        return function (...args) {
            clearTimeout(timer);
            timer = setTimeout(() => fn.apply(this, args), ms);
        };
    }

    function parseCoords(valuesArray) {
        const coords = [];
        for (let i = 0; i < valuesArray.length; i++) {
            const coord = valuesArray[i];
            if (typeof coord !== 'string' || !coord.trim()) continue;
            const inner = coord.substring(1, coord.length - 1).split(',');
            const x = Number(inner[0]);
            const y = Number(inner[1]);
            if (!isNaN(x) && !isNaN(y)) coords.push({ x, y });
        }
        return coords;
    }

    function isPdfFile(file) {
        return file && (file.type === 'application/pdf' || /\.pdf$/i.test(file.name));
    }

    async function compressImageForOcr(file) {
        if (!file.type.startsWith('image/')) return file;

        const bitmap = await createImageBitmap(file);
        const maxDim = OCR_MAX_DIM;
        let { width, height } = bitmap;

        if (width <= maxDim && height <= maxDim && file.size < 800000) {
            bitmap.close();
            return file;
        }

        const ratio = maxDim / Math.max(width, height);
        if (ratio < 1) {
            width = Math.round(width * ratio);
            height = Math.round(height * ratio);
        }

        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        canvas.getContext('2d').drawImage(bitmap, 0, 0, width, height);
        bitmap.close();

        const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', 0.82));
        if (!blob) return file;

        const base = file.name.replace(/\.[^.]+$/, '') || 'artwork';
        return new File([blob], base + '_ocr.jpg', { type: 'image/jpeg' });
    }

    async function renderPdfPages(file) {
        if (typeof pdfjsLib === 'undefined') {
            throw new Error('PDF library not loaded');
        }
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

        const arrayBuffer = await file.arrayBuffer();
        const pdf = await pdfjsLib.getDocument({ data: arrayBuffer }).promise;
        const pages = [];
        const scale = 1.25;

        for (let i = 1; i <= pdf.numPages; i++) {
            const page = await pdf.getPage(i);
            const viewport = page.getViewport({ scale });
            const canvas = document.createElement('canvas');
            canvas.width = viewport.width;
            canvas.height = viewport.height;
            const ctx = canvas.getContext('2d');
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, canvas.width, canvas.height);
            await page.render({ canvasContext: ctx, viewport }).promise;
            const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', 0.82));
            pages.push({
                blob,
                width: viewport.width,
                height: viewport.height,
                pageNum: i,
                previewUrl: URL.createObjectURL(blob),
            });
        }
        return pages;
    }

    function uploadBlobToFirebase(blob, path) {
        return new Promise((resolve, reject) => {
            const ref = firebase.storage().ref(path);
            const task = ref.put(blob);
            task.on('state_changed', null, reject, () => {
                task.snapshot.ref.getDownloadURL().then(resolve).catch(reject);
            });
        });
    }

    async function uploadPdfPagesToFirebase(pages, fileName, uploaderId, onProgress) {
        const base = fileName.replace(/\.pdf$/i, '').replace(/[^a-zA-Z0-9_-]/g, '_');
        const uid = Date.now() + '_' + uploaderId;
        let done = 0;
        const urls = await Promise.all(pages.map((p) => {
            const path = `uploads/vision/artworkspellcheck/pdf_pages/${uid}_${base}_p${p.pageNum}.jpg`;
            return uploadBlobToFirebase(p.blob, path).then(url => {
                done++;
                if (onProgress) onProgress(Math.round((done / pages.length) * 100));
                return { url, width: p.width, height: p.height };
            });
        }));
        return urls;
    }

    function setupPdfPageNav(uploader, pages) {
        const nav = uploader.querySelector('.sc-page-nav');
        if (!nav || !pages || pages.length <= 1) {
            if (nav) nav.classList.remove('visible');
            return;
        }

        nav.classList.add('visible');
        uploader._pdfPages = pages;
        uploader._currentPdfPage = 0;

        const label = nav.querySelector('.sc-page-nav-label');
        const prevBtn = nav.querySelector('.sc-page-prev');
        const nextBtn = nav.querySelector('.sc-page-next');

        function showPage(index) {
            uploader._currentPdfPage = index;
            const page = pages[index];
            const img = uploader.querySelector('.sc-uploaded-img');
            img.src = page.url || page.previewUrl;
            img.width = page.width;
            img.height = page.height;
            if (label) label.textContent = `${page.label || 'Page ' + (index + 1)} / ${pages.length}`;
            if (prevBtn) prevBtn.disabled = index === 0;
            if (nextBtn) nextBtn.disabled = index === pages.length - 1;
            filterHighlightsByPage(uploader, index);
        }

        prevBtn.onclick = () => showPage(Math.max(0, uploader._currentPdfPage - 1));
        nextBtn.onclick = () => showPage(Math.min(pages.length - 1, uploader._currentPdfPage + 1));
        showPage(0);
    }

    function filterHighlightsByPage(uploader, pageIndex) {
        uploader.querySelectorAll('.sc-highlight-input, .sc-highlight-grammar').forEach(el => {
            const elPage = parseInt(el.dataset.page || '0', 10);
            el.style.display = elPage === pageIndex ? '' : 'none';
        });
    }

    function getArtworkParams() {
        const params = new URLSearchParams(window.location.search);
        return {
            artworkRef: params.get('artwork_ref') || null,
            artworkId: params.get('id') || null,
        };
    }

    function setLoaderStep(activeStep) {
        const steps = ['upload', 'ocr', 'spell', 'ai'];
        const activeIdx = steps.indexOf(activeStep);
        document.querySelectorAll('.sc-loader-step').forEach(el => {
            const step = el.dataset.step;
            const idx = steps.indexOf(step);
            el.classList.remove('active', 'done');
            if (idx < activeIdx) el.classList.add('done');
            else if (idx === activeIdx) el.classList.add('active');
        });
    }

    function setLoaderProgress(pct, msg, sub, step) {
        const p = Math.min(100, Math.max(0, Math.round(pct)));
        const pctEl = document.getElementById('scLoaderPct');
        const ringEl = document.getElementById('scLoaderRingFill');
        const barEl = document.getElementById('scLoaderBarFill');
        if (pctEl) pctEl.textContent = p + '%';
        if (ringEl) ringEl.style.strokeDashoffset = RING_CIRCUMFERENCE - (RING_CIRCUMFERENCE * p / 100);
        if (barEl) barEl.style.width = p + '%';
        if (step) setLoaderStep(step);
        const overlay = document.getElementById('uploadLoaderOverlay');
        if (!overlay) return;
        const msgEl = overlay.querySelector('.sc-loader-message');
        const subEl = overlay.querySelector('.sc-loader-sub');
        if (msg && msgEl) msgEl.textContent = msg;
        if (sub && subEl) subEl.textContent = sub;
    }

    function animateLoaderProgress(from, to, durationMs, msg, sub, step) {
        clearInterval(loaderPctTimer);
        const start = performance.now();
        setLoaderProgress(from, msg, sub, step);
        loaderPctTimer = setInterval(() => {
            const elapsed = performance.now() - start;
            const t = Math.min(1, elapsed / durationMs);
            const current = from + (to - from) * t;
            setLoaderProgress(current, msg, sub, step);
            if (t >= 1) clearInterval(loaderPctTimer);
        }, 50);
    }

    function showLoader(msg, sub, step, pct) {
        const overlay = document.getElementById('uploadLoaderOverlay');
        if (!overlay) return;
        setLoaderProgress(pct ?? 0, msg, sub, step);
        overlay.classList.add('show');
    }

    function hideLoader() {
        clearInterval(loaderPctTimer);
        document.getElementById('uploadLoaderOverlay')?.classList.remove('show');
        syncUploaderButtons();
    }

    function syncUploaderButtons() {
        document.querySelectorAll('.sc-uploader-card').forEach(uploader => {
            const btn = uploader.querySelector('.sc-upload-btn');
            if (!btn) return;
            btn.disabled = !!uploader._isScanning || !uploader._selectedFile;
        });
    }

    function setUploaderScanning(uploader, scanning) {
        uploader._isScanning = !!scanning;
        const btn = uploader.querySelector('.sc-upload-btn');
        if (btn) btn.disabled = scanning || !uploader._selectedFile;
    }

    function uniqueStoragePath(fileName) {
        const safe = String(fileName).replace(/[^a-zA-Z0-9._-]/g, '_');
        return `uploads/vision/artworkspellcheck/${Date.now()}_${Math.random().toString(36).slice(2, 9)}_${safe}`;
    }

    function anyUploaderScanning() {
        return [...document.querySelectorAll('.sc-uploader-card')].some(u => u._isScanning);
    }

    function finishUploaderScan(uploader) {
        setUploaderScanning(uploader, false);
        if (!anyUploaderScanning()) {
            setLoaderProgress(100, 'Complete!', 'All checks finished', 'ai');
            setTimeout(hideLoader, 400);
        }
    }

    function markAsyncTaskDone(uploader) {
        uploader._asyncPending = Math.max(0, (uploader._asyncPending || 0) - 1);
        if (uploader._asyncPending === 0) {
            setLoaderProgress(100, 'Complete!', 'All checks finished', 'ai');
            finishUploaderScan(uploader);
        }
    }

    function startAsyncTask(uploader) {
        uploader._asyncPending = (uploader._asyncPending || 0) + 1;
    }

    async function fetchWithTimeout(url, options, timeoutMs = FETCH_TIMEOUT_MS) {
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), timeoutMs);
        try {
            return await fetch(url, { ...options, signal: controller.signal });
        } finally {
            clearTimeout(timer);
        }
    }

    function clearHighlights(uploader) {
        uploader.querySelectorAll('.sc-highlight-input, .sc-highlight-grammar').forEach(el => el.remove());
    }

    function applyZoom(uploader, percent) {
        const stage = uploader.querySelector('.sc-image-stage');
        if (!stage) return;
        const scale = percent / 100;
        stage.style.transform = `scale(${scale})`;
        const valEl = uploader.querySelector('.sc-zoom-value');
        if (valEl) valEl.textContent = percent + '%';
    }

    function updateStats(uploader, spellCount, grammarCount, wordCount, aiCount) {
        const stats = uploader.querySelector('.sc-stats');
        if (!stats) return;
        stats.querySelector('[data-stat="spell"]').textContent = spellCount;
        stats.querySelector('[data-stat="grammar"]').textContent = grammarCount;
        stats.querySelector('[data-stat="words"]').textContent = wordCount;
        const aiEl = stats.querySelector('[data-stat="ai"]');
        if (aiEl) aiEl.textContent = aiCount ?? 0;
        stats.classList.add('visible');
    }

    function buildGrammarTable(errors) {
        if (!errors.length) return '';
        let html = '<div class="sc-grammar-panel">';
        html += '<div class="sc-grammar-header"><i class="voyager-warning"></i> Grammar Issues (' + errors.length + ')</div>';
        html += '<table class="sc-grammar-table"><thead><tr><th>#</th><th>Text</th><th>Issue</th><th>Suggestions</th></tr></thead><tbody>';
        errors.forEach((item, idx) => {
            const text = escapeHtml(item.sentence || item.word || 'N/A');
            const error = escapeHtml(item.error || 'N/A');
            const suggestions = escapeHtml(
                Array.isArray(item.suggestions) ? item.suggestions.join(', ') : (item.suggestions || 'None')
            );
            html += `<tr><td>${idx + 1}</td><td><strong>${text}</strong></td><td style="color:var(--sc-error)">${error}</td><td style="color:var(--sc-success)">${suggestions}</td></tr>`;
        });
        html += '</tbody></table></div>';
        return html;
    }

    function highlightMisspelledWords(textContent, misspelledWords) {
        if (!misspelledWords.length) return escapeHtml(textContent);
        misspelledWords.sort((a, b) => b.word.length - a.word.length);
        let result = escapeHtml(textContent);
        for (let i = 0; i < misspelledWords.length; i++) {
            const item = misspelledWords[i];
            const escapedWord = item.word.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
            const regex = new RegExp('\\b' + escapedWord + '\\b', 'gi');
            const safeSuggestions = escapeHtml(item.suggestions || 'None');
            result = result.replace(regex, match =>
                `<span class="sc-spell-error" title="Suggestions: ${safeSuggestions}">${escapeHtml(match)}</span>`
            );
        }
        return result;
    }

    function buildAiAuditPanel(audit) {
        if (!audit || !audit.errors || !audit.errors.length) {
            if (audit?.summary) {
                const scoreBadge = audit.score != null
                    ? `<span class="sc-ai-score">Score: ${escapeHtml(String(audit.score))}/10</span>`
                    : '';
                return `<div class="sc-ai-audit-panel">
                    <div class="sc-ai-audit-header"><i class="voyager-check"></i> AI 10/10 Visual Audit — All Clear ${scoreBadge}</div>
                    <div class="sc-ai-audit-summary">${escapeHtml(audit.summary)}</div>
                </div>`;
            }
            return '';
        }

        const typeClass = t => 'sc-type-' + (t || 'typo').toLowerCase().replace(/[^a-z]/g, '');
        let html = '<div class="sc-ai-audit-panel">';
        const scoreBadge = audit.score != null ? ` · Score ${escapeHtml(String(audit.score))}/10` : '';
        html += '<div class="sc-ai-audit-header"><i class="voyager-lightbulb"></i> AI 10/10 Visual Audit — ' + audit.errors.length + ' issue(s)' + scoreBadge + '</div>';
        if (audit.summary) html += '<div class="sc-ai-audit-summary">' + escapeHtml(audit.summary) + '</div>';
        if (audit.coverage_notes) html += '<div class="sc-ai-audit-coverage"><strong>Coverage:</strong> ' + escapeHtml(audit.coverage_notes) + '</div>';
        html += '<table class="sc-ai-audit-table"><thead><tr><th>#</th><th>Text</th><th>Type</th><th>Issue</th><th>Fix</th><th>Region</th></tr></thead><tbody>';
        audit.errors.forEach((item, idx) => {
            const type = item.type || 'typo';
            html += `<tr>
                <td>${idx + 1}</td>
                <td><strong>${escapeHtml(item.text || '')}</strong></td>
                <td><span class="sc-type-badge ${typeClass(type)}">${escapeHtml(type)}</span></td>
                <td style="color:var(--sc-error)">${escapeHtml(item.issue || '')}</td>
                <td style="color:var(--sc-success)">${escapeHtml(item.suggestion || '')}</td>
                <td style="color:var(--sc-text-muted);font-size:0.8rem">${escapeHtml(item.region || '')}</td>
            </tr>`;
        });
        html += '</tbody></table></div>';
        return html;
    }

    function createHighlightBoxes(bounds, imageStage) {
        const fragment = document.createDocumentFragment();
        let spellErrors = 0;
        let grammarHighlights = 0;
        const misspelledWords = [];

        for (const boxName in bounds) {
            const indexloop = parseInt(boxName.charAt(0), 10);
            if (indexloop === 0) continue;

            const ampIdx = boxName.indexOf('&');
            const str = ampIdx !== -1 ? boxName.substring(ampIdx + 1) : '';
            const meta = bounds[boxName];
            const spellValue = meta.spell_check;
            const suggestions = meta.suggestions;
            const grammarError = meta.grammar_error;
            const grammarSuggestions = meta.grammar_suggestions;
            const pageIndex = meta._page ?? 0;

            delete meta.suggestions;
            delete meta.spell_check;
            delete meta.grammar_error;
            delete meta.grammar_suggestions;
            delete meta._page;

            const boxCoords = parseCoords(Object.values(meta));
            if (boxCoords.length < 4) continue;

            const hasGrammar = grammarError && grammarError !== 'null' && String(grammarError).toLowerCase() !== 'null';

            if (spellValue != null && spellValue != 1) {
                spellErrors++;
                if (str) misspelledWords.push({ word: str, suggestions });

                const box = document.createElement('div');
                box.className = 'sc-highlight-input';
                box.title = 'Spell error — Suggestions: ' + (suggestions || 'None');
                box.style.left = boxCoords[0].x + 'px';
                box.style.top = boxCoords[0].y + 'px';
                box.style.width = (boxCoords[1].x - boxCoords[0].x) + 'px';
                box.style.height = (boxCoords[2].y - boxCoords[0].y) + 'px';
                box.dataset.page = pageIndex;
                fragment.appendChild(box);
            } else if (hasGrammar) {
                grammarHighlights++;
                const gBox = document.createElement('div');
                gBox.className = 'sc-highlight-grammar';
                const gSug = Array.isArray(grammarSuggestions) ? grammarSuggestions.join(', ') : (grammarSuggestions || '');
                gBox.title = 'Grammar: ' + grammarError + (gSug ? ' — ' + gSug : '');
                gBox.style.left = boxCoords[0].x + 'px';
                gBox.style.top = boxCoords[0].y + 'px';
                gBox.style.width = (boxCoords[1].x - boxCoords[0].x) + 'px';
                gBox.style.height = (boxCoords[2].y - boxCoords[0].y) + 'px';
                gBox.dataset.page = pageIndex;
                fragment.appendChild(gBox);
            }
        }

        imageStage.appendChild(fragment);
        return { misspelledWords, spellErrors, grammarHighlights };
    }

    function collectGrammarErrors(bounds, sentences, grammarSentences) {
        const list = [];

        if (grammarSentences && Object.keys(grammarSentences).length && sentences.length) {
            sentences.forEach((sentence, index) => {
                const grammarData = grammarSentences[index + 1];
                const hasError = grammarData?.grammar_error &&
                    grammarData.grammar_error !== 'null' &&
                    String(grammarData.grammar_error).toLowerCase() !== 'null';
                if (hasError) {
                    list.push({
                        sentence,
                        error: grammarData.grammar_error,
                        suggestions: grammarData.grammar_suggestions || [],
                    });
                }
            });
        }

        for (const boxName in bounds) {
            const ampIdx = boxName.indexOf('&');
            if (ampIdx === -1) continue;
            const wordText = boxName.substring(ampIdx + 1);
            const box = bounds[boxName];
            const grammarError = box.grammar_error;
            if (!grammarError || grammarError === 'null' || String(grammarError).toLowerCase() === 'null') continue;
            if (list.some(item => item.sentence?.includes(wordText) || item.word === wordText)) continue;
            if (wordText) {
                list.push({
                    word: wordText,
                    error: grammarError,
                    suggestions: box.grammar_suggestions || [],
                });
            }
        }

        return list;
    }

    function buildAiLoadingPanel(pct) {
        return `<div class="sc-ai-loading">
            <div><i class="voyager-refresh"></i> AI 10/10 comprehensive audit… <strong>${pct}%</strong></div>
            <div class="sc-ai-loading-bar"><div class="sc-ai-loading-bar-fill" style="width:${pct}%"></div></div>
        </div>`;
    }

    function processExtractionResult(jsonObject, uploader, fileName, scanContext) {
        const textEl = uploader.querySelector('.sc-extracted-text');
        const grammarContainer = uploader.querySelector('.sc-grammar-panel-wrap');
        const aiContainer = uploader.querySelector('.sc-ai-audit-wrap');
        const imageStage = uploader.querySelector('.sc-image-stage');

        if (jsonObject.data !== true) {
            textEl.textContent = jsonObject.message || 'Extraction failed.';
            finishUploaderScan(uploader);
            return;
        }

        const bounds = JSON.parse(jsonObject.bounds);
        const sentences = jsonObject.sentences ? JSON.parse(jsonObject.sentences) : [];
        let grammarSentences = {};
        if (jsonObject.grammar_sentences) {
            try {
                grammarSentences = typeof jsonObject.grammar_sentences === 'string'
                    ? JSON.parse(jsonObject.grammar_sentences)
                    : jsonObject.grammar_sentences;
            } catch (e) {
                grammarSentences = {};
            }
        }

        const aiAudit = jsonObject.ai_audit || {};
        const stats = jsonObject.stats || {};
        const aiPending = aiAudit.pending === true;
        const grammarPending = jsonObject.grammar_pending === true;
        const spellPending = jsonObject.spell_pending === true;

        const grammarErrors = collectGrammarErrors(bounds, sentences, grammarSentences);
        clearHighlights(uploader);
        const { misspelledWords, spellErrors } = createHighlightBoxes(bounds, imageStage);

        const textContent = jsonObject.text || '';
        textEl.textContent = textContent;

        if (grammarContainer) {
            grammarContainer.innerHTML = grammarPending
                ? '<div class="sc-ai-loading"><i class="voyager-refresh"></i> Grammar check running…</div>'
                : buildGrammarTable(grammarErrors);
        }

        const wordCount = stats.words_extracted || (jsonObject.words ? JSON.parse(jsonObject.words).length : Object.keys(bounds).length);

        if (aiContainer) {
            aiContainer.innerHTML = aiPending ? buildAiLoadingPanel(75) : buildAiAuditPanel(aiAudit);
        }

        updateStats(uploader, spellPending ? '…' : spellErrors, grammarPending ? '…' : grammarErrors.length, wordCount, aiPending ? '…' : (stats.ai_errors ?? (aiAudit.errors ? aiAudit.errors.length : 0)));
        uploader.querySelector('.sc-stats')?.classList.add('visible');

        if (jsonObject.is_pdf && jsonObject.pages && jsonObject.pages.length) {
            setupPdfPageNav(uploader, jsonObject.pages);
        } else if (jsonObject.pages && jsonObject.pages.length > 1) {
            setupPdfPageNav(uploader, jsonObject.pages);
        } else if (uploader._localPdfPages) {
            setupPdfPageNav(uploader, uploader._localPdfPages.map((p, i) => ({
                url: jsonObject.pages?.[i]?.url || p.previewUrl,
                width: p.width,
                height: p.height,
            })));
        }

        if (uploader._currentPdfPage != null && jsonObject.is_pdf) {
            filterHighlightsByPage(uploader, uploader._currentPdfPage);
        }

        uploader._asyncPending = 0;
        setLoaderProgress(55, 'OCR complete!', 'Text extracted — running checks…', 'spell');

        if (spellPending) {
            startAsyncTask(uploader);
            runSpellCheckAsync(uploader, jsonObject, scanContext, aiPending);
        }
        if (grammarPending) {
            startAsyncTask(uploader);
            runGrammarCheckAsync(uploader, jsonObject);
        }
        if (aiPending && scanContext && !spellPending) {
            startAsyncTask(uploader);
            runAiAuditAsync(scanContext, uploader, jsonObject);
        }

        if (uploader._asyncPending === 0) {
            setLoaderProgress(100, 'Complete', 'All checks finished', 'ai');
            finishUploaderScan(uploader);
        }

        log('info', 'OCR scan complete', { fileName, spellPending, grammarPending, aiPending });
    }

    async function runSpellCheckAsync(uploader, ocrResult, scanContext, runAiAfter) {
        const textEl = uploader.querySelector('.sc-extracted-text');
        const imageStage = uploader.querySelector('.sc-image-stage');

        try {
            const response = await fetchWithTimeout(SPELL_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': typeof csrfToken !== 'undefined' ? csrfToken : '',
                },
                body: JSON.stringify({
                    bounds: ocrResult.bounds,
                    words: ocrResult.words,
                }),
            });
            const json = await response.json();
            if (json.data !== true) {
                throw new Error(json.message || 'Spell check failed');
            }

            const bounds = JSON.parse(json.bounds);
            ocrResult.bounds = json.bounds;

            clearHighlights(uploader);
            const { misspelledWords, spellErrors } = createHighlightBoxes(bounds, imageStage);
            const textContent = ocrResult.text || '';
            if (misspelledWords.length) {
                textEl.innerHTML = highlightMisspelledWords(textContent, misspelledWords);
            } else {
                textEl.textContent = textContent;
            }

            updateStats(uploader,
                json.stats?.spell_errors ?? spellErrors,
                uploader.querySelector('[data-stat="grammar"]')?.textContent || '…',
                uploader.querySelector('[data-stat="words"]')?.textContent || 0,
                uploader.querySelector('[data-stat="ai"]')?.textContent || '…'
            );

            if (runAiAfter && scanContext) {
                startAsyncTask(uploader);
                runAiAuditAsync(scanContext, uploader, ocrResult);
            }
        } catch (e) {
            log('error', 'Spell check failed', e);
            if (runAiAfter && scanContext) {
                startAsyncTask(uploader);
                runAiAuditAsync(scanContext, uploader, ocrResult);
            }
        } finally {
            markAsyncTaskDone(uploader);
        }
    }

    async function runGrammarCheckAsync(uploader, ocrResult) {
        const grammarContainer = uploader.querySelector('.sc-grammar-panel-wrap');
        const sentences = ocrResult.sentences ? JSON.parse(ocrResult.sentences) : [];

        try {
            const response = await fetchWithTimeout(GRAMMAR_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': typeof csrfToken !== 'undefined' ? csrfToken : '',
                },
                body: JSON.stringify({
                    extracted_text: ocrResult.text || '',
                    sentences,
                }),
            });
            const json = await response.json();
            if (json.data !== true) {
                throw new Error(json.message || 'Grammar check failed');
            }

            const grammarSentences = json.grammar_sentences || {};
            const bounds = JSON.parse(ocrResult.bounds);
            const grammarErrors = collectGrammarErrors(bounds, sentences, grammarSentences);
            if (grammarContainer) {
                grammarContainer.innerHTML = buildGrammarTable(grammarErrors);
            }
            updateStats(uploader,
                uploader.querySelector('[data-stat="spell"]')?.textContent || 0,
                json.stats?.grammar_errors ?? grammarErrors.length,
                uploader.querySelector('[data-stat="words"]')?.textContent || 0,
                uploader.querySelector('[data-stat="ai"]')?.textContent || '…'
            );
        } catch (e) {
            log('error', 'Grammar check failed', e);
            if (grammarContainer) {
                grammarContainer.innerHTML = '<div class="sc-ai-loading">Grammar check skipped — spell results are ready above.</div>';
            }
        } finally {
            markAsyncTaskDone(uploader);
        }
    }

    async function runAiAuditAsync(scanContext, uploader, ocrResult) {
        const aiContainer = uploader.querySelector('.sc-ai-audit-wrap');
        animateLoaderProgress(75, 88, 20000, 'AI 10/10 audit…', 'Comprehensive visual check of entire artwork', 'ai');

        let tick = 88;
        const tickTimer = setInterval(() => {
            if (tick < 96) {
                tick += 1;
                setLoaderProgress(tick, 'AI 10/10 audit…', 'Checking every text region…', 'ai');
                if (aiContainer) aiContainer.innerHTML = buildAiLoadingPanel(tick);
            }
        }, 2500);

        const pageUrls = scanContext.pageUrls || ocrResult.pages || null;

        try {
            const response = await fetchWithTimeout(AI_AUDIT_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': typeof csrfToken !== 'undefined' ? csrfToken : '',
                },
                body: JSON.stringify({
                    imageURL: scanContext.imageURL,
                    extracted_text: ocrResult.text || '',
                    bounds: ocrResult.bounds,
                    sentences: ocrResult.sentences,
                    page_urls: pageUrls,
                }),
            }, 120000);
            clearInterval(tickTimer);
            const json = await response.json();
            const aiAudit = json.ai_audit || {};
            if (aiContainer) aiContainer.innerHTML = buildAiAuditPanel(aiAudit);
            const aiCount = json.stats?.ai_errors ?? (aiAudit.errors ? aiAudit.errors.length : 0);
            updateStats(uploader,
                uploader.querySelector('[data-stat="spell"]')?.textContent || 0,
                uploader.querySelector('[data-stat="grammar"]')?.textContent || 0,
                uploader.querySelector('[data-stat="words"]')?.textContent || 0,
                aiCount
            );
        } catch (e) {
            clearInterval(tickTimer);
            log('error', 'AI audit failed', e);
            if (aiContainer) aiContainer.innerHTML = '<div class="sc-ai-loading">AI audit skipped — OCR results are ready above.</div>';
        } finally {
            markAsyncTaskDone(uploader);
        }
    }

    async function uploadImagesToFirebase(files, uploaderId, onProgress) {
        const uid = Date.now() + '_' + uploaderId;
        let done = 0;
        const entries = await Promise.all([...files].map(async (file, i) => {
            const prepared = await prepareUploadFile(file);
            const safe = String(file.name).replace(/[^a-zA-Z0-9._-]/g, '_');
            const path = `uploads/vision/artworkspellcheck/multi/${uid}_${i}_${safe}`;
            const url = await uploadBlobToFirebase(prepared, path);
            done++;
            if (onProgress) onProgress(Math.round((done / files.length) * 100));

            let width = 0;
            let height = 0;
            if (prepared.type.startsWith('image/')) {
                const dims = await getImageDimensionsFromFile(prepared);
                width = dims.width;
                height = dims.height;
            }

            return {
                url,
                width,
                height,
                label: 'Image ' + (i + 1),
                fileName: file.name,
            };
        }));
        return entries;
    }

    function getImageDimensionsFromFile(file) {
        return new Promise(resolve => {
            const img = new Image();
            img.onload = () => resolve({ width: img.naturalWidth, height: img.naturalHeight });
            img.onerror = () => resolve({ width: 0, height: 0 });
            img.src = URL.createObjectURL(file);
        });
    }

    async function scanMultipleImagesInUploader(uploader, files, container) {
        const imageFiles = [...files].filter(f => !isPdfFile(f));
        const pdfFiles = [...files].filter(f => isPdfFile(f));

        if (pdfFiles.length && imageFiles.length) {
            alert('Please upload either images or a PDF — not both at once.');
            return;
        }

        if (pdfFiles.length > 1) {
            alert('Upload one PDF at a time per artwork card.');
            return;
        }

        if (pdfFiles.length === 1) {
            uploadFile(uploader, pdfFiles[0]);
            return;
        }

        if (imageFiles.length === 1) {
            uploadFile(uploader, imageFiles[0]);
            return;
        }

        // Multiple images → OCR all in this card with page navigation
        clearHighlights(uploader);
        setUploaderScanning(uploader, true);
        const progressWrap = uploader.querySelector('.sc-progress-wrap');
        progressWrap?.classList.add('active');

        const cardIndex = [...container.querySelectorAll('.sc-uploader-card')].indexOf(uploader) + 1;
        showLoader('Uploading images…', `${imageFiles.length} image(s) for Artwork #${cardIndex}`, 'upload', 0);

        try {
            setLoaderProgress(15, 'Uploading…', `Uploading ${imageFiles.length} images`, 'upload');
            const imageUrls = await uploadImagesToFirebase(imageFiles, uploader.dataset.uploaderId || '0', (pct) => {
                setLoaderProgress(15 + pct * 0.15, 'Uploading…', `${pct}% uploaded`, 'upload');
            });

            const img = uploader.querySelector('.sc-uploaded-img');
            img.src = imageUrls[0].url;
            img.width = imageUrls[0].width || 800;
            img.height = imageUrls[0].height || 600;

            const dropzoneText = uploader.querySelector('.sc-dropzone-text');
            if (dropzoneText) dropzoneText.textContent = `${imageFiles.length} images selected`;

            await runTextExtraction(imageUrls[0].url, uploader, imageFiles.map(f => f.name).join(', '), 'multi', imageUrls);
        } catch (e) {
            log('error', 'Multi-image scan failed', e);
            finishUploaderScan(uploader);
            alert(e.message || 'Failed to OCR all images.');
        } finally {
            progressWrap?.classList.remove('active');
        }
    }

    function assignFilesToUploaders(container, startUploader, fileList) {
        const files = [...fileList].filter(Boolean);
        if (!files.length) return;

        if (files.length === 1) {
            const file = files[0];
            startUploader._selectedFile = file;
            startUploader.querySelector('.sc-upload-btn').disabled = false;
            startUploader.querySelector('.sc-dropzone-text').textContent = file.name;
            uploadFile(startUploader, file);
            return;
        }

        // Multiple files → one card each, OCR all automatically
        files.forEach((file, index) => {
            const uploader = index === 0 ? startUploader : addUploader(container);
            uploader._selectedFile = file;
            uploader.querySelector('.sc-upload-btn').disabled = false;
            uploader.querySelector('.sc-dropzone-text').textContent = file.name;
            uploadFile(uploader, file);
        });
    }

    function scanAllUploaders(container) {
        const cards = [...container.querySelectorAll('.sc-uploader-card')];
        const pending = cards.filter(u => u._selectedFile && !u._isScanning);

        if (!pending.length) {
            alert('No images ready to scan. Select files first.');
            return;
        }

        pending.forEach(uploader => uploadFile(uploader, uploader._selectedFile));
    }

    async function runTextExtraction(downloadURL, uploader, fileName, fileType, pageUrls, pdfUrl) {
        const { artworkRef, artworkId } = getArtworkParams();
        const postData = { imageURL: downloadURL, skip_ai: true, skip_grammar: true, skip_spell: true };
        if (artworkRef) postData.artwork_ref = artworkRef;
        if (artworkId) postData.id = artworkId;
        if (fileType) postData.file = fileType;
        const urlEntries = pageUrls && pageUrls.length ? pageUrls.map(p => (
            typeof p === 'string' ? p : { url: p.url, width: p.width, height: p.height, label: p.label }
        )) : null;

        if (fileType === 'multi' && urlEntries) {
            postData.image_urls = urlEntries;
            postData.file = 'multi';
        } else if (urlEntries) {
            postData.page_urls = urlEntries;
        }
        if (pdfUrl) postData.pdf_url = pdfUrl;

        const pageCount = urlEntries ? urlEntries.length : 1;
        const ocrTimeout = Math.min(300000, FETCH_TIMEOUT_MS + pageCount * 45000);
        const isMultiPage = pageCount > 1;

        setLoaderProgress(40, 'Running OCR…', isMultiPage
            ? `Google Vision — all ${pageCount} images/pages`
            : 'Google Vision — fast extract mode', 'ocr');

        let creepPct = 40;
        const creepTimer = setInterval(() => {
            if (creepPct < 52) {
                creepPct += 0.25;
                setLoaderProgress(creepPct, 'Running OCR…', isMultiPage
                    ? `Processing ${pageCount} images/pages…`
                    : 'Extracting text only (checks run after)', 'ocr');
            }
        }, 350);

        let response;
        try {
            response = await fetchWithTimeout(EXTRACTION_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': typeof csrfToken !== 'undefined' ? csrfToken : '',
                },
                body: JSON.stringify(postData),
            }, ocrTimeout);
        } catch (e) {
            clearInterval(creepTimer);
            if (e.name === 'AbortError') {
                throw new Error(`OCR timed out. ${pageCount} image(s)/page(s) may be too many — try fewer at once.`);
            }
            throw e;
        }
        clearInterval(creepTimer);

        setLoaderProgress(55, 'OCR done', isMultiPage
            ? `All ${pageCount} images/pages extracted`
            : 'Preparing results…', 'spell');

        const raw = await response.text();
        let jsonObject;
        try {
            jsonObject = JSON.parse(raw);
        } catch (e) {
            throw new Error('Invalid server response');
        }

        const scanContext = {
            imageURL: downloadURL,
            pageUrls: pageUrls || null,
        };

        requestAnimationFrame(() => processExtractionResult(jsonObject, uploader, fileName, scanContext));
    }

    async function prepareUploadFile(file) {
        if (isPdfFile(file)) return file;
        try {
            return await compressImageForOcr(file);
        } catch (e) {
            log('warn', 'Image compression skipped', e);
            return file;
        }
    }

    function uploadFile(uploader, file) {
        if (!file || uploader._isScanning) return;

        const progressWrap = uploader.querySelector('.sc-progress-wrap');
        const progressFill = uploader.querySelector('.sc-progress-fill');
        const progressLabel = uploader.querySelector('.sc-progress-label');
        const img = uploader.querySelector('.sc-uploaded-img');
        const dropzoneText = uploader.querySelector('.sc-dropzone-text');

        clearHighlights(uploader);
        setUploaderScanning(uploader, true);
        progressWrap?.classList.add('active');
        uploader.querySelector('.sc-stats')?.classList.remove('visible');
        uploader.querySelector('.sc-extracted-text').textContent = '';
        uploader.querySelector('.sc-grammar-panel-wrap').innerHTML = '';
        uploader.querySelector('.sc-ai-audit-wrap').innerHTML = '';
        uploader._localPdfPages = null;
        uploader._pdfPages = null;
        uploader._currentPdfPage = 0;
        const pageNav = uploader.querySelector('.sc-page-nav');
        if (pageNav) pageNav.classList.remove('visible');

        const cardIndex = [...uploader.parentElement.querySelectorAll('.sc-uploader-card')].indexOf(uploader) + 1;
        showLoader('Uploading artwork…', `Image ${cardIndex}: ${file.name}`, 'upload', 0);

        const storagePath = uniqueStoragePath(file.name);
        const storageRef = firebase.storage().ref(storagePath);

        prepareUploadFile(file).then(fileToUpload => {
        const uploadTask = storageRef.put(fileToUpload);
        const startTime = Date.now();

        uploadTask.on('state_changed',
            snapshot => {
                const uploadPct = (snapshot.bytesTransferred / snapshot.totalBytes) * 100;
                if (progressFill) progressFill.style.width = uploadPct.toFixed(1) + '%';
                if (progressLabel) progressLabel.textContent = 'Uploading… ' + uploadPct.toFixed(0) + '%';
                setLoaderProgress(5 + uploadPct * 0.2, 'Uploading…', file.name + ' — ' + uploadPct.toFixed(0) + '%', 'upload');
            },
            error => {
                log('error', 'Upload failed', error);
                finishUploaderScan(uploader);
                progressWrap?.classList.remove('active');
                alert('Upload failed. Please try again.');
            },
            () => {
                uploadTask.snapshot.ref.getDownloadURL().then(async downloadURL => {
                    log('info', 'Upload done', { time: ((Date.now() - startTime) / 1000).toFixed(1) + 's' });
                    setLoaderProgress(25, 'Upload complete', 'Starting analysis…', 'ocr');

                    if (dropzoneText) dropzoneText.textContent = file.name;

                    const isPdf = isPdfFile(file);

                    try {
                        if (isPdf) {
                            setLoaderProgress(28, 'Converting PDF…', `Rendering pages of ${file.name}`, 'ocr');
                            const renderedPages = await renderPdfPages(file);
                            uploader._localPdfPages = renderedPages;

                            setLoaderProgress(32, 'Uploading PDF pages…', `${renderedPages.length} page(s)`, 'ocr');
                            const pageUrls = await uploadPdfPagesToFirebase(renderedPages, file.name, uploader.dataset.uploaderId || '0', (pagePct) => {
                                setLoaderProgress(32 + pagePct * 0.08, 'Uploading PDF pages…', `${pagePct}% of pages uploaded`, 'ocr');
                            });

                            img.src = renderedPages[0].previewUrl;
                            img.width = renderedPages[0].width;
                            img.height = renderedPages[0].height;

                            const pdfBadge = uploader.querySelector('.sc-pdf-badge');
                            if (pdfBadge) {
                                pdfBadge.textContent = `PDF · ${renderedPages.length} page(s)`;
                                pdfBadge.style.display = 'inline-flex';
                            }

                            await runTextExtraction(pageUrls[0].url || pageUrls[0], uploader, file.name, 'pdf', pageUrls, downloadURL);
                        } else {
                            const preload = new Image();
                            preload.onload = () => {
                                img.src = downloadURL;
                                img.width = preload.naturalWidth;
                                img.height = preload.naturalHeight;
                            };
                            preload.onerror = () => { img.src = downloadURL; };
                            preload.src = downloadURL;

                            await runTextExtraction(downloadURL, uploader, file.name, null);
                        }
                    } catch (e) {
                        log('error', 'Extraction failed', e);
                        finishUploaderScan(uploader);
                        alert(e.message || 'Error processing the file. Please try again.');
                    } finally {
                        progressWrap?.classList.remove('active');
                    }
                });
            }
        );
        }).catch(err => {
            log('error', 'Prepare upload failed', err);
            finishUploaderScan(uploader);
            progressWrap?.classList.remove('active');
            alert('Could not prepare file for upload.');
        });
    }

    function createUploaderTemplate(index) {
        return `
        <div class="sc-uploader-card single-uploader" data-uploader-id="${index}">
            <div class="sc-uploader-header">
                <span class="sc-uploader-label"><i class="voyager-images"></i> Artwork #${index}</span>
            </div>
            <div class="sc-workspace">
                <div class="sc-panel">
                    <div class="sc-dropzone">
                        <input type="file" class="sc-file-input" accept="image/*,.pdf,application/pdf" multiple>
                        <div class="sc-dropzone-icon"><i class="voyager-upload"></i></div>
                        <p class="sc-dropzone-text">Drop file here or click to browse</p>
                        <p class="sc-dropzone-hint">Supports JPG, PNG, PDF and other artwork files</p>
                        <span class="sc-pdf-badge" style="display:none"><i class="voyager-file-text"></i> PDF</span>
                    </div>
                    <button type="button" class="sc-btn sc-btn-primary sc-upload-btn" disabled>
                        <i class="voyager-check"></i> Run Deep Scan
                    </button>
                    <div class="sc-progress-wrap">
                        <div class="sc-progress-bar"><div class="sc-progress-fill"></div></div>
                        <div class="sc-progress-label">Uploading…</div>
                    </div>
                    <div class="sc-stats">
                        <div class="sc-stat sc-stat-spell">
                            <div class="sc-stat-value" data-stat="spell">0</div>
                            <div class="sc-stat-label">Spelling</div>
                        </div>
                        <div class="sc-stat sc-stat-grammar">
                            <div class="sc-stat-value" data-stat="grammar">0</div>
                            <div class="sc-stat-label">Grammar</div>
                        </div>
                        <div class="sc-stat sc-stat-words">
                            <div class="sc-stat-value" data-stat="words">0</div>
                            <div class="sc-stat-label">Words OCR</div>
                        </div>
                        <div class="sc-stat sc-stat-ai">
                            <div class="sc-stat-value" data-stat="ai">0</div>
                            <div class="sc-stat-label">AI Found</div>
                        </div>
                    </div>
                    <div class="sc-extracted-text" contenteditable="true"></div>
                    <div class="sc-grammar-panel-wrap"></div>
                    <div class="sc-ai-audit-wrap"></div>
                </div>
                <div class="sc-panel">
                    <div class="sc-image-viewport">
                        <div class="sc-image-stage">
                            <img class="sc-uploaded-img" src="" alt="Uploaded artwork">
                        </div>
                    </div>
                    <div class="sc-zoom-controls">
                        <i class="voyager-zoom-in" style="color:var(--sc-text-muted)"></i>
                        <input type="range" min="10" max="100" value="40" class="sc-zoom-slider">
                        <span class="sc-zoom-value">40%</span>
                    </div>
                    <div class="sc-page-nav">
                        <button type="button" class="sc-page-prev">← Prev</button>
                        <span class="sc-page-nav-label">Page 1 / 1</span>
                        <button type="button" class="sc-page-next">Next →</button>
                    </div>
                </div>
            </div>
        </div>`;
    }

    function initUploader(uploader) {
        const fileInput = uploader.querySelector('.sc-file-input');
        const uploadBtn = uploader.querySelector('.sc-upload-btn');
        const dropzone = uploader.querySelector('.sc-dropzone');

        uploader._selectedFile = null;
        uploader._isScanning = false;

        function setFile(file) {
            if (!file || uploader._isScanning) return;
            uploader._selectedFile = file;
            uploadBtn.disabled = false;
            const text = uploader.querySelector('.sc-dropzone-text');
            if (text) text.textContent = file.name;
        }

        fileInput.addEventListener('change', () => {
            if (fileInput.files[0]) setFile(fileInput.files[0]);
        });

        dropzone.addEventListener('dragover', e => {
            e.preventDefault();
            dropzone.classList.add('dragover');
        });
        dropzone.addEventListener('dragleave', () => dropzone.classList.remove('dragover'));
        dropzone.addEventListener('drop', e => {
            e.preventDefault();
            dropzone.classList.remove('dragover');
            if (e.dataTransfer.files[0]) setFile(e.dataTransfer.files[0]);
        });

        uploadBtn.addEventListener('click', () => {
            if (uploader._isScanning) return;
            if (uploader._selectedFile) uploadFile(uploader, uploader._selectedFile);
            else alert('Please select a file first');
        });

        const zoomSlider = uploader.querySelector('.sc-zoom-slider');
        if (zoomSlider) {
            const debouncedZoom = debounce(val => applyZoom(uploader, val), ZOOM_DEBOUNCE_MS);
            zoomSlider.addEventListener('input', () => debouncedZoom(Number(zoomSlider.value)));
            applyZoom(uploader, Number(zoomSlider.value));
        }
    }

    function addUploader(container) {
        const index = container.querySelectorAll('.sc-uploader-card').length + 1;
        container.insertAdjacentHTML('beforeend', createUploaderTemplate(index));
        const uploader = container.lastElementChild;
        initUploader(uploader);
        return uploader;
    }

    document.addEventListener('DOMContentLoaded', () => {
        const overlay = document.getElementById('uploadLoaderOverlay');
        if (overlay && overlay.parentElement !== document.body) {
            document.body.appendChild(overlay);
        }

        const container = document.getElementById('scUploaders');
        if (!container) return;

        addUploader(container);

        document.getElementById('scAddUploader')?.addEventListener('click', () => addUploader(container));

        log('info', 'Spell Checker ready');
    });
})();
