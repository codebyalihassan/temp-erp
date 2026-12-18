{{-- Nested attachment viewer — stays open with the adjustment details modal --}}
<div class="modal fade" id="adjustmentAttachmentModal" tabindex="-1" role="dialog"
     aria-labelledby="adjustmentAttachmentModalLabel" aria-hidden="true"
     data-backdrop="true" data-keyboard="true"
     style="z-index: 1065;">
    <div class="modal-dialog modal-lg" role="document" style="width: 90%; max-width: 1100px; margin-top: 40px;">
        <div class="modal-content">
            <div class="modal-header" style="background: #f7f9fc; border-bottom: 1px solid #e6ebf1;">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h5 class="modal-title" id="adjustmentAttachmentModalLabel">
                    <i class="voyager-paperclip"></i> Adjustment Attachment
                </h5>
            </div>
            <div class="modal-body" style="padding: 12px; background: #f0f2f5; min-height: 420px;">
                <div id="adjustmentAttachmentImageWrap" class="text-center" style="display: none;">
                    <img id="adjustmentAttachmentImage" src="" alt="Attachment"
                         style="max-width: 100%; max-height: 70vh; border-radius: 4px; box-shadow: 0 2px 10px rgba(0,0,0,.12); background: #fff;">
                </div>
                <div id="adjustmentAttachmentFrameWrap" style="display: none;">
                    <iframe id="adjustmentAttachmentFrame" src=""
                            style="width: 100%; height: 70vh; border: 1px solid #ddd; border-radius: 4px; background: #fff;"></iframe>
                </div>
                <div id="adjustmentAttachmentFallback" class="text-center" style="display: none; padding: 40px 20px;">
                    <i class="voyager-file-text" style="font-size: 48px; color: #999; opacity: .6;"></i>
                    <p style="margin-top: 12px; color: #555;">This file type cannot be previewed here.</p>
                    <a id="adjustmentAttachmentOpenLink" href="#" target="_blank" rel="noopener" class="btn btn-primary">
                        <i class="voyager-external"></i> Open in new tab
                    </a>
                </div>
            </div>
            <div class="modal-footer">
                <a id="adjustmentAttachmentDownloadLink" href="#" target="_blank" rel="noopener" class="btn btn-info">
                    <i class="voyager-external"></i> Open original
                </a>
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<style>
    body.modal-open #adjustmentDetailsModal {
        overflow-y: auto;
    }
    .modal-backdrop.adjustment-attachment-backdrop {
        z-index: 1060;
    }
    #adjustmentAttachmentModal.in {
        z-index: 1065;
    }
</style>
