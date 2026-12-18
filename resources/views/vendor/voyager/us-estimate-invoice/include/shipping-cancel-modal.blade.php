@if (checkUserRoles('admin'))
    @php
        $shipCancelQueryId = $estimate->po_num && $estimate->po_num !== 'manual' ? $estimate->po_num : null;
    @endphp

    <style>
        .ship-cancel-btn {
            margin: 0;
            padding: 8px 16px;
            background: #fff !important;
            border: 1px solid #dc2626 !important;
            color: #b91c1c !important;
            font-weight: 700;
            width: auto !important;
        }
        .ship-cancel-btn:hover,
        .ship-cancel-btn:focus {
            background: #fef2f2 !important;
            color: #991b1b !important;
        }
        .ship-cancel-option {
            display: block;
            width: 100%;
            text-align: left;
            margin-bottom: 10px;
            padding: 12px 14px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            background: #fff;
            font-weight: 700;
            color: #0f172a;
        }
        .ship-cancel-option.active,
        .ship-cancel-option:hover {
            border-color: #38bdf8;
            background: #f0f9ff;
            color: #075985;
        }
        .ship-cancel-option small {
            display: block;
            margin-top: 4px;
            font-weight: 500;
            color: #64748b;
        }
        #shipCancelModal .modal-content {
            border-radius: 12px;
            overflow: hidden;
        }
        #shipCancelModal .modal-header {
            background: linear-gradient(90deg, #fff1f2, #f8fafc);
            border-bottom: 1px solid #e2e8f0;
        }
    </style>

    <button type="button"
            class="btn btn-lg hidden-print ship-cancel-btn"
            data-toggle="modal"
            data-target="#shipCancelModal">
        <i class="voyager-x"></i> Cancel
    </button>

    <div class="modal fade" id="shipCancelModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <h4 class="modal-title">Cancel Shipping Calculate</h4>
                </div>
                <div class="modal-body">
                    <p style="margin-bottom: 14px; color: #475569;">
                        Cancel this estimate invoice and move the related query to:
                    </p>

                    <button type="button" class="ship-cancel-option" data-action="quote">
                        Quote
                        <small>Cancel estimate and keep/return query on Quote.</small>
                    </button>
                    <button type="button" class="ship-cancel-option" data-action="return_to_rep">
                        Return to Rep
                        <small>Cancel estimate and send query back to sales rep.</small>
                    </button>
                    <button type="button" class="ship-cancel-option" data-action="price_revision">
                        Request Price Revision
                        <small>Cancel estimate and send query for price revision.</small>
                    </button>

                    <div class="form-group" id="shipCancelCommentsWrap" style="display:none; margin-top: 12px;">
                        <label for="shipCancelComments">Reason / Comments <span style="color:#dc2626">*</span></label>
                        <textarea id="shipCancelComments" class="form-control" rows="3"
                                  placeholder="Enter reason for this action"></textarea>
                    </div>

                    <input type="hidden" id="shipCancelAction" value="">
                    <input type="hidden" id="shipCancelEstimateId" value="{{ $estimate->id }}">
                    <input type="hidden" id="shipCancelQueryId" value="{{ $shipCancelQueryId }}">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-danger" id="shipCancelConfirmBtn" disabled>
                        Confirm Cancel
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            if (window.__shipCancelModalBound) return;
            window.__shipCancelModalBound = true;

            function needsComments(action) {
                return action === 'return_to_rep' || action === 'price_revision';
            }

            $(document).on('click', '.ship-cancel-option', function () {
                var action = $(this).data('action');
                $('.ship-cancel-option').removeClass('active');
                $(this).addClass('active');
                $('#shipCancelAction').val(action);

                if (needsComments(action)) {
                    $('#shipCancelCommentsWrap').show();
                } else {
                    $('#shipCancelCommentsWrap').hide();
                }
                $('#shipCancelConfirmBtn').prop('disabled', false);
            });

            $(document).on('click', '#shipCancelConfirmBtn', function () {
                var action = $('#shipCancelAction').val();
                var estimateId = $('#shipCancelEstimateId').val();
                var comments = ($('#shipCancelComments').val() || '').trim();

                if (!action) {
                    toastr.error('Please select an option');
                    return;
                }
                if (needsComments(action) && !comments) {
                    toastr.error('Comments are required for this action');
                    return;
                }
                if (!confirm('Are you sure you want to cancel and proceed?')) {
                    return;
                }

                var $btn = $(this);
                $btn.prop('disabled', true).text('Processing…');

                $.ajax({
                    url: "{{ url('admin/us-estimate-invoice') }}/" + estimateId + "/shipping-cancel",
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content')
                            || $('input[name="_token"]').first().val(),
                        action: action,
                        comments: comments
                    },
                    success: function (res) {
                        if (res.status === 'success') {
                            toastr.success(res.message || 'Cancelled');
                            $('#shipCancelModal').modal('hide');
                            window.location.href = res.redirect_url || "{{ url('admin/us-estimate-invoice') }}";
                            return;
                        }
                        toastr.error((res && res.message) || 'Cancel failed');
                        $btn.prop('disabled', false).text('Confirm Cancel');
                    },
                    error: function (xhr) {
                        var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Cancel failed';
                        toastr.error(msg);
                        $btn.prop('disabled', false).text('Confirm Cancel');
                    }
                });
            });
        })();
    </script>
@endif
