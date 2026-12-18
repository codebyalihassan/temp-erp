@extends('voyager::master')
@php  $outward=new App\Models\UsOrderPackingList(); @endphp
@can('browse', $outward)
    @section('page_header')
        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-8" style="margin-bottom: 0px">
                    <p class="page-title">
                        <i class="voyager-double-left"></i>
                        Us Order Packing List
                    </p>
                    @if (Auth::user()->hasPermission('add_us_order_packing_lists'))
                        <a href="{{ url('admin/us-order-packing-lists/create') }}" class="btn btn-success btn-add-new">
                            <i class="voyager-plus"></i> <span>{{ __('voyager::generic.add_new') }}</span>
                        </a>
                    @endif
                    @if (checkUserRoles('developer'))
                        <button type="button" class="btn btn-info btn-add-new" data-toggle="modal"
                            data-target="#mergePackingListModal" style="margin-left: 10px;">
                            <i class="voyager-list"></i> <span>Merge Packing List</span>
                        </button>
                    @endif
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
                            @include('vendor.voyager.filters', ['__product_filter' => false])
                        </div>
                        <div class="panel-body" style="padding-top: 0px;">
                            <style>
                                .dataTables_wrapper .dataTables_filter input {}

                                /* Parent Packing List Row Styling - Beautiful Indigo/Purple Gradient */
                                .parent-packing-row {
                                    background: linear-gradient(90deg, rgba(99, 102, 241, 0.12) 0%, rgba(139, 92, 246, 0.08) 100%) !important;
                                    border-left: 4px solid #6366f1 !important;
                                    font-weight: 500;
                                    position: relative;
                                }

                                .parent-packing-row::before {
                                    content: '';
                                    position: absolute;
                                    left: 0;
                                    top: 0;
                                    bottom: 0;
                                    width: 4px;
                                    background: linear-gradient(180deg, #6366f1 0%, #8b5cf6 100%);
                                    box-shadow: 0 0 10px rgba(99, 102, 241, 0.4);
                                }

                                .parent-packing-row:hover {
                                    background: linear-gradient(90deg, rgba(99, 102, 241, 0.18) 0%, rgba(139, 92, 246, 0.12) 100%) !important;
                                    box-shadow: 0 4px 12px rgba(99, 102, 241, 0.25);
                                    transform: translateX(2px);
                                }

                                .parent-packing-row td {
                                    border-top: 2px solid rgba(99, 102, 241, 0.25) !important;
                                    background: transparent !important;
                                }

                                /* Child Packing List Row Styling - Beautiful Teal/Cyan Gradient */
                                .child-packing-row {
                                    background: linear-gradient(90deg, rgba(20, 184, 166, 0.1) 0%, rgba(6, 182, 212, 0.06) 100%) !important;
                                    border-left: 3px solid #14b8a6 !important;
                                    position: relative;
                                }

                                .child-packing-row::before {
                                    content: '';
                                    position: absolute;
                                    left: 0;
                                    top: 0;
                                    bottom: 0;
                                    width: 3px;
                                    background: linear-gradient(180deg, #14b8a6 0%, #06b6d4 100%);
                                    opacity: 0.7;
                                }

                                .child-packing-row:hover {
                                    background: linear-gradient(90deg, rgba(20, 184, 166, 0.15) 0%, rgba(6, 182, 212, 0.1) 100%) !important;
                                    box-shadow: 0 2px 8px rgba(20, 184, 166, 0.2);
                                    transform: translateX(1px);
                                }

                                .child-packing-row td {
                                    border-top: 1px solid rgba(20, 184, 166, 0.2) !important;
                                    background: transparent !important;
                                }

                                /* Child connector line styling */
                                .child-connector {
                                    pointer-events: none;
                                }

                                .child-connector i {
                                    border-radius: 50%;
                                    box-shadow: 0 2px 6px rgba(20, 184, 166, 0.4);
                                    background: white;
                                }

                                .child-connector div {
                                    background: linear-gradient(to bottom, #14b8a6, #06b6d4) !important;
                                    opacity: 0.6;
                                }

                                /* Badge styling improvements */
                                .parent-packing-row .badge {
                                    box-shadow: 0 2px 6px rgba(99, 102, 241, 0.3);
                                    padding: 4px 8px;
                                    border-radius: 12px;
                                    background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%) !important;
                                }

                                .child-packing-row .badge {
                                    box-shadow: 0 2px 6px rgba(20, 184, 166, 0.3);
                                    padding: 4px 8px;
                                    border-radius: 12px;
                                    background: linear-gradient(135deg, #14b8a6 0%, #06b6d4 100%) !important;
                                }

                                /* Smooth transitions */
                                .parent-packing-row,
                                .child-packing-row {
                                    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
                                }

                                /* Add subtle glow effect on parent rows */
                                .parent-packing-row::after {
                                    content: '';
                                    position: absolute;
                                    right: 0;
                                    top: 0;
                                    bottom: 0;
                                    width: 2px;
                                    background: linear-gradient(180deg, transparent, rgba(99, 102, 241, 0.3), transparent);
                                    pointer-events: none;
                                }

                                /* Add subtle glow effect on child rows */
                                .child-packing-row::after {
                                    content: '';
                                    position: absolute;
                                    right: 0;
                                    top: 0;
                                    bottom: 0;
                                    width: 1px;
                                    background: linear-gradient(180deg, transparent, rgba(20, 184, 166, 0.2), transparent);
                                    pointer-events: none;
                                }

                                /* Icon styling for parent */
                                .parent-packing-row .voyager-list {
                                    animation: pulse 2s infinite;
                                    color: #6366f1 !important;
                                }

                                .child-packing-row .voyager-arrow-right {
                                    color: #14b8a6 !important;
                                }

                                @keyframes pulse {
                                    0%, 100% {
                                        opacity: 1;
                                        transform: scale(1);
                                    }
                                    50% {
                                        opacity: 0.8;
                                        transform: scale(1.05);
                                    }
                                }

                                /* Ensure proper spacing for indented child rows */
                                .child-packing-row td:first-child {
                                    padding-left: 30px !important;
                                }

                                /* Table row grouping visual enhancement */
                                .parent-packing-row + .child-packing-row {
                                    border-top: none !important;
                                }

                                .child-packing-row + .child-packing-row[data-parent-id] {
                                    border-top: 1px dashed rgba(20, 184, 166, 0.4) !important;
                                }

                                /* Ensure regular table rows don't conflict */
                                #customersTable tbody tr:not(.parent-packing-row):not(.child-packing-row):hover {
                                    background-color: #f5f5f5 !important;
                                }

                                /* Responsive adjustments */
                                @media (max-width: 768px) {
                                    .child-packing-row td:first-child {
                                        padding-left: 20px !important;
                                    }
                                }
                                .parent-packing-row,
                                .child-packing-row {
                                    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
                                }

                                /* Add subtle glow effect on parent rows */
                                .parent-packing-row::after {
                                    content: '';
                                    position: absolute;
                                    right: 0;
                                    top: 0;
                                    bottom: 0;
                                    width: 2px;
                                    background: linear-gradient(180deg, transparent, rgba(99, 102, 241, 0.3), transparent);
                                    pointer-events: none;
                                }

                                /* Add subtle glow effect on child rows */
                                .child-packing-row::after {
                                    content: '';
                                    position: absolute;
                                    right: 0;
                                    top: 0;
                                    bottom: 0;
                                    width: 1px;
                                    background: linear-gradient(180deg, transparent, rgba(20, 184, 166, 0.2), transparent);
                                    pointer-events: none;
                                }

                                /* Icon styling for parent */
                                .parent-packing-row .voyager-list {
                                    animation: pulse 2s infinite;
                                    color: #6366f1 !important;
                                }

                                .child-packing-row .voyager-arrow-right {
                                    color: #14b8a6 !important;
                                }

                                @keyframes pulse {

                                    0%,
                                    100% {
                                        opacity: 1;
                                        transform: scale(1);
                                    }

                                    50% {
                                        opacity: 0.8;
                                        transform: scale(1.05);
                                    }
                                }

                                /* Ensure proper spacing for indented child rows */
                                .child-packing-row td:first-child {
                                    padding-left: 30px !important;
                                }

                                /* Table row grouping visual enhancement */
                                .parent-packing-row+.child-packing-row {
                                    border-top: none !important;
                                }

                                .child-packing-row+.child-packing-row[data-parent-id] {
                                    border-top: 1px dashed rgba(20, 184, 166, 0.4) !important;
                                }

                                /* Ensure regular table rows don't conflict */
                                #customersTable tbody tr:not(.parent-packing-row):not(.child-packing-row):hover {
                                    background-color: #f5f5f5 !important;
                                }

                                /* Responsive adjustments */
                                @media (max-width: 768px) {
                                    .child-packing-row td:first-child {
                                        padding-left: 20px !important;
                                    }
                                }

                                /* Merge Modal Form Enhancements */
                                #mergePackingListModal .form-control:focus {
                                    border-color: #667eea;
                                    box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
                                    outline: none;
                                }

                                #mergePackingListModal .form-control:hover {
                                    border-color: #667eea;
                                }

                                #mergePackingListModal #mergePackingListsBtn:not(:disabled):hover {
                                    transform: translateY(-2px);
                                    box-shadow: 0 6px 20px rgba(102, 126, 234, 0.5);
                                }

                                #mergePackingListModal #mergePackingListsBtn:disabled {
                                    opacity: 0.6;
                                    cursor: not-allowed;
                                    background: #95a5a6 !important;
                                }

                                #mergePackingListModal .modal-header {
                                    position: relative;
                                }

                                #mergePackingListModal .modal-header::after {
                                    content: '';
                                    position: absolute;
                                    bottom: 0;
                                    left: 0;
                                    right: 0;
                                    height: 2px;
                                    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
                                }

                                #mergePackingListModal .alert-info {
                                    animation: slideIn 0.3s ease-out;
                                }

                                @keyframes slideIn {
                                    from {
                                        opacity: 0;
                                        transform: translateY(-10px);
                                    }
                                    to {
                                        opacity: 1;
                                        transform: translateY(0);
                                    }
                                }

                                @keyframes spin {
                                    from {
                                        transform: rotate(0deg);
                                    }
                                    to {
                                        transform: rotate(360deg);
                                    }
                                }

                                #packingListsContainer {
                                    transition: all 0.3s ease;
                                }

                                #packingListsContainer:hover {
                                    border-color: #667eea;
                                    background: #f0f4ff;
                                }
                            </style>

                            <ul class="nav nav-tabs" id="myTab"
                                style="display: flex; justify-content: center; background-color: #f1f1f1; padding: 10px;border-radius: 25px;box-shadow: 0px 2px 4px rgba(0, 0, 0, 0.25)">
                                @foreach ($tabs as $key => $tab)
                                    <li style="margin-right: 10px;" class="tab-filter" data-tab="{{ $key }}">
                                        @if ((string) $key === 'pending_tracking')
                                            <a data-toggle="tab" href="#pending-tracking"
                                                style="color: #c53030; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">
                                                Pending Tracking
                                                <span class="counter"
                                                    style="background-color: #c53030; color: #fff; padding: 2px 5px; margin-left: 5px;"></span>
                                            </a>
                                        @else
                                            <a data-toggle="tab" href="#{{ $tab }}"
                                                style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">{{ strtoupper($tab) }}
                                                Orders <span class="counter"
                                                    style="background-color: #ccc; color: #fff; padding: 2px 5px; margin-left: 5px;"></span></a>
                                        @endif
                                    </li>
                                @endforeach

                            </ul>
                            <div class="table-responsive">
                                <table id="customersTable" class="table table-hover">
                                    <thead>
                                        <tr>
                                            @foreach ($columns as $column)
                                                <th data-key="{{ $column }}">
                                                    {{ ucwords(str_replace('_', ' ', $column)) }}
                                                </th>
                                            @endforeach
                                            <th data-key="actions" class="actions text-right">
                                                {{ __('voyager::generic.actions') }}</th>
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
        @if (@$user && $user->hasRole('admin') && isset($_REQUEST['dev']) && $_REQUEST['dev'] == 1)
            <div class="modal fade" id="del-scanning">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true"></span></button>
                            <h4 class="modal-title alert alert-danger" style="text-align: center;margin-bottom: 0px">
                                <strong style="font-weight: bold">Note!</strong> Are you sure you want to Delete the Scanning
                            </h4>
                        </div>
                        <div class="modal-body">
                            <form id="del-scanning-form" method="post" enctype="multipart/form-data">
                                {{ csrf_field() }}
                                {{ method_field('delete') }}
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close
                                    </button>
                                    <input type="submit" id="save" name="close" value="yes Delete it."
                                        class="btn btn-danger">
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @endif
        <div class="modal fade" id="delete">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true"></span></button>
                        <h4 class="modal-title alert alert-danger" style="text-align: center;margin-bottom: 0px">

                            <strong style="font-weight: bold">Note!</strong>
                            Are you sure to want to Delete this.

                        </h4>
                    </div>
                    <div class="modal-body">
                        <form action="{{ url('admin/us-order-packing-list/delete') }}" method="post"
                            enctype="multipart/form-data">
                            {{ csrf_field() }}
                            {{ method_field('delete') }}
                            <input type="hidden" id="packing_id" name="packing_id" value="">
                            <div class="modal-footer">
                                <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close
                                </button>
                                <input type="submit" id="save" name="close" value="yes Delete it."
                                    class="btn btn-danger">
                            </div>
                        </form>
                    </div>

                </div>
                <!-- /.modal-content -->
            </div>
            <!-- /.modal-dialog -->
        </div>

        <div class="modal fade" id="gate-out-clear-modal">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true"></span></button>
                        <h4 class="modal-title alert alert-warning" style="text-align: center;margin-bottom: 0px">
                            <strong style="font-weight: bold">Note!</strong>
                            Are you sure you want to Gate Out Clear this packing list?
                        </h4>
                    </div>
                    <div class="modal-body">
                        <div class="modal-footer">
                            <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close
                            </button>
                            <a href="#" id="gate-out-clear-confirm" class="btn btn-danger">Yes, Clear it.</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Merge Packing List Modal -->
        <div class="modal fade" id="mergePackingListModal" tabindex="-1" role="dialog" aria-labelledby="mergePackingListModalLabel">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content" style="border-radius: 8px; box-shadow: 0 5px 15px rgba(0,0,0,0.3);">
                    <div class="modal-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 8px 8px 0 0; padding: 20px 25px; border-bottom: none;">
                        <h4 class="modal-title" id="mergePackingListModalLabel" style="font-weight: 600; font-size: 20px; margin: 0;">
                            <i class="voyager-list" style="margin-right: 10px; font-size: 22px;"></i>
                            Merge Packing Lists
                        </h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color: white; opacity: 0.9; text-shadow: none; font-size: 28px; font-weight: 300;">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body" style="padding: 30px;">
                        <form id="mergePackingListForm">
                            <div class="form-group" style="margin-bottom: 25px;">
                                <label for="merge_customer_id" style="font-weight: 600; color: #333; margin-bottom: 10px; display: block; font-size: 14px;">
                                    <i class="voyager-person" style="margin-right: 8px; color: #667eea;"></i>
                                    Select Customer
                                    <span class="text-danger" style="font-weight: bold;">*</span>
                                </label>
                                <select class="form-control" id="merge_customer_id" name="customer_id" required 
                                        style="border-radius: 6px; border: 2px solid #e0e0e0; padding: 10px 15px; font-size: 14px; transition: all 0.3s ease;">
                                    <option value="">-- Select Customer --</option>
                                </select>
                                <small class="form-text text-muted" style="margin-top: 5px; font-size: 12px;">
                                    <i class="voyager-info-circled" style="margin-right: 5px;"></i>
                                    Choose the customer whose packing lists you want to merge
                                </small>
                            </div>
                            
                            <div class="form-group" style="margin-bottom: 20px;">
                                <label for="packing_lists" style="font-weight: 600; color: #333; margin-bottom: 10px; display: block; font-size: 14px;">
                                    <i class="voyager-list-add" style="margin-right: 8px; color: #667eea;"></i>
                                    Select Packing Lists to Merge
                                    <span class="text-danger" style="font-weight: bold;">*</span>
                                    <span class="badge badge-info" style="margin-left: 8px; font-size: 11px; padding: 4px 8px; background: #17a2b8;">
                                        Minimum 2 required
                                    </span>
                                </label>
                                <select class="form-control" id="packing_lists" name="packing_list_ids[]" required multiple 
                                        style="display: none; border-radius: 6px; border: 2px solid #e0e0e0; padding: 10px 15px; font-size: 14px; min-height: 120px;">
                                    <option value="">Select Customer and Country First</option>
                                </select>
                                <small class="form-text text-muted" style="margin-top: 8px; font-size: 12px;">
                                    <i class="voyager-info-circled" style="margin-right: 5px;"></i>
                                    Select 2 or more packing lists to merge into a single parent packing list
                                </small>
                            </div>
                            
                            <div class="alert alert-info" style="margin-top: 20px; border-radius: 6px; border-left: 4px solid #17a2b8; background: #e7f3ff; padding: 12px 15px;">
                                <i class="voyager-lightbulb" style="margin-right: 8px; color: #17a2b8;"></i>
                                <strong>Note:</strong> Only approved packing lists (status: Approve) that are not already merged can be selected for merging.
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer" style="padding: 20px 30px; border-top: 1px solid #e9ecef; background: #f8f9fa; border-radius: 0 0 8px 8px;">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal" 
                                style="border-radius: 6px; padding: 10px 20px; font-weight: 500; border: none; background: #6c757d;">
                            <i class="voyager-x" style="margin-right: 5px;"></i>
                            Close
                        </button>
                        <button type="button" class="btn btn-primary" id="mergePackingListsBtn" disabled
                                style="border-radius: 6px; padding: 10px 25px; font-weight: 600; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4); transition: all 0.3s ease;">
                            <i class="voyager-list-add" style="margin-right: 8px;"></i>
                            Merge Packing Lists
                        </button>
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

        $(document).ready(function() {
            $('.deleteCustom').click(function() {
                var id = $(this).attr('dataid');
                $('#deleteid').val(id);
                $('#myModal').modal('show');
            });
        });
        $(document).on("click", ".delete-packing", function(e) {
            e.preventDefault()
            let id = $(this).data("id")
            console.log(id)
            $("#packing_id").val(id)
            $("#delete").modal('show')
        })

        $('#del').on('show.bs.modal', function(event) {
            // console.log('model opened');
            var button = $(event.relatedTarget); // Button that triggered the modal
            var id = button.data('id'); // Extract info from data-* attributes


            var modal = $(this);
            modal.find('.modal-title').text('Are you sure you want to Delete This  Order');
            modal.find('.modal-body #order_id').val(id);
            // modal.find('.modal-body #email').val(email);
            // modal.find('.modal-body #customer_email').val(customer_email);
        });

        $(document).on("click", ".del-scanning-btn", function() {
            const id = $(this).attr("data-id")
            const url = `/admin/us-order-packing-lists/${id}/cartons`
            $("#del-scanning-form").attr("action", url)
            $("#del-scanning").modal("show")
        })

        $(document).on("click", ".gate-out-clear-btn", function(e) {
            e.preventDefault()
            const url = $(this).data("url")
            $("#gate-out-clear-confirm").attr("href", url)
            $("#gate-out-clear-modal").modal("show")
        })






        let dataTable;

        $(document).ready(function() {
            console.log('Document ready, starting initialization...');
            try {
                // Initialize everything
                initializeDataTable();
            } catch (error) {
                console.error('Error during initialization:', error);
                console.error('Error stack:', error.stack);
            }
        });
        // Initialize DataTable
        function initializeDataTable() {
            console.log('Starting DataTable initialization...');

            const urlParams = new URLSearchParams(window.location.search);
            const urlParamsArray = [];
            urlParams.forEach((value, key) => {
                urlParamsArray.push(`${key}=${value}`);
            });
            const url = `/admin/us-order-packing-lists/get/data-table?${urlParams.toString()}`;
            console.log("url", url);

            console.log('Getting columns...');
            const columns = getDataTableColumns();
            console.log('Columns:', columns);

            console.log('About to create DataTable...');
            try {
                dataTable = $('#customersTable').DataTable({
                    processing: true,
                    serverSide: true, // Enable server-side processing for pagination
                    searchDelay: 0, // We handle delay manually in custom handler
                    ajax: {
                        url: url,
                        type: 'GET',
                        data: function(d) {
                            // Get the current active tab dynamically each time
                            d.tab = localStorage.getItem(activeTabKey);
                            d.date_filter = localStorage.getItem(activeTabKey + 'date_filter');
                            d.customer_filter = localStorage.getItem(activeTabKey + 'customer_filter');
                            d.sale_rep_filter = localStorage.getItem(activeTabKey + 'representative_filter');
                            d.hide_testing = localStorage.getItem(activeTabKey + 'hide_testing_filter') || '0';

                            // Prevent search if length < 3
                            if (d.search && d.search.value && d.search.value.trim().length < 3) {
                                d.search.value = '';
                            }
                            if(d.date_filter == 'custom'){
                                d.start_date = localStorage.getItem(activeTabKey + 'custom_from_date');
                                d.end_date = localStorage.getItem(activeTabKey + 'custom_to_date');
                            }
                        },
                        error: function(xhr, error, thrown) {
                            console.error('DataTable AJAX Error:', error, thrown);
                            console.error('Response:', xhr.responseText);
                            // Re-enable all tabs on error
                            $(".tab-filter").removeClass("disabled").css({
                                'pointer-events': 'auto',
                                'opacity': '1',
                                'cursor': 'pointer'
                            });
                        }
                    },

                    columns: columns, // Use the stored columns variable
                    order: [
                        [0, 'desc']
                    ],
                    pageLength: 25,
                    lengthMenu: [
                        [10, 25, 50, 100],
                        [10, 25, 50, 100]
                    ],
                    language: {
                        processing: '<div class="spinner-border spinner-border-sm" role="status"></div> Processing...',
                        emptyTable: "No packing lists found",
                        info: "Showing _START_ to _END_ of _TOTAL_ packing lists",
                        infoEmpty: "Showing 0 to 0 of 0 packing lists",
                        infoFiltered: "(filtered from _MAX_ total packing lists)",
                        lengthMenu: "Show _MENU_ packing lists per page",
                        search: "Search:",
                        zeroRecords: "No matching packing lists found"
                    },
                    // Clear table when processing starts
                    preDrawCallback: function(settings) {
                        // Clear table when processing starts
                        if (settings.bProcessing || settings.ajax) {
                            $('#customersTable tbody').empty();
                        }
                    },
                    // Apply row classes and attributes
                    createdRow: function(row, data, dataIndex) {
                        // Apply row class if provided
                        if (data.DT_RowClass) {
                            $(row).addClass(data.DT_RowClass);
                        }
                        
                        // Apply row attributes if provided
                        if (data.DT_RowAttr) {
                            $.each(data.DT_RowAttr, function(key, value) {
                                if (value) {
                                    $(row).attr(key, value);
                                }
                            });
                        }
                        
                        // Add parent icon if it's a parent row
                        if (data.DT_RowAttr && data.DT_RowAttr['data-has-children'] === 'true') {
                            const childrenCount = data.DT_RowAttr['data-children-count'] || 0;
                            const firstCell = $(row).find('td:first');
                            firstCell.css({
                                'display': 'flex',
                                'justify-content': 'center',
                                'position': 'relative',
                                'padding-left': '30px !important'
                            });
                            
                            const iconHtml = `
                                <div style="position: absolute; left: 8px; top: 50%; transform: translateY(-50%); z-index: 1;">
                                    <i class="voyager-list" style="color: #6366f1; font-size: 18px; font-weight: bold; background: white; padding: 5px; border-radius: 50%; box-shadow: 0 2px 8px rgba(99, 102, 241, 0.4);" title="Parent Packing List (Has ${childrenCount} child${childrenCount > 1 ? 'ren' : ''})"></i>
                                </div>
                            `;
                            firstCell.prepend(iconHtml);
                        }
                        
                        // Add child connector if it's a child row
                        if (data.DT_RowAttr && data.DT_RowAttr['data-parent-id']) {
                            const firstCell = $(row).find('td:first');
                            firstCell.css({
                                'display': 'flex',
                                'justify-content': 'center',
                                'position': 'relative',
                                'padding-left': '30px !important'
                            });
                        }
                    },
                    drawCallback: function(settings) {
                        // Re-enable all tabs after data is loaded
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
                        // Reinitialize tooltips and other Bootstrap components
                        $('[data-bs-toggle="tooltip"]').tooltip();

                        // Debug: Log the data structure
                        console.log('DataTable settings:', settings);
                        if (settings.json && settings.json.data) {
                            const overAllCounts = settings.json.overAllCounts;
                            $(".tab-filter").each(function(index, tab) {
                                const tabData = $(tab).data("tab");
                                const count = overAllCounts[tabData];
                                $(tab).find("span.counter").text(count);
                            });
                        }
                    }
                });

                // Completely disable DataTable's default search input handling
                // We'll handle search manually to prevent double requests
                const searchInput = $('.dataTables_filter input').unbind(); // Unbind all events
                let searchTimeout;

                // Custom search handler - completely override DataTable's default
                searchInput.on('keyup', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    e.stopImmediatePropagation();

                    const searchValue = $(this).val().trim();

                    clearTimeout(searchTimeout);

                    // If search term is less than 3 characters, don't perform search
                    if (searchValue.length > 0 && searchValue.length < 3) {
                        // Clear the DataTable search if one exists, but don't trigger new search
                        if (dataTable && dataTable.search() !== '') {
                            dataTable.search('').draw(false);
                        }
                        return false;
                    }

                    // If search term is 3 or more characters, perform search after a short delay
                    if (searchValue.length >= 3) {
                        searchTimeout = setTimeout(function() {
                            if (dataTable && dataTable.search() !== searchValue) {
                                dataTable.search(searchValue).draw();
                            }
                        }, 1000); // 500ms delay for debouncing
                    } else if (searchValue.length === 0) {
                        // If search is cleared, immediately clear the DataTable search
                        if (dataTable && dataTable.search() !== '') {
                            dataTable.search('').draw();
                        }
                    }

                    return false;
                });

                // Prevent DataTable's search event if length < 3
                $('#customersTable').off('search.dt').on('search.dt', function(e, settings) {
                    const searchValue = dataTable.search();
                    if (searchValue && searchValue.trim().length > 0 && searchValue.trim().length < 3) {
                        e.preventDefault();
                        e.stopPropagation();
                        dataTable.search('').draw(false);
                        return false;
                    }
                });

                console.log('DataTable created successfully');
            } catch (error) {
                console.error('Error creating DataTable:', error);
                console.error('Error stack:', error.stack);
            }
        }
        // Refresh DataTable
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

        // Merge Packing List Modal Functionality
        let selectedPackingListIds = [];

        // Function to load packing lists based on customer
        function loadPackingLists() {
            const customerId = $('#merge_customer_id').val();

            if (!customerId) {
                $('#packing_lists').html('<option value="">Please Select Customer First</option>');
                selectedPackingListIds = [];
                updateMergeButton();
                return;
            }

            $('#packing_lists').html('<option value="">Loading packing lists...</option>');

            //check if select2 exist destroy
            if ($("#packing_lists").hasClass('select2-hidden-accessible')) {
                $("#packing_lists").select2('destroy');
            }
            $.ajax({
                url: `/admin/us-order-packing-lists/get-packing-lists/${customerId}`,
                method: 'GET',
                success: function(response) {
                    if (response.packing_lists && response.packing_lists.length > 0) {
                        let options = '<option value="">Select Packing Lists</option>';
                        response.packing_lists.forEach(function(pl) {
                            options += `<option data-country="${pl.country_type}" data-ship="${pl.ship_to}" value="${pl.id}">${pl.ref_no}</option>`;
                        });
                        $('#packing_lists').html(options);
                        $("#packing_lists").css("display", "block");
                        $("#packing_lists").select2({
                            placeholder: "Select Packing Lists",
                            allowClear: true,
                            multiple: true,
                        });
                    } else {
                        $('#packing_lists').html('<option value="">No available packing lists found</option>');
                        $("#packing_lists").select2({
                            placeholder: "No available packing lists found",
                            allowClear: true,
                            multiple: true,
                        });
                    }
                    selectedPackingListIds = [];
                    updateMergeButton();
                },
                error: function(xhr) {
                    container.html('<p class="text-danger text-center" style="margin: 0; font-size: 13px;"><i class="voyager-x" style="margin-right: 5px;"></i>Error loading packing lists. Please try again.</p>');
                    $('#packing_lists').html('<option value="">Error loading packing lists</option>');
                    console.error('Error:', xhr);
                }
            });
        }

        // Handle customer change
        $(document).on('change', '#merge_customer_id', function() {
            loadPackingLists();
        });

        // Handle customer change
        $(document).on('change', '#packing_lists', function() {
            const selectedOptions = $(this).find('option:selected');
            const options = $(this).find('option');
            if(selectedOptions.length == 1){
                let country = selectedOptions.data('country');
                let shipTo = selectedOptions.data('ship');
                options.each((index,option)=> {
                    const optionShipTo = $(option).data('ship');
                    const optionCountry = $(option).data('country');
                    if(optionShipTo == shipTo && optionCountry == country){
                        $(option).prop('disabled', false);
                    }else{
                        $(option).prop('disabled', true);
                    }
                });
            }else if(selectedOptions.length == 0){
                const options = $(this).find('option').prop('disabled', false);
            }
        });



        // Handle packing lists selection change
        $(document).on('change', '#packing_lists', function() {
            const selectedValues = $(this).val() || [];
            selectedPackingListIds = selectedValues.map(function(val) {
                return parseInt(val);
            }).filter(function(id) {
                return !isNaN(id) && id > 0;
            });
            updateMergeButton();
        });

        // Legacy handler for checkboxes (if used elsewhere)
        $(document).on('change', '.packing-list-checkbox', function() {
            const id = parseInt($(this).val());
            if ($(this).is(':checked')) {
                if (!selectedPackingListIds.includes(id)) {
                    selectedPackingListIds.push(id);
                }
            } else {
                selectedPackingListIds = selectedPackingListIds.filter(x => x !== id);
            }
            updateMergeButton();
        });

        function updateMergeButton() {
            const btn = $('#mergePackingListsBtn');
            if (selectedPackingListIds.length >= 2) {
                btn.prop('disabled', false).removeClass('disabled');
            } else {
                btn.prop('disabled', true).addClass('disabled');
            }
        }

        $('#mergePackingListsBtn').on('click', function() {
            const customerId = $('#merge_customer_id').val();
            
            if (!customerId) {
                toastr.error('Please select a customer');
                return;
            }
            
            if (selectedPackingListIds.length < 2) {
                toastr.error('Please select at least 2 packing lists to merge');
                return;
            }
            
            const btn = $(this);
            const originalText = btn.html();
            btn.prop('disabled', true).html('<i class="voyager-refresh" style="animation: spin 1s linear infinite; margin-right: 5px;"></i>Merging...');
            
            $.ajax({
                url: '/admin/us-order-packing-lists/merge',
                method: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    packing_list_ids: selectedPackingListIds,
                    customer_id: customerId
                },
                success: function(response) {
                    if (response.status === 'success') {
                        toastr.success(response.message);
                        // Refresh table before closing modal
                        if (dataTable) {
                            dataTable.ajax.reload();
                        }
                        // Close modal - reset will happen in hidden.bs.modal event
                        $('#mergePackingListModal').modal('hide');
                    } else {
                        toastr.error(response.message || 'Failed to merge packing lists');
                        btn.prop('disabled', false).html(originalText);
                    }
                },
                error: function(xhr) {
                    const message = xhr.responseJSON?.message || 'Failed to merge packing lists';
                    toastr.error(message);
                    btn.prop('disabled', false).html(originalText);
                }
            });
        });

        // Reset modal when closed
        $('#mergePackingListModal').on('hidden.bs.modal', function() {
            // Reset customer Select2
            if ($('#merge_customer_id').hasClass('select2-hidden-accessible')) {
                $('#merge_customer_id').val(null).trigger('change');
            } else {
                $('#merge_customer_id').val('');
            }
            
            // Reset packing lists Select2
            if ($('#packing_lists').hasClass('select2-hidden-accessible')) {
                $('#packing_lists').val(null).trigger('change');
                $('#packing_lists').select2('destroy');
            }
            
            // Reset packing lists dropdown to default state
            $('#packing_lists').html('<option value="">Select Customer First</option>');
            $('#packing_lists').css('display', 'none');
            
            // Clear selected packing list IDs
            selectedPackingListIds = [];
            
            // Reset merge button
            updateMergeButton();
            
            // Reset form
            $('#mergePackingListForm')[0].reset();
            
            // Reset button text if it was changed during merge
            $('#mergePackingListsBtn').prop('disabled', true).html('<i class="voyager-list-add" style="margin-right: 8px;"></i>Merge Packing Lists');
        });

        // Initialize Select2 when modal is shown
        $('#mergePackingListModal').on('show.bs.modal', function() {
            // Destroy existing Select2 instance if any
            if ($('#merge_customer_id').hasClass('select2-hidden-accessible')) {
                $('#merge_customer_id').select2('destroy');
            }

            // Wait for customersData to be available
            const initSelect2 = () => {
                if (window.customersData && Array.isArray(window.customersData)) {
                    $('#merge_customer_id').empty();
                    $('#merge_customer_id').append('<option value="">Please Select Customer</option>');
                    window.customersData.forEach(function(customer) {
                        $('#merge_customer_id').append('<option value="' + customer.id + '">' + customer
                            .company_name + '</option>');
                    });

                    // Initialize Select2 with search enabled
                    $('#merge_customer_id').select2({
                        placeholder: 'Please Select Customer',
                        allowClear: false,
                        width: '100%',
                        dropdownParent: $('#mergePackingListModal'), // Important for modals
                        minimumResultsForSearch: 0 // Enable search even for small lists
                    });
                } else {
                    // Retry after a short delay if data not available yet
                    setTimeout(initSelect2, 500);
                }
            };

            initSelect2();
        });

        // Also initialize on page load if customersData is already available
        setTimeout(() => {
            if (window.customersData && Array.isArray(window.customersData)) {
                if (!$('#merge_customer_id').hasClass('select2-hidden-accessible')) {
                    $('#merge_customer_id').empty();
                    $('#merge_customer_id').append('<option value="">Please Select Customer</option>');
                    window.customersData.forEach(function(customer) {
                        $('#merge_customer_id').append('<option value="' + customer.id + '">' + customer
                            .company_name + '</option>');
                    });
                    $('#merge_customer_id').select2({
                        placeholder: 'Please Select Customer',
                        allowClear: false,
                        width: '100%',
                        dropdownParent: $('#mergePackingListModal'),
                        minimumResultsForSearch: 0
                    });
                }
            }
        }, 1000);
    </script>

@stop
