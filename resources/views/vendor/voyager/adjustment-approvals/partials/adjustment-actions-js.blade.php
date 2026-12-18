<script>
    (function () {
        function isPageMode() {
            return parseInt($('#adjustmentDetailsContent').data('page-mode'), 10) === 1
                || !$('#adjustmentDetailsModal').length;
        }

        function afterActionSuccess(message) {
            if (typeof toastr !== 'undefined') {
                toastr.success(message);
            }
            if (isPageMode()) {
                // Full page is opened in a new tab — close it after submit.
                setTimeout(function () {
                    window.close();
                    // Fallback if browser blocks close (tab not opened via script/link).
                    setTimeout(function () {
                        if (!window.closed) {
                            const redirectTo = $('#adjustmentDetailsContent').data('redirect-after')
                                || '/admin/invoice-adjustments';
                            window.location.href = redirectTo;
                        }
                    }, 300);
                }, 500);
                return;
            }
            if ($('#adjustmentDetailsModal').length) {
                $('#adjustmentDetailsModal').modal('hide');
            }
            if (typeof refreshTable === 'function') {
                setTimeout(function () {
                    refreshTable();
                }, 500);
            }
        }

        function ajaxErrorMessage(xhr, fallback) {
            if (xhr.responseJSON && xhr.responseJSON.message) {
                return xhr.responseJSON.message;
            }
            if (xhr.status === 0) {
                return 'Network error - please check your connection';
            }
            if (xhr.status === 404) {
                return 'Adjustment not found';
            }
            if (xhr.status === 500) {
                return 'Server error occurred';
            }
            return fallback;
        }

        window.setAdjustmentModalData = function (data) {
            const $content = $('#adjustmentDetailsContent');
            $content.data('invoice-total', data.invoice_total || 0);
            $content.data('invoice-existing-discount', data.invoice_existing_discount || 0);
            $content.data('invoice-existing-shipping', data.invoice_existing_shipping || 0);
            $content.data('includes-discount', data.includes_discount ? 1 : 0);
            $content.data('includes-shipment', data.includes_shipment ? 1 : 0);
            $content.data('adjustment-type', data.adjustment_type);
            $content.data('discount-amount', data.discount_amount || 0);
            $content.data('shipment-amount', data.shipment_amount || 0);
        };

        window.recalcAdjustmentTotals = function () {
            try {
                const $content = $('#adjustmentDetailsContent');
                const invoiceTotal = parseFloat($content.data('invoice-total') || 0);
                const includesDiscount = parseInt($content.data('includes-discount'), 10) === 1;
                const includesShipment = parseInt($content.data('includes-shipment'), 10) === 1;
                const discountInput = $('#adjustmentDiscountAmountInput');
                const shipmentInput = $('#adjustmentShipmentAmountInput');
                const singleInput = $('#adjustmentAmountInput');
                const adjustmentType = parseInt($content.data('adjustment-type'), 10);

                let requestedDiscount = discountInput.length
                    ? (parseFloat(discountInput.val()) || 0)
                    : (parseFloat($content.data('discount-amount')) || 0);
                let requestedShipment = shipmentInput.length
                    ? (parseFloat(shipmentInput.val()) || 0)
                    : (parseFloat($content.data('shipment-amount')) || 0);

                if (singleInput.length) {
                    const singleAmount = parseFloat(singleInput.val()) || 0;
                    if (adjustmentType === 1) requestedDiscount = singleAmount;
                    if (adjustmentType === 2) requestedShipment = singleAmount;
                }

                let totalAfterAdjustment = invoiceTotal;
                if (includesDiscount) {
                    totalAfterAdjustment -= Math.abs(requestedDiscount);
                }
                if (includesShipment) {
                    totalAfterAdjustment += Math.abs(requestedShipment);
                }
                totalAfterAdjustment = Math.max(0, totalAfterAdjustment);
                $('#totalAfterAdjustmentDisplay').text(
                    '$' + totalAfterAdjustment.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',')
                );
            } catch (error) {
                console.error('Error updating total:', error);
            }
        };

        $(document).off('input.adjActions', '#adjustmentAmountInput, #adjustmentDiscountAmountInput, #adjustmentShipmentAmountInput')
            .on('input.adjActions', '#adjustmentAmountInput, #adjustmentDiscountAmountInput, #adjustmentShipmentAmountInput', function () {
                window.recalcAdjustmentTotals();
            });

        $(document).off('click.adjActions', '.approveAdjustmentFromModal')
            .on('click.adjActions', '.approveAdjustmentFromModal', function (e) {
                try {
                    e.preventDefault();
                    const id = $(this).attr('data-id') || e.target.getAttribute('data-id');
                    const adjustmentAmountInput = $('#adjustmentAmountInput');
                    const discountInput = $('#adjustmentDiscountAmountInput');
                    const shipmentInput = $('#adjustmentShipmentAmountInput');
                    let adjustmentAmount = null;
                    let discountAmount = null;
                    let shipmentAmount = null;

                    if (discountInput.length || shipmentInput.length) {
                        if (discountInput.length) {
                            discountAmount = parseFloat(discountInput.val());
                            if (isNaN(discountAmount) || discountAmount < 0) {
                                toastr.error('Please enter a valid discount amount');
                                return;
                            }
                        }
                        if (shipmentInput.length) {
                            shipmentAmount = parseFloat(shipmentInput.val());
                            if (isNaN(shipmentAmount) || shipmentAmount < 0) {
                                toastr.error('Please enter a valid shipment amount');
                                return;
                            }
                        }
                    } else if (adjustmentAmountInput.length > 0) {
                        adjustmentAmount = parseFloat(adjustmentAmountInput.val());
                        if (isNaN(adjustmentAmount) || adjustmentAmount < 0) {
                            toastr.error('Please enter a valid adjustment amount');
                            return;
                        }
                    }

                    if (!confirm('Are you sure you want to approve this adjustment request?')) {
                        return;
                    }

                    if (typeof showCustomLoaderMaster === 'function') {
                        showCustomLoaderMaster();
                    }

                    const data = {
                        status: 2,
                        token: typeof csrfToken !== 'undefined' ? csrfToken : $('meta[name="csrf-token"]').attr('content')
                    };
                    if (discountAmount !== null) data.discount_amount = discountAmount;
                    if (shipmentAmount !== null) data.shipment_amount = shipmentAmount;
                    if (adjustmentAmount !== null) data.amount = adjustmentAmount;

                    $.ajax({
                        url: '/admin/invoice-adjustments/' + id,
                        type: 'PUT',
                        data: data,
                        success: function (response) {
                            if (typeof hideCustomLoaderMaster === 'function') {
                                hideCustomLoaderMaster();
                            }
                            if (response.status === 'success') {
                                afterActionSuccess(response.message);
                            } else {
                                toastr.error(response.message || 'Error approving adjustment');
                            }
                        },
                        error: function (xhr) {
                            if (typeof hideCustomLoaderMaster === 'function') {
                                hideCustomLoaderMaster();
                            }
                            toastr.error(ajaxErrorMessage(xhr, 'Error approving adjustment'));
                        }
                    });
                } catch (error) {
                    console.error('Error in approveAdjustmentFromModal:', error);
                    toastr.error('Unexpected error occurred: ' + error.message);
                }
            });

        $(document).off('click.adjActions', '.rejectAdjustmentFromModal')
            .on('click.adjActions', '.rejectAdjustmentFromModal', function (e) {
                try {
                    e.preventDefault();
                    const id = $(this).attr('data-id') || e.target.getAttribute('data-id');

                    if (!confirm('Are you sure you want to reject this adjustment?')) {
                        return;
                    }

                    if (typeof showCustomLoaderMaster === 'function') {
                        showCustomLoaderMaster();
                    }

                    $.ajax({
                        url: '/admin/invoice-adjustments/' + id,
                        type: 'PUT',
                        data: {
                            status: 1,
                            token: typeof csrfToken !== 'undefined' ? csrfToken : $('meta[name="csrf-token"]').attr('content')
                        },
                        success: function (response) {
                            if (typeof hideCustomLoaderMaster === 'function') {
                                hideCustomLoaderMaster();
                            }
                            if (response.status === 'success') {
                                afterActionSuccess(response.message);
                            } else {
                                toastr.error(response.message || 'Error rejecting adjustment');
                            }
                        },
                        error: function (xhr) {
                            if (typeof hideCustomLoaderMaster === 'function') {
                                hideCustomLoaderMaster();
                            }
                            toastr.error(ajaxErrorMessage(xhr, 'Error rejecting adjustment'));
                        }
                    });
                } catch (error) {
                    console.error('Error in rejectAdjustmentFromModal:', error);
                    toastr.error('Unexpected error occurred: ' + error.message);
                }
            });

        $(document).off('click.adjActions', '.load-invoice-preview')
            .on('click.adjActions', '.load-invoice-preview', function (e) {
                try {
                    e.preventDefault();
                    const invoiceId = $(this).data('invoice-id');
                    if (!invoiceId) {
                        toastr.error('Invoice ID not found');
                        return;
                    }

                    $('#invoicePreviewPlaceholder').hide();
                    $('#invoiceIframeLoader').show();
                    $('#invoicePreviewIframe').hide();

                    const invoiceUrl = (typeof baseURL !== 'undefined' ? baseURL : '') + '/admin/query-account/' + invoiceId;
                    const iframe = $('#invoicePreviewIframe');
                    iframe.attr('src', invoiceUrl);
                    iframe.off('load.adjPreview').on('load.adjPreview', function () {
                        $('#invoiceIframeLoader').hide();
                        iframe.show();
                    });

                    setTimeout(function () {
                        if ($('#invoiceIframeLoader').is(':visible')) {
                            $('#invoiceIframeLoader').hide();
                            $('#invoicePreviewPlaceholder').html(
                                '<div class="text-center">' +
                                '<i class="voyager-warning" style="font-size: 64px; margin-bottom: 15px; color: #dc3545; opacity: 0.5;"></i>' +
                                '<h4>Failed to Load Invoice</h4>' +
                                '<p>The invoice could not be loaded. Please try again.</p>' +
                                '<button class="btn btn-primary load-invoice-preview" data-invoice-id="' + invoiceId + '">' +
                                '<i class="fa fa-refresh"></i> Retry</button></div>'
                            ).show();
                        }
                    }, 10000);
                } catch (error) {
                    console.error('Error loading invoice preview:', error);
                    toastr.error('Error loading invoice preview: ' + error.message);
                    $('#invoiceIframeLoader').hide();
                    $('#invoicePreviewPlaceholder').show();
                }
            });

        // Nested attachment viewer (keeps adjustment details modal open)
        function isAdjustmentAttachmentImage(url) {
            return /\.(png|jpe?g|gif|webp|bmp|svg)(\?|$)/i.test(url || '');
        }

        function isAdjustmentAttachmentOfficeDoc(url) {
            return /\.(docx?|xlsx?|pptx?|zip|rar)(\?|$)/i.test(url || '');
        }

        function resetAdjustmentAttachmentPreview() {
            $('#adjustmentAttachmentImage').attr('src', '');
            $('#adjustmentAttachmentFrame').attr('src', '');
            $('#adjustmentAttachmentImageWrap, #adjustmentAttachmentFrameWrap, #adjustmentAttachmentFallback').hide();
        }

        function showAdjustmentAttachment(url) {
            if (!url) {
                toastr.error('Attachment URL not found');
                return;
            }
            if (!$('#adjustmentAttachmentModal').length) {
                window.open(url, '_blank');
                return;
            }

            resetAdjustmentAttachmentPreview();
            $('#adjustmentAttachmentDownloadLink, #adjustmentAttachmentOpenLink').attr('href', url);

            if (isAdjustmentAttachmentImage(url)) {
                $('#adjustmentAttachmentImage').attr('src', url);
                $('#adjustmentAttachmentImageWrap').show();
            } else if (isAdjustmentAttachmentOfficeDoc(url)) {
                $('#adjustmentAttachmentFallback').show();
            } else {
                $('#adjustmentAttachmentFrame').attr('src', url);
                $('#adjustmentAttachmentFrameWrap').show();
            }

            var $modal = $('#adjustmentAttachmentModal');
            $modal.modal({ backdrop: true, keyboard: true, show: true });

            setTimeout(function () {
                $('.modal-backdrop').not('.adjustment-attachment-backdrop').last()
                    .addClass('adjustment-attachment-backdrop')
                    .css('z-index', 1060);
                $modal.css('z-index', 1065);
            }, 10);
        }

        $(document).off('click.adjAttachment', '.view-adjustment-attachment')
            .on('click.adjAttachment', '.view-adjustment-attachment', function (e) {
                e.preventDefault();
                e.stopPropagation();
                showAdjustmentAttachment($(this).data('url') || $(this).attr('href'));
            });

        $('#adjustmentAttachmentModal')
            .off('hidden.bs.modal.adjAttachment')
            .on('hidden.bs.modal.adjAttachment', function () {
                resetAdjustmentAttachmentPreview();
                $('.modal-backdrop.adjustment-attachment-backdrop').remove();
                if ($('#adjustmentDetailsModal').hasClass('in') || $('#adjustmentDetailsModal').is(':visible')) {
                    $('body').addClass('modal-open');
                }
            });
    })();
</script>
