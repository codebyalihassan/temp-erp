{{-- Shared attachment viewer for sample requests --}}
<div class="modal fade" id="sampleAttachmentModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title">Attachments</h4>
            </div>
            <div class="modal-body" id="sampleAttachmentModalBody" style="text-align:center;"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
    if (typeof window.viewSampleAttachments !== 'function') {
        (function () {
            function isImageUrl(url) {
                return /\.(jpg|jpeg|png|gif|webp|bmp|svg)(\?|$)/i.test(url || '');
            }

            function isVideoUrl(url) {
                return /\.(mp4|webm|ogg|mov|m4v)(\?|$)/i.test(url || '');
            }

            function parseAttachments(raw) {
                if (!raw) return [];
                if (Array.isArray(raw)) return raw.filter(Boolean);
                try {
                    var decoded = JSON.parse(raw);
                    if (Array.isArray(decoded)) return decoded.filter(Boolean);
                } catch (e) {}
                return String(raw).split(',').map(function (s) { return s.trim(); }).filter(Boolean);
            }

            window.viewSampleAttachments = function (raw) {
                var urls = parseAttachments(raw);
                if (!urls.length) {
                    toastr ? toastr.warning('No attachments found.') : alert('No attachments found.');
                    return;
                }

                if (urls.length === 1 && !isImageUrl(urls[0]) && !isVideoUrl(urls[0])) {
                    window.open(urls[0], '_blank');
                    return;
                }

                var html = urls.map(function (url, index) {
                    var block = '<div style="margin-bottom:16px;padding-bottom:12px;border-bottom:1px solid #eee;">';
                    block += '<div style="margin-bottom:6px;"><strong>File ' + (index + 1) + '</strong></div>';
                    if (isImageUrl(url)) {
                        block += '<img src="' + url + '" alt="Attachment" style="max-width:100%;max-height:70vh;border-radius:4px;">';
                    } else if (isVideoUrl(url)) {
                        block += '<video src="' + url + '" controls style="max-width:100%;max-height:70vh;"></video>';
                    } else {
                        block += '<a href="' + url + '" target="_blank" class="btn btn-info"><i class="voyager-external"></i> Open File</a>';
                    }
                    block += '</div>';
                    return block;
                }).join('');

                $('#sampleAttachmentModalBody').html(html);
                $('#sampleAttachmentModal').modal('show');
            };

            $(document).on('click', '.sample-view-attachments', function (e) {
                e.preventDefault();
                var raw = $(this).attr('data-attachments');
                window.viewSampleAttachments(raw);
            });

            $(document).on('hidden.bs.modal', '#sampleAttachmentModal', function () {
                $('#sampleAttachmentModalBody').empty();
            });
        })();
    }
</script>
