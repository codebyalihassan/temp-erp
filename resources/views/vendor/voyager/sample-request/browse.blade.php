@extends('voyager::master')

@section('page_header')
    <style>
        .sr-page-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 4px;
        }
        .sr-page-header .page-title {
            margin: 0;
        }
        .sr-btn-new {
            background: #22a7f0;
            border: none;
            color: #fff !important;
            border-radius: 6px;
            padding: 8px 14px;
            font-weight: 600;
            box-shadow: 0 2px 6px rgba(34, 167, 240, 0.35);
            text-decoration: none !important;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .sr-btn-new:hover {
            background: #1b8fd0;
            color: #fff !important;
        }
        .sr-panel {
            border: none;
            border-radius: 10px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06);
            overflow: hidden;
        }
        .sr-panel .panel-body {
            padding: 0;
        }
        .sr-table {
            margin: 0;
            background: #fff;
        }
        .sr-table > thead > tr > th {
            background: #1f2937 !important;
            color: #ffffff !important;
            border: none !important;
            padding: 12px 14px !important;
            font-size: 12px !important;
            font-weight: 700 !important;
            letter-spacing: 0.03em;
            text-transform: uppercase;
            white-space: nowrap;
            vertical-align: middle !important;
        }
        .sr-table > thead > tr > th a {
            color: #ffffff !important;
        }
        .sr-table > tbody > tr > td {
            padding: 14px !important;
            vertical-align: middle !important;
            border-top: 1px solid #eef1f5 !important;
            color: #374151;
            font-size: 13px;
        }
        .sr-table > tbody > tr:hover {
            background: #f8fafc;
        }
        .sr-id-link {
            font-weight: 700;
            color: #22a7f0;
            text-decoration: none !important;
        }
        .sr-id-link:hover {
            color: #1b8fd0;
        }
        .sr-customer-name {
            font-weight: 600;
            color: #111827;
        }
        .sr-customer-sub {
            color: #6b7280;
            font-size: 12px;
        }
        .sr-muted {
            color: #9ca3af;
        }
        .sr-comments {
            max-width: 200px;
            color: #4b5563;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            white-space: normal;
            line-height: 1.35;
        }
        .sr-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            border-radius: 999px;
            padding: 4px 10px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.02em;
            white-space: nowrap;
        }
        .sr-badge::before {
            content: '';
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: currentColor;
        }
        .sr-badge-pending {
            background: #fff7ed;
            color: #c2410c;
        }
        .sr-badge-designer {
            background: #eff6ff;
            color: #1d4ed8;
        }
        .sr-badge-done {
            background: #ecfdf5;
            color: #047857;
        }
        .sr-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            min-width: 180px;
        }
        .sr-actions form {
            display: inline;
            margin: 0;
        }
        .sr-action {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            border: 1px solid transparent;
            border-radius: 6px;
            padding: 5px 10px;
            font-size: 12px;
            font-weight: 600;
            line-height: 1.2;
            cursor: pointer;
            text-decoration: none !important;
            transition: all 0.15s ease;
            white-space: nowrap;
        }
        .sr-action i {
            font-size: 13px;
        }
        .sr-action-view {
            background: #f3f4f6;
            color: #374151 !important;
            border-color: #e5e7eb;
        }
        .sr-action-view:hover {
            background: #e5e7eb;
            color: #111827 !important;
        }
        .sr-action-edit {
            background: #fffbeb;
            color: #b45309 !important;
            border-color: #fde68a;
        }
        .sr-action-edit:hover {
            background: #fef3c7;
        }
        .sr-action-send {
            background: #eff6ff;
            color: #1d4ed8 !important;
            border-color: #bfdbfe;
        }
        .sr-action-send:hover {
            background: #dbeafe;
        }
        .sr-action-reverse {
            background: #fff7ed;
            color: #c2410c !important;
            border-color: #fed7aa;
        }
        .sr-action-reverse:hover {
            background: #ffedd5;
        }
        .sr-action-complete {
            background: #ecfdf5;
            color: #047857 !important;
            border-color: #a7f3d0;
        }
        .sr-action-complete:hover {
            background: #d1fae5;
        }
        .sr-action-attach {
            background: #f5f3ff;
            color: #6d28d9 !important;
            border-color: #ddd6fe;
        }
        .sr-action-attach:hover {
            background: #ede9fe;
        }
        .sr-action-delete {
            background: #fef2f2;
            color: #b91c1c !important;
            border-color: #fecaca;
        }
        .sr-action-delete:hover {
            background: #fee2e2;
        }
        .sr-empty {
            text-align: center;
            padding: 48px 16px !important;
            color: #6b7280;
        }
        .sr-empty i {
            font-size: 28px;
            display: block;
            margin-bottom: 8px;
            color: #d1d5db;
        }
        .sr-date {
            white-space: nowrap;
            color: #6b7280;
            font-size: 12px;
        }
    </style>

    <div class="container-fluid">
        <div class="sr-page-header">
            <p class="page-title">
                <i class="voyager-lab"></i>
                Sample Requests
            </p>
            @if(checkUserRoles('sales', 'admin', 'sale-head'))
                <a href="{{ url('admin/sample-requests/create') }}" class="sr-btn-new">
                    <i class="voyager-plus"></i>
                    <span>New Sample Request</span>
                </a>
            @endif
        </div>
    </div>
@stop

@section('content')
    <div class="page-content browse container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="panel panel-bordered sr-panel">
                    <div class="panel-body">
                        <div class="table-responsive">
                            <table class="table table-hover sr-table">
                                <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Customer</th>
                                    <th>CAD</th>
                                    <th>Product Sample</th>
                                    <th>Files</th>
                                    <th>Comments</th>
                                    <th>Status</th>
                                    <th>Assigned By</th>
                                    <th>Designer</th>
                                    <th>Created</th>
                                    <th>Actions</th>
                                </tr>
                                </thead>
                                <tbody>
                                @forelse ($requests as $item)
                                    <tr>
                                        <td>
                                            <a class="sr-id-link" href="{{ url('admin/sample-requests/' . $item->id) }}">
                                                #{{ $item->reference_no }}
                                            </a>
                                        </td>
                                        <td>
                                            <div class="sr-customer-name">{{ optional($item->customer)->company_name ?: '—' }}</div>
                                            @if (optional($item->customer)->name)
                                                <div class="sr-customer-sub">{{ $item->customer->name }}</div>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($item->cad_id)
                                                {{ $item->cad_no ?: optional($item->cad)->cad_no ?: ('#' . $item->cad_id) }}
                                            @else
                                                <span class="sr-muted">—</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($item->isWithPrinting())
                                                <span class="sr-badge" style="background:#eff6ff;color:#1d4ed8;">With Printing</span>
                                            @else
                                                <span class="sr-badge" style="background:#f3f4f6;color:#4b5563;">Without Printing</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($item->hasAttachments())
                                                <button type="button"
                                                        class="sr-action sr-action-attach sample-view-attachments"
                                                        data-attachments='@json($item->attachments_list)'>
                                                    <i class="voyager-eye"></i>
                                                    {{ count($item->attachments_list) }}
                                                </button>
                                            @else
                                                <span class="sr-muted">—</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($item->comments_preview)
                                                <div class="sr-comments" title="{{ $item->comments_preview }}">{{ $item->comments_preview }}</div>
                                            @else
                                                <span class="sr-muted">—</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($item->isCompleted())
                                                <span class="sr-badge sr-badge-done">Completed</span>
                                            @elseif ($item->isWithDesigner())
                                                <span class="sr-badge sr-badge-designer">With Designer</span>
                                            @else
                                                <span class="sr-badge sr-badge-pending">Pending</span>
                                            @endif
                                        </td>
                                        <td>{{ optional($item->saleRep)->name ?: '—' }}</td>
                                        <td>{{ optional($item->designer)->name ?: '—' }}</td>
                                        <td class="sr-date">{{ optional($item->created_at)->format('d M Y, h:i A') ?: $item->created_at }}</td>
                                        <td>
                                            <div class="sr-actions">
                                                <a href="{{ url('admin/sample-requests/' . $item->id) }}"
                                                   class="sr-action sr-action-view" title="View">
                                                    <i class="voyager-eye"></i> View
                                                </a>

                                                @if ($item->isPending() && (checkUserRoles('admin') || (int)$item->sale_rep_id === (int)auth()->id() || checkUserRoles('sale-head')))
                                                    <a href="{{ url('admin/sample-requests/' . $item->id . '/edit') }}"
                                                       class="sr-action sr-action-edit" title="Edit">
                                                        <i class="voyager-edit"></i> Edit
                                                    </a>
                                                    <form action="{{ url('admin/sample-requests/' . $item->id . '/send-to-designer') }}"
                                                          method="POST" class="confirm-action-form"
                                                          data-confirm="Are you sure you want to send this for sample to designer?">
                                                        @csrf
                                                        <button type="submit" class="sr-action sr-action-send" title="Send for Sample">
                                                            <i class="voyager-forward"></i> Send
                                                        </button>
                                                    </form>
                                                @endif

                                                @if ($item->isWithDesigner() && checkUserRoles('dieline_supervisor', 'admin', 'Designer', 'designer', 'dieline'))
                                                    <button type="button"
                                                            class="sr-action sr-action-reverse open-browse-reverse"
                                                            data-id="{{ $item->id }}"
                                                            data-url="{{ url('admin/sample-requests/' . $item->id . '/reverse-to-sale-rep') }}"
                                                            title="Reverse to Sale Rep">
                                                        <i class="voyager-refresh"></i> Reverse
                                                    </button>
                                                    <form action="{{ url('admin/sample-requests/' . $item->id . '/complete') }}"
                                                          method="POST" class="confirm-action-form"
                                                          data-confirm="Are you sure you want to complete this sample request?">
                                                        @csrf
                                                        <button type="submit" class="sr-action sr-action-complete" title="Mark Completed">
                                                            <i class="voyager-check"></i> Complete
                                                        </button>
                                                    </form>
                                                @endif

                                                @if (checkUserRoles('admin'))
                                                    <button type="button"
                                                            class="sr-action sr-action-delete open-browse-delete"
                                                            data-id="{{ $item->id }}"
                                                            data-ref="{{ $item->reference_no }}"
                                                            data-url="{{ url('admin/sample-requests/' . $item->id) }}"
                                                            title="Delete">
                                                        <i class="voyager-trash"></i> Delete
                                                    </button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="11" class="sr-empty">
                                            <i class="voyager-lab"></i>
                                            No sample requests yet.
                                        </td>
                                    </tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="browseReverseModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <form method="POST" id="browseReverseForm">
                @csrf
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                        <h4 class="modal-title">Revision Comments</h4>
                    </div>
                    <div class="modal-body">
                        <p style="margin-bottom:10px;color:#6b7280;">
                            Revision comments are required before reversing.
                        </p>
                        <textarea name="revision_comments" id="browse_revision_comments" class="form-control" rows="5"
                                  required minlength="3"
                                  placeholder="Explain what needs to be revised..."></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning">Reverse to Sale Rep</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @if (checkUserRoles('admin'))
        <div class="modal fade" id="browseDeleteModal" tabindex="-1" role="dialog">
            <div class="modal-dialog" role="document">
                <form method="POST" id="browseDeleteForm">
                    @csrf
                    @method('DELETE')
                    <div class="modal-content">
                        <div class="modal-header">
                            <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                            <h4 class="modal-title">Delete Sample Request <span id="browse_delete_ref"></span></h4>
                        </div>
                        <div class="modal-body">
                            <p style="margin-bottom:10px;color:#6b7280;">
                                Reason for deletion is required.
                            </p>
                            <textarea name="deletion_reason" id="browse_deletion_reason" class="form-control" rows="4"
                                      required minlength="3"
                                      placeholder="Enter reason for deletion..."></textarea>
                            @error('deletion_reason')
                                <span class="text-danger" style="display:block;margin-top:6px;">{{ $message }}</span>
                            @enderror
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-danger">Delete</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif
@stop

@section('javascript')
    <script>
        $(function () {
            $(document).on('submit', '.confirm-action-form', function (e) {
                var message = $(this).data('confirm') || 'Are you sure you want to do this?';
                if (!confirm(message)) {
                    e.preventDefault();
                    return false;
                }
            });

            $(document).on('click', '.open-browse-reverse', function () {
                var url = $(this).data('url');
                $('#browseReverseForm').attr('action', url);
                $('#browse_revision_comments').val('');
                $('#browseReverseModal').modal('show');
            });

            $('#browseReverseForm').on('submit', function (e) {
                var text = $.trim($('#browse_revision_comments').val() || '');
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

            $(document).on('click', '.open-browse-delete', function () {
                var url = $(this).data('url');
                var ref = $(this).data('ref');
                $('#browseDeleteForm').attr('action', url);
                $('#browse_delete_ref').text(ref ? ('#' + ref) : '');
                $('#browse_deletion_reason').val('');
                $('#browseDeleteModal').modal('show');
            });

            $('#browseDeleteForm').on('submit', function (e) {
                var text = $.trim($('#browse_deletion_reason').val() || '');
                if (text.length < 3) {
                    e.preventDefault();
                    toastr ? toastr.error('Please enter a deletion reason.') : alert('Please enter a deletion reason.');
                    return false;
                }
                if (!confirm('Are you sure you want to delete this sample request?')) {
                    e.preventDefault();
                    return false;
                }
            });

            @if ($errors->has('deletion_reason'))
                @if (session('delete_form_action'))
                    $('#browseDeleteForm').attr('action', @json(session('delete_form_action')));
                @endif
                @if (session('delete_form_ref'))
                    $('#browse_delete_ref').text('#' + @json(session('delete_form_ref')));
                @endif
                $('#browse_deletion_reason').val(@json(old('deletion_reason')));
                $('#browseDeleteModal').modal('show');
            @endif
        });
    </script>
    @include('vendor.voyager.sample-request.partials.attachment-viewer')
@stop
