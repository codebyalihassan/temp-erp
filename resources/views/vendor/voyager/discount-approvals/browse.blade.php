@extends('voyager::master')

@php  $access = new App\InvoiceDiscount; @endphp
@can('browse', $access)

    @section('page_header')
        <div class="container-fluid">
            <p class="page-title" style="display: flex; align-items: center; gap: 10px;">
                <i class="voyager-shop"></i> Discount Approvals
                <button type="button" class="btn btn-sm btn-primary" onclick="refreshTable()" title="Refresh Table">
                    <i class="voyager-refresh"></i> Refresh
                </button>
            </p>
        </div>
    @stop

    @section('content')
        <div class="page-content browse container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <div class="panel panel-bordered">
                        <div class="panel-body">
                            <ul class="nav nav-tabs" id="myTab"
                                style="display: flex; justify-content: center; align-items: center; background-color: #f1f1f1; padding: 10px;margin-bottom: 30px;">
                                @foreach ($statuses as $key => $status)
                                    <li class="{{ $key == '0' ? 'active' : '' }} browse-heading" style="margin-right: 10px;" data-key="{{ $key }}">
                                        <a data-toggle="tab" href="#discountApprovals{{ $key }}"
                                            style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">
                                            {{ $status }}
                                            <span
                                                style="background-color: #ccc; color: #fff; padding: 2px 5px; margin-left: 5px;">({{ @$discounts[$key] ? $discounts[$key]->count() : 0 }})</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                            <div class="table-responsive" id="tableContainer">
                                <div class="text-center" style="padding: 20px;">
                                    <i class="fa fa-spinner fa-spin"></i> Loading table data...
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <!-- Discount Details Modal -->
        <div class="modal fade" id="discountDetailsModal" tabindex="-1" role="dialog" aria-labelledby="discountDetailsModalLabel" aria-hidden="true">
            <div class="modal-dialog" role="document" style="width: 95%; max-width: 1600px;">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="discountDetailsModalLabel">Invoice Discount Details</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body" style="padding: 0;">
                        <div class="row" style="margin: 0; min-height: 600px;">
                            <!-- Part 1: Discount Details -->
                            <div class="col-md-5" id="discountDetailsContent" style="padding: 20px; border-right: 2px solid #e0e0e0; overflow-y: auto; max-height: 600px;">
                                <div class="text-center">
                                    <i class="fa fa-spinner fa-spin"></i> Loading...
                                </div>
                            </div>
                            
                            <!-- Part 2: Invoice Preview -->
                            <div class="col-md-7" id="invoicePreviewContainer" style="padding: 0; position: relative; background: #f8f9fa;">
                                <div id="invoicePreviewPlaceholder" style="display: flex; align-items: center; justify-content: center; height: 100%; min-height: 600px; color: #999;">
                                    <div class="text-center">
                                        <i class="voyager-eye" style="font-size: 64px; margin-bottom: 15px; opacity: 0.3;"></i>
                                        <h4>Invoice Preview</h4>
                                        <p>Click on the invoice number to view details</p>
                                    </div>
                                </div>
                                <div id="invoiceIframeLoader" style="display: none; position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); text-align: center;">
                                    <i class="fa fa-spinner fa-spin" style="font-size: 32px; color: #007bff;"></i>
                                    <p style="margin-top: 10px; color: #666;">Loading invoice...</p>
                                </div>
                                <iframe id="invoicePreviewIframe" style="display: none; width: 100%; height: 600px; border: none;"></iframe>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan

    @section('javascript')
    <script>
        // Refresh table function
        function refreshTable() {
            const tableContainer = $('#tableContainer');
            tableContainer.html('<div class="text-center" style="padding: 20px;"><i class="fa fa-spinner fa-spin"></i> Loading table data...</div>');
            
            // Get selected tab status
            const activeTab = $('.browse-heading.active');
            const status = activeTab.length > 0 ? activeTab.data('key') : '0';
            
            $.ajax({
                url: '/admin/invoice-discounts/get/data',
                type: 'GET',
                data: {
                    status: status
                },
                success: function(response) {
                    if (response.status === 'success') {
                        tableContainer.html(response.html);
                    } else {
                        tableContainer.html('<div class="alert alert-danger">Error loading table data. Please try again.</div>');
                        console.error('Error loading table:', response.message);
                    }
                },
                error: function(xhr, status, error) {
                    tableContainer.html('<div class="alert alert-danger">Error loading table data. Please try again.</div>');
                    console.error('Error loading table:', error);
                }
            });
        }

        $(document).ready(function() {
            refreshTable();
            
            // Refresh table when tab is clicked
            $(document).on('click', '.browse-heading a', function() {
                setTimeout(function() {
                    refreshTable();
                }, 100);
            });
        })

        $(document).on("click", ".viewDiscountDetails", function(e) {
            try {
                e.preventDefault()
                const id = e.target.getAttribute("data-id")
                
                // Reset iframe when opening modal
                $('#invoicePreviewPlaceholder').show()
                $('#invoicePreviewIframe').hide().attr('src', '')
                $('#invoiceIframeLoader').hide()
                
                $.ajax({
                    url: `/admin/invoice-discounts/${id}`,
                    type: 'GET',
                    success: function(response) {
                        try {
                            if (response.status === "success") {
                                $('#discountDetailsContent').html(response.html)
                                $('#discountDetailsContent').data('invoice-total', response.data.invoice_total)
                            } else {
                                toastr.error(response.message || "Error loading discount details")
                            }
                        } catch (error) {
                            console.error("Error in view discount details success callback:", error)
                            toastr.error("Error processing discount details: " + error.message)
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error("AJAX error in view discount details:", xhr, status, error)
                        let errorMessage = "Error loading discount details"

                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMessage = xhr.responseJSON.message
                        } else if (xhr.status === 0) {
                            errorMessage = "Network error - please check your connection"
                        } else if (xhr.status === 404) {
                            errorMessage = "Discount details not found"
                        } else if (xhr.status === 500) {
                            errorMessage = "Server error occurred"
                        }

                        toastr.error(errorMessage)
                    }
                })
            } catch (error) {
                console.error("Error in viewDiscountDetails click handler:", error)
                toastr.error("Unexpected error occurred: " + error.message)
            }
        })

        // Load invoice in iframe when invoice link is clicked
        $(document).on("click", ".load-invoice-preview", function(e) {
            try {
                e.preventDefault()
                const invoiceId = $(this).data('invoice-id')
                
                if (!invoiceId) {
                    toastr.error("Invoice ID not found")
                    return
                }
                
                // Show loader and hide placeholder
                $('#invoicePreviewPlaceholder').hide()
                $('#invoiceIframeLoader').show()
                $('#invoicePreviewIframe').hide()
                
                // Build invoice URL with iframe parameter
                // const invoiceUrl = `${baseURL}/admin/query-account/${invoiceId}`
                const invoiceUrl = `https://erp.print247.us/admin/query-account/${invoiceId}`
                
                // Set iframe src
                const iframe = $('#invoicePreviewIframe')
                iframe.attr('src', invoiceUrl)
                
                // Handle iframe load
                iframe.off('load').on('load', function() {
                    $('#invoiceIframeLoader').hide()
                    iframe.show()
                })
                
                // Handle iframe error (timeout after 10 seconds)
                setTimeout(function() {
                    if ($('#invoiceIframeLoader').is(':visible')) {
                        $('#invoiceIframeLoader').hide()
                        $('#invoicePreviewPlaceholder').html(`
                            <div class="text-center">
                                <i class="voyager-warning" style="font-size: 64px; margin-bottom: 15px; color: #dc3545; opacity: 0.5;"></i>
                                <h4>Failed to Load Invoice</h4>
                                <p>The invoice could not be loaded. Please try again.</p>
                                <button class="btn btn-primary load-invoice-preview" data-invoice-id="${invoiceId}">
                                    <i class="fa fa-refresh"></i> Retry
                                </button>
                            </div>
                        `).show()
                    }
                }, 10000)
                
            } catch (error) {
                console.error("Error loading invoice preview:", error)
                toastr.error("Error loading invoice preview: " + error.message)
                $('#invoiceIframeLoader').hide()
                $('#invoicePreviewPlaceholder').show()
            }
        })

        $(document).on("input", "#discountAmountInput", function(e) {
            try {
                const invoiceTotal = parseFloat($('#discountDetailsContent').data('invoice-total') || 0);
                const discountAmount = parseFloat($(this).val()) || 0;
                const totalAfterDiscount = invoiceTotal - discountAmount;
                
                $('#totalAfterDiscountDisplay').text('$' + totalAfterDiscount.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ","));

                const discountedCosts = document.querySelectorAll(".discounted-cost");
                discountedCosts.forEach(function(element) {
                    const projectDetails = JSON.parse(element.getAttribute("data-details") || '{}');
                    console.log("projectDetails",projectDetails);
                    if (projectDetails && projectDetails.project_sharing && projectDetails.project_cost && projectDetails.qty) {
                        const projectSharePercent = parseFloat(projectDetails.project_sharing);
                        const projectCost = parseFloat(projectDetails.project_cost);
                        const qty = parseFloat(projectDetails.qty);
                        
                        const projectDiscountAmount = (projectSharePercent / 100) * discountAmount;
                        const discountedProjectCost = projectCost - projectDiscountAmount;
                        const discountedUnitPrice = discountedProjectCost / qty;
                        
                        element.textContent = discountedUnitPrice.toFixed(3);
                    }
                });
            } catch (error) {
                console.error("Error updating total:", error);
            }
        })

        $(document).on("click", ".approveDiscountFromModal", function(e) {
            try {
                e.preventDefault()
                const id = e.target.getAttribute("data-id")
                const discountAmountInput = $('#discountAmountInput');
                let discountAmount = null;
                
                // Get updated discount amount if input exists (pending status)
                if (discountAmountInput.length > 0) {
                    discountAmount = parseFloat(discountAmountInput.val());
                    if (isNaN(discountAmount) || discountAmount < 0) {
                        toastr.error("Please enter a valid discount amount");
                        return;
                    }
                }
                
                if (confirm("Are you sure you want to approve this discount?")) {
                    showCustomLoaderMaster()
                    const data = {
                        status: 2,
                        token: csrfToken
                    };
                    
                    // Add discount amount if it was updated
                    if (discountAmount !== null) {
                        data.discount_amount = discountAmount;
                    }

                    $.ajax({
                        url: `/admin/invoice-discounts/${id}`,
                        type: 'PUT',
                        data: data,
                        success: function(response) {
                            try {
                                if (response.status === "success") {
                                    toastr.success(response.message)
                                    $('#discountDetailsModal').modal('hide')
                                    setTimeout(function() {
                                        refreshTable()
                                    }, 500)
                                } else {
                                    toastr.error(response.message || "Error approving discount")
                                }
                            } catch (error) {
                                console.error("Error in approve discount success callback:", error)
                                toastr.error("Error processing approval: " + error.message)
                            }
                            hideCustomLoaderMaster()
                        },
                        error: function(xhr, status, error) {
                            console.error("AJAX error in approve discount:", xhr, status, error)
                            hideCustomLoaderMaster()
                            let errorMessage = "Error approving discount"

                            if (xhr.responseJSON && xhr.responseJSON.message) {
                                errorMessage = xhr.responseJSON.message
                            } else if (xhr.status === 0) {
                                errorMessage = "Network error - please check your connection"
                            } else if (xhr.status === 404) {
                                errorMessage = "Discount not found"
                            } else if (xhr.status === 500) {
                                errorMessage = "Server error occurred"
                            }

                            toastr.error(errorMessage)
                        }
                    })
                }
            } catch (error) {
                console.error("Error in approveDiscountFromModal click handler:", error)
                toastr.error("Unexpected error occurred: " + error.message)
            }
        })

        $(document).on("click", ".rejectDiscountFromModal", function(e) {
            try {
                e.preventDefault()
                const id = e.target.getAttribute("data-id")
                
                if (confirm("Are you sure you want to reject this discount?")) {
                    showCustomLoaderMaster()
                    const data = {
                        status: 1,
                        token: csrfToken
                    }

                    $.ajax({
                        url: `/admin/invoice-discounts/${id}`,
                        type: 'PUT',
                        data: data,
                        success: function(response) {
                            try {
                                if (response.status === "success") {
                                    toastr.success(response.message)
                                    $('#discountDetailsModal').modal('hide')
                                    setTimeout(function() {
                                        refreshTable()
                                    }, 500)
                                } else {
                                    toastr.error(response.message || "Error rejecting discount")
                                }
                            } catch (error) {
                                console.error("Error in reject discount success callback:", error)
                                toastr.error("Error processing rejection: " + error.message)
                            }
                            hideCustomLoaderMaster()
                        },
                        error: function(xhr, status, error) {
                            console.error("AJAX error in reject discount:", xhr, status, error)
                            hideCustomLoaderMaster()
                            let errorMessage = "Error rejecting discount"

                            if (xhr.responseJSON && xhr.responseJSON.message) {
                                errorMessage = xhr.responseJSON.message
                            } else if (xhr.status === 0) {
                                errorMessage = "Network error - please check your connection"
                            } else if (xhr.status === 404) {
                                errorMessage = "Discount not found"
                            } else if (xhr.status === 500) {
                                errorMessage = "Server error occurred"
                            }

                            toastr.error(errorMessage)
                        }
                    })
                }
            } catch (error) {
                console.error("Error in rejectDiscountFromModal click handler:", error)
                toastr.error("Unexpected error occurred: " + error.message)
            }
        })

        $(document).on("click", ".updateRequest", async function(e) {
            try {
                e.preventDefault()
                showCustomLoaderMaster()
                const id = e.target.getAttribute("data-id")
                const status = e.target.getAttribute("data-status")
                const data = {
                    status: status,
                    token: csrfToken
                }

                if (confirm(`Are you sure to want to ${status === '1' ? 'reject' : 'approve'} this?`)) {
                    $.ajax({
                        url: `/admin/invoice-discounts/${id}`,
                        type: 'PUT',
                        data: data,
                        success: function(response) {
                            try {
                                if (response.status === "success") {
                                    toastr.success(response.message)
                                    refreshTable()
                                } else {
                                    toastr.error(response.message || "Unknown error occurred")
                                }
                            } catch (error) {
                                console.error("Error in check approval status success callback:",
                                    error)
                                toastr.error("Error processing approval status: " + error.message)
                            }
                            hideCustomLoaderMaster()
                        },
                        error: function(xhr, status, error) {
                            console.error("AJAX error in check approval status:", xhr, status,
                                error)
                            hideCustomLoaderMaster()
                            let errorMessage = "Error checking approval status"

                            if (xhr.responseJSON && xhr.responseJSON.message) {
                                errorMessage = xhr.responseJSON.message
                            } else if (xhr.status === 0) {
                                errorMessage = "Network error - please check your connection"
                            } else if (xhr.status === 404) {
                                errorMessage = "Approval status check failed"
                            } else if (xhr.status === 500) {
                                errorMessage = "Server error occurred"
                            }

                            toastr.error(errorMessage)
                        }
                    })
                } else {
                    hideCustomLoaderMaster()
                }
            } catch (error) {
                console.error("Error in approveRequest click handler:", error)
                hideCustomLoaderMaster()
                toastr.error("Unexpected error occurred: " + error.message)
            }
        })

        const discountDetailsContentHTML = $("#discountDetailsContent").html();
        const invoicePreviewPlaceholderHTML = $("#invoicePreviewPlaceholder").html();

        $("#discountDetailsModal").on("hidden.bs.modal", function() {
            $("#discountDetailsContent").html(discountDetailsContentHTML)
            $("#invoicePreviewPlaceholder").html(invoicePreviewPlaceholderHTML)
        })

    </script>
@stop





