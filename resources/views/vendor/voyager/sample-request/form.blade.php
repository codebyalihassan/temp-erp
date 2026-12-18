@extends('voyager::master')

@php
    $mode = $mode ?? 'create'; // create | edit | view
    $isCreate = $mode === 'create';
    $isEdit = $mode === 'edit';
    $isView = $mode === 'view';
    $isWritable = $isCreate || $isEdit;
    $sampleRequest = $sampleRequest ?? null;
    $customers = $customers ?? collect();
    $canEdit = $canEdit ?? false;
    $canSend = $canSend ?? false;
    $canReverse = $canReverse ?? false;
    $canComplete = $canComplete ?? false;

    $existingAttachments = [];
    if ($isEdit || $isView) {
        $existingAttachments = old('attachment')
            ? \App\Models\SampleRequest::parseAttachments(old('attachment'))
            : ($sampleRequest ? $sampleRequest->attachments_list : []);
    } elseif (old('attachment')) {
        $existingAttachments = \App\Models\SampleRequest::parseAttachments(old('attachment'));
    }

    $selectedCustomerId = old('customer_id', optional($sampleRequest)->customer_id);
    $selectedCadId = old('cad_id', optional($sampleRequest)->cad_id);
    $selectedPrinting = (string) old('with_printing', $sampleRequest ? (int) $sampleRequest->with_printing : '0');
    $openComment = old('comments', $isCreate ? '' : optional($sampleRequest)->open_comment);
    $pageTitle = $isCreate
        ? 'New Sample Request'
        : (($isEdit ? 'Edit' : 'View') . ' Sample Request #' . optional($sampleRequest)->reference_no);
    $cardTitle = $isCreate ? 'Create Sample Request' : ($isEdit ? 'Update Sample Request' : 'Sample Request Details');
    $cardDesc = $isCreate
        ? 'Customer is required. Attachments are required only for With Printing.'
        : ($isEdit
            ? 'You can change details while status is Pending.'
            : 'Full request details, CAD preview, attachments, and comments history.');
    $formAction = $isCreate
        ? url('admin/sample-requests')
        : ($isEdit ? url('admin/sample-requests/' . $sampleRequest->id) : '#');
@endphp

@section('page_header')
    @include('vendor.voyager.sample-request.partials.styles')
    <div class="container-fluid">
        <div class="sr-page-header">
            <p class="page-title">
                <i class="voyager-lab"></i>
                {{ $pageTitle }}
            </p>
            <div class="sr-header-actions">
                @if ($isView && $canEdit)
                    <a href="{{ url('admin/sample-requests/' . $sampleRequest->id . '/edit') }}" class="sr-btn sr-btn-primary">
                        <i class="voyager-edit"></i> Edit
                    </a>
                @endif
                @if ($isEdit)
                    <a href="{{ url('admin/sample-requests/' . $sampleRequest->id) }}" class="sr-btn sr-btn-secondary">
                        <i class="voyager-eye"></i> View
                    </a>
                @endif
                <a href="{{ url('admin/sample-requests') }}" class="sr-btn sr-btn-secondary">
                    <i class="voyager-list"></i> Back to List
                </a>
            </div>
        </div>
    </div>
@stop

@section('content')
    <div class="page-content edit-add container-fluid">
        <div class="sr-form-wrap">
            <div class="sr-card">
                <div class="sr-card-head">
                    <h3>{{ $cardTitle }}</h3>
                    <p>
                        {{ $cardDesc }}
                        @if ($sampleRequest)
                            @if ($sampleRequest->isCompleted())
                                <span class="sr-badge sr-badge-done" style="margin-left:8px;">Completed</span>
                            @elseif ($sampleRequest->isWithDesigner())
                                <span class="sr-badge sr-badge-designer" style="margin-left:8px;">With Designer</span>
                            @else
                                <span class="sr-badge sr-badge-pending" style="margin-left:8px;">Pending</span>
                            @endif
                        @endif
                    </p>
                </div>

                @if ($isWritable)
                <form action="{{ $formAction }}" method="POST" id="sampleRequestForm">
                    @csrf
                    @if ($isEdit)
                        @method('PUT')
                    @endif
                @else
                <div id="sampleRequestForm">
                @endif

                    <div class="sr-card-body">
                        @if ($isView)
                            <div class="sr-detail-grid" style="margin-bottom:18px;">
                                <div class="sr-detail-item">
                                    <span class="k">Assign By</span>
                                    <span class="v">{{ optional($sampleRequest->saleRep)->name ?: '—' }}</span>
                                </div>
                                <div class="sr-detail-item">
                                    <span class="k">Designer</span>
                                    <span class="v">{{ optional($sampleRequest->designer)->name ?: '—' }}</span>
                                </div>
                                <div class="sr-detail-item">
                                    <span class="k">Created At</span>
                                    <span class="v">{{ optional($sampleRequest->created_at)->format('d M Y, h:i A') ?: $sampleRequest->created_at }}</span>
                                </div>
                                @if ($sampleRequest->completed_at)
                                    <div class="sr-detail-item">
                                        <span class="k">Completed</span>
                                        <span class="v">
                                            {{ optional($sampleRequest->completed_at)->format('d M Y, h:i A') }}
                                            @if (optional($sampleRequest->completedBy)->name)
                                                <br><span style="font-weight:500;color:#6b7280;font-size:13px;">by {{ $sampleRequest->completedBy->name }}</span>
                                            @endif
                                        </span>
                                    </div>
                                @endif
                            </div>
                        @endif

                        <div class="sr-field">
                            <label class="sr-label">Customer @if (!$isView)<span class="req">*</span>@endif</label>
                            <select class="form-control select2" name="customer_id" id="customer_id"
                                    @if ($isWritable) required @endif
                                    @if ($isView) disabled @endif>
                                <option value="">Select Customer</option>
                                @foreach ($customers as $customer)
                                    @if (!$customer) @continue @endif
                                    <option value="{{ $customer->id }}" @if ((string) $selectedCustomerId === (string) $customer->id) selected @endif>
                                        {{ $customer->company_name }} — {{ $customer->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('customer_id')
                                <span class="sr-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="sr-field">
                            <label class="sr-label">Product Sample @if (!$isView)<span class="req">*</span>@endif</label>
                            <div class="sr-print-options">
                                <label class="sr-print-option {{ $isView ? 'is-disabled' : '' }}">
                                    <input type="radio" name="with_printing" value="1" id="with_printing_yes"
                                           @if ($selectedPrinting === '1') checked @endif
                                           @if ($isView) disabled @endif>
                                    <span><i class="voyager-paint-bucket"></i> With Printing</span>
                                </label>
                                <label class="sr-print-option {{ $isView ? 'is-disabled' : '' }}">
                                    <input type="radio" name="with_printing" value="0" id="with_printing_no"
                                           @if ($selectedPrinting !== '1') checked @endif
                                           @if ($isView) disabled @endif>
                                    <span><i class="voyager-file-text"></i> Without Printing</span>
                                </label>
                            </div>
                            @error('with_printing')
                                <span class="sr-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="sr-field">
                            <label class="sr-label">CAD <span class="opt">(optional)</span></label>
                            <select class="form-control select2" name="cad_id" id="cad_id"
                                    @if ($isCreate || $isView) disabled @endif>
                                <option value="">{{ $isCreate ? 'Select customer first' : 'No CAD (optional)' }}</option>
                                @if ($isView && $sampleRequest && $sampleRequest->cad_id)
                                    <option value="{{ $sampleRequest->cad_id }}" selected>
                                        CAD# {{ $sampleRequest->cad_no ?: optional($sampleRequest->cad)->cad_no }}
                                        @if (optional($sampleRequest->cad)->name)
                                            — {{ $sampleRequest->cad->name }}
                                        @endif
                                    </option>
                                @endif
                            </select>
                            @if (!$isView)
                                <span class="sr-help" id="cad_help">Customer CADs will load after selection.</span>
                            @endif
                            @error('cad_id')
                                <span class="sr-error">{{ $message }}</span>
                            @enderror
                            <div id="cad_detail_panel" class="sr-cad-detail-panel" style="display:none;"></div>
                        </div>

                        <div class="sr-field @if ($isWritable) fire @endif" id="fire" data-dir="sample-requests">
                            <label class="sr-label">
                                Attachments
                                @if ($isWritable)
                                    <span class="req" id="attachment_required_mark" style="display:none;">*</span>
                                    <span class="opt" id="attachment_optional_mark">(optional)</span>
                                @endif
                            </label>
                            <div class="sr-upload-box">
                                <ul id="attachment_list" class="sr-file-list">
                                    @if ($isView)
                                        @forelse ($existingAttachments as $i => $url)
                                            <li>
                                                <div class="sr-file-meta">
                                                    <i class="voyager-paperclip"></i>
                                                    <span>File {{ $i + 1 }}</span>
                                                    <a href="#" class="sample-view-attachments"
                                                       data-attachments='@json([$url])'>view</a>
                                                </div>
                                            </li>
                                        @empty
                                            <li>
                                                <div class="sr-file-meta">
                                                    <span class="sr-help" style="margin:0;">No attachments.</span>
                                                </div>
                                            </li>
                                        @endforelse
                                    @endif
                                </ul>

                                @if ($isWritable)
                                    <div class="sr-upload-status" id="upload_status" @if ($isEdit) style="margin-top:12px;" @endif>
                                        <span class="sr-upload-status-text">Uploading...</span>
                                        <span class="sr-upload-status-pct">0%</span>
                                    </div>
                                    <div class="progress prog_set" id="upload_progress_wrap">
                                        <progress style="width: 100%;" value="0" max="100" id="progressBar"></progress>
                                    </div>
                                    <input type="file" class="form-control firebase-upload-file" id="attachment_file"
                                           name="" multiple
                                           accept="image/*,video/*,.pdf,.doc,.docx,.xls,.xlsx,.zip">
                                    <input type="text" class="form-control file-text-input"
                                           placeholder="Or paste image here (Ctrl+V or Cmd+V)"
                                           style="margin-top: 8px;" autocomplete="off">
                                    @if ($isEdit)
                                        <input type="hidden" id="new_attachment" class="image-url-input" value="">
                                        <input type="hidden" name="attachment" id="attachment"
                                               value="{{ json_encode($existingAttachments) }}">
                                    @else
                                        <input type="hidden" name="attachment" id="attachment"
                                               class="image-url-input" value="{{ old('attachment') }}">
                                    @endif
                                    <span class="sr-help" id="attachment_help">Optional unless With Printing is selected.</span>
                                @endif
                            </div>
                            @error('attachment')
                                <span class="sr-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="sr-field">
                            <label class="sr-label">Comments</label>
                            @if ($sampleRequest && count($sampleRequest->comments_list))
                                @if ($isWritable && count($sampleRequest->locked_comments))
                                    @include('vendor.voyager.sample-request.partials.comments-timeline', [
                                        'comments' => $sampleRequest->locked_comments
                                    ])
                                @else
                                    @include('vendor.voyager.sample-request.partials.comments-timeline', [
                                        'comments' => $sampleRequest->comments_list
                                    ])
                                @endif
                            @elseif ($isView)
                                <div class="sr-comments-box">—</div>
                            @endif

                            @if ($isWritable)
                                <textarea class="form-control" name="comments" id="comments" rows="4"
                                          style="{{ ($sampleRequest && count($sampleRequest->locked_comments)) ? 'margin-top:10px;' : '' }}"
                                          placeholder="Add comments...">{{ $openComment }}</textarea>
                                @error('comments')
                                    <span class="sr-error">{{ $message }}</span>
                                @enderror
                            @endif
                        </div>
                    </div>

                    <div class="sr-card-foot">
                        @if ($isCreate)
                            <button type="submit" class="sr-btn sr-btn-primary" id="submitBtn">
                                <i class="voyager-check"></i> Submit Request
                            </button>
                            <a href="{{ url('admin/sample-requests') }}" class="sr-btn sr-btn-secondary">Cancel</a>
                        @elseif ($isEdit)
                            <button type="submit" class="sr-btn sr-btn-primary" id="submitBtn">
                                <i class="voyager-check"></i> Update Request
                            </button>
                            <a href="{{ url('admin/sample-requests/' . $sampleRequest->id) }}" class="sr-btn sr-btn-secondary">Cancel</a>
                        @else
                            @if ($canSend)
                                <form action="{{ url('admin/sample-requests/' . $sampleRequest->id . '/send-to-designer') }}"
                                      method="POST" class="confirm-action-form"
                                      data-confirm="Are you sure you want to send this for sample to designer?">
                                    @csrf
                                    <button type="submit" class="sr-btn sr-btn-info">
                                        <i class="voyager-forward"></i> Send for Sample
                                    </button>
                                </form>
                            @endif

                            @if ($canReverse)
                                <button type="button" class="sr-btn sr-btn-warning" id="openReverseModal">
                                    <i class="voyager-refresh"></i> Reverse to Sale Rep
                                </button>
                            @endif

                            @if ($canComplete)
                                <form action="{{ url('admin/sample-requests/' . $sampleRequest->id . '/complete') }}"
                                      method="POST" class="confirm-action-form"
                                      data-confirm="Are you sure you want to complete this sample request? It will be closed and view-only.">
                                    @csrf
                                    <button type="submit" class="sr-btn sr-btn-success">
                                        <i class="voyager-check"></i> Sample Request Completed
                                    </button>
                                </form>
                            @endif

                            @if ($sampleRequest->isCompleted())
                                <span class="sr-locked-note">This request is completed and view-only.</span>
                            @endif
                        @endif
                    </div>
                @if ($isWritable)
                </form>
                @else
                </div>
                @endif
            </div>
        </div>
    </div>

    @if ($isView && $canReverse)
        <div class="modal fade" id="reverseCommentsModal" tabindex="-1" role="dialog">
            <div class="modal-dialog" role="document">
                <form action="{{ url('admin/sample-requests/' . $sampleRequest->id . '/reverse-to-sale-rep') }}"
                      method="POST" id="reverseCommentsForm">
                    @csrf
                    <div class="modal-content">
                        <div class="modal-header">
                            <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                            <h4 class="modal-title">Revision Comments</h4>
                        </div>
                        <div class="modal-body">
                            <p style="margin-bottom:10px;color:#6b7280;">
                                Add revision comments for the sale rep.
                            </p>
                            <textarea name="revision_comments" id="revision_comments" class="form-control" rows="5"
                                      required minlength="3"
                                      placeholder="Explain what needs to be revised...">{{ old('revision_comments') }}</textarea>
                            @error('revision_comments')
                                <span class="sr-error">{{ $message }}</span>
                            @enderror
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-warning">Reverse to Sale Rep</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif
@stop

@section('javascript')
    @if ($isWritable)
        @include('vendor.voyager.sample-request.partials.upload-guard')
    @endif
    <script>
        $(function () {
            var mode = @json($mode);
            var isWritable = @json($isWritable);
            var selectedCadId = @json($selectedCadId);
            var existingAttachments = @json($existingAttachments);
            var $customer = $('#customer_id');
            var $cad = $('#cad_id');
            var $help = $('#cad_help');
            var $cadDetailPanel = $('#cad_detail_panel');

            if ($.fn.select2) {
                $('#customer_id, #cad_id').select2({ width: '100%' });
            }

            function clearCadDetail() {
                if (window.SampleRequestCadDetail) {
                    SampleRequestCadDetail.hide($cadDetailPanel);
                } else {
                    $cadDetailPanel.hide().empty();
                }
            }

            function loadCadDetail(cadId) {
                if (window.SampleRequestCadDetail) {
                    SampleRequestCadDetail.load(cadId, $cadDetailPanel);
                }
            }

            function parseUrls(raw) {
                if (!raw) return [];
                try {
                    var decoded = JSON.parse(raw);
                    if (Array.isArray(decoded)) return decoded.filter(Boolean);
                } catch (e) {}
                return String(raw).split(',').map(function (s) { return s.trim(); }).filter(Boolean);
            }

            function isWithPrinting() {
                if (!isWritable) {
                    return @json($sampleRequest ? $sampleRequest->isWithPrinting() : false);
                }
                return $('input[name="with_printing"]:checked').val() === '1';
            }

            function syncAttachmentRequirement() {
                if (!isWritable) return;
                var required = isWithPrinting();
                $('#attachment_required_mark').toggle(required);
                $('#attachment_optional_mark').toggle(!required);
                $('#attachment_help').text(
                    required
                        ? 'Required for With Printing. You can upload multiple files to Firebase.'
                        : 'Optional for Without Printing. You can still upload files if needed.'
                );
            }

            function loadCads(customerId, selectedId) {
                if (!isWritable) {
                    if (selectedId) loadCadDetail(selectedId);
                    return;
                }

                if (!customerId) {
                    clearCadDetail();
                    $cad.prop('disabled', true).empty().append(new Option('Select customer first', ''));
                    if ($.fn.select2) $cad.trigger('change.select2');
                    else $cad.trigger('change');
                    return;
                }

                $cad.prop('disabled', true);
                if ($help.length) $help.text('Loading CADs...');

                $.ajax({
                    url: "{{ url('admin/sample-requests/cads') }}/" + customerId,
                    method: 'GET',
                    success: function (res) {
                        $cad.empty().append(new Option('No CAD (optional)', ''));
                        if (res.status && res.data && res.data.length) {
                            res.data.forEach(function (cad) {
                                var option = new Option(cad.label, cad.id, false, String(cad.id) === String(selectedId));
                                $cad.append(option);
                            });
                            if ($help.length) $help.text(res.data.length + ' CAD(s) found. Selection is optional.');
                        } else if ($help.length) {
                            $help.text('No CADs found for this customer.');
                        }
                        $cad.prop('disabled', false);
                        if ($.fn.select2) $cad.trigger('change.select2');
                        else $cad.trigger('change');
                        loadCadDetail($cad.val() || selectedId);
                    },
                    error: function () {
                        clearCadDetail();
                        if ($help.length) $help.text('Failed to load CADs.');
                    }
                });
            }

            if (isWritable) {
                var attachments = existingAttachments.slice();
                var $attachment = $('#attachment');
                var $list = $('#attachment_list');
                var $newAttachment = $('#new_attachment');

                function syncAttachmentField() {
                    if (mode === 'edit') {
                        $attachment.val(JSON.stringify(attachments));
                    }
                    renderAttachmentList();
                }

                function renderAttachmentList() {
                    var urls = mode === 'edit' ? attachments : parseUrls($attachment.val());
                    if (!urls.length) {
                        if (mode === 'edit') {
                            $list.html('<li><div class="sr-file-meta"><span class="sr-help" style="margin:0;">No attachments yet.</span></div></li>');
                        } else {
                            $list.empty();
                        }
                        return;
                    }
                    $list.html(urls.map(function (url, index) {
                        var actions = mode === 'edit'
                            ? '<a href="#" class="sample-view-attachments" data-attachments=\'' + JSON.stringify([url]).replace(/'/g, '&#39;') + '\'>view</a></div>' +
                              '<button type="button" class="sr-btn sr-btn-danger remove-attachment" data-index="' + index + '"><i class="voyager-trash"></i></button>'
                            : '<a href="' + url + '" target="_blank">open</a></div>';
                        return '<li><div class="sr-file-meta"><i class="voyager-paperclip"></i><span>File ' + (index + 1) + '</span>' + actions + '</li>';
                    }).join(''));
                }

                if (mode === 'create') {
                    var lastAttachmentVal = $attachment.val();
                    setInterval(function () {
                        var current = $attachment.val();
                        if (current !== lastAttachmentVal) {
                            lastAttachmentVal = current;
                            renderAttachmentList();
                        }
                    }, 400);
                } else {
                    var lastNewVal = '';
                    setInterval(function () {
                        var current = $newAttachment.val();
                        if (current && current !== lastNewVal) {
                            lastNewVal = current;
                            parseUrls(current).forEach(function (url) {
                                if (attachments.indexOf(url) === -1) attachments.push(url);
                            });
                            $newAttachment.val('');
                            lastNewVal = '';
                            syncAttachmentField();
                        }
                    }, 400);

                    $list.on('click', '.remove-attachment', function () {
                        var index = parseInt($(this).data('index'), 10);
                        if (!isNaN(index)) {
                            attachments.splice(index, 1);
                            syncAttachmentField();
                        }
                    });
                }

                $customer.on('change', function () {
                    clearCadDetail();
                    loadCads($(this).val(), null);
                });

                $cad.on('change', function () {
                    loadCadDetail($(this).val());
                });

                $('input[name="with_printing"]').on('change', syncAttachmentRequirement);

                $('#sampleRequestForm').on('submit', function (e) {
                    if (mode === 'edit') syncAttachmentField();
                    var urls = mode === 'edit' ? attachments : parseUrls($attachment.val());
                    if (isWithPrinting() && !urls.length) {
                        e.preventDefault();
                        toastr ? toastr.error('Please upload at least one attachment for With Printing.') : alert('Please upload at least one attachment for With Printing.');
                        return false;
                    }
                });

                syncAttachmentRequirement();
                syncAttachmentField();

                initSampleRequestUploadGuard({
                    form: '#sampleRequestForm',
                    submit: '#submitBtn',
                    fileInput: '#attachment_file',
                    progressWrap: '#upload_progress_wrap',
                    progressBar: '#progressBar',
                    status: '#upload_status',
                    pasteInput: '#sampleRequestForm .file-text-input'
                });

                loadCads($customer.val(), selectedCadId);
            } else {
                if (selectedCadId) {
                    loadCadDetail(selectedCadId);
                }

                $(document).on('submit', '.confirm-action-form', function (e) {
                    var message = $(this).data('confirm') || 'Are you sure you want to do this?';
                    if (!confirm(message)) {
                        e.preventDefault();
                        return false;
                    }
                });

                $('#openReverseModal').on('click', function () {
                    $('#reverseCommentsModal').modal('show');
                });

                $('#reverseCommentsForm').on('submit', function (e) {
                    var text = $.trim($('#revision_comments').val() || '');
                    if (text.length < 3) {
                        e.preventDefault();
                        toastr ? toastr.error('Please enter revision comments.') : alert('Please enter revision comments.');
                        return false;
                    }
                    if (!confirm('Reverse this to sale rep with these revision comments?')) {
                        e.preventDefault();
                        return false;
                    }
                });

                @if ($errors->has('revision_comments'))
                    $('#reverseCommentsModal').modal('show');
                @endif
            }
        });
    </script>
    @include('vendor.voyager.sample-request.partials.cad-detail')
    @include('vendor.voyager.sample-request.partials.attachment-viewer')
@stop
