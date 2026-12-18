@extends('voyager::master')

@if(checkUserRoles('admin', 'sales', 'supervisor', 'ecom-sales-supervisor', 'it_department', 'accounts-manager'))

    @section('page_header')
        <div class="container-fluid">
            <p class="page-title" style="display: flex; align-items: center; gap: 10px;">
                <i class="voyager-shop"></i> Invoice Adjustment Approvals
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
                                        <a data-toggle="tab" href="#adjustmentApprovals{{ $key }}"
                                            style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">
                                            {{ $status }}
                                            <span
                                                style="background-color: #ccc; color: #fff; padding: 2px 5px; margin-left: 5px;">({{ @$adjustments[$key] ? $adjustments[$key]->count() : 0 }})</span>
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
    <!-- adjustment details Modal -->
        <div class="modal fade" id="adjustmentDetailsModal" tabindex="-1" role="dialog" aria-labelledby="adjustmentDetailsModalLabel" aria-hidden="true">
            <div class="modal-dialog" role="document" style="width: 95%; max-width: 1600px;">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="adjustmentDetailsModalLabel">Invoice Adjustment Details</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body" style="padding: 0;">
                        <div class="row" style="margin: 0; min-height: 600px;">
                            <!-- Part 1: adjustment details -->
                            <div class="col-md-5" id="adjustmentDetailsContent" style="padding: 20px; border-right: 2px solid #e0e0e0; overflow-y: auto; max-height: 600px;">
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
        @include('vendor.voyager.adjustment-approvals.partials.adjustment-attachment-modal')
    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')
@endif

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
                url: '/admin/invoice-adjustments/get/data',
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

            // Open from Pending Approvals (?open=id)
            const openId = new URLSearchParams(window.location.search).get('open');
            if (openId) {
                setTimeout(function() {
                    openAdjustmentModalById(openId);
                }, 400);
            }
        })

        function openAdjustmentModalById(id) {
            try {
                $('#invoicePreviewPlaceholder').show()
                $('#invoicePreviewIframe').hide().attr('src', '')
                $('#invoiceIframeLoader').hide()

                $.ajax({
                    url: `/admin/invoice-adjustments/${id}`,
                    type: 'GET',
                    dataType: 'json',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    success: function(response) {
                        try {
                            if (response.status === "success") {
                                $('#adjustmentDetailsContent').html(response.html)
                                setAdjustmentModalData(response.data)
                                $('#adjustmentDetailsModal').modal('show')
                            } else {
                                toastr.error(response.message || "Error loading adjustment details")
                            }
                        } catch (error) {
                            console.error("Error in open adjustment modal:", error)
                            toastr.error("Error processing adjustment details: " + error.message)
                        }
                    },
                    error: function(xhr) {
                        toastr.error((xhr.responseJSON && xhr.responseJSON.message) || "Error loading adjustment details")
                    }
                })
            } catch (error) {
                console.error("Error opening adjustment modal:", error)
            }
        }

        $(document).on("click", ".viewAdjustmentDetails", function(e) {
            try {
                e.preventDefault()
                const id = e.target.getAttribute("data-id")
                
                // Reset iframe when opening modal
                $('#invoicePreviewPlaceholder').show()
                $('#invoicePreviewIframe').hide().attr('src', '')
                $('#invoiceIframeLoader').hide()
                
                $.ajax({
                    url: `/admin/invoice-adjustments/${id}`,
                    type: 'GET',
                    dataType: 'json',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    success: function(response) {
                        try {
                            if (response.status === "success") {
                                $('#adjustmentDetailsContent').html(response.html)
                                setAdjustmentModalData(response.data)
                            } else {
                                toastr.error(response.message || "Error loading adjustment details")
                            }
                        } catch (error) {
                            console.error("Error in view adjustment details success callback:", error)
                            toastr.error("Error processing adjustment details: " + error.message)
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error("AJAX error in view adjustment details:", xhr, status, error)
                        let errorMessage = "Error loading adjustment details"

                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMessage = xhr.responseJSON.message
                        } else if (xhr.status === 0) {
                            errorMessage = "Network error - please check your connection"
                        } else if (xhr.status === 404) {
                            errorMessage = "adjustment details not found"
                        } else if (xhr.status === 500) {
                            errorMessage = "Server error occurred"
                        }

                        toastr.error(errorMessage)
                    }
                })
            } catch (error) {
                console.error("Error in viewAdjustmentDetails click handler:", error)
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
                        url: `/admin/invoice-adjustments/${id}`,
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

        const adjustmentDetailsContentHTML = $("#adjustmentDetailsContent").html();
        const invoicePreviewPlaceholderHTML = $("#invoicePreviewPlaceholder").html();

        $("#adjustmentDetailsModal").on("hidden.bs.modal", function() {
            $("#adjustmentDetailsContent").html(adjustmentDetailsContentHTML)
            $("#invoicePreviewPlaceholder").html(invoicePreviewPlaceholderHTML)
        })

    </script>
    @include('vendor.voyager.adjustment-approvals.partials.adjustment-actions-js')
@stop





