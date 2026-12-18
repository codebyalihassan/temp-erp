@extends('voyager::master')

@php $outward = new App\Models\UsCustomerOrder(); @endphp
@can('browse', $outward)
    @section('page_header')
        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-8" style="margin-bottom: 0px">
                    <p class="page-title">
                        <i class="voyager-double-left"></i>
                        US Orders
                    </p>
                </div>
            </div>
        </div>
    @stop

    @section('content')
        <div class="page-content browse container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <div class="panel panel-bordered">
                        <div class="panel-body" style="padding-top: 5px;padding-bottom: 5px;">
                            @include('vendor.voyager.filters',["__representative_filter" => false, "__product_filter" => false])
                        </div>
                        <div class="panel-body" style="padding-top: 0px;">
                            <ul class="nav nav-tabs" id="myTab"
                                style="display: flex; justify-content: center; background-color: #f1f1f1; padding: 10px;border-radius: 25px;box-shadow: 0px 2px 4px rgba(0, 0, 0, 0.25)">
                                @foreach ($tabs as $key => $tab)
                                    <li style="margin-right: 10px;" class="tab-filter" data-tab="{{ $key }}">
                                        <a data-toggle="tab" href="#{{ $tab }}"
                                            style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">
                                            {{ strtoupper($tab) }}
                                            <span class="counter"
                                                style="background-color: #ccc; color: #fff; padding: 2px 5px; margin-left: 5px;"></span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                            <div class="table-responsive">
                                <table id="ordersTable" class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Representative</th>
                                            <th>Order Ref</th>
                                            <th>Customer</th>
                                            <th>Job Date</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Change Status Modal -->
        <div class="modal fade" id="changeStatusModal" tabindex="-1" role="dialog">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                        <h4 class="modal-title">Change Order Status</h4>
                    </div>
                    <div class="modal-body">
                        <form id="changeStatusForm">
                            <input type="hidden" id="order_id" name="order_id">
                            <div class="form-group">
                                <label for="portal_ship_date">Ship Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="portal_ship_date" name="portal_ship_date" required>
                            </div>
                            <div class="form-group">
                                <label for="portal_carrier">Carrier</label>
                                <input type="text" class="form-control" id="portal_carrier" name="portal_carrier" placeholder="Enter carrier name">
                            </div>
                            <div class="form-group">
                                <label for="portal_ship_status">Ship Status <span class="text-danger">*</span></label>
                                <select class="form-control" id="portal_ship_status" name="portal_ship_status" required>
                                    <option value="">Select Status</option>
                                    <option value="Pending">Pending</option>
                                    <option value="Transit">Transit</option>
                                    <option value="Delivered">Delivered</option>
                                    <option value="Custom">Custom</option>
                                    <option value="Partially">Partially</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="portal_delivered_date">Delivered Date</label>
                                <input type="date" class="form-control" id="portal_delivered_date" name="portal_delivered_date" disabled>
                                <small class="form-text text-muted">This field is only enabled when Ship Status is "Delivered"</small>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-primary" id="submitChangeStatusBtn">Save Changes</button>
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
        const activeTabKey = getUrlPrefix() + '_tab';
        let dataTable;

        $(document).ready(function() {
            initializeDataTable();
        });

        function initializeDataTable() {
            const urlParams = new URLSearchParams(window.location.search);
            const url = `/admin/us-orders/get/table-data?${urlParams.toString()}`;

            dataTable = $('#ordersTable').DataTable({
                processing: true,
                serverSide: true,
                searchDelay: 500,
                ajax: {
                    url: url,
                    type: 'GET',
                    data: function(d) {
                        d.tab = localStorage.getItem(activeTabKey) || 'pending';
                        d.date_filter = localStorage.getItem(activeTabKey + 'date_filter');
                        d.customer_filter = localStorage.getItem(activeTabKey + 'customer_filter');
                    },
                    error: function(xhr, error, thrown) {
                        console.error('DataTable AJAX Error:', error, thrown);
                        $(".tab-filter").removeClass("disabled").css({
                            'pointer-events': 'auto',
                            'opacity': '1',
                            'cursor': 'pointer'
                        });
                    }
                },
                columns: [
                    { data: 'representative', name: 'representative' },
                    { data: 'ref_order_id', name: 'ref_order_id' },
                    { data: 'customer_name', name: 'customer_name' },
                    { data: 'job_date', name: 'job_date' },
                    { data: 'status', name: 'status' },
                    { data: 'actions', name: 'actions', orderable: false, searchable: false }
                ],
                order: [[0, 'desc']],
                pageLength: 25,
                lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
                language: {
                    processing: '<div class="spinner-border spinner-border-sm" role="status"></div> Processing...',
                    emptyTable: "No orders found",
                    info: "Showing _START_ to _END_ of _TOTAL_ orders",
                    infoEmpty: "Showing 0 to 0 of 0 orders",
                    infoFiltered: "(filtered from _MAX_ total orders)",
                    lengthMenu: "Show _MENU_ orders per page",
                    search: "Search:",
                    zeroRecords: "No matching orders found"
                },
                preDrawCallback: function(settings) {
                    if (settings.bProcessing || settings.ajax) {
                        $('#ordersTable tbody').empty();
                    }
                },
                drawCallback: function(settings) {
                    $(".tab-filter").removeClass("disabled").css({
                        'pointer-events': 'auto',
                        'opacity': '1',
                        'cursor': 'pointer'
                    });
                    const activeTab = localStorage.getItem(activeTabKey);
                    $('.tab-filter').each(function(index, element) {
                        const tabName = $(element).data("tab");
                        if (tabName == activeTab) {
                            $(element).addClass("active");
                        } else {
                            $(element).removeClass("active");
                        }
                    });
                }
            });
        }

        function refreshTable() {
            if (dataTable) {
                dataTable.ajax.reload();
            }
        }

        $(document).on("click", ".tab-filter", function() {
            localStorage.setItem(activeTabKey, $(this).data("tab"));
            $(".tab-filter").addClass("disabled").css({
                'pointer-events': 'none',
                'opacity': '0.6',
                'cursor': 'not-allowed'
            });
            refreshTable();
        });

        // Set default tab
        if (!localStorage.getItem(activeTabKey)) {
            localStorage.setItem(activeTabKey, 'pending');
        }

        // Change Status Modal Functionality
        $(document).on('click', '.change-status-btn', function() {
            const orderId = $(this).data('id');
            $('#order_id').val(orderId);
            $('#changeStatusForm')[0].reset();
            $('#portal_delivered_date').prop('disabled', true).removeAttr('required');
            $('#changeStatusModal').modal('show');
        });

        // Enable/disable delivered date based on ship status
        $(document).on('change', '#portal_ship_status', function() {
            const shipStatus = $(this).val();
            const deliveredDateField = $('#portal_delivered_date');
            
            if (shipStatus === 'Delivered') {
                deliveredDateField.prop('disabled', false).attr('required', 'required');
            } else {
                deliveredDateField.prop('disabled', true).removeAttr('required').val('');
            }
        });

        // Handle form submission
        $('#submitChangeStatusBtn').on('click', function() {
            const form = $('#changeStatusForm');
            
            // Validate form
            if (form[0].checkValidity() === false) {
                form[0].reportValidity();
                return;
            }

            const submitBtn = $(this);
            const originalText = submitBtn.html();
            submitBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Saving...');

            const formData = {
                portal_ship_date: $('#portal_ship_date').val(),
                portal_carrier: $('#portal_carrier').val(),
                portal_ship_status: $('#portal_ship_status').val(),
                portal_delivered_date: $('#portal_delivered_date').val() || null,
                _token: $('meta[name="csrf-token"]').attr('content')
            };

            $.ajax({
                url: '/admin/us-orders/' + $('#order_id').val() + '/update-status',
                type: 'POST',
                data: formData,
                success: function(response) {
                    if (response.status === 'success') {
                        toastr.success(response.message);
                        $('#changeStatusModal').modal('hide');
                        if (dataTable) {
                            dataTable.ajax.reload();
                        }
                    } else {
                        toastr.error(response.message || 'Error updating status');
                    }
                    submitBtn.prop('disabled', false).html(originalText);
                },
                error: function(xhr) {
                    const message = xhr.responseJSON?.message || 'Error updating status';
                    toastr.error(message);
                    submitBtn.prop('disabled', false).html(originalText);
                }
            });
        });

        // Reset form when modal is closed
        $('#changeStatusModal').on('hidden.bs.modal', function() {
            $('#changeStatusForm')[0].reset();
            $('#portal_delivered_date').prop('disabled', true).removeAttr('required');
            $('#submitChangeStatusBtn').prop('disabled', false).html('Save Changes');
        });
    </script>
@stop

