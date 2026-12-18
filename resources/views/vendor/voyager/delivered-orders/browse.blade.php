@extends('voyager::master')

@php $outward = new App\Models\UsCustomerOrder(); @endphp
@can('browse', $outward)
    @section('page_header')
        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-8" style="margin-bottom: 0px">
                    <p class="page-title">
                        <i class="voyager-truck"></i>
                        Delivered Orders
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
                                        <a data-toggle="tab" href="#{{ $key }}"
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
                                            <th>Packing List No</th>
                                            <th>Tracking No</th>
                                            <th>Customer</th>
                                            <th>Job Name</th>
                                            <th>Job Date</th>
                                            <th>Ship Date</th>
                                            <th>Delivery Date</th>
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
            const url = `/admin/delivered-orders/get/table-data?${urlParams.toString()}`;

            dataTable = $('#ordersTable').DataTable({
                processing: true,
                serverSide: true,
                searchDelay: 500,
                ajax: {
                    url: url,
                    type: 'GET',
                    data: function(d) {
                        d.tab = localStorage.getItem(activeTabKey) || 'packing_list_pending';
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
                    { data: 'packing_list_no', name: 'packing_list_no' },
                    { data: 'tracking_number', name: 'tracking_number' },
                    { data: 'customer_name', name: 'customer_name' },
                    { data: 'job_name', name: 'job_name' },
                    { data: 'job_date', name: 'job_date' },
                    { data: 'ship_date', name: 'ship_date' },
                    { data: 'delivery_date', name: 'delivery_date' },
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
                    const json = settings.json || {};
                    const tabCounts = json.tabCounts || {};
                    const activeTab = localStorage.getItem(activeTabKey) || 'packing_list_pending';
                    $('.tab-filter').each(function(index, element) {
                        const tabName = $(element).data("tab");
                        const count = tabCounts[tabName];
                        $(element).find('.counter').text(count !== undefined ? count : '');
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

        $(document).on('click', '.force-delivered-btn', function() {
            var $button = $(this);
            var orderId = $button.data('order-id');
            var orderRef = $button.data('order-ref') || orderId;

            if (!confirm('Force order ' + orderRef + ' to Delivered? This ignores packing list / tracking status.')) {
                return;
            }

            var originalText = $button.html();
            $button.prop('disabled', true).html('Updating...');

            $.ajax({
                url: '/admin/delivered-orders/' + orderId + '/force-delivered',
                type: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    toastr.success(response.message || 'Order forced to Delivered.');
                    refreshTable();
                },
                error: function(xhr) {
                    var message = xhr.responseJSON && xhr.responseJSON.message ?
                        xhr.responseJSON.message :
                        'Unable to force the order to Delivered.';
                    toastr.error(message);
                    $button.prop('disabled', false).html(originalText);
                }
            });
        });

        if (!localStorage.getItem(activeTabKey)) {
            localStorage.setItem(activeTabKey, 'packing_list_pending');
        }
    </script>
@stop
