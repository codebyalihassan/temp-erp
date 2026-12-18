@php
    $user = Auth::user();
    $usQueryToQuotationURL =
        strpos(request()->url(), 'us-query-to-quotation') !== false ||
        strpos(request()->url(), 'quote/pdf') !== false ||
        (strpos(request()->url(), 'us-customer-order-latests') !== false &&
            strpos(request()->url(), 'quote') !== false);

    $marginTop = $user ? '-100px' : '-50px';
    $returnButtonShow = $usQueryToQuotationURL && @$_REQUEST['type'] !== 'report';
@endphp
@if ($usQueryToQuotationURL)
    <link rel="stylesheet" href="{{ voyager_asset('css/app.css') }}">
    <script type="text/javascript" src="{{ voyager_asset('js/app.js') }}"></script>
    <div class="col-md-12 as" style="margin-top:{{ $marginTop }}">
        @if ($user && $returnButtonShow)
            <h1 class="page-title" id="page-title1">
                <a href="/admin/us-customer-order-latests" id="butn" class="btn btn-warning customBtn">
                    <span class="voyager-list"></span>&nbsp;
                    {{ __('voyager::generic.return_to_list') }}
                </a>
            </h1>
        @endif

        <button class="btn btn-success" id="butna1" onclick="window.print()">Print</button>
        @if (checkUserRoles('developer', 'it_department'))
            <button type="button" class="btn btn-primary" id="shareQuoteBtn" style="margin-left: 6px;">
                <i class="voyager-forward"></i> Share
            </button>
        @endif
        @if (checkUserRoles('admin'))
            <button type="button" class="btn btn-danger" id="downloadBtn" onclick="downloadQuotePdf()">Download</button>
            <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
            <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
            <script>
                async function downloadQuotePdf() {
                    var btn = document.getElementById('downloadBtn');
                    var original = btn.textContent;
                    btn.disabled = true;
                    btn.textContent = 'Downloading...';

                    try {
                        var quotes = Array.from(document.querySelectorAll('.quotenew'));
                        if (!quotes.length) {
                            throw new Error('Quote content was not found.');
                        }

                        var jsPDF = window.jspdf.jsPDF;
                        var pdf = new jsPDF('p', 'mm', 'a4');
                        var pageWidth = pdf.internal.pageSize.getWidth();
                        var pageHeight = pdf.internal.pageSize.getHeight();
                        var sideMargin = 5;
                        var topMargin = 12;
                        var bottomMargin = 5;

                        for (var index = 0; index < quotes.length; index++) {
                            var quote = quotes[index];
                            var sourceWidth = Math.max(quote.scrollWidth, quote.offsetWidth);
                            var sourceHeight = Math.max(quote.scrollHeight, quote.offsetHeight);
                            var canvas = await html2canvas(quote, {
                                scale: 2,
                                useCORS: true,
                                logging: false,
                                backgroundColor: '#ffffff',
                                width: sourceWidth,
                                height: sourceHeight,
                                windowWidth: sourceWidth,
                                scrollX: -window.scrollX,
                                scrollY: -window.scrollY
                            });

                            var context = canvas.getContext('2d');
                            var pixels = context.getImageData(0, 0, canvas.width, canvas.height).data;
                            var minX = canvas.width;
                            var minY = canvas.height;
                            var maxX = 0;
                            var maxY = 0;

                            for (var y = 0; y < canvas.height; y += 2) {
                                for (var x = 0; x < canvas.width; x += 2) {
                                    var pixel = ((y * canvas.width) + x) * 4;
                                    if (pixels[pixel] < 248 || pixels[pixel + 1] < 248 || pixels[pixel + 2] < 248) {
                                        minX = Math.min(minX, x);
                                        minY = Math.min(minY, y);
                                        maxX = Math.max(maxX, x);
                                        maxY = Math.max(maxY, y);
                                    }
                                }
                            }

                            if (maxX > minX && maxY > minY) {
                                var padding = 30;
                                minX = Math.max(0, minX - padding);
                                minY = Math.max(0, minY - padding);
                                maxX = Math.min(canvas.width, maxX + padding);
                                maxY = Math.min(canvas.height, maxY + padding);

                                var cropped = document.createElement('canvas');
                                cropped.width = maxX - minX;
                                cropped.height = maxY - minY;
                                cropped.getContext('2d').drawImage(
                                    canvas,
                                    minX,
                                    minY,
                                    cropped.width,
                                    cropped.height,
                                    0,
                                    0,
                                    cropped.width,
                                    cropped.height
                                );
                                canvas = cropped;
                            }

                            var availableWidth = pageWidth - (sideMargin * 2);
                            var availableHeight = pageHeight - topMargin - bottomMargin;
                            var scale = Math.min(
                                availableWidth / canvas.width,
                                availableHeight / canvas.height
                            );
                            var imageWidth = canvas.width * scale;
                            var imageHeight = canvas.height * scale;
                            var left = (pageWidth - imageWidth) / 2;

                            if (index > 0) {
                                pdf.addPage();
                            }
                            pdf.addImage(
                                canvas.toDataURL('image/jpeg', 0.98),
                                'JPEG',
                                left,
                                topMargin,
                                imageWidth,
                                imageHeight
                            );
                        }

                        pdf.save(@json(($order_taking->order_ref ?: 'Quote') . '.pdf'));
                    } catch (error) {
                        console.error('Quote PDF download failed:', error);
                        if (window.toastr) {
                            toastr.error('PDF download failed. Please try again.');
                        } else {
                            alert('PDF download failed. Please try again.');
                        }
                    } finally {
                        btn.disabled = false;
                        btn.textContent = original;
                    }
                }
            </script>
        @endif
    </div>
@endif

@if (checkUserRoles('developer', 'it_department') && isset($order_taking))
    @php
        $shareB = function ($text) {
            return '*' . trim((string) $text) . '*';
        };
        $shareLine = function ($label, $value) use ($shareB) {
            return $shareB($label . ':') . ' ' . trim((string) $value);
        };

        $shareCustomerName = @$order_taking->customer->company_name ?: 'Valued Customer';
        $shareRepName = @$order_taking->sale_represent->name ?: 'Print247 Representative';
        $shareQuoteRef = @$order_taking->order_ref ?: ('#' . $order_taking->id);
        $shareQuoteDate = @$order_taking->job_date
            ? date('F j, Y', strtotime($order_taking->job_date))
            : date('F j, Y');
        $shareQuoteVersion = @$order_taking->version ?: '1';

        $shareQuoteLines = [];
        $shareQuoteLines[] = 'Dear ' . $shareCustomerName . ',';
        $shareQuoteLines[] = '';
        $shareQuoteLines[] = 'Thank you for choosing Print247! Please find below the details of your quotation.';
        $shareQuoteLines[] = '';
        $shareQuoteLines[] = $shareB('Quote Details');
        $shareQuoteLines[] = '';
        $shareQuoteLines[] = $shareLine('Quote No', $shareQuoteRef);
        $shareQuoteLines[] = $shareLine('Quote Date', $shareQuoteDate);
        $shareQuoteLines[] = $shareLine('Representative', $shareRepName);
        $shareQuoteLines[] = $shareLine('Version', $shareQuoteVersion);

        $shareItemCount = 0;
        foreach ($order_taking->order_Detail ?? [] as $shareKey => $shareDetail) {
            $shareItemCount++;
            $shareIndex = $shareKey + 1;
            $shareJobName = is_string(@$shareDetail->job_name)
                ? trim($shareDetail->job_name)
                : trim((string) (@$shareDetail->job_name ?: ('Product ' . $shareIndex)));

            $shareDims = '';
            $shareDimData = json_decode($shareDetail->dimension ?? '[]') ?: [];
            if (!empty($shareDimData)) {
                $shareDims = collect($shareDimData)->map(function ($d) {
                    return rtrim(rtrim(number_format((float) $d, 4, '.', ''), '0'), '.') . '"';
                })->implode(' × ');
            }

            $shareShipping = 'DAP (Delivered At Place)';
            if (in_array((int) @$shareDetail->ups_service, [5, 10], true)) {
                $shareShipService = \App\UpsShipmentService::find(@$shareDetail->ups_service);
                $shareShipping = @$shareShipService->service ?: $shareShipping;
            } elseif (trim((string) @$shareDetail->shipping) !== '' && stripos((string) $shareDetail->shipping, 'FREE SHIPPING') === false) {
                $shareShipping = trim((string) $shareDetail->shipping);
            }

            $shareFinishing = trim((string) @$shareDetail->finishes_data);
            $shareExtraFinishes = trim((string) @$shareDetail->extra_finishes_data);
            $shareStock = trim((string) (@$shareDetail->material->product_name ?: ''));
            $shareSkuCount = @$shareDetail->no_of_qty ?? 1;
            $shareTurnaround = trim((string) (@$shareDetail->time ?: ''));

            $sharePrintingParts = [];
            foreach ($shareDetail->all_finishing ?? [] as $shareFinish) {
                $finishId = (int) ($shareFinish->finishing_id ?? 0);
                if ($finishId === \App\Constants\FoldingFinishingIds::WHITE || $finishId === \App\Constants\FoldingFinishingIds::DROPOFF_UV) {
                    $sharePrintingParts[] = 'White';
                } elseif ($finishId === \App\Constants\FoldingFinishingIds::CMYK4_0) {
                    $sharePrintingParts[] = 'CMYK (4/0)';
                } elseif ($finishId === \App\Constants\FoldingFinishingIds::CMYK4_4) {
                    $sharePrintingParts[] = 'CMYK (4/4)';
                } elseif ($finishId === \App\Constants\FoldingFinishingIds::PANTONE) {
                    $pantoneCount = (int) (@$shareDetail->color ?: 0);
                    $sharePrintingParts[] = $pantoneCount > 0
                        ? ('Pantone × ' . $pantoneCount)
                        : 'Pantone';
                }
            }
            $sharePrintingParts = array_values(array_unique($sharePrintingParts));
            $sharePrinting = !empty($sharePrintingParts) ? implode(' + ', $sharePrintingParts) : '';

            $shareQuoteLines[] = '';
            $shareQuoteLines[] = $shareB('Product Details');
            $shareQuoteLines[] = '';
            $shareQuoteLines[] = $shareB($shareJobName !== '' ? $shareJobName : ('Product ' . $shareIndex));
            $shareQuoteLines[] = '';
            $shareQuoteLines[] = $shareLine('Number of SKUs', $shareSkuCount);
            $shareQuoteLines[] = $shareLine('Material', $shareStock !== '' ? $shareStock : 'As specified');
            $shareQuoteLines[] = $shareLine('Finished Size', $shareDims !== '' ? $shareDims : 'As specified');
            if ($sharePrinting !== '') {
                $shareQuoteLines[] = $shareLine('Printing', $sharePrinting);
            }
            $shareQuoteLines[] = $shareLine('Finishing', $shareFinishing !== '' ? $shareFinishing : 'Standard');
            $shareQuoteLines[] = $shareLine('Additional Finishes', $shareExtraFinishes !== '' ? $shareExtraFinishes : 'None');
            $shareQuoteLines[] = $shareLine(
                'Turnaround Time',
                ($shareTurnaround !== '' ? $shareTurnaround : 'As agreed') . ' (T&C Apply)'
            );
            $shareQuoteLines[] = $shareLine('Shipping', $shareShipping);

            $selectedTiers = json_decode($shareDetail->selected_tier ?? '[]', true);
            if (!is_array($selectedTiers) || empty($selectedTiers)) {
                $selectedTiers = [1, 2, 3];
            }
            $selectedTiers = array_values(array_unique(array_map('intval', $selectedTiers)));

            $shareQuoteLines[] = '';
            $shareQuoteLines[] = $shareB('Pricing Options');
            $shareQuoteLines[] = '';

            $optionNo = 0;
            foreach ($selectedTiers as $shareTier) {
                if ($shareTier < 1 || $shareTier > 3) {
                    continue;
                }
                $optionNo++;
                $skuQtyCol = 'sku_qty' . $shareTier;
                $unitCol = 'final_unit_price' . $shareTier;
                $fallbackUnitCol = 'unit_cost' . $shareTier;
                $totalCol = 'final_price' . $shareTier;
                $fallbackTotalCol = 'price' . $shareTier;

                $qty = array_sum(json_decode($shareDetail->$skuQtyCol ?? '[]') ?: []);
                $unit = (float) ($shareDetail->$unitCol ?? $shareDetail->$fallbackUnitCol ?? 0);
                $total = (float) ($shareDetail->$totalCol ?? $shareDetail->$fallbackTotalCol ?? ($qty * $unit));

                $shareQuoteLines[] = $shareB('Option ' . $optionNo . ':') . ' ' . number_format($qty) . ' Pieces';
                $shareQuoteLines[] = $shareB('Unit Price:') . ' $' . number_format($unit, 3);
                $shareQuoteLines[] = $shareB('Total:') . ' $' . number_format($total, 2);
                $shareQuoteLines[] = '';
            }
        }

        if ($shareItemCount === 0) {
            $shareQuoteLines[] = '';
            $shareQuoteLines[] = $shareB('Product Details');
            $shareQuoteLines[] = '';
            $shareQuoteLines[] = 'No product details are currently available on this quotation.';
        }

        $shareQuoteLines[] = 'This quotation remains valid for 30 days from the quote date. Should you have any questions, please contact your representative.';
        $shareQuoteLines[] = '';
        $shareQuoteLines[] = 'Warm regards,';
        $shareQuoteLines[] = $shareB('Print247 Team');
        $shareQuoteText = implode("\n", $shareQuoteLines);

        $shareQuoteHtml = e($shareQuoteText);
        $shareQuoteHtml = preg_replace('/\*([^*\n]+)\*/', '<strong>$1</strong>', $shareQuoteHtml);
        $shareQuoteHtml = nl2br($shareQuoteHtml);

        $normalizeWhatsapp = function ($raw) {
            $digits = preg_replace('/\D+/', '', (string) $raw);
            return $digits ?: '';
        };

        $authWhatsapp = $normalizeWhatsapp(optional(auth()->user())->whatsapp);
        $saleAgentUser = @$order_taking->sale_represent;
        $saleAgentWhatsapp = $normalizeWhatsapp(optional($saleAgentUser)->whatsapp);
        $showSaleAgentWhatsapp = !checkUserRoles('sales');
        $authEmail = optional(auth()->user())->email;
        $saleAgentEmail = optional($saleAgentUser)->email;
        $showSaleAgentEmail = $showSaleAgentWhatsapp;
        $shareEmailUrl = url('admin/us-query-to-quotation/' . $order_taking->id . '/share-email');
        $shareWhatsappUrl = url('admin/us-query-to-quotation/' . $order_taking->id . '/share-whatsapp');
    @endphp

    <div class="modal fade" id="shareQuoteModal" tabindex="-1" role="dialog" aria-labelledby="shareQuoteModalLabel">
        <div class="modal-dialog modal-lg" role="document" style="max-width: 900px;">
            <div class="modal-content" style="border-radius: 10px; overflow: hidden;">
                <div class="modal-header" style="background: linear-gradient(135deg, #0f3d68, #1f6aa5); color: #fff; border: 0;">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color: #fff; opacity: 0.9;">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <h4 class="modal-title" id="shareQuoteModalLabel" style="font-weight: 700;">
                        <i class="voyager-forward"></i> Share Quote
                    </h4>
                </div>
                <div class="modal-body" style="padding: 18px 20px;">
                    <p style="margin: 0 0 14px; color: #4b5563;">
                        Professional quote message ready to copy, send on WhatsApp, or email.
                    </p>

                    <div class="share-action-grid">
                        <div class="share-action-group share-action-copy">
                            <div class="share-action-head">
                                <span class="share-action-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                                </span>
                                <span>Copy</span>
                            </div>
                            <button type="button" class="share-action-btn" id="copyShareQuoteBtn">
                                <strong>Copy Quote</strong>
                                <small>Copy message to clipboard</small>
                            </button>
                        </div>

                        <div class="share-action-group share-action-whatsapp">
                            <div class="share-action-head">
                                <span class="share-action-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.435 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413z"/></svg>
                                </span>
                                <span>WhatsApp</span>
                            </div>
                            <div class="share-action-btns">
                                <button type="button"
                                    class="share-action-btn share-whatsapp-btn"
                                    id="sendWhatsappSelfBtn"
                                    data-target="self"
                                    @if ($authWhatsapp === '') disabled title="Your WhatsApp number is not set" @endif>
                                    <strong>Send to Me</strong>
                                    <small>
                                        @if ($authWhatsapp !== '')
                                            {{ optional(auth()->user())->whatsapp }}
                                        @else
                                            WhatsApp number not set
                                        @endif
                                    </small>
                                </button>
                                @if ($showSaleAgentWhatsapp)
                                    <button type="button"
                                        class="share-action-btn share-whatsapp-btn"
                                        id="sendWhatsappSaleAgentBtn"
                                        data-target="sale_agent"
                                        @if ($saleAgentWhatsapp === '') disabled title="Sale agent WhatsApp number is not set" @endif>
                                        <strong>Send to Sale Agent</strong>
                                        <small>
                                            @if ($saleAgentWhatsapp !== '')
                                                {{ optional($saleAgentUser)->name }} · {{ optional($saleAgentUser)->whatsapp }}
                                            @else
                                                WhatsApp number not set
                                            @endif
                                        </small>
                                    </button>
                                @endif
                            </div>
                        </div>

                        <div class="share-action-group share-action-email">
                            <div class="share-action-head">
                                <span class="share-action-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                                </span>
                                <span>Email</span>
                            </div>
                            <div class="share-action-btns">
                                <button type="button"
                                    class="share-action-btn share-email-btn"
                                    id="sendEmailSelfBtn"
                                    data-target="self"
                                    data-to-email="{{ $authEmail }}"
                                    data-to-name="{{ optional(auth()->user())->name }}"
                                    @if (!$authEmail) disabled title="Your email is not set" @endif>
                                    <strong>Send to Me</strong>
                                    <small>
                                        @if ($authEmail)
                                            {{ $authEmail }}
                                        @else
                                            Email not set
                                        @endif
                                    </small>
                                </button>
                                @if ($showSaleAgentEmail)
                                    <button type="button"
                                        class="share-action-btn share-email-btn"
                                        id="sendEmailSaleAgentBtn"
                                        data-target="sale_agent"
                                        data-to-email="{{ $saleAgentEmail }}"
                                        data-to-name="{{ optional($saleAgentUser)->name }}"
                                        @if (!$saleAgentEmail) disabled title="Sale agent email is not set" @endif>
                                        <strong>Send to Sale Agent</strong>
                                        <small>
                                            @if ($saleAgentEmail)
                                                {{ optional($saleAgentUser)->name }} · {{ $saleAgentEmail }}
                                            @else
                                                Email not set
                                            @endif
                                        </small>
                                    </button>
                                @endif
                            </div>
                            <div id="shareEmailExtras" class="share-email-extras">
                                <div class="share-email-extras-title">
                                    CC / BCC <span>(optional — comma-separated)</span>
                                </div>
                                <div class="share-email-extras-grid">
                                    <div>
                                        <label for="shareEmailCc">CC</label>
                                        <input type="text" id="shareEmailCc" class="form-control" placeholder="cc1@email.com, cc2@email.com">
                                    </div>
                                    <div>
                                        <label for="shareEmailBcc">BCC</label>
                                        <input type="text" id="shareEmailBcc" class="form-control" placeholder="bcc1@email.com, bcc2@email.com">
                                    </div>
                                </div>
                                <p class="share-email-hint">Confirm To / CC / BCC before sending.</p>
                            </div>
                        </div>
                    </div>

                    <textarea id="shareQuoteTextPreview" readonly class="sr-only" aria-hidden="true"
                        style="position:absolute;left:-9999px;width:1px;height:1px;opacity:0;">{{ $shareQuoteText }}</textarea>
                    <div id="shareQuoteHtmlPreview"
                        style="width: 100%; min-height: 360px; max-height: 520px; overflow-y: auto; font-family: Georgia, 'Times New Roman', serif; font-size: 14px; line-height: 1.6; border: 1px solid #d1d5db; border-radius: 8px; padding: 16px 18px; background: #fff; color: #111827;">{!! $shareQuoteHtml !!}</div>
                </div>
                <div class="modal-footer" style="border-top: 1px solid #e5e7eb;">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <style>
        @media print {
            #shareQuoteBtn,
            #shareQuoteModal {
                display: none !important;
            }
        }
        #shareQuoteModal .share-action-grid {
            display: grid;
            grid-template-columns: 0.9fr 1.2fr 1.5fr;
            gap: 12px;
            margin-bottom: 16px;
        }
        #shareQuoteModal .share-action-group {
            border-radius: 12px;
            padding: 12px;
            border: 1px solid transparent;
            min-width: 0;
        }
        #shareQuoteModal .share-action-copy {
            background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
            border-color: #e2e8f0;
        }
        #shareQuoteModal .share-action-whatsapp {
            background: linear-gradient(180deg, #ecfdf5 0%, #d1fae5 100%);
            border-color: #86efac;
        }
        #shareQuoteModal .share-action-email {
            background: linear-gradient(180deg, #eff6ff 0%, #dbeafe 100%);
            border-color: #93c5fd;
        }
        #shareQuoteModal .share-action-head {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            margin-bottom: 10px;
            color: #0f172a;
        }
        #shareQuoteModal .share-action-icon {
            width: 28px;
            height: 28px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        #shareQuoteModal .share-action-copy .share-action-icon {
            background: #0f3d68;
            color: #fff;
        }
        #shareQuoteModal .share-action-whatsapp .share-action-icon {
            background: #25D366;
            color: #fff;
        }
        #shareQuoteModal .share-action-email .share-action-icon {
            background: #2563eb;
            color: #fff;
        }
        #shareQuoteModal .share-action-btns {
            display: grid;
            gap: 8px;
        }
        #shareQuoteModal .share-action-btn {
            width: 100%;
            text-align: left;
            border: 0;
            border-radius: 10px;
            padding: 10px 12px;
            background: rgba(255,255,255,0.92);
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.08);
            transition: transform .12s ease, box-shadow .12s ease, background .12s ease;
            color: #0f172a;
        }
        #shareQuoteModal .share-action-btn:hover:not([disabled]) {
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(15, 23, 42, 0.12);
            background: #fff;
        }
        #shareQuoteModal .share-action-btn strong {
            display: block;
            font-size: 13px;
            font-weight: 700;
            line-height: 1.2;
        }
        #shareQuoteModal .share-action-btn small {
            display: block;
            margin-top: 3px;
            font-size: 11px;
            color: #64748b;
            word-break: break-word;
        }
        #shareQuoteModal .share-action-whatsapp .share-action-btn:not([disabled]) strong {
            color: #047857;
        }
        #shareQuoteModal .share-action-email .share-action-btn:not([disabled]) strong {
            color: #1d4ed8;
        }
        #shareQuoteModal .share-action-btn[disabled] {
            opacity: 0.55;
            cursor: not-allowed;
            box-shadow: none;
        }
        #shareQuoteModal .share-email-extras {
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px dashed rgba(37, 99, 235, 0.28);
        }
        #shareQuoteModal .share-email-extras-title {
            font-size: 11px;
            font-weight: 700;
            color: #1e3a8a;
            margin-bottom: 8px;
        }
        #shareQuoteModal .share-email-extras-title span {
            font-weight: 500;
            color: #64748b;
        }
        #shareQuoteModal .share-email-extras-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }
        #shareQuoteModal .share-email-extras label {
            display: block;
            font-size: 11px;
            font-weight: 600;
            color: #475569;
            margin-bottom: 4px;
        }
        #shareQuoteModal .share-email-extras input {
            height: 34px;
            font-size: 12px;
            border-radius: 8px;
        }
        #shareQuoteModal .share-email-hint {
            margin: 8px 0 0;
            font-size: 11px;
            color: #64748b;
        }
        @media (max-width: 900px) {
            #shareQuoteModal .share-action-grid {
                grid-template-columns: 1fr;
            }
            #shareQuoteModal .share-email-extras-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script>
        (function () {
            var shareEmailUrl = @json($shareEmailUrl);
            var shareWhatsappUrl = @json($shareWhatsappUrl);
            var shareCsrfToken = @json(csrf_token());

            function getShareCsrfToken() {
                if (shareCsrfToken) return shareCsrfToken;
                if (typeof csrfToken !== 'undefined' && csrfToken) return csrfToken;
                var meta = document.querySelector('meta[name="csrf-token"]');
                return meta ? meta.getAttribute('content') : '';
            }

            function getShareQuoteText() {
                var textEl = document.getElementById('shareQuoteTextPreview');
                return textEl ? (textEl.value || '') : '';
            }

            function notify(type, message) {
                if (typeof toastr !== 'undefined') {
                    toastr[type](message);
                    return;
                }
                alert(message);
            }

            function copyShareQuoteText() {
                var textEl = document.getElementById('shareQuoteTextPreview');
                if (!textEl) return;
                var text = textEl.value || '';

                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(text).then(function () {
                        notify('success', 'Quote copied');
                    }).catch(function () {
                        textEl.focus();
                        textEl.select();
                        try {
                            document.execCommand('copy');
                            notify('success', 'Quote copied');
                        } catch (e) {
                            notify('error', 'Failed to copy');
                        }
                    });
                    return;
                }

                textEl.focus();
                textEl.select();
                try {
                    document.execCommand('copy');
                    notify('success', 'Quote copied');
                } catch (e) {
                    notify('error', 'Failed to copy');
                }
            }

            function parseEmailList(raw) {
                return String(raw || '')
                    .split(/[,;\n]+/)
                    .map(function (v) { return v.trim(); })
                    .filter(function (v) { return v !== ''; });
            }

            function getShareCcBcc() {
                return {
                    cc: parseEmailList($('#shareEmailCc').val()),
                    bcc: parseEmailList($('#shareEmailBcc').val())
                };
            }

            function formatEmailList(list) {
                return list && list.length ? list.join(', ') : '(none)';
            }

            function confirmShareEmail(toEmail, toName, cc, bcc) {
                var lines = [
                    'Please confirm this email before sending:',
                    '',
                    'To: ' + (toName ? (toName + ' <' + toEmail + '>') : toEmail),
                    'CC: ' + formatEmailList(cc),
                    'BCC: ' + formatEmailList(bcc),
                    '',
                    'Send this quote email now?'
                ];
                return window.confirm(lines.join('\n'));
            }

            function sendShareChannel(url, target, btn, successFallback, errorFallback, extraData) {
                if (btn.disabled) {
                    notify('error', btn.getAttribute('title') || errorFallback);
                    return;
                }
                var token = getShareCsrfToken();
                if (!token) {
                    notify('error', 'CSRF token missing. Please refresh the page.');
                    return;
                }
                var originalHtml = btn.innerHTML;
                btn.disabled = true;
                btn.innerHTML = 'Sending...';

                var data = Object.assign({
                    _token: token,
                    target: target,
                    body: getShareQuoteText()
                }, extraData || {});

                $.ajax({
                    type: 'POST',
                    url: url,
                    headers: {
                        'X-CSRF-TOKEN': token,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    data: data,
                    success: function (res) {
                        if (res && res.status) {
                            notify('success', res.message || successFallback);
                        } else {
                            notify('error', (res && res.message) ? res.message : errorFallback);
                        }
                    },
                    error: function (xhr) {
                        var msg = (xhr.responseJSON && xhr.responseJSON.message)
                            ? xhr.responseJSON.message
                            : errorFallback;
                        notify('error', msg);
                    },
                    complete: function () {
                        btn.disabled = false;
                        btn.innerHTML = originalHtml;
                    }
                });
            }

            function sendQuoteWhatsapp(target, btn) {
                sendShareChannel(
                    shareWhatsappUrl,
                    target,
                    btn,
                    'WhatsApp message sent',
                    'Failed to send WhatsApp'
                );
            }

            function sendQuoteEmail(target, btn) {
                var toEmail = btn.getAttribute('data-to-email') || '';
                var toName = btn.getAttribute('data-to-name') || '';
                if (!toEmail) {
                    notify('error', btn.getAttribute('title') || 'Email not available');
                    return;
                }

                var extras = getShareCcBcc();
                if (!confirmShareEmail(toEmail, toName, extras.cc, extras.bcc)) {
                    return;
                }

                sendShareChannel(
                    shareEmailUrl,
                    target,
                    btn,
                    'Email sent',
                    'Failed to send email',
                    {
                        cc: extras.cc,
                        bcc: extras.bcc
                    }
                );
            }

            $(document).on('click', '#shareQuoteBtn', function () {
                $('#shareQuoteModal').modal('show');
            });

            $(document).on('click', '#copyShareQuoteBtn', function () {
                copyShareQuoteText();
            });

            $(document).on('click', '.share-whatsapp-btn', function () {
                sendQuoteWhatsapp(this.getAttribute('data-target') || 'self', this);
            });

            $(document).on('click', '.share-email-btn', function () {
                sendQuoteEmail(this.getAttribute('data-target') || 'self', this);
            });
        })();
    </script>
@endif


@php
    $companyId = @$order_taking->customer->company_id ?? 1;
    $businessCompany = \App\Models\BusinessCompany::find($companyId);
    $logoImagePath = @$businessCompany->logo ? Storage::disk('public')->url($businessCompany->logo) : null;
    $usaMemberLogoImagePath = @$businessCompany->usa_member_logo
        ? Storage::disk('public')->url($businessCompany->usa_member_logo)
        : null;
    $bbbMemberLogoImagePath = @$businessCompany->bbb_member_logo
        ? Storage::disk('public')->url($businessCompany->bbb_member_logo)
        : null;
@endphp

<head>
    <title>{{ @$order_taking->order_ref }} (Version {{ $order_taking->version }})</title>
</head>


@if (@$_REQUEST['iframe'] == 1)
    <style>
        img {
            width: 110px !important;
        }

        h2 {
            margin-left: 85px !important;
        }

        h1 {
            font-size: 80px !important;
            margin-left: -68px !important;
        }

        .headlink {
            width: 10px !important;
        }
    </style>
@endif


<style>
    * {
        /*padding: 0px;*/
        margin: 0px;
        box-sizing: border-box;

    }

    .form {
        width: 235mm;
        margin: auto;
        height: 297mm;
        color: black;
    @if (request()->is('admin/projects/detail-quote-view-HTML/*'))
      margin-left: -35% !important;
    @endif

}

    .headlink {
        display: flex;
        justify-content: space-between;

    }

    .header h1 {
        transform: rotate(-90deg);
        float: left;
        margin-top: -671px;
        margin-left: -147px;
        font-size: 130px;


    }

    .para {
        margin-left: 37px;
        text-align: justify;
        font-size: larger;
        color: #000000;

    }

    .line {
        border-bottom: 1px solid black;
        width: 80%;
        font-weight: bold;
        margin-top: 15px;

    }

    .info {
        display: flex;
        font-size: larger;
        line-height: 8px
    }

    .paras p {
        padding-left: 10px;
        padding-top: 10px;
    }

    .tables {
        width: 670px;
        margin-top: 15px;
        margin-left: 67px;
        font-size: larger;
        font-weight: bold;

    }

    .line-a {
        display: flex;
        width: 636px;
        justify-content: space-between;
        margin-top: 15px;
    }

    @media print {
        body {
            width: 210mm;
            /*margin-top: -20px;*/
        }

        #page-title1,
        #butn,
        #butna1,
        #downloadBtn,
        .col-md-12.as {
            display: none !important;
        }

        @page :blank {
            display: none;
        }
    }

    td,
    th {
        padding: 3px;
    }

    .pay-status {
        padding: 6px 10px;
        margin: 0px 0px 4px 5px;
        line-height: 1;
        font-size: 12px;
        border-radius: 10px;
        color: white;
    }

    .pay-status.paid {
        background-color: #28a745;
    }

    .pay-status.partially-paid {
        background-color: #ffc107;
    }

    /* Modal Styles */
    .modal-header {
        background-color: #f8f9fa;
        border-bottom: 1px solid #dee2e6;
    }

    .modal-body {
        padding: 20px;
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .modal-body .row {
        display: flex;
        gap: 20px;
    }

    .service-section,
    .download-section,
    .quote-summary-section {
        flex: 1;
        padding: 15px;
        border: 1px solid #dee2e6;
        border-radius: 5px;
    }

    .quote-summary-section {
        background-color: #f8f9fa;
        margin-bottom: 20px;
    }

    .summary-content p {
        margin-bottom: 8px;
        font-size: 14px;
        line-height: 1.4;
    }

    .summary-content strong {
        color: #495057;
        font-weight: 600;
    }

    .service-section h5,
    .download-section h5 {
        margin-bottom: 15px;
        color: #495057;
        font-weight: 600;
    }

    .price-options {
        margin-top: 15px;
        padding: 15px;
        background-color: #f8f9fa;
        border-radius: 5px;
        border: 1px solid #dee2e6;
    }

    .price-options h6 {
        margin-bottom: 10px;
        color: #495057;
        font-weight: 600;
    }

    .form-check {
        margin-bottom: 10px;
    }

    .form-check-input {
        margin-right: 8px;
    }

    .form-check-label {
        font-weight: 500;
    }

    .tier-options {
        margin-top: 15px;
        padding-left: 20px;
        border-left: 3px solid #007bff;
        background-color: #f8f9fa;
        padding: 10px;
        border-radius: 3px;
    }

    .tier-options.hidden {
        display: none;
    }

    .btn-send {
        background-color: #28a745;
        border-color: #28a745;
        color: white;
        padding: 10px 30px;
        font-weight: 600;
    }

    .btn-send:hover {
        background-color: #218838;
        border-color: #1e7e34;
    }

    /* Responsive design for smaller screens */
    @media (max-width: 768px) {
        .modal-body {
            flex-direction: column;
        }

        .service-section,
        .download-section {
            margin-bottom: 15px;
        }
    }

    span.quote-tag-label {
        font-size: 12px;
        font-weight: bold;
        color: white;
        padding: 2px 6px;
        border-radius: 4px;
        margin-left: 5px;
    }

    .version-btns {
        display: flex;
        margin-bottom: 10px;
        gap: 10px;
    }

    .version-btns .single-btn {
        background-color: gray;
        color: white !important;
        border: none;
        padding: 5px 10px;
        border-radius: 5px;
        cursor: pointer;
    }

    .version-btns .single-btn:hover {
        background-color: rgb(78, 151, 217);
        color: white !important;
    }

    .version-btns .single-btn.active {
        background-color: rgb(78, 151, 217);
        color: white !important;
    }
</style>
@if (request()->boolean('embed'))
<style>
    /*
     * MOBILE EMBED ONLY — desktop quote styles above remain unchanged.
     * Loaded when ?embed=1 (mobile quote modal).
     */
    html, body {
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        max-width: 100% !important;
        overflow-x: hidden !important;
        background: #eef2f6 !important;
        -webkit-text-size-adjust: 100% !important;
    }

    *, *::before, *::after {
        box-sizing: border-box !important;
    }

    .form {
        --q-ink: #1a2332;
        --q-muted: #64748b;
        --q-line: #e2e8f0;
        --q-soft: #f4f7fa;
        --q-accent: #1f6f8b;
        width: 100% !important;
        max-width: 100% !important;
        min-width: 0 !important;
        height: auto !important;
        margin: 0 !important;
        margin-left: 0 !important;
        padding: 10px 12px 28px !important;
        overflow: visible !important;
        color: var(--q-ink) !important;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif !important;
        background: transparent !important;
    }

    /* Hide page chrome in embed */
    #page-title1,
    #butn,
    #butna1,
    #downloadBtn,
    .col-md-12.as,
    .print-container {
        display: none !important;
    }

    .col-md-12,
    .as,
    [class*="col-"] {
        width: 100% !important;
        max-width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
        float: none !important;
        left: auto !important;
        right: auto !important;
        position: relative !important;
    }

    /* Logo + disclaimer block */
    .headlink {
        display: block !important;
        position: relative !important;
        width: 100% !important;
        padding: 0 !important;
        margin: 0 !important;
    }

    .headlink > img,
    .headlink img[src] {
        position: static !important;
        width: 140px !important;
        max-width: 55% !important;
        height: auto !important;
        margin: 0 0 14px !important;
        display: block !important;
    }

    .headlink > h2 {
        display: none !important;
    }

    .headlink > div {
        width: 100% !important;
        max-width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    .headlink > div > b {
        margin: 0 0 8px !important;
        display: block !important;
        font-size: 12px !important;
        font-weight: 700 !important;
        letter-spacing: 0.04em !important;
        color: var(--q-accent) !important;
        text-transform: uppercase !important;
    }

    .para {
        margin: 0 0 16px !important;
        padding: 12px 14px !important;
        font-size: 11.5px !important;
        line-height: 1.55 !important;
        text-align: left !important;
        color: #475569 !important;
        background: #fff !important;
        border: 1px solid var(--q-line) !important;
        border-left: 3px solid var(--q-accent) !important;
        border-radius: 10px !important;
    }

    /* Field rows: label | value */
    .info.paras,
    .info {
        display: grid !important;
        grid-template-columns: minmax(96px, 34%) 1fr !important;
        column-gap: 10px !important;
        row-gap: 2px !important;
        align-items: start !important;
        width: 100% !important;
        max-width: 100% !important;
        margin: 0 !important;
        padding: 11px 12px !important;
        line-height: 1.4 !important;
        font-size: 13px !important;
        min-height: 0 !important;
        background: #fff !important;
        border-left: 1px solid var(--q-line) !important;
        border-right: 1px solid var(--q-line) !important;
        border-bottom: 1px solid var(--q-line) !important;
        border-top: none !important;
    }

    .headlink > div > .info.paras:first-of-type {
        border-top: 1px solid var(--q-line) !important;
        border-radius: 12px 12px 0 0 !important;
    }

    .headlink > div > .info.paras:not(:has(+ .info)) {
        border-radius: 0 0 12px 12px !important;
        margin-bottom: 14px !important;
        box-shadow: 0 6px 16px rgba(22, 58, 79, 0.06) !important;
    }

    .headlink > div > .info.paras:nth-of-type(even) {
        background: #f8fafc !important;
    }

    .info.paras > p,
    .info > p {
        grid-column: 1 !important;
        width: auto !important;
        max-width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
        font-size: 10.5px !important;
        font-weight: 700 !important;
        letter-spacing: 0.02em !important;
        line-height: 1.35 !important;
        white-space: normal !important;
        color: var(--q-muted) !important;
        text-transform: uppercase !important;
    }

    .info.paras > .line,
    .info > .line {
        grid-column: 2 !important;
        width: auto !important;
        max-width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
        border-bottom: none !important;
        min-width: 0 !important;
        overflow: visible !important;
    }

    .info.paras > .line > p,
    .info > .line > p,
    .info .line p {
        margin: 0 !important;
        padding: 0 !important;
        line-height: 1.4 !important;
        word-break: break-word !important;
        overflow-wrap: anywhere !important;
        white-space: normal !important;
        font-size: 13px !important;
        font-weight: 600 !important;
        color: var(--q-ink) !important;
    }

    /* Pricing / calculation table */
    table.tables,
    .tables {
        width: 100% !important;
        max-width: 100% !important;
        margin: 14px 0 0 !important;
        margin-left: 0 !important;
        display: table !important;
        border: 1px solid var(--q-line) !important;
        border-radius: 10px !important;
        background: #fff !important;
        border-collapse: collapse !important;
        font-size: 12px !important;
        overflow: hidden !important;
    }

    table.tables td,
    table.tables th,
    .form table td,
    .form table th {
        padding: 8px 6px !important;
        white-space: normal !important;
        word-break: break-word !important;
        vertical-align: middle !important;
        font-size: 12px !important;
        border-color: var(--q-line) !important;
    }

    table.tables td:first-child {
        font-weight: 700 !important;
        color: var(--q-muted) !important;
        font-size: 11px !important;
        width: 36% !important;
        background: var(--q-soft) !important;
    }

    /* Signature / date row */
    .line-a {
        display: flex !important;
        flex-wrap: wrap !important;
        justify-content: space-between !important;
        gap: 16px !important;
        width: 100% !important;
        max-width: 100% !important;
        margin: 20px 0 0 !important;
        padding: 14px !important;
        background: #fff !important;
        border: 1px solid var(--q-line) !important;
        border-radius: 12px !important;
    }

    .line-a > div {
        flex: 1 1 140px !important;
        min-width: 0 !important;
        width: auto !important;
        max-width: 100% !important;
    }

    .line-a > div > div {
        width: 100% !important;
        max-width: 100% !important;
        border-bottom: 2px solid #1a2332 !important;
        padding-bottom: 4px !important;
        margin-bottom: 6px !important;
        font-size: 16px !important;
        word-break: break-word !important;
    }

    .line-a > div > p {
        margin: 0 !important;
        font-size: 12px !important;
        color: var(--q-muted) !important;
        font-weight: 600 !important;
    }

    /* Side "QUOTE" banner — hide on mobile embed */
    .header {
        display: none !important;
    }

    .version-btns {
        display: flex !important;
        flex-wrap: wrap !important;
        gap: 8px !important;
        margin: 0 0 12px !important;
    }

    .version-btns .single-btn {
        border-radius: 8px !important;
        padding: 7px 12px !important;
        font-size: 12px !important;
    }

    img {
        max-width: 100% !important;
        height: auto !important;
    }

    span.quote-tag-label,
    .pay-status {
        display: inline-block !important;
        margin: 2px 4px 0 0 !important;
        vertical-align: middle !important;
    }

    /* Kill leftover print widths from inline styles inside embed */
    .form [style*="width: 86"],
    .form [style*="width:86"],
    .form [style*="width: 126"],
    .form [style*="width: 136"],
    .form [style*="width: 161"],
    .form [style*="margin-left: 44"],
    .form [style*="margin-left:44"],
    .form [style*="margin-left: 22"],
    .form [style*="margin-left: 36"],
    .form [style*="margin-left: 170"] {
        width: auto !important;
        max-width: 100% !important;
        margin-left: 0 !important;
    }
</style>
@endif

<script>

    $(document).on('click', '.copy-detail', function() {
        const tier = $(this).data('tier');
        const copyText = $(this).closest('.quotenew').find('.tier-messages').find('.tier-' + tier).find('p')
            .text();

        // Copy to clipboard using modern clipboard API
        navigator.clipboard.writeText(copyText).then(function() {
            toastr.success('Copied Successfully');
        }).catch(function(err) {
            console.error('Could not copy text: ', err);
            // Fallback for older browsers
            const textArea = document.createElement('textarea');
            textArea.value = copyText;
            document.body.appendChild(textArea);
            textArea.select();
            try {
                document.execCommand('copy');
                toastr.success('Copied Successfully');
            } catch (err) {
                toastr.error('Failed to copy text');
            }
            document.body.removeChild(textArea);
        });
    });
</script>

@php
    $queryTags = $order_taking->tag_names ? json_decode($order_taking->tag_names) : [];
@endphp

@foreach ($order_taking->order_Detail as $key => $detail)
    @php
        $detailId = $detail->query_detail_id ?? $detail->id;
        $versions = @$detail->versions;
        $versionNameForDetail = null;
        if (is_array($versions)) {
            $versions = is_array($versions) ? array_keys($versions) : [];
            $versions = array_map(function ($version) {
                return $version + 1;
            }, $versions);
            $lastVersion = end($versions);

            $requestVersion = @$_REQUEST['version'] ?? 'old';
            $requestVersion = $requestVersion == 'old' ? $lastVersion : $requestVersion + 1;
            $versionNameForDetail = is_numeric(@$_REQUEST['version']) ? @$_REQUEST['version'] + 1 : null;
            $versionNameForDetail = $versionNameForDetail ?? @$order_taking->version;
        }
        if (@$detail->discussion_with_ceo == 1) {
            $queryTags[] = 'Discussed with CEO';
        }
    @endphp

    <div class="page-content read container-fluid quotenew" data-id="{{ $detailId }}"
        style="margin-top: 80px;@if ($key != 0) page-break-before: always; @endif">

        <div class="tier-messages" style="display: none">


            @for ($i = 1; $i <= 3; $i++)
                <div class="tier-{{ $i }}">
                    <p>{{ generateTextMessageForQuoteDetail($detailId, true, $i) }}</p>
                </div>
            @endfor
        </div>
        <div class="form">
            <div class="version-btns">
                @if ($user && $user->id == 43 && @$_REQUEST['new'] == 1)
                    @foreach ($versions as $versionKey => $version)
                        @php
                            $versionInReq = @$_REQUEST['version'];
                            $active = false;
                            $v_name = $versionKey + 1;
                            if ($version->id == $versionInReq || ($versionInReq == 'old' && $loop->last)) {
                                $versionNameForDetail = $v_name;
                                $active = true;
                            }
                        @endphp
                        <button class="single-btn @if ($active) active @endif" type="button"
                            onclick="showDetails(this)"
                            data-action="{{ url('admin/projects/detail-quote-view-HTML/' . $detailId) }}?version={{ $version->id }}&new=1">
                            Version {{ $v_name }}
                        </button>
                    @endforeach
                @endif
            </div>
            <div class="print-container">
                <button class="btn" style="background-color: transparent"></button>
            </div>
            <div class="headlink">
                <img src="{{ $logoImagePath }}"
                    style="width: 182px;margin-top: -0px;margin-left: 5px;position: absolute">
                <h2 style="margin-left: 170px"></h2>
                <div>
                    <b style="font-size: 20px;margin-left: 36px;font-weight: 600"> Disclaimer:</b>
                    <p class="para" style="color: black;font-size: 16px">
                        We want to emphasize that our estimate is comprehensive, encompassing all essential operations
                        and materials in line with industry standards. If you have any queries, please don't hesitate to
                        reach out. The estimate remains valid for 30 days from the specified date, and pricing
                        adjustments may occur after a final artwork inspection. The countdown for delivery initiation
                        starts upon design file approval and payment receipt. We value your business and eagerly
                        anticipate the opportunity to serve you in the future. Feel free to contact us for any further
                        information or clarification you may need.In addition; While we make every effort to adhere to the committed timelines, delays caused by
                        unforeseen global circumstances or third-party carriers (such as UPS, FedEx, or DHL) are
                        beyond our control.
                    </p>
                    <div class="info paras">
                        <p style="margin-top: 16px; margin-left: 22px;width: 161px">Query No:</p>
                        <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">
                            <p> {{ @$order_taking->order_ref }} / {{ $key + 1 }} @if (@$versionNameForDetail)
                                    (Version
                                    {{ $versionNameForDetail }})
                                @endif
                                @if (!isset($_REQUEST['version']) || @$_REQUEST['version'] == 'old')
                                        {!! payStatus($order_taking->id, 'quote') !!}
                                        {!! generateTagLabelsForQuote($order_taking->tag_names) !!}
                                @elseif(@$detail->discussion_with_ceo == 1)
                                    {!! generateTagLabelsForQuote(['Discussed with CEO']) !!}
                                @endif
                            </p>
                        </div>
                    </div>
                    <div class="info paras">
                        <p style="margin-top: 16px; margin-left: 22px;width: 161px">Customer:</p>
                        <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">
                            <p> {{ @$order_taking->customer->company_name }}
                            </p>
                        </div>
                    </div>
                    <div class="info paras">
                        <p style="margin-top: 16px; margin-left: 22px;width: 161px">Job Name:</p>
                        <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">
                            <p> @php print_r(@$detail->job_name) @endphp
                                @if (@$isNfc)
                                    <span style="color:blue;">(Nfc Embedded)</span>
                                @endif
                                @if(checkUserRoles('developer') && isset($_REQUEST['version']))
                                @php
                                    $countryMap = ["", "pakistan", "china", "usa"];
                                    $countryId = $_REQUEST['version'] == 'old' ? @$detail->usCustomerOrder->country : @$detail->production_country;
                                    $countryFlag = ($countryId && isset($countryMap[$countryId]) && $countryMap[$countryId])
                                        ? $countryMap[$countryId]
                                        : null;
                                @endphp
                                @if($countryFlag)   
                                    <img src="/images/{{ $countryFlag }}.png" alt="{{ $countryFlag }}" style="width: 30px!important; height: 18px !important; margin-left: 10px !important;">
                                @endif
                                @endif
                            </p>
                        </div>
                    </div>
                    <div class="info paras">
                        <p style="margin-top: 16px; margin-left: 22px;width: 161px">No of Sku's:</p>
                        <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">
                            <p>{{ @$detail->no_of_qty ?? 1 }}
                            </p>
                        </div>
                    </div>
                    <div class="info paras">
                        <p style="margin-top: 16px; margin-left: 22px;width: 161px">{{ quoteTurnaroundTimeLabel(@$detail->ups_service) }}:</p>
                        <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">
                            <p>{{ $detail->time }} (*T&C Applies)
                            </p>
                        </div>
                    </div>
                    <div class="info paras">
                        <p style="margin-top: 16px; margin-left: 22px;width: 161px">Shipping :</p>
                        <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">

                            @if (@$detail->ups_service == 5 || @$detail->ups_service == 10)
                                @php
                                    $shipmentService = \App\UpsShipmentService::find(@$detail->ups_service);
                                @endphp

                                <p>{{ @$shipmentService->service }}</p>
                            @elseif(@$detail->shipping == 'FREE SHIPPING (Your order is eligible for free shipping)')
                                <p>DAP (Delivered At Place)</p>
                            @else
                                <p>DAP (Delivered At Place)</p>
                            @endif
                        </div>
                    </div>
                    <div class="info paras">
                        <p style="margin-top: 16px; margin-left: 22px;width: 161px">Stock:</p>
                        <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">
                            <p> {{ @$detail->material->product_name }}
                            </p>
                        </div>
                    </div>
                    <div class="info paras">
                        <p style="margin-top: 16px; margin-left: 22px;width: 161px">Finished Size:</p>

                        @php
                            $data = json_decode($detail->dimension);
                        @endphp

                        <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">
                            @if ($data)
                                <p>
                                    @foreach ($data as $key1 => $dt)
                                        {{ round($dt, 4) . ' Inch' }} @if (count($data) - 1 > $key1)
                                            ×
                                        @endif
                                    @endforeach
                                </p>
                            @else
                                <p></p>
                            @endif
                        </div>
                    </div>


                    <div class="info paras" style="line-height: 20px !important;">
                        <p style="margin-top: 16px; margin-left: 22px;width: 161px">Finishing:</p>
                        <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">
                            <p class="text-uppercase">
                                {{ $detail->finishes_data }}
                        </div>
                    </div>

                    <div class="info paras" style="line-height: 20px !important;">
                        <p style="margin-top: 16px; margin-left: 22px;width: 161px">Extra Finishes:</p>
                        <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">
                            <p class="text-uppercase">
                                {{ @$detail->extra_finishes_data }}
                        </div>
                    </div>
                    <div class="info paras">
                        <p style="margin-top: 16px; margin-left: 22px;width: 161px">Representative:</p>
                        <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">
                            <p> {{ @$order_taking->sale_represent->name }}
                            </p>
                        </div>
                    </div>
                    @php

                        $product_cost = json_decode($detail->product_cost_per_kg) ?? [0, 0, 0];
                        $selected_tier = json_decode($detail->selected_tier) ?? [1, 2, 3];
                        $calculatedUnitPrices = $suggestedUnitPrice = $finalUnitPrices = $estimateTotals = $quantities = $wps = $referralUniPrice = $creditUnitPrice = [];

                        for ($i = 1; $i <= 3; $i++) {
                            $columnActualCost = 'actual_cost' . $i;
                            $unitCostColumn = 'unit_cost' . $i;
                            $finalUnitPriceColumn = 'final_unit_price' . $i;
                            $priceColumn = 'price' . $i;
                            $finalPriceColumn = 'final_price' . $i;
                            $skuQtyColumn = 'sku_qty' . $i;

                            $calculatedUnitPrices[] = [
                                'current' => $detail->$columnActualCost,
                                'previous' => null,
                            ];
                            $suggestedUnitPrice[] = [
                                'current' => $detail->$unitCostColumn,
                                'previous' => null,
                            ];

                            $finalUnitPrices[] = [
                                'current' => $detail->$finalUnitPriceColumn ?? $detail->$unitCostColumn,
                                'previous' => null,
                            ];
                            $estimateTotals[] = [
                                'current' => $detail->$finalPriceColumn ?? $detail->$priceColumn,
                                'previous' => null,
                            ];

                            $quantities[] = [
                                'current' => array_sum(json_decode($detail->$skuQtyColumn)),
                                'previous' => null,
                            ];
                            $wps[] = [
                                'current' => $product_cost[$i - 1] ? round($product_cost[$i - 1], 2) : '',
                                'previous' => null,
                            ];
                            $referralUniPrice[] = [
                                'current' => 0,
                                'previous' => 0,
                            ];
                            $creditUnitPrice[] = [
                                'current' => 0,
                                'previous' => 0,
                            ];
                        }

                        if (@$_REQUEST['dubug'] == 'true') {
                            if ($referral) {
                                $current = $detail->referral_unitprice
                                    ? json_decode($detail->referral_unitprice)
                                    : null;
                                if ($current) {
                                    $referralUniPrice = [
                                        ['current' => $current[0], 'previous' => null],
                                        ['current' => $current[1], 'previous' => null],
                                        ['current' => $current[2], 'previous' => null],
                                    ];
                                }
                            }

                            if ($credit) {
                                $current = $detail->credit_unitprice ? json_decode($detail->credit_unitprice) : null;
                                if ($current) {
                                    $creditUnitPrice = [
                                        ['current' => $current[0], 'previous' => null],
                                        ['current' => $current[1], 'previous' => null],
                                        ['current' => $current[2], 'previous' => null],
                                    ];
                                }
                            }
                        }

                        // Get estimate tier for this detail if estimate exists
                        $estimateTierForDetail = null;
                        if (@$_REQUEST['version'] && checkUserRoles('admin')) {
                            $estimate = \App\Models\UsEstimateInvoice::with('estimate_detail')
                                ->where('po_num', $order_taking->id)
                                ->where('invoice_type', 0)
                                ->where('status', '!=', 1)
                                ->orderBy('id', 'DESC')
                                ->first();
                            if ($estimate && $estimate->estimate_detail) {
                                $estimateDetail = $estimate->estimate_detail
                                    ->where('query_detail_id', $detailId)
                                    ->first();
                                if ($estimateDetail && $estimateDetail->selectedtier) {
                                    $estimateTierForDetail = $estimateDetail->selectedtier;
                                }
                            }
                        }

                        $calculationData = [
                            'calculatedUnitPrices' => $calculatedUnitPrices,
                            'suggestedUnitPrice' => $suggestedUnitPrice,
                            'referralUniPrice' => $referralUniPrice,
                            'creditUnitPrice' => $creditUnitPrice,
                            'finalUnitPrices' => $finalUnitPrices,
                            'estimateTotals' => $estimateTotals,
                            'quantities' => $quantities,
                            'wps' => $wps,
                            'is_referral' => @$order_taking->referral_charge,
                            'is_credit' => @$order_taking->credit_charge,
                            'selected_tier' => $selected_tier,
                            'estimate_tier' => $estimateTierForDetail,
                            'country' => @$detail->usCustomerOrder->country,
                            'has_linked_quote' => (bool) @$detail->has_linked_quote,
                        ];
                        //
                    @endphp
                    @include('vendor.voyager.query-to-quotation.calculation-table')
                    <div class="line-a " style="margin-top: 56px">
                        <div>
                            @php

                                $url =
                                    'https://erp.print247.us/admin/us-customer-order-latests/calculate_price/' .
                                    $order_taking->id;
                                $audit = App\Audit::where('auditable_type', 'App\Models\UsCustomerOrderLastest')
                                    ->where('auditable_id', $order_taking->id)
                                    ->where('url', $url)
                                    ->get()
                                    ->last();
                                $quoteBy = @$detail->quote_by ? $detail->quote_by : ($audit ? $audit->user_id : null);
                                $signature = $quoteBy == 1 ? 'H.E' : ($quoteBy == 17 ? 'S M.' : 'S M');
                            @endphp
                            <div style="border-bottom: 2px solid black; width: 126%;font-family: Brush Script MT;">
                                {{ $signature }}</div>
                            <p>Authorized By</p>
                        </div>
                        <div>
                            <div style="border-bottom: 2px solid black; width: 136%;">
                                {{ date('m-d-Y', strtotime($order_taking->job_date)) }}</div>
                            <p>Date</p>
                        </div>
                    </div>


                </div>

            </div>
            <div class="header">
                <div>
                    <h1>QUOTE</h1>
                    @if ($usaMemberLogoImagePath || $bbbMemberLogoImagePath)
                        <div style="position: absolute; margin-top: -280px; margin-left: 33px;">
                            @if ($usaMemberLogoImagePath)
                                <img src="{{ $usaMemberLogoImagePath }}" style="width: 100px;">
                            @endif
                            @if ($bbbMemberLogoImagePath)
                                <br>
                                <img src="{{ $bbbMemberLogoImagePath }}" style="width: 100px;">
                            @endif
                        </div>
                    @endif
                </div>
            </div>
            <div>

            </div>
        </div>
    </div>
@endforeach
