@extends('voyager::master')

@section('page_title', 'QR Code Generator')

@section('page_header')
    <div class="container-fluid">
        <h1 class="page-title">
            <i class="voyager-paper-plane"></i> QR Code Generator
        </h1>
    </div>
@stop

@section('content')
    <div class="page-content container-fluid">
        @include('voyager::alerts')

        <!-- Search Section -->
        <div class="row" style="margin-bottom: 10px;">
            <div class="col-md-12">
                <div class="panel panel-bordered"
                    style="border-radius: 15px; border: none; box-shadow: 0 4px 20px rgba(0,0,0,0.05); overflow: hidden;">
                    <div class="panel-body" style="padding: 15px 25px; background: #ffffff;">
                        <div class="row" style="display: flex; align-items: center; flex-wrap: wrap; gap: 10px;">
                            <div class="col-md-9" style="flex: 1;">
                                <div class="input-group"
                                    style="width: 100%; display: flex; border: 2px solid #f1f5f9; border-radius: 14px; overflow: hidden; transition: all 0.3s ease;">
                                    <span class="input-group-addon"
                                        style="background: #f8fafc; border: none; display: flex; align-items: center; padding: 0 18px;">
                                        <i class="voyager-search" style="color: #64748b; font-size: 18px;"></i>
                                    </span>
                                    <input type="text" id="order-search-input" class="form-control"
                                        placeholder="Enter Order Number to search (e.g. 11174)..."
                                        value="{{ $order_ref ?? '' }}"
                                        style="height: 50px; border: none; box-shadow: none; font-size: 16px; width: 100%; font-weight: 500;">
                                </div>
                            </div>
                            <div class="col-md-3" style="width: 180px;">
                                <button id="search-order-btn" class="btn btn-primary"
                                    style="height: 54px; border-radius: 14px; width: 100%; font-weight: 800; background: linear-gradient(135deg, #1e3a8a 0%, #1e40af 100%); border: none; box-shadow: 0 4px 12px rgba(30, 58, 138, 0.2); font-size: 15px; transition: all 0.3s; margin: 0; display: flex; align-items: center; justify-content: center; gap: 8px;">
                                    <i class="voyager-search"></i> SEARCH
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div id="order-content-container" style="position: relative; min-height: 400px; transition: all 0.3s ease;">
        </div>
    </div>
@stop

@section('css')
    <style>
        .qr-tab-btn.active {
            background: #ffffff !important;
            color: #1e3a8a !important;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .type-btn {
            background: #f8fafc;
            border: 2px solid #f1f5f9;
            color: #64748b;
            transition: all 0.3s ease;
        }

        .type-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.05);
        }

        .type-btn.active {
            background: #ffffff !important;
            border-color: #3b82f6 !important;
            color: #1e3a8a !important;
            box-shadow: 0 20px 25px -5px rgba(59, 130, 246, 0.1) !important;
        }

        .type-btn.active .icon-circle {
            background: #3b82f6 !important;
            color: #ffffff !important;
            transform: scale(1.1);
        }

        .icon-circle {
            transition: all 0.3s ease;
        }

        .sku-row.disabled {
            opacity: 0.5;
            background: #f8fafc;
            pointer-events: none;
        }

        .sku-row {
            transition: all 0.2s;
        }

        .sku-row:hover {
            background: #f1f5f9 !important;
        }

        .qr-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 20px rgba(0, 0, 0, 0.06) !important;
            border-color: #3b82f6 !important;
        }

        .download-qr:hover {
            background: #1d4ed8 !important;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
        }

        #generate-btn:hover {
            transform: scale(1.02);
            box-shadow: 0 15px 20px -3px rgba(59, 130, 246, 0.4);
        }

        #generate-btn:active {
            transform: scale(0.98);
        }

        .form-control:focus {
            border-color: #3b82f6 !important;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1) !important;
        }

        #order-content-container.loading {
            opacity: 0.6;
            pointer-events: none;
            filter: blur(1px);
        }

        .qr-attachment-dropzone {
            border: 2px dashed #cbd5e1;
            border-radius: 18px;
            background: #f8fafc;
            padding: 28px 24px;
            text-align: center;
        }

        .qr-attachment-status {
            margin-top: 10px;
            font-size: 12px;
            color: #64748b;
            word-break: break-all;
        }

        .qr-attachment-status.is-success {
            color: #047857;
            font-weight: 600;
        }

        .qr-attachment-status.is-error {
            color: #dc2626;
        }

        /* Detail Grid Styles */
        .detail-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
        }

        @media (max-width: 991px) {
            .detail-grid {
                grid-template-columns: 1fr;
            }
        }

        .detail-card {
            background: #f8fafc;
            border-radius: 12px;
            padding: 15px;
            display: flex;
            align-items: center;
            border: 1px solid #f1f5f9;
            transition: all 0.3s ease;
        }

        .detail-card:hover {
            background: #ffffff;
            border-color: #e2e8f0;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        }

        .detail-card-icon {
            width: 42px;
            height: 42px;
            background: #eff6ff;
            color: #3b82f6;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            margin-right: 15px;
            flex-shrink: 0;
        }

        .detail-card-info {
            flex-grow: 1;
        }

        .detail-card-label {
            display: block;
            font-size: 11px;
            font-weight: 700;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 2px;
        }

        .detail-card-value {
            display: block;
            font-size: 14px;
            font-weight: 700;
            color: #1e293b;
            line-height: 1.2;
        }

        .input-group:focus-within {
            border-color: #3b82f6 !important;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1) !important;
        }
    </style>
@stop

@section('javascript')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcode-generator/1.4.4/qrcode.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script>
        $(document).ready(function() {
            let activeTab = 'order-qr';
            let activeType = 'link';

            function toggleOrderInputMode(type) {
                const isAttachment = type === 'attachment';
                $('#order-qr-text-group').toggle(!isAttachment);
                $('#order-qr-attachment-group').toggle(isAttachment);

                if (isAttachment) {
                    $('#data-label').text('Attachment File');
                    $('#order-qr-help-text').text('Upload a file — the Firebase download URL will be sent in the QR request.');
                } else if (type === 'text') {
                    $('#data-label').text('Custom Text');
                    $('#order-qr-help-text').text('This text will be encoded into your QR code.');
                } else {
                    $('#data-label').text('Target Website Address');
                    $('#order-qr-help-text').text('This URL will be dynamically generated into your QR code.');
                }
            }

            function toggleSkuRowInput($row, type) {
                const isAttachment = type === 'attachment';
                $row.find('.sku-data-input').toggle(!isAttachment);
                $row.find('.sku-attachment-uploader').toggle(isAttachment);
            }

            function getSkuRowData($row) {
                const type = $row.find('.sku-type').val();
                if (type === 'attachment') {
                    return ($row.find('.sku-attachment-url').val() || '').trim();
                }
                return ($row.find('.sku-data-input').val() || '').trim();
            }

            function getOrderQrData() {
                if (activeType === 'attachment') {
                    return ($('#order-qr-attachment-url').val() || '').trim();
                }
                return ($('#order-qr-data').val() || '').trim();
            }

            function uploadAttachmentToFirebase(fileInput, $statusEl) {
                if (typeof uploadFileToFireBase !== 'function') {
                    const error = 'Firebase upload is not available on this page.';
                    if ($statusEl && $statusEl.length) {
                        $statusEl.removeClass('is-success').addClass('is-error').text(error);
                    }
                    return Promise.reject(new Error(error));
                }

                if ($statusEl && $statusEl.length) {
                    $statusEl.removeClass('is-success is-error').text('Uploading to Firebase...');
                }

                const $fireDiv = $(fileInput).closest('.fire');
                $fireDiv.find('#progressBar').show();

                return uploadFileToFireBase(fileInput).then(function(url) {
                    const finalUrl = Array.isArray(url) ? url[0] : url;
                    if ($statusEl && $statusEl.length) {
                        $statusEl.removeClass('is-error').addClass('is-success')
                            .text('Uploaded: ' + finalUrl);
                    }
                    $fireDiv.find('#progressBar').hide();
                    return finalUrl;
                }).catch(function(error) {
                    if ($statusEl && $statusEl.length) {
                        $statusEl.removeClass('is-success').addClass('is-error')
                            .text(error?.message || 'Upload failed.');
                    }
                    $fireDiv.find('#progressBar').hide();
                    throw error;
                });
            }

            function initializeEvents() {
                // Re-bind all events because the content is replaced via AJAX
                $('.qr-tab-btn').off('click').on('click', function() {
                    if ($(this).hasClass('active')) return;

                    $('.qr-tab-btn').removeClass('active').css('background', 'transparent').css('color',
                        '#64748b');
                    $(this).addClass('active').css('background', 'white').css('color', '#1e3a8a');

                    activeTab = $(this).data('target');
                    $('.tab-panel').hide();
                    $('#' + activeTab + '-panel').show();
                });

                $('.type-btn').off('click').on('click', function() {
                    $('.type-btn').removeClass('active');
                    $(this).addClass('active');
                    activeType = $(this).data('type');

                    let placeholder = 'https://example.com';
                    let iconClass = 'voyager-world';

                    if (activeType === 'text') {
                        placeholder = 'Enter your custom text here...';
                        iconClass = 'voyager-character';
                    }

                    $('#order-qr-data').attr('placeholder', placeholder);
                    $('#input-icon').attr('class', iconClass);
                    toggleOrderInputMode(activeType);
                });

                $(document).off('change.qrAttachment', '#order-qr-file').on('change.qrAttachment', '#order-qr-file', function(e) {
                    if (!e.target.files || !e.target.files.length) {
                        return;
                    }
                    uploadAttachmentToFirebase(e.target, $('#order-qr-attachment-status'));
                });

                $(document).off('change.qrSkuAttachment', '.sku-attachment-file').on('change.qrSkuAttachment', '.sku-attachment-file', function(e) {
                    if (!e.target.files || !e.target.files.length) {
                        return;
                    }
                    const $row = $(this).closest('.sku-row');
                    uploadAttachmentToFirebase(e.target, $row.find('.sku-attachment-status')).then(function(url) {
                        if ($('#same-for-all').is(':checked')) {
                            syncSkuInputs();
                        }
                    });
                });

                $(document).off('change.qrSkuType', '.sku-type').on('change.qrSkuType', '.sku-type', function() {
                    const $row = $(this).closest('.sku-row');
                    toggleSkuRowInput($row, $(this).val());
                    if ($('#same-for-all').is(':checked') && $row.is(':first')) {
                        syncSkuInputs();
                    }
                });

                $('#same-for-all').off('change').on('change', function() {
                    if ($(this).is(':checked')) {
                        $('.sku-row').not(':first').addClass('disabled');
                        syncSkuInputs();
                    } else {
                        $('.sku-row').removeClass('disabled');
                    }
                });

                function syncSkuInputs() {
                    if ($('#same-for-all').is(':checked')) {
                        const $firstRow = $('.sku-row').first();
                        const firstType = $firstRow.find('.sku-type').val();
                        const firstData = getSkuRowData($firstRow);
                        const firstAttachmentUrl = $firstRow.find('.sku-attachment-url').val();

                        $('.sku-row').not(':first').each(function() {
                            const $row = $(this);
                            $row.find('.sku-type').val(firstType);
                            toggleSkuRowInput($row, firstType);
                            if (firstType === 'attachment') {
                                $row.find('.sku-attachment-url').val(firstAttachmentUrl);
                                $row.find('.sku-attachment-status')
                                    .toggleClass('is-success', !!firstAttachmentUrl)
                                    .text(firstAttachmentUrl ? 'Using shared Firebase link' : '');
                            } else {
                                $row.find('.sku-data-input').val(firstData);
                            }
                        });
                    }
                }

                $('.sku-type').first().off('change').on('change', syncSkuInputs);
                $('.sku-data-input').first().off('input').on('input', syncSkuInputs);

                $('.sku-row').each(function() {
                    toggleSkuRowInput($(this), $(this).find('.sku-type').val());
                });
                toggleOrderInputMode(activeType);

                $('#generate-btn').off('click').on('click', function() {
                    const $btn = $(this);
                    let codes = [];
                    let customerId = $('#current-customer-id').val();
                    let orderId = $('#current-order-id').val();
                    let encryptedOrderId = generateEncryptedId(orderId);

                    function submitCodes() {
                        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> SAVING...');

                        $.ajax({
                            url: `/admin/dynamic-qr-codes`,
                            method: "POST",
                            data: JSON.stringify({
                                order_id: $('#current-real-id').val(),
                                order_no: $('#order-search-input').val(),
                                qr_mode: activeTab.replace('-qr', '_wise'),
                                codes: codes
                            }),
                            contentType: "application/json",
                            headers: {
                                'X-CSRF-TOKEN': "{{ csrf_token() }}"
                            },
                            success: function(response) {
                                if (response.success) {
                                    toastr.success('QR codes generated successfully!');
                                    $('#search-order-btn').click();
                                } else {
                                    toastr.error(response.message);
                                    $btn.prop('disabled', false).html('<i class="voyager-paper-plane"></i> GENERATE NOW');
                                }
                            },
                            error: function(xhr) {
                                toastr.error(xhr.responseJSON?.message || 'Error generating QR codes');
                                $btn.prop('disabled', false).html('<i class="voyager-paper-plane"></i> GENERATE NOW');
                            }
                        });
                    }

                    if (activeTab === 'order-qr') {
                        const data = getOrderQrData();
                        if (!data) {
                            toastr.error(activeType === 'attachment'
                                ? 'Please upload an attachment file first'
                                : 'Please enter QR code content');
                            return;
                        }
                        codes.push({
                            customer_id: customerId,
                            order_id: orderId,
                            encrypted_order_id: encryptedOrderId,
                            qr_type: activeType,
                            qr_data: data
                        });
                        submitCodes();
                        return;
                    }

                    let allFilled = true;
                    $('.sku-row').each(function() {
                        const $row = $(this);
                        const skuId = $row.data('sku-id');
                        const type = $row.find('.sku-type').val();
                        const data = getSkuRowData($row);
                        if (!data) {
                            allFilled = false;
                        }
                        codes.push({
                            customer_id: customerId,
                            order_id: orderId,
                            encrypted_order_id: encryptedOrderId,
                            qr_type: type,
                            qr_data: data,
                            sku_id: skuId,
                            encrypted_sku_id: generateEncryptedId(skuId)
                        });
                    });

                    if (!allFilled) {
                        toastr.error('Please fill in content for all SKUs (upload attachments where required)');
                        return;
                    }

                    submitCodes();
                });

                $('.download-qr').off('click').on('click', function() {
                    let targetId = $(this).data('target');
                    let filename = $(this).data('filename') || 'QR_Code.png';
                    let canvas = $('#' + targetId).find('canvas')[0];
                    if (canvas) {
                        let link = document.createElement('a');
                        link.download = filename;
                        link.href = canvas.toDataURL("image/png");
                        link.click();
                    }
                });

                function sanitizeZipFileName(name) {
                    return String(name || 'QR')
                        .replace(/[\/\\?%*:|"<>]/g, '-')
                        .replace(/\s+/g, ' ')
                        .trim();
                }

                function canvasToBlob(canvas) {
                    return new Promise(function(resolve, reject) {
                        if (!canvas || typeof canvas.toBlob !== 'function') {
                            reject(new Error('QR canvas not found'));
                            return;
                        }
                        canvas.toBlob(function(blob) {
                            if (blob) {
                                resolve(blob);
                            } else {
                                reject(new Error('Failed to create PNG'));
                            }
                        }, 'image/png');
                    });
                }

                $('#download-all-sku-qr-btn').off('click').on('click', async function() {
                    const $btn = $(this);
                    if (typeof JSZip === 'undefined') {
                        toastr.error('ZIP library not loaded. Please refresh and try again.');
                        return;
                    }

                    const $skuCards = $('#generated-view .qr-card[data-sku-id]').filter(function() {
                        return $(this).attr('data-sku-id');
                    });

                    if (!$skuCards.length) {
                        toastr.error('No SKU QR codes found to download');
                        return;
                    }

                    const originalHtml = $btn.html();
                    $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> PREPARING ZIP...');

                    try {
                        const zip = new JSZip();
                        const folder = zip.folder('sku-qrs');
                        const usedNames = {};

                        for (let i = 0; i < $skuCards.length; i++) {
                            const $card = $($skuCards[i]);
                            const skuId = $card.attr('data-sku-id');
                            const skuName = $card.attr('data-sku-name') || 'N/A';
                            let fileName = sanitizeZipFileName(
                                $card.attr('data-zip-filename') || (skuId + ' - ' + skuName + '.png')
                            );
                            if (!/\.png$/i.test(fileName)) {
                                fileName += '.png';
                            }

                            // Avoid duplicate filenames inside the zip
                            const baseKey = fileName.toLowerCase();
                            if (usedNames[baseKey]) {
                                usedNames[baseKey] += 1;
                                fileName = fileName.replace(/\.png$/i, '_' + usedNames[baseKey] + '.png');
                            } else {
                                usedNames[baseKey] = 1;
                            }

                            const canvas = $card.find('.qr-display canvas')[0];
                            const blob = await canvasToBlob(canvas);
                            folder.file(fileName, blob);
                        }

                        const orderRef = sanitizeZipFileName($btn.data('order-ref') || 'order');
                        const content = await zip.generateAsync({
                            type: 'blob',
                            compression: 'DEFLATE'
                        });

                        const url = URL.createObjectURL(content);
                        const link = document.createElement('a');
                        link.href = url;
                        link.download = orderRef + '_sku_qrs.zip';
                        document.body.appendChild(link);
                        link.click();
                        document.body.removeChild(link);
                        URL.revokeObjectURL(url);

                        toastr.success('ZIP downloaded with ' + $skuCards.length + ' SKU QR image(s)');
                    } catch (error) {
                        console.error(error);
                        toastr.error(error.message || 'Failed to create ZIP file');
                    } finally {
                        $btn.prop('disabled', false).html(originalHtml);
                    }
                });

                $('.copy-qr').off('click').on('click', function() {
                    let targetId = $(this).data('target');
                    let canvas = $('#' + targetId).find('canvas')[0];
                    if (canvas) {
                        canvas.toBlob(function(blob) {
                            const item = new ClipboardItem({ "image/png": blob });
                            navigator.clipboard.write([item]).then(function() {
                                toastr.success('QR Code copied to clipboard!');
                            }, function(err) {
                                toastr.error('Failed to copy QR code');
                            });
                        });
                    }
                });

                $('.download-svg').off('click').on('click', function() {
                    let content = $(this).data('content');
                    let filename = $(this).data('filename') || 'QR_Code.svg';
                    
                    // Using qrcode-generator library
                    let qr = qrcode(0, 'H');
                    qr.addData(content);
                    qr.make();
                    let svgTag = qr.createSvgTag(5, 10); // cell size, margin
                    
                    let blob = new Blob([svgTag], {type: 'image/svg+xml'});
                    let url = URL.createObjectURL(blob);
                    let link = document.createElement('a');
                    link.href = url;
                    link.download = filename;
                    link.click();
                    URL.revokeObjectURL(url);
                });

                $('#delete-qrs-btn').off('click').on('click', function() {
                    if (confirm(
                            'Are you sure you want to delete all generated QR codes for this order? This action cannot be undone.'
                        )) {
                        $(this).prop('disabled', true).html(
                            '<i class="fa fa-spinner fa-spin"></i> DELETING...');

                        $.ajax({
                            url: "{{ url('admin/dynamic-qr-codes/qr-code/destroy') }}/" + $(
                                '#current-real-id').val(),
                            method: "DELETE",
                            headers: {
                                'X-CSRF-TOKEN': "{{ csrf_token() }}"
                            },
                            success: function(response) {
                                if (response.success) {
                                    toastr.success('QR codes deleted successfully');
                                    $('#search-order-btn').click();
                                } else {
                                    toastr.error(response.message);
                                    $('#delete-qrs-btn').prop('disabled', false).html(
                                        '<i class="voyager-trash"></i> DELETE & REGENERATE'
                                    );
                                }
                            },
                            error: function(xhr) {
                                toastr.error(xhr.responseJSON?.message ||
                                    'Error deleting QR codes');
                                $('#delete-qrs-btn').prop('disabled', false).html(
                                    '<i class="voyager-trash"></i> DELETE & REGENERATE');
                            }
                        });
                    }
                });

                // Initialize QR Codes
                $('.qr-display').each(function() {
                    let id = $(this).attr('id');
                    let container = document.getElementById(id);
                    if (container && container.innerHTML === "") {
                        // Extract IDs from card siblings/parents
                        let card = $(this).closest('.qr-card');
                        let contentText = card.find('div[style*="word-break: break-all"]').text()
                            .trim();

                        new QRCode(container, {
                            text: contentText,
                            width: 120,
                            height: 120,
                            colorDark: "#1e293b",
                            colorLight: "#f8fafc",
                            correctLevel: QRCode.CorrectLevel.H
                        });
                    }
                });
            }

            function generateEncryptedId(id) {
                let idStr = String(id);
                let chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
                let random = '';
                for (let i = 0; i < 5; i++) {
                    random += chars.charAt(Math.floor(Math.random() * chars.length));
                }
                if (idStr.length >= 3) {
                    return idStr.substring(0, 3) + random + idStr.substring(3);
                }
                return idStr + random;
            }

            // Search logic
            $('#search-order-btn').click(function() {
                let orderNo = $('#order-search-input').val();
                if (!orderNo) {
                    // If no input, but we're reloading current, use current ref
                    orderNo = $('#current-order-id').val();
                }

                if (!orderNo) {
                    toastr.warning('Please enter an order number');
                    return;
                }

                $(this).prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> SEARCHING...');
                $('#order-content-container').addClass('loading');
                let url = `/admin/dynamic-qr-codes/${orderNo}?type=ref`;

                //add all existing additional param to the url form current url
                let currentUrl = window.location.href;
                let currentUrlParams = new URL(currentUrl).searchParams;
                currentUrlParams.forEach((value, key) => {
                    if (key !== 'type') {
                        url += `&${key}=${value}`;
                    }
                });


                $.ajax({
                    url: url,
                    method: "GET",
                    success: function(response) {
                        if (response.success) {
                            $('#order-content-container').html(response.html).removeClass(
                                'loading');

                            // Get canonical data from the loaded partial
                            let newOrderRef = $('#current-order-ref').val();
                            let newSerial = $('#current-serial').val();

                            if (newOrderRef) $('#order-search-input').val(newOrderRef);

                            initializeEvents();
                            toastr.success('Order found and loaded');

                            // Update URL without reload to reflect current order
                            if (newSerial) {
                                window.history.pushState({}, '',
                                    "{{ url('admin/dynamic-qr-codes') }}/" + newSerial);
                            }
                        }
                    },
                    error: function(xhr) {
                        toastr.error(xhr.responseJSON?.message || 'Order not found');
                        $('#order-search-input').addClass('animate__animated animate__shakeX');
                        setTimeout(() => $('#order-search-input').removeClass(
                            'animate__animated animate__shakeX'), 500);
                    },
                    complete: function() {
                        $('#search-order-btn').prop('disabled', false).html(
                            '<i class="voyager-search"></i> SEARCH');
                        $('#order-content-container').removeClass('loading');
                    }
                });
            });

            $('#order-search-input').keypress(function(e) {
                if (e.which == 13) {
                    $('#search-order-btn').click();
                }
            });

            // Initial call
            initializeEvents();

            // Auto-trigger search if order_ref is provided on page load
            if ($('#order-search-input').val()) {
                $('#search-order-btn').click();
            }
        });
    </script>
@stop
