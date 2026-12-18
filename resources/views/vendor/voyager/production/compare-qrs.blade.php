@extends('voyager::master')

@section('page_title', 'Compare QRs')

@section('page_header')
    <div class="container-fluid">
        <div class="compare-qr-page-header">
            <div class="compare-qr-page-header__left">
                <a href="{{ url('admin/productions') }}" class="btn btn-default compare-qr-back-btn">
                    <i class="voyager-angle-left"></i> Back to Production
                </a>
                <div>
                    <h1 class="page-title" style="margin: 0;">
                        <i class="voyager-bar-chart"></i> Compare QRs
                    </h1>
                    <p class="compare-qr-subtitle">
                        @if ($pdf->name)
                            &middot; {{ $pdf->name }}
                        @endif
                    </p>
                </div>
            </div>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <button type="button" class="btn btn-primary" id="rescanCompareQrsBtn">
                    <i class="voyager-refresh"></i> Rescan Both Files
                </button>
                @if ((int) $pdf->qr_verify === 1)
                    <button type="button" class="btn btn-success" disabled>
                        <i class="voyager-check"></i> QRs Verified
                    </button>
                @else
                    @if(checkUserRoles('developer'))
                    <button type="button" class="btn btn-warning" id="verifyQrsBtn"
                        data-id="{{ $pdf->id }}"
                        data-order-ref="{{ @$pdf->usCustomerOrder->order_ref }}">
                        <i class="voyager-check"></i> Verify QRs
                    </button>
                    @endif
                @endif
            </div>
        </div>
    </div>
@stop

@section('content')
    <div class="page-content container-fluid compare-qr-page">
        <div class="compare-qr-grid">
            <section class="compare-qr-panel compare-qr-panel--design" data-side="design">
                <header class="compare-qr-panel__header">
                    <div>
                        <span class="compare-qr-panel__badge">Design File</span>
                        <h2>Artwork Design File</h2>
                        <p>QR codes detected from</p>
                    </div>
                    <div class="compare-qr-panel__count" id="designQrCount">—</div>
                </header>

                <div class="compare-qr-source" id="designSourceBlock">
                    @if ($pdf->file)
                        <div class="compare-qr-source__label">Source URL</div>
                        <div class="compare-qr-source__url">
                            <a href="{{ $pdf->file }}" target="_blank" rel="noopener noreferrer" id="designSourceLink">
                                {{ $pdf->file }}
                            </a>
                        </div>
                        <div class="compare-qr-source__actions">
                            <a href="{{ $pdf->file }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-default">
                                <i class="voyager-external"></i> Open File
                            </a>
                            <button type="button" class="btn btn-sm btn-default copy-source-url-btn" data-url="{{ $pdf->file }}">
                                <i class="voyager-copy"></i> Copy URL
                            </button>
                        </div>
                    @else
                        <div class="compare-qr-empty-source">
                            <i class="voyager-file-text"></i>
                            <p>No design file uploaded yet.</p>
                        </div>
                    @endif
                </div>
            </section>

            <section class="compare-qr-panel compare-qr-panel--illustrator" data-side="illustrator">
                <header class="compare-qr-panel__header">
                    <div>
                        <span class="compare-qr-panel__badge">Illustrator</span>
                        <h2>AI / Illustrator File</h2>
                        <p>QR codes detected from</p>
                    </div>
                    <div class="compare-qr-panel__count" id="illustratorQrCount">—</div>
                </header>

                <div class="compare-qr-source" id="illustratorSourceBlock">
                    @php
                        $illustratorUrls = [];
                        if (!empty($pdf->cloud_source_file)) {
                            $decodedCloudFiles = json_decode($pdf->cloud_source_file, true);
                            $illustratorUrls = is_array($decodedCloudFiles) ? $decodedCloudFiles : [$pdf->cloud_source_file];
                        }
                    @endphp
                    @if (!empty($illustratorUrls))
                        <div class="compare-qr-source__label">Source URL{{ count($illustratorUrls) > 1 ? 's' : '' }}</div>
                        <div class="compare-qr-source__url">
                            @foreach ($illustratorUrls as $illustratorUrl)
                                <a href="{{ $illustratorUrl }}" target="_blank" rel="noopener noreferrer">
                                    {{ $illustratorUrl }}
                                </a>
                            @endforeach
                        </div>
                        <div class="compare-qr-source__actions">
                            @foreach ($illustratorUrls as $illustratorUrl)
                                <a href="{{ $illustratorUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-default">
                                    <i class="voyager-external"></i> Open File {{ count($illustratorUrls) > 1 ? ($loop->iteration) : '' }}
                                </a>
                                <button type="button" class="btn btn-sm btn-default copy-source-url-btn" data-url="{{ $illustratorUrl }}">
                                    <i class="voyager-copy"></i> Copy URL{{ count($illustratorUrls) > 1 ? ' ' . $loop->iteration : '' }}
                                </button>
                            @endforeach
                        </div>
                    @else
                        <div class="compare-qr-empty-source">
                            <i class="voyager-cloud-download"></i>
                            <p>No illustrator cloud file uploaded yet.</p>
                        </div>
                    @endif
                </div>
            </section>
        </div>

        <div class="compare-qr-pairs-wrap" id="compareQrPairsWrap">
            <div class="compare-qr-pairs-loading" id="compareQrPairsLoading">
                <div class="compare-qr-loading__spinner"></div>
                <p>Scanning files for QR codes...</p>
            </div>
            <div class="compare-qr-pairs" id="compareQrPairs" style="display: none;"></div>
        </div>
    </div>

    <div class="modal fade" id="compareQrPreviewModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content compare-qr-preview-modal">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <h4 class="modal-title">QR Preview</h4>
                </div>
                <div class="modal-body text-center" id="compareQrPreviewBody"></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
@stop

@section('css')
    <style>
        .compare-qr-page-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            padding: 8px 0 4px;
        }

        .compare-qr-page-header__left {
            display: flex;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
        }

        .compare-qr-back-btn {
            border-radius: 10px;
        }

        .compare-qr-subtitle {
            margin: 4px 0 0;
            color: #64748b;
            font-size: 14px;
        }

        .compare-qr-page {
            padding-top: 0;
        }

        .compare-qr-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
        }

        @media (max-width: 1100px) {
            .compare-qr-grid {
                grid-template-columns: 1fr;
            }
        }

        .compare-qr-panel {
            background: #fff;
            border-radius: 18px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.06);
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .compare-qr-pairs-wrap {
            margin-top: 20px;
            background: #fff;
            border-radius: 18px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.06);
            padding: 20px;
            min-height: 320px;
        }

        .compare-qr-pairs-loading,
        .compare-qr-pairs-state {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            min-height: 240px;
            color: #64748b;
        }

        .compare-qr-pairs-state--error {
            color: #b91c1c;
        }

        .compare-qr-pairs {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .compare-qr-pair-row {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
            align-items: stretch;
        }

        @media (max-width: 1100px) {
            .compare-qr-pair-row {
                grid-template-columns: 1fr;
            }
        }

        .compare-qr-pair-row > .compare-qr-card,
        .compare-qr-pair-row > .compare-qr-card-placeholder {
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        .compare-qr-card-placeholder {
            border: 1px dashed #cbd5e1;
            border-radius: 16px;
            background: #f8fafc;
            min-height: 280px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #94a3b8;
            font-size: 13px;
            text-align: center;
            padding: 24px;
        }

        .compare-qr-card-placeholder--design {
            border-color: #93c5fd;
            background: #eff6ff;
            color: #64748b;
        }

        .compare-qr-card-placeholder--illustrator {
            border-color: #c4b5fd;
            background: #f5f3ff;
            color: #64748b;
        }

        .compare-qr-pair-index {
            grid-column: 1 / -1;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: -8px;
        }

        .compare-qr-panel__header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            padding: 22px 22px 18px;
            color: #fff;
        }

        .compare-qr-panel--design .compare-qr-panel__header {
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
        }

        .compare-qr-panel--illustrator .compare-qr-panel__header {
            background: linear-gradient(135deg, #7c3aed 0%, #6d28d9 100%);
        }

        .compare-qr-panel__badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.18);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            margin-bottom: 8px;
        }

        .compare-qr-panel__header h2 {
            margin: 0 0 6px;
            font-size: 22px;
            font-weight: 700;
        }

        .compare-qr-panel__header p {
            margin: 0;
            opacity: 0.9;
            font-size: 13px;
        }

        .compare-qr-panel__header code {
            background: rgba(255, 255, 255, 0.15);
            color: #fff;
            border-radius: 6px;
            padding: 1px 6px;
        }

        .compare-qr-panel__count {
            min-width: 54px;
            height: 54px;
            border-radius: 16px;
            background: rgba(255, 255, 255, 0.16);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            font-weight: 800;
        }

        .compare-qr-source {
            padding: 18px 22px;
            border-bottom: 1px solid #eef2f7;
            background: #f8fafc;
        }

        .compare-qr-source__label {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 8px;
        }

        .compare-qr-source__url a {
            display: block;
            word-break: break-all;
            color: #0f172a;
            font-size: 13px;
            line-height: 1.5;
        }

        .compare-qr-source__actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-top: 12px;
        }

        .compare-qr-empty-source {
            text-align: center;
            color: #94a3b8;
            padding: 12px 0;
        }

        .compare-qr-empty-source i {
            font-size: 28px;
            display: block;
            margin-bottom: 8px;
        }

        .compare-qr-results {
            flex: 1;
            padding: 20px 22px 24px;
            overflow: auto;
        }

        .compare-qr-loading,
        .compare-qr-state {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            min-height: 280px;
            color: #64748b;
        }

        .compare-qr-loading__spinner {
            width: 42px;
            height: 42px;
            border: 4px solid #e2e8f0;
            border-top-color: #2563eb;
            border-radius: 50%;
            animation: compareQrSpin 0.9s linear infinite;
            margin-bottom: 14px;
        }

        @keyframes compareQrSpin {
            to { transform: rotate(360deg); }
        }

        .compare-qr-state--error {
            color: #b91c1c;
        }

        .compare-qr-state--missing {
            color: #b45309;
        }

        .compare-qr-card {
            width: 100%;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            background: #fff;
            padding: 24px 20px;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
        }

        .compare-qr-panel--design + .compare-qr-card,
        .compare-qr-card.compare-qr-card--design {
            border-top: 3px solid #2563eb;
        }

        .compare-qr-card.compare-qr-card--illustrator {
            border-top: 3px solid #7c3aed;
        }

        .compare-qr-card__preview {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 280px;
            padding: 16px;
            border-radius: 14px;
            background: #f8fafc;
            cursor: pointer;
        }

        .compare-qr-card__preview img {
            width: 240px !important;
            height: 240px !important;
            max-width: 100%;
            image-rendering: pixelated;
        }

        .compare-qr-card__index {
            position: absolute;
            top: 12px;
            left: 12px;
            background: #0f172a;
            color: #fff;
            font-size: 12px;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 999px;
        }

        .compare-qr-card__data {
            margin-top: 16px;
            font-size: 13px;
            line-height: 1.5;
            color: #475569;
            word-break: break-all;
            text-align: center;
            max-height: none;
            overflow: visible;
        }

        .compare-qr-card__file {
            margin-top: 10px;
            font-size: 12px;
            font-weight: 600;
            color: #0f172a;
            text-align: center;
            word-break: break-word;
        }

        .compare-qr-card__actions {
            display: flex;
            gap: 8px;
            margin-top: 14px;
            justify-content: center;
            max-width: 320px;
            margin-left: auto;
            margin-right: auto;
        }

        .compare-qr-card__btn {
            flex: 1;
            border: 1px solid #e2e8f0;
            background: #fff;
            border-radius: 8px;
            padding: 8px 12px;
            font-size: 13px;
            color: #334155;
            text-align: center;
        }

        .compare-qr-card__btn:hover {
            background: #f8fafc;
        }

        .compare-qr-card__destination {
            margin-top: 12px;
            padding: 12px 14px;
            border-radius: 12px;
            background: #f5f3ff;
            border: 1px solid #ddd6fe;
            text-align: left;
        }

        .compare-qr-card__destination-label {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: #7c3aed;
            margin-bottom: 6px;
        }

        .compare-qr-card__destination-value {
            font-size: 13px;
            line-height: 1.5;
            color: #4c1d95;
            word-break: break-all;
        }

        .compare-qr-card__destination-id {
            margin-top: 6px;
            font-size: 11px;
            color: #7c3aed;
            font-family: monospace;
        }

        .compare-qr-preview-modal {
            border-radius: 16px;
            overflow: hidden;
        }

        #compareQrPreviewBody img {
            width: 360px !important;
            height: 360px !important;
            max-width: 100%;
            image-rendering: pixelated;
        }
    </style>
@stop

@section('javascript')
    <script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js"></script>
    <script>
        (function () {
            const scanUrl = @json(url("admin/productions/{$pdf->id}/compare-qrs/scan"));
            const csrfToken = @json(csrf_token());

            function escapeHtml(value) {
                return String(value ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
            }

            function buildQrImage(data, large) {
                const qr = qrcode(0, 'H');
                qr.addData(data);
                qr.make();
                return qr.createImgTag(large ? 8 : 5, large ? 4 : 2);
            }

            function normalizeQrCodes(qrCodes) {
                return (qrCodes || []).filter(function (item) {
                    return !!(item.qr_data || item.data);
                });
            }

            function updateCount(elementId, sideData) {
                const el = document.getElementById(elementId);
                if (!el) {
                    return;
                }

                if (!sideData || sideData.status === 'missing') {
                    el.textContent = '0';
                    return;
                }

                if (sideData.status === 'error') {
                    el.textContent = '!';
                    return;
                }

                el.textContent = String(normalizeQrCodes(sideData.qr_codes).length);
            }

            function buildQrCardHtml(item, index, side) {
                if (!item) {
                    return `
                        <div class="compare-qr-card-placeholder compare-qr-card-placeholder--${side}">
                            No QR #${index + 1} found on this side
                        </div>
                    `;
                }

                const data = item.qr_data || item.data || '';
                const imgTag = buildQrImage(data, true);
                const safeData = escapeHtml(data);
                const safeFile = escapeHtml(item.file || '');
                const isLink = /^https?:\/\//i.test(data);
                const destination = item.destination || '';
                const encryptedId = item.encrypted_id || '';
                const safeDestination = escapeHtml(destination);
                const safeEncryptedId = escapeHtml(encryptedId);
                const isDestinationLink = /^https?:\/\//i.test(destination);

                let destinationHtml = '';
                if (side === 'illustrator') {
                    if (destination) {
                        destinationHtml = `
                            <div class="compare-qr-card__destination">
                                <div class="compare-qr-card__destination-label">Destination</div>
                                <div class="compare-qr-card__destination-value" title="${safeDestination}">
                                    ${isDestinationLink
                                        ? `<a href="${safeDestination}" target="_blank" rel="noopener noreferrer">${safeDestination}</a>`
                                        : safeDestination}
                                </div>
                                ${safeEncryptedId ? `<div class="compare-qr-card__destination-id">ID: ${safeEncryptedId}</div>` : ''}
                            </div>
                        `;
                    } else if (encryptedId) {
                        destinationHtml = `
                            <div class="compare-qr-card__destination">
                                <div class="compare-qr-card__destination-label">Destination</div>
                                <div class="compare-qr-card__destination-value" style="color:#b45309;">
                                    No Dynamic QR record found for ID: ${safeEncryptedId}
                                </div>
                            </div>
                        `;
                    }
                }

                return `
                    <article class="compare-qr-card compare-qr-card--${side}">
                        <div class="compare-qr-card__preview compare-qr-preview-trigger" data-content="${safeData}">
                            <span class="compare-qr-card__index">#${index + 1}</span>
                            ${imgTag}
                        </div>
                        ${safeFile ? `<div class="compare-qr-card__file" title="${safeFile}">${safeFile}</div>` : ''}
                        <div class="compare-qr-card__data" title="${safeData}">${safeData}</div>
                        ${destinationHtml}
                        <div class="compare-qr-card__actions">
                            <button type="button" class="compare-qr-card__btn compare-qr-copy-btn" data-content="${safeData}">Copy</button>
                            ${isLink ? `<a href="${safeData}" target="_blank" rel="noopener noreferrer" class="compare-qr-card__btn">Open</a>` : ''}
                            ${side === 'illustrator' && isDestinationLink
                                ? `<a href="${safeDestination}" target="_blank" rel="noopener noreferrer" class="compare-qr-card__btn">Open Destination</a>`
                                : ''}
                        </div>
                    </article>
                `;
            }

            function showPairsLoading() {
                document.getElementById('compareQrPairsLoading').style.display = 'flex';
                document.getElementById('compareQrPairs').style.display = 'none';
                document.getElementById('compareQrPairs').innerHTML = '';
            }

            function showPairsState(type, message) {
                document.getElementById('compareQrPairsLoading').style.display = 'none';
                const pairs = document.getElementById('compareQrPairs');
                pairs.style.display = 'block';
                pairs.innerHTML = `
                    <div class="compare-qr-pairs-state compare-qr-pairs-state--${type}">
                        <p>${escapeHtml(message)}</p>
                    </div>
                `;
            }

            function getSideQrCodes(sideData) {
                if (!sideData || sideData.status === 'missing' || sideData.status === 'error') {
                    return [];
                }
                return normalizeQrCodes(sideData.qr_codes);
            }

            function renderPairedRows(designData, illustratorData) {
                updateCount('designQrCount', designData);
                updateCount('illustratorQrCount', illustratorData);

                const designCodes = getSideQrCodes(designData);
                const illustratorCodes = getSideQrCodes(illustratorData);
                const maxCount = Math.max(designCodes.length, illustratorCodes.length);

                const designMissing = !designData || designData.status === 'missing';
                const illustratorMissing = !illustratorData || illustratorData.status === 'missing';
                const designError = designData && designData.status === 'error';
                const illustratorError = illustratorData && illustratorData.status === 'error';

                if (designError && illustratorError) {
                    showPairsState('error', designData.message || illustratorData.message || 'Scan failed.');
                    return;
                }

                if (maxCount === 0) {
                    if (designMissing && illustratorMissing) {
                        showPairsState('missing', 'No artwork or illustrator files available yet.');
                        return;
                    }
                    showPairsState('missing', 'No QR codes were found in either file.');
                    return;
                }

                let rowsHtml = '';
                for (let i = 0; i < maxCount; i++) {
                    const designItem = designCodes[i] || null;
                    const illustratorItem = illustratorCodes[i] || null;

                    rowsHtml += `
                        <div class="compare-qr-pair-row" data-row-index="${i}">
                            <div class="compare-qr-pair-index">Pair #${i + 1}</div>
                            ${buildQrCardHtml(designItem, i, 'design')}
                            ${buildQrCardHtml(illustratorItem, i, 'illustrator')}
                        </div>
                    `;
                }

                document.getElementById('compareQrPairsLoading').style.display = 'none';
                const pairs = document.getElementById('compareQrPairs');
                pairs.style.display = 'flex';
                pairs.innerHTML = rowsHtml;
            }

            async function scanFiles() {
                showPairsLoading();
                document.getElementById('designQrCount').textContent = '…';
                document.getElementById('illustratorQrCount').textContent = '…';

                try {
                    const response = await fetch(scanUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                        },
                    });

                    const payload = await response.json();

                    if (!response.ok || payload.status === 'error') {
                        const message = payload.message || 'Failed to scan files.';
                        document.getElementById('designQrCount').textContent = '!';
                        document.getElementById('illustratorQrCount').textContent = '!';
                        showPairsState('error', message);
                        return;
                    }

                    renderPairedRows(payload.design, payload.illustrator);
                } catch (error) {
                    const message = error.message || 'Network error while scanning files.';
                    document.getElementById('designQrCount').textContent = '!';
                    document.getElementById('illustratorQrCount').textContent = '!';
                    showPairsState('error', message);
                }
            }

            document.getElementById('rescanCompareQrsBtn').addEventListener('click', scanFiles);

            const verifyBtn = document.getElementById('verifyQrsBtn');
            if (verifyBtn) {
                verifyBtn.addEventListener('click', function () {
                    const pdfId = verifyBtn.getAttribute('data-id');
                    const orderRef = verifyBtn.getAttribute('data-order-ref') || '';
                    const confirmMsg = orderRef
                        ? 'Are you sure you want to verify QRs for order ' + orderRef + '?'
                        : 'Are you sure you want to verify these QRs?';

                    if (!confirm(confirmMsg)) {
                        return;
                    }

                    const originalHtml = verifyBtn.innerHTML;
                    verifyBtn.disabled = true;
                    verifyBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Verifying...';

                    fetch(@json(url("admin/productions/{$pdf->id}/verify-qr")), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({}),
                    })
                        .then(function (response) { return response.json().then(function (data) {
                            return { ok: response.ok, data: data };
                        }); })
                        .then(function (result) {
                            if (result.ok && result.data.success) {
                                toastr.success(result.data.message || 'QRs verified successfully');
                                verifyBtn.className = 'btn btn-success';
                                verifyBtn.innerHTML = '<i class="voyager-check"></i> QRs Verified';
                                verifyBtn.disabled = true;
                                verifyBtn.removeAttribute('id');
                            } else {
                                toastr.error((result.data && result.data.message) || 'Unable to verify QRs');
                                verifyBtn.disabled = false;
                                verifyBtn.innerHTML = originalHtml;
                            }
                        })
                        .catch(function () {
                            toastr.error('Unable to verify QRs');
                            verifyBtn.disabled = false;
                            verifyBtn.innerHTML = originalHtml;
                        });
                });
            }

            document.addEventListener('click', function (event) {
                const copySourceBtn = event.target.closest('.copy-source-url-btn');
                if (copySourceBtn) {
                    const url = copySourceBtn.getAttribute('data-url') || '';
                    navigator.clipboard.writeText(url).then(function () {
                        toastr.success('URL copied to clipboard.');
                    });
                    return;
                }

                const copyQrBtn = event.target.closest('.compare-qr-copy-btn');
                if (copyQrBtn) {
                    const content = copyQrBtn.getAttribute('data-content') || '';
                    navigator.clipboard.writeText(content).then(function () {
                        toastr.success('QR content copied.');
                    });
                    return;
                }

                const previewTrigger = event.target.closest('.compare-qr-preview-trigger');
                if (previewTrigger) {
                    const content = previewTrigger.getAttribute('data-content') || '';
                    document.getElementById('compareQrPreviewBody').innerHTML = buildQrImage(content, true);
                    $('#compareQrPreviewModal').modal('show');
                }
            });

            scanFiles();
        })();
    </script>
@stop
