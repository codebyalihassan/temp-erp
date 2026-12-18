@once
<div class="modal fade project-attachment-preview-modal" id="projectAttachmentPreviewModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content project-attachment-preview-content">
            <div class="modal-header project-attachment-preview-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title" id="projectAttachmentPreviewTitle">Attachment Preview</h4>
            </div>
            <div class="modal-body project-attachment-preview-body" id="projectAttachmentPreviewBody"></div>
        </div>
    </div>
</div>

<style>
    .project-attachments-card {
        background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 20px;
        box-shadow: 0 10px 30px rgba(15, 23, 42, 0.06);
    }

    .project-attachments-toggle {
        width: 100%;
        border: none;
        background: transparent;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        padding: 0;
        margin-bottom: 0;
        text-align: left;
        cursor: pointer;
    }

    .project-attachments-toggle-left {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .project-attachments-toggle-title {
        font-size: 18px;
        font-weight: 700;
        color: #0f172a;
    }

    .project-attachments-chevron {
        color: #64748b;
        transition: transform 0.2s ease;
    }

    .project-attachments-wrap.is-expanded .project-attachments-chevron {
        transform: rotate(180deg);
    }

    /* CSS-driven collapse — works even before JS / after AJAX inject */
    .project-attachments-wrap.is-collapsed > .project-attachments-card > .project-attachments-body {
        display: none !important;
    }

    .project-attachments-wrap.is-expanded > .project-attachments-card > .project-attachments-body {
        display: block;
        margin-top: 16px;
    }

    .project-attachments-subtitle {
        margin: 0 0 16px;
        color: #64748b;
        font-size: 13px;
    }

    .project-attachments-new-badge {
        background: #fef3c7;
        color: #b45309;
        border: 1px solid #fcd34d;
        border-radius: 999px;
        padding: 4px 10px;
        font-size: 11px;
        font-weight: 700;
    }

    .project-attachment-item.is-new {
        border-color: #f59e0b;
        box-shadow: 0 0 0 1px rgba(245, 158, 11, 0.15);
    }

    .project-attachment-new-label {
        display: inline-block;
        margin-top: 6px;
        margin-left: 6px;
        font-size: 10px;
        font-weight: 700;
        color: #b45309;
        background: #fef3c7;
        border-radius: 999px;
        padding: 2px 8px;
    }

    .project-attachment-item.is-viewed.is-new {
        border-color: #86efac;
        box-shadow: 0 0 0 1px rgba(34, 197, 94, 0.15);
    }

    #projectAttachmentPreviewModal.project-attachment-preview-modal {
        z-index: 10060 !important;
        text-align: center;
        padding: 0 !important;
    }

    #projectAttachmentPreviewModal.project-attachment-preview-modal::before {
        content: '';
        display: inline-block;
        height: 100%;
        vertical-align: middle;
        margin-right: -4px;
    }

    #projectAttachmentPreviewModal .modal-dialog {
        display: inline-block;
        text-align: left;
        vertical-align: middle;
        max-width: 900px;
        width: calc(100% - 32px);
        margin: 20px auto !important;
        position: relative !important;
        left: auto !important;
        top: auto !important;
        right: auto !important;
        transform: none !important;
    }

    #projectAttachmentPreviewModal .project-attachment-preview-content {
        border-radius: 16px;
        overflow: hidden;
        border: none;
        box-shadow: 0 24px 60px rgba(15, 23, 42, 0.35);
    }

    #projectAttachmentPreviewModal .project-attachment-preview-header {
        background: #0f172a;
        color: #fff;
        border-bottom: none;
    }

    #projectAttachmentPreviewModal .project-attachment-preview-header .close {
        color: #fff;
        opacity: 1;
        text-shadow: none;
    }

    #projectAttachmentPreviewModal .project-attachment-preview-body {
        padding: 0;
        background: #0b1220;
        min-height: 320px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    #projectAttachmentPreviewBody img,
    #projectAttachmentPreviewBody video {
        max-width: 100%;
        max-height: 75vh;
        display: block;
        margin: 0 auto;
    }

    .project-attachments-count {
        background: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
        border-radius: 999px;
        padding: 6px 12px;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
    }

    .project-attachments-dropzone {
        position: relative;
        border: 2px dashed #cbd5e1;
        border-radius: 14px;
        background: #f8fafc;
        transition: all 0.2s ease;
        margin-bottom: 18px;
        overflow: hidden;
    }

    .project-attachments-dropzone:hover,
    .project-attachments-dropzone.is-dragover {
        border-color: #3b82f6;
        background: #eff6ff;
    }

    .project-attachments-file-input {
        position: absolute;
        inset: 0;
        opacity: 0;
        cursor: pointer;
        z-index: 2;
    }

    .project-attachments-dropzone-inner {
        display: flex;
        align-items: center;
        gap: 16px;
        padding: 22px 24px;
        pointer-events: none;
    }

    .project-attachments-dropzone-icon {
        width: 56px;
        height: 56px;
        border-radius: 14px;
        background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        flex-shrink: 0;
    }

    .project-attachments-dropzone-text {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .project-attachments-dropzone-text strong {
        color: #0f172a;
        font-size: 15px;
    }

    .project-attachments-dropzone-text span {
        color: #64748b;
        font-size: 13px;
    }

    .project-attachments-progress {
        width: calc(100% - 32px);
        margin: 0 16px 16px;
        height: 8px;
        border-radius: 999px;
    }

    .project-attachments-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
        gap: 14px;
    }

    .project-attachment-item {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        min-height: 220px;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        cursor: pointer;
    }

    .project-attachment-item:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 24px rgba(15, 23, 42, 0.08);
    }

    .project-attachment-preview {
        height: 130px;
        background: #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
    }

    .project-attachment-preview img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .project-attachment-file-icon {
        width: 64px;
        height: 64px;
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 28px;
        color: #fff;
    }

    .project-attachment-file-icon.pdf {
        background: linear-gradient(135deg, #ef4444 0%, #b91c1c 100%);
    }

    .project-attachment-file-icon.video {
        background: linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%);
    }

    .project-attachment-file-icon.file {
        background: linear-gradient(135deg, #64748b 0%, #334155 100%);
    }

    .project-attachment-meta {
        padding: 12px 14px 8px;
        flex: 1;
    }

    .project-attachment-name {
        display: block;
        font-size: 13px;
        font-weight: 700;
        color: #0f172a;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .project-attachment-type {
        display: inline-block;
        margin-top: 6px;
        font-size: 11px;
        font-weight: 700;
        color: #475569;
        background: #f1f5f9;
        border-radius: 999px;
        padding: 3px 8px;
    }

    .project-attachment-actions {
        display: flex;
        gap: 8px;
        padding: 0 14px 14px;
    }

    .project-attachments-empty {
        grid-column: 1 / -1;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        padding: 28px 16px;
        border: 1px dashed #cbd5e1;
        border-radius: 12px;
        color: #64748b;
        background: #f8fafc;
    }

    .project-attachments-wrap.is-uploading .project-attachments-dropzone {
        border-color: #3b82f6;
        background: #eff6ff;
    }

    body.project-attachments-uploading button.save[name="save_type"][value="save"],
    body.project-attachments-uploading button.save[name="save_type"][value="save_and_proceed"] {
        opacity: 0.65;
        cursor: not-allowed;
    }

    /*
     * Attachments are independent of the collapsible pricing rows. Keep the
     * component visible when Voyager switches to its compact layout (phones
     * using "Desktop site" commonly report a viewport around 980px).
     */
    .project-attachments-wrap {
        display: block !important;
        visibility: visible !important;
        opacity: 1 !important;
        width: 100% !important;
        float: none !important;
        clear: both;
    }

    @media (max-width: 991px) {
        .project-attachments-wrap {
            padding-right: 8px;
            padding-left: 8px;
        }

        .project-attachments-card {
            padding: 14px;
            border-radius: 12px;
        }

        .project-attachments-toggle {
            align-items: flex-start;
        }

        .project-attachments-toggle-left {
            min-width: 0;
        }

        .project-attachments-grid {
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        }

        .project-attachment-preview img {
            display: block !important;
            visibility: visible !important;
            opacity: 1 !important;
        }
    }

    @media (max-width: 768px) {
        .project-attachments-grid {
            grid-template-columns: 1fr !important;
        }

        .project-attachment-item {
            min-height: 0;
        }

        .project-attachment-actions .btn {
            min-height: 40px;
            min-width: 72px;
            padding: 8px 12px;
            font-size: 12px;
        }

        #projectAttachmentPreviewModal.project-attachment-preview-modal {
            z-index: 10060 !important;
            padding: 0 !important;
            text-align: left;
        }

        #projectAttachmentPreviewModal.project-attachment-preview-modal::before {
            display: none !important;
        }

        #projectAttachmentPreviewModal .modal-dialog {
            display: block !important;
            width: calc(100% - 16px) !important;
            max-width: 100% !important;
            margin: 12px auto !important;
            vertical-align: top;
            transform: none !important;
            left: auto !important;
            top: auto !important;
        }

        #projectAttachmentPreviewModal .project-attachment-preview-body {
            min-height: 200px;
            max-height: 70vh;
            overflow: auto;
            -webkit-overflow-scrolling: touch;
        }

        #projectAttachmentPreviewBody img,
        #projectAttachmentPreviewBody video {
            max-height: 65vh;
        }
    }
</style>

@push('javascript')
<script>
(function bootProjectAttachments(attempt) {
    attempt = attempt || 0;
    if (typeof window.jQuery === 'undefined') {
        if (attempt > 80) {
            console.error('Project attachments: jQuery not loaded.');
            return;
        }
        setTimeout(function () { bootProjectAttachments(attempt + 1); }, 50);
        return;
    }
    var $ = window.jQuery;
    function syncProjectAttachmentWrap($wrap) {
        const $toggle = $wrap.find('.project-attachments-toggle');
        if ($wrap.hasClass('is-expanded')) {
            $toggle.attr('aria-expanded', 'true');
        } else {
            $wrap.addClass('is-collapsed').removeClass('is-expanded');
            $toggle.attr('aria-expanded', 'false');
        }
    }

    window.syncProjectAttachmentCollapse = function ($scope) {
        const $wraps = ($scope && $scope.length)
            ? $scope.find('.project-attachments-wrap').addBack('.project-attachments-wrap')
            : $('.project-attachments-wrap');
        $wraps.each(function () {
            syncProjectAttachmentWrap($(this));
        });
    };

    if (window.__projectAttachmentsInitialized) {
        window.syncProjectAttachmentCollapse();
        return;
    }
    window.__projectAttachmentsInitialized = true;

    const $previewModal = $('#projectAttachmentPreviewModal');
    if ($previewModal.length && !$previewModal.parent().is('body')) {
        $previewModal.appendTo('body');
    }

    window.__projectAttachmentUploadCount = window.__projectAttachmentUploadCount || 0;

    function getAttachmentSubmitButtons() {
        return $('button.save[name="save_type"][value="save"], button.save[name="save_type"][value="save_and_proceed"]');
    }

    function beginAttachmentUpload() {
        window.__projectAttachmentUploadCount++;
        if (window.__projectAttachmentUploadCount === 1) {
            getAttachmentSubmitButtons().each(function () {
                const $btn = $(this);
                if ($btn.data('pre-upload-disabled') === undefined) {
                    $btn.data('pre-upload-disabled', $btn.prop('disabled'));
                }
                $btn.prop('disabled', true);
            });
            $('body').addClass('project-attachments-uploading');
        }
    }

    function endAttachmentUpload() {
        window.__projectAttachmentUploadCount = Math.max(0, window.__projectAttachmentUploadCount - 1);
        if (window.__projectAttachmentUploadCount === 0) {
            getAttachmentSubmitButtons().each(function () {
                const $btn = $(this);
                const wasDisabled = $btn.data('pre-upload-disabled');
                if (wasDisabled === false) {
                    $btn.prop('disabled', false);
                }
                $btn.removeData('pre-upload-disabled');
            });
            $('body').removeClass('project-attachments-uploading');
        }
    }

    document.addEventListener('submit', function (e) {
        if ((window.__projectAttachmentUploadCount || 0) <= 0) {
            return;
        }
        const form = e.target;
        if (!form || !form.querySelector) {
            return;
        }
        if ((form.id === 'edit_form' || form.id === 'myForm') && form.querySelector('.project-attachments-wrap')) {
            e.preventDefault();
            e.stopPropagation();
            toastr.warning('Please wait — attachments are still uploading.');
        }
    }, true);

    const monthNames = ["January", "February", "March", "April", "May", "June",
        "July", "August", "September", "October", "November", "December"
    ];

    function detectAttachmentType(file) {
        const mime = (file.type || '').toLowerCase();
        const name = (file.name || '').toLowerCase();

        if (mime.startsWith('image/') || /\.(jpg|jpeg|png|gif|webp|bmp|svg)$/.test(name)) {
            return 'image';
        }
        if (mime === 'application/pdf' || name.endsWith('.pdf')) {
            return 'pdf';
        }
        if (mime.startsWith('video/') || /\.(mp4|webm|mov|avi|mkv|m4v)$/.test(name)) {
            return 'video';
        }
        return 'file';
    }

    function escapeHtml(value) {
        return $('<div>').text(value || '').html();
    }

    function getAttachments($wrap) {
        try {
            return JSON.parse($wrap.find('.project-attachments-json').val() || '[]');
        } catch (e) {
            return [];
        }
    }

    function setAttachments($wrap, attachments) {
        $wrap.find('.project-attachments-json').val(JSON.stringify(attachments));
        $wrap.find('.project-attachments-count').text(attachments.length + ' file(s)');
        updateCollapseState($wrap, attachments.length);
    }

    function updateCollapseState($wrap, count) {
        const $toggle = $wrap.find('.project-attachments-toggle');
        if (count > 0) {
            $wrap.addClass('is-expanded').removeClass('is-collapsed');
            $toggle.attr('aria-expanded', 'true');
        } else {
            $wrap.addClass('is-collapsed').removeClass('is-expanded');
            $toggle.attr('aria-expanded', 'false');
        }
    }

    function getNewAttachmentIds($wrap) {
        try {
            return JSON.parse($wrap.attr('data-new-attachment-ids') || '[]').map(Number);
        } catch (e) {
            return [];
        }
    }

    function markPricingAttachmentViewed(attachmentId, $item) {
        if (!attachmentId) {
            return;
        }

        const $wrap = $item && $item.length ? $item.closest('.project-attachments-wrap') : null;
        if (!$wrap || String($wrap.attr('data-is-pricing-page')) !== '1') {
            return;
        }

        if (!window.__pricingViewedAttachmentIds) {
            window.__pricingViewedAttachmentIds = new Set();
        }

        window.__pricingViewedAttachmentIds.add(Number(attachmentId));

        const hidden = document.getElementById('pricing_viewed_attachment_ids');
        if (hidden) {
            hidden.value = JSON.stringify(Array.from(window.__pricingViewedAttachmentIds));
        }

        if ($item && $item.length) {
            $item.addClass('is-viewed');
            $item.find('.project-attachment-new-label').text('Viewed');
        }

        updatePricingNewBadges();
    }

    function updatePricingNewBadges() {
        let totalUnviewed = 0;

        $('.project-attachments-wrap[data-is-pricing-page="1"]').each(function () {
            const newIds = getNewAttachmentIds($(this));
            newIds.forEach(function (id) {
                if (!window.__pricingViewedAttachmentIds || !window.__pricingViewedAttachmentIds.has(Number(id))) {
                    totalUnviewed++;
                }
            });
        });

        if (typeof window.__pricingAttachmentGateUpdate === 'function') {
            window.__pricingAttachmentGateUpdate(totalUnviewed);
        }
    }

    window.hasUnviewedPricingAttachments = function () {
        if (!$('.project-attachments-wrap[data-is-pricing-page="1"]').length) {
            return false;
        }

        let unviewed = 0;
        $('.project-attachments-wrap[data-is-pricing-page="1"]').each(function () {
            const newIds = getNewAttachmentIds($(this));
            newIds.forEach(function (id) {
                if (!window.__pricingViewedAttachmentIds || !window.__pricingViewedAttachmentIds.has(Number(id))) {
                    unviewed++;
                }
            });
        });

        return unviewed > 0;
    };

    function openAttachmentPreview(url, type, name, attachmentId, $item) {
        if (!url || url === '#') {
            toastr.error('Attachment URL is missing.');
            return;
        }

        if (type === 'pdf' || type === 'file') {
            window.open(url, '_blank');
            markPricingAttachmentViewed(attachmentId, $item);
            return;
        }

        const $modal = $('#projectAttachmentPreviewModal');
        const $body = $('#projectAttachmentPreviewBody');
        const $title = $('#projectAttachmentPreviewTitle');

        $title.text(name || 'Attachment Preview');
        $body.empty();

        if (type === 'video') {
            $body.html('<video src="' + escapeHtml(url) + '" controls autoplay style="width:100%;max-height:75vh;"></video>');
        } else {
            $body.html('<img src="' + escapeHtml(url) + '" alt="' + escapeHtml(name) + '">');
        }

        $modal.modal('show');
        markPricingAttachmentViewed(attachmentId, $item);
    }

    function readItemPreviewData($el) {
        const $item = $el.closest('.project-attachment-item');
        const $btn = $el.closest('.project-attachment-view').length
            ? $el.closest('.project-attachment-view')
            : $item.find('.project-attachment-view').first();

        return {
            $item: $item,
            url: $btn.attr('data-url') || $item.attr('data-url') || '',
            type: $btn.attr('data-type') || $item.attr('data-type') || 'file',
            name: $btn.attr('data-name') || ($item.find('.project-attachment-name').attr('title') || ''),
            id: $btn.attr('data-id') || $item.attr('data-id') || ''
        };
    }

    function renderAttachmentCard(attachment, index, newIds) {
        const type = attachment.type || 'file';
        const name = escapeHtml(attachment.name || 'Attachment');
        const url = escapeHtml(attachment.url || '#');
        const attachmentId = attachment.id || '';
        const isNew = attachmentId && newIds.indexOf(Number(attachmentId)) !== -1;

        let preview = '';
        if (type === 'image') {
            preview = '<img src="' + url + '" alt="' + name + '">';
        } else if (type === 'video') {
            preview = '<div class="project-attachment-file-icon video"><i class="voyager-play"></i></div>';
        } else if (type === 'pdf') {
            preview = '<div class="project-attachment-file-icon pdf"><i class="voyager-file-text"></i></div>';
        } else {
            preview = '<div class="project-attachment-file-icon file"><i class="voyager-file"></i></div>';
        }

        return '' +
            '<div class="project-attachment-item ' + (isNew ? 'is-new' : '') + '" data-index="' + index + '" data-id="' + attachmentId + '" data-type="' + type + '" data-url="' + url + '">' +
                '<div class="project-attachment-preview">' + preview + '</div>' +
                '<div class="project-attachment-meta">' +
                    '<span class="project-attachment-name" title="' + name + '">' + name + '</span>' +
                    '<span class="project-attachment-type">' + type.toUpperCase() + '</span>' +
                    (isNew ? '<span class="project-attachment-new-label">New</span>' : '') +
                '</div>' +
                '<div class="project-attachment-actions">' +
                    '<button type="button" class="btn btn-xs btn-info project-attachment-view" data-url="' + url + '" data-type="' + type + '" data-name="' + name + '" data-id="' + attachmentId + '" title="View">' +
                        '<i class="voyager-eye"></i>' +
                    '</button>' +
                    '<button type="button" class="btn btn-xs btn-danger project-attachment-remove" title="Remove">' +
                        '<i class="voyager-trash"></i>' +
                    '</button>' +
                '</div>' +
            '</div>';
    }

    function renderGrid($wrap) {
        const attachments = getAttachments($wrap);
        const $grid = $wrap.find('.project-attachments-grid');
        const newIds = getNewAttachmentIds($wrap);

        if (!attachments.length) {
            $grid.html(
                '<div class="project-attachments-empty">' +
                    '<i class="voyager-info-circled"></i>' +
                    '<span>No attachments yet. Upload files using the area above.</span>' +
                '</div>'
            );
            updateCollapseState($wrap, 0);
            return;
        }

        $grid.html(attachments.map(function (item, index) {
            return renderAttachmentCard(item, index, newIds);
        }).join(''));
        updateCollapseState($wrap, attachments.length);
    }

    function persistAttachments($wrap) {
        const saveUrl = $wrap.attr('data-save-url');
        const attachments = getAttachments($wrap);

        if (!saveUrl) {
            return Promise.resolve();
        }

        return $.ajax({
            url: saveUrl,
            type: 'POST',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            data: {
                attachments: attachments
            }
        });
    }

    async function uploadFilesToFirebase(files, $wrap) {
        if (typeof firebase === 'undefined' || !firebase.storage) {
            throw new Error('Firebase is not loaded.');
        }

        const $dropzone = $wrap.find('.project-attachments-dropzone');
        const $progress = $wrap.find('.project-attachments-progress');
        const dirPath = $dropzone.attr('data-dir') || 'us-customer-order-latests/project-attachments';
        const uploaded = [];

        $wrap.addClass('is-uploading');
        $progress.show().val(0);

        try {
            for (let i = 0; i < files.length; i++) {
                const file = files[i];
                const d = new Date();
                const time = d.getTime();
                const day = d.getDate();
                const month = monthNames[d.getMonth()];
                const year = d.getFullYear();
                const lastDotIndex = file.name.lastIndexOf('.');
                const fileExtension = lastDotIndex !== -1 ? file.name.substring(lastDotIndex) : '';
                const baseFileName = lastDotIndex !== -1 ? file.name.substring(0, lastDotIndex) : file.name;
                const cleanedBaseName = baseFileName.replace(/[^a-zA-Z0-9_-]/g, '');
                const fileName = cleanedBaseName + fileExtension;
                const fileNameForFirebase = dirPath + '/' + year + '/' + month + '_' + year + '/' + day + '_' + month + '_' + year + '/' + time + '_' + fileName;

                await new Promise(function (resolve, reject) {
                    const storageRef = firebase.storage().ref(fileNameForFirebase);
                    const uploadTask = storageRef.put(file);

                    uploadTask.on('state_changed', function (snapshot) {
                        const fileProgress = (snapshot.bytesTransferred / snapshot.totalBytes) * 100;
                        const totalProgress = ((i * 100) + fileProgress) / files.length;
                        $progress.val(totalProgress);
                    }, reject, function () {
                        uploadTask.snapshot.ref.getDownloadURL().then(function (downloadURL) {
                            uploaded.push({
                                url: downloadURL,
                                name: file.name,
                                type: detectAttachmentType(file),
                                mime: file.type || '',
                                uploaded_at: new Date().toISOString().slice(0, 19).replace('T', ' ')
                            });
                            resolve();
                        }).catch(reject);
                    });
                });
            }

            return uploaded;
        } finally {
            $wrap.removeClass('is-uploading');
            $progress.hide().val(0);
        }
    }

    $(document).on('change', '.project-attachments-wrap .project-attachments-file-input', async function (e) {
        const files = Array.from(e.target.files || []);
        const $wrap = $(this).closest('.project-attachments-wrap');
        e.target.value = '';

        if (!files.length) {
            return;
        }

        beginAttachmentUpload();
        try {
            const uploaded = await uploadFilesToFirebase(files, $wrap);
            const attachments = getAttachments($wrap).concat(uploaded);
            setAttachments($wrap, attachments);
            renderGrid($wrap);

            const response = await persistAttachments($wrap);
            if (response && response.status === 'success') {
                if (response.attachments) {
                    setAttachments($wrap, response.attachments);
                    renderGrid($wrap);
                }
                toastr.success(response.message || 'Attachments uploaded successfully.');
            } else {
                toastr.success('Attachments added.');
            }
        } catch (error) {
            console.error(error);
            toastr.error((error && error.message) || 'Failed to upload attachments.');
        } finally {
            endAttachmentUpload();
        }
    });

    $(document).on('click', '.project-attachments-wrap .project-attachment-view', function (e) {
        e.preventDefault();
        e.stopPropagation();
        const data = readItemPreviewData($(this));
        openAttachmentPreview(data.url, data.type, data.name, data.id, data.$item);
    });

    $(document).on('click', '.project-attachments-wrap .project-attachment-item', function (e) {
        if ($(e.target).closest('.project-attachment-remove, .project-attachment-view').length) {
            return;
        }
        e.preventDefault();
        e.stopPropagation();
        const data = readItemPreviewData($(this));
        openAttachmentPreview(data.url, data.type, data.name, data.id, data.$item);
    });

    $(document).on('click', '.project-attachments-wrap .project-attachments-toggle', function (e) {
        e.preventDefault();
        e.stopImmediatePropagation();
        const $wrap = $(this).closest('.project-attachments-wrap');
        const isExpanded = $wrap.hasClass('is-expanded');

        if (isExpanded) {
            $wrap.removeClass('is-expanded').addClass('is-collapsed');
            $(this).attr('aria-expanded', 'false');
        } else {
            $wrap.addClass('is-expanded').removeClass('is-collapsed');
            $(this).attr('aria-expanded', 'true');
        }
    });

    $('#projectAttachmentPreviewModal').on('hidden.bs.modal', function () {
        $('#projectAttachmentPreviewBody').empty();
    });

    window.__pricingViewedAttachmentIds = window.__pricingViewedAttachmentIds || new Set();
    updatePricingNewBadges();

    $(document).on('click', '.project-attachments-wrap .project-attachment-remove', async function (e) {
        e.preventDefault();
        e.stopPropagation();
        const $wrap = $(this).closest('.project-attachments-wrap');
        const url = $(this).closest('.project-attachment-item').attr('data-url');
        const attachments = getAttachments($wrap).filter(function (item) {
            return item.url !== url;
        });

        setAttachments($wrap, attachments);
        renderGrid($wrap);

        beginAttachmentUpload();
        try {
            const response = await persistAttachments($wrap);
            if (response && response.status === 'success' && response.attachments) {
                setAttachments($wrap, response.attachments);
                renderGrid($wrap);
            }
            toastr.success('Attachment removed.');
        } catch (error) {
            toastr.error('Failed to save attachment changes.');
        } finally {
            endAttachmentUpload();
        }
    });

    $(document).on('dragover dragenter', '.project-attachments-dropzone', function (e) {
        e.preventDefault();
        $(this).addClass('is-dragover');
    });

    $(document).on('dragleave drop', '.project-attachments-dropzone', function (e) {
        e.preventDefault();
        $(this).removeClass('is-dragover');
    });

    $(document).on('drop', '.project-attachments-dropzone', function (e) {
        const files = Array.from((e.originalEvent.dataTransfer && e.originalEvent.dataTransfer.files) || []);
        const $input = $(this).find('.project-attachments-file-input')[0];
        if (!$input || !files.length) {
            return;
        }

        const dataTransfer = new DataTransfer();
        files.forEach(function (file) {
            dataTransfer.items.add(file);
        });
        $input.files = dataTransfer.files;
        $($input).trigger('change');
    });

    window.syncProjectAttachmentCollapse();
})();
</script>
@endpush
@endonce
