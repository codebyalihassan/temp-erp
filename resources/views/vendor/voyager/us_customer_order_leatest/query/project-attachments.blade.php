@php
    $attachmentService = app(\App\Services\ProjectAttachmentService::class);
    $detailId = @$order_detail->id;

    /**
     * Resolve attachments per project row.
     * Do NOT reuse $existingAttachments / $draftToken from a previous @include in a loop.
     */
    if ($detailId) {
        $rowDraftToken = null;
        $rowExistingAttachments = $attachmentService->getByDetailId((int) $detailId);
    } else {
        $rowDraftToken = (!empty($draftToken) && is_string($draftToken))
            ? $draftToken
            : ('draft_' . \Illuminate\Support\Str::uuid()->toString());
        // Processing AJAX may pass a preloaded list for this draft token only
        $rowExistingAttachments = (isset($existingAttachments) && is_array($existingAttachments) && !empty($draftToken))
            ? $existingAttachments
            : $attachmentService->getByDraftToken($rowDraftToken);
    }

    $attachmentsJson = json_encode($rowExistingAttachments);
    $saveUrl = $detailId
        ? route('admin.us-customer-order-latests.update-attachments', $detailId)
        : ($rowDraftToken ? route('admin.us-customer-order-latests.update-draft-attachments', $rowDraftToken) : '');
    $isPricingPage = request()->is('admin/us-customer-order-latests/calculate_price/*');
    $queryId = @$order_detail->us_customer_order_id;
    $newAttachmentIds = ($isPricingPage && $detailId && $queryId)
        ? $attachmentService->getNewAttachmentIdsForDetail((int) $queryId, (int) $detailId)
        : [];
    $attachmentCount = count($rowExistingAttachments);
    $isExpanded = $attachmentCount > 0;

    // Prevent leaking into the next loop include
    unset($existingAttachments, $draftToken);
@endphp

<div class="col-md-12 col-xs-12 col-sm-12 project-attachments-wrap {{ $isExpanded ? 'is-expanded' : 'is-collapsed' }}"
     data-detail-id="{{ $detailId }}"
     data-draft-token="{{ $rowDraftToken }}"
     data-save-url="{{ $saveUrl }}"
     data-is-pricing-page="{{ $isPricingPage ? '1' : '0' }}"
     data-new-attachment-ids="{{ json_encode($newAttachmentIds) }}">
    <input type="hidden"
           name="project_attachments[]"
           class="project-attachments-json"
           value="{{ $attachmentsJson }}">
    <input type="hidden"
           name="project_attachment_draft_token[]"
           class="project-attachment-draft-token"
           value="{{ $rowDraftToken }}">

    <div class="project-attachments-card">
        <button type="button" class="project-attachments-toggle" aria-expanded="{{ $isExpanded ? 'true' : 'false' }}">
            <div class="project-attachments-toggle-left">
                <i class="voyager-paperclip"></i>
                <span class="project-attachments-toggle-title">Project Attachments</span>
                <span class="project-attachments-count">{{ $attachmentCount }} file(s)</span>
                @if(count($newAttachmentIds) > 0)
                    <span class="project-attachments-new-badge">{{ count($newAttachmentIds) }} new</span>
                @endif
            </div>
            <i class="fa fa-chevron-down project-attachments-chevron"></i>
        </button>

        <div class="project-attachments-body">
            @if(@$createOrEditPage)
            <p class="project-attachments-subtitle">Upload images, PDFs, or videos. Files are stored on Firebase and linked to this project.</p>

            <div class="project-attachments-dropzone fire"
                 data-dir="us-customer-order-latests/project-attachments"
                 data-options='{"disableSubmitBtn": false, "disableToastr": true}'>
                <input type="file"
                       class="project-attachments-file-input"
                       multiple
                       accept="image/*,application/pdf,video/*,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx">
                <div class="project-attachments-dropzone-inner">
                    <div class="project-attachments-dropzone-icon">
                        <i class="voyager-cloud-upload"></i>
                    </div>
                    <div class="project-attachments-dropzone-text">
                        <strong>Drop files here or click to browse</strong>
                        <span>Images, PDFs, videos — multiple files supported</span>
                    </div>
                </div>
                <progress class="project-attachments-progress" value="0" max="100" style="display:none;"></progress>
            </div>
            @endif

            <div class="project-attachments-grid">
            @forelse($rowExistingAttachments as $index => $attachment)
                @php
                    $type = $attachment['type'] ?? 'file';
                    $name = $attachment['name'] ?? 'Attachment';
                    $url = $attachment['url'] ?? '#';
                    $attachmentId = $attachment['id'] ?? null;
                    $isNew = $attachmentId && in_array((int) $attachmentId, $newAttachmentIds, true);
                @endphp
                <div class="project-attachment-item {{ $isNew ? 'is-new' : '' }}"
                     data-index="{{ $index }}"
                     data-id="{{ $attachmentId }}"
                     data-type="{{ $type }}"
                     data-url="{{ $url }}">
                    <div class="project-attachment-preview">
                        @if($type === 'image')
                            <img src="{{ $url }}" alt="{{ $name }}">
                        @elseif($type === 'video')
                            <div class="project-attachment-file-icon video">
                                <i class="voyager-play"></i>
                            </div>
                        @elseif($type === 'pdf')
                            <div class="project-attachment-file-icon pdf">
                                <i class="voyager-file-text"></i>
                            </div>
                        @else
                            <div class="project-attachment-file-icon file">
                                <i class="voyager-file"></i>
                            </div>
                        @endif
                    </div>
                    <div class="project-attachment-meta">
                        <span class="project-attachment-name" title="{{ $name }}">{{ $name }}</span>
                        <span class="project-attachment-type">{{ strtoupper($type) }}</span>
                        @if($isNew)
                            <span class="project-attachment-new-label">New</span>
                        @endif
                    </div>
                    <div class="project-attachment-actions">
                        <button type="button"
                                class="btn btn-xs btn-info project-attachment-view"
                                data-url="{{ $url }}"
                                data-type="{{ $type }}"
                                data-name="{{ $name }}"
                                data-id="{{ $attachmentId }}"
                                title="View">
                            <i class="voyager-eye"></i>
                        </button>
                        @if((@$order_taking && $order_taking->status_order == 0) || checkUserRoles('developer'))
                        <button type="button" class="btn btn-xs btn-danger project-attachment-remove" title="Remove">
                            <i class="voyager-trash"></i>
                        </button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="project-attachments-empty">
                    <i class="voyager-info-circled"></i>
                    <span>No attachments yet. Upload files using the area above.</span>
                </div>
            @endforelse
        </div>
        </div>
    </div>
</div>
@include('vendor.voyager.us_customer_order_leatest.query.project-attachments-assets')
