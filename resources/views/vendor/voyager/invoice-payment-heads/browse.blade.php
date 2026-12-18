@extends('voyager::master')
@php  $customerset=new App\InvoicePaymentHead(); @endphp
@can('browse',$customerset)
    @section('page_header')
        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-6" style="margin-bottom: 0px">
                    <p class="page-title">
                        <i class="voyager-people"></i>
                        Payment Heads
                    </p>
                    <a href="{{ route('invoice-payment-heads.create') }}" class="btn btn-success">
                        <i class="voyager-plus"></i> Create New
                    </a>
                </div>
                <div class="col-md-6" style="margin-bottom: 0px">
                    @if ($message = Session::get('success'))
                        <div class="alert alert-success alert-block" style="opacity: 0.7">
                            <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×</button>
                            <strong>{{ $message }}</strong>
                        </div>
                    @endif
                    @if ($message = Session::get('error'))
                        <div class="alert alert-danger alert-block" style="opacity: 0.7">
                            <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×</button>
                            <strong>{{ $message }}</strong>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @stop

    @section('content')
        <div class="page-content browse container-fluid">
            <!-- Tab Navigation -->
            <div class="row" style="margin-bottom: 15px;">
                <div class="col-md-12">
                    <div class="panel panel-bordered">
                        <div class="panel-heading" style="padding: 10px;">
                            <ul class="nav nav-tabs" role="tablist">
                                <li role="presentation" class="active">
                                    <a href="#all-payments" aria-controls="all-payments" role="tab" data-toggle="tab" class="payment-tab" data-tab="all">
                                        <i class="voyager-list"></i> All Payments
                                    </a>
                                </li>
                                <li role="presentation">
                                    <a href="#pending-odoo" aria-controls="pending-odoo" role="tab" data-toggle="tab" class="payment-tab" data-tab="pending_odoo">
                                        <i class="voyager-warning"></i> Pending Odoo Invoices
                                    </a>
                                </li>
                            </ul>
                        </div>
                        <div class="panel-body" style="padding: 15px;">
                            <form id="filterForm" method="GET" action="{{ url('/admin/invoice-payment-heads') }}">
                                <div class="row">
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label for="search">Search (ID, Ref, Customer)</label>
                                            <input type="text" class="form-control" id="search" name="search"
                                                   value="{{ request('search') }}" placeholder="Search...">
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label for="customer_id">Customer</label>
                                            <select class="form-control select2" id="customer_id" name="customer_id">
                                                <option value="">All Customers</option>
                                                @foreach($customers as $customer)
                                                    <option value="{{ $customer->id }}" {{ request('customer_id') == $customer->id ? 'selected' : '' }}>
                                                        {{ $customer->company_name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label for="type">Type</label>
                                            <select class="form-control" id="type" name="type">
                                                <option value="">All Types</option>
                                                <option value="new" {{ request('type') == 'new' ? 'selected' : '' }}>New</option>
                                                <option value="old" {{ request('type') == 'old' ? 'selected' : '' }}>Old</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label for="date_from">Date From</label>
                                            <input type="date" class="form-control" id="date_from" name="date_from"
                                                   value="{{ request('date_from', date('Y-m-d', strtotime('-2 months'))) }}">
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label for="date_to">Date To</label>
                                            <input type="date" class="form-control" id="date_to" name="date_to"
                                                   value="{{ request('date_to', date('Y-m-d')) }}">
                                        </div>
                                    </div>
                                    <div class="col-md-1">
                                        <div class="form-group" style="margin-top: 25px;">
                                            <button type="submit" class="btn btn-primary btn-block">
                                                <i class="voyager-search"></i> Filter
                                            </button>
                                        </div>
                                    </div>
                                    @php
                                        $hasCustomFilters = request()->anyFilled(['search', 'customer_id', 'type']);
                                    @endphp
                                    @if($hasCustomFilters)
                                    <div class="col-md-1">
                                        <div class="form-group" style="margin-top: 25px;">
                                            <a href="{{ url('/admin/invoice-payment-heads') }}" class="btn btn-default btn-block">
                                                <i class="voyager-x"></i> Clear
                                            </a>
                                        </div>
                                    </div>
                                    @endif
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab Content -->
            <div class="row">
                <div class="col-md-12">
                    <div class="panel panel-bordered">
                        <div class="panel-body">
                            <div class="tab-content">
                                <!-- All Payments Tab -->
                                <div role="tabpanel" class="tab-pane active" id="all-payments">
                                    <div class="table-responsive">
                                        <table id="example" class="table table-hover">
                                            <thead>
                                            <tr>
                                                <th>Payment Ref</th>
                                                <th>Date</th>
                                                <th>Customer Name</th>
                                                <th>Type</th>
                                                <th>Total Amount </th>
                                                <th>Total Amount Used</th>
                                                <th>Remaining Amount</th>
                                                <th>Invoice Details</th>
                                                <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            @foreach($paymentHeads as $payment)
                                                <tr>
                                                    <td>{{$payment->payment_ref}}</td>
                                                    <td>{{date('m-d-Y',strtotime($payment->date))}}</td>
                                                    <td>{{@$payment->customer->company_name}}</td>
                                                    <td>
                                                        @if(isset($payment->type))
                                                            <span class="label label-{{$payment->type == 'old' ? 'warning' : 'success'}}">
                                                                {{ucfirst($payment->type)}}
                                                            </span>
                                                        @else
                                                            <span class="label label-info">New</span>
                                                        @endif
                                                    </td>
                                                    <td>${{number_format($payment->total_amount ?? 0, 2)}}</td>
                                                    <td>${{number_format($payment->total_payment_used ?? 0, 2)}}</td>
                                                    <td>
                                                        @php
                                                            $totalAmount = $payment->total_amount ?? 0;
                                                            $usedAmount = $payment->total_payment_used ?? 0;
                                                            $remaining = $totalAmount - $usedAmount;
                                                        @endphp
                                                        @php
                                                            $class = $remaining > 0 ? 'text-success' : ($remaining < 0 ? 'text-danger' : 'text-dark');
                                                        @endphp

                                                        <strong class="{{ $class }}">
                                                            ${{ number_format($remaining, 2) }}
                                                        </strong>

                                                    </td>
                                                    <td style="padding: 5px;">
                                                        @if($payment->paymentDetails && count($payment->paymentDetails) > 0)
                                                            <div style="max-height: 150px; overflow-y: auto;">
                                                                <table class="table table-condensed table-bordered" style="margin-bottom: 0;">
                                                                    <thead style="background: #337ab7; color: white; position: sticky; top: 0;">
                                                                        <tr>
                                                                            <th style="font-size: 11px; padding: 4px 6px; text-align: center;">Invoice #</th>
                                                                            <th style="font-size: 11px; padding: 4px 6px; text-align: center;">Amount</th>
                                                                            <th style="font-size: 11px; padding: 4px 6px; text-align: center;">Odoo ID</th>
                                                                        </tr>
                                                                    </thead>
                                                                    <tbody>
                                                                        @foreach($payment->paymentDetails as $detail)
                                                                            <tr>
                                                                                <td style="font-size: 11px; padding: 4px 6px; text-align: center;">
                                                                                    {{ $detail->invoice ? $detail->invoice->invoice_number : $detail->invoice_id }}
                                                                                </td>
                                                                                <td style="font-size: 11px; padding: 4px 6px; text-align: center;">
                                                                                    ${{ number_format($detail->amount ?? 0, 2) }}
                                                                                </td>
                                                                                <td style="font-size: 11px; padding: 4px 6px; text-align: center;">
                                                                                    @if($detail->invoice && $detail->invoice->odoo_id)
                                                                                        <span style="color: green; font-weight: bold;">{{ $detail->invoice->odoo_id }}</span>
                                                                                    @else
                                                                                        <span style="color: red; font-weight: bold;">Not Posted</span>
                                                                                    @endif
                                                                                </td>
                                                                            </tr>
                                                                        @endforeach
                                                                    </tbody>
                                                                </table>
                                                            </div>
                                                        @else
                                                            <span class="text-muted">No invoices</span>
                                                        @endif
                                                    </td>
                                                    <td class="actions text-right">
                                                        <button type="button" class="btn btn-xs btn-primary view-details"
                                                                data-id="{{ $payment->id }}"
                                                                data-payment-ref="{{ $payment->formatted_payment_ref }}"
                                                                data-date="{{ date('m-d-Y',strtotime($payment->date)) }}"
                                                                data-customer="{{ @$payment->customer->company_name }}"
                                                                data-type="{{ $payment->type ?? 'New' }}"
                                                                data-total-amount="${{ number_format($payment->total_amount ?? 0, 2) }}"
                                                                data-remarks="{{ $payment->remarks }}"
                                                                data-attachment="{{ $payment->attachment }}">
                                                            <i class="voyager-eye"></i> View
                                                        </button>
                                                        <a href="{{ route('invoice-payment-heads.edit', $payment->id) }}" class="btn btn-xs btn-success">
                                                            <i class="voyager-edit"></i> Edit
                                                        </a>
                                                        @if(auth()->user()->hasRole('admin'))

                                                        <button type="button" class="btn btn-xs btn-danger delete-payment"
                                                                data-id="{{ $payment->id }}"
                                                                data-payment-ref="{{ $payment->formatted_payment_ref }}">
                                                            <i class="voyager-trash"></i> Delete
                                                        </button>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <!-- Pending Odoo Invoices Tab -->
                                <div role="tabpanel" class="tab-pane" id="pending-odoo">
                                    <div class="table-responsive">
                                        <table id="pendingOdooTable" class="table table-hover">
                                            <thead>
                                            <tr>
                                                <th>Payment Ref</th>
                                                <th>Date</th>
                                                <th>Customer Name</th>
                                                <th>Type</th>
                                                <th>Total Amount</th>
                                                <th>Pending Invoices</th>
                                                <th>Actions</th>
                                            </tr>
                                            </thead>
                                            <tbody id="pendingOdooTbody">
                                                <!-- Data will be loaded via AJAX -->
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @stop

    <!-- View Details Modal -->
    <div class="modal fade" id="viewDetailsModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <h4 class="modal-title">Payment Details</h4>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <strong>Payment Ref:</strong> <span id="modal-payment-ref"></span>
                        </div>
                        <div class="col-md-6">
                            <strong>Date:</strong> <span id="modal-date"></span>
                        </div>
                    </div>
                    <hr>
                    <div class="row">
                        <div class="col-md-6">
                            <strong>Customer:</strong> <span id="modal-customer"></span>
                        </div>
                        <div class="col-md-6">
                            <strong>Type:</strong> <span id="modal-type"></span>
                        </div>
                    </div>
                    <hr>
                    <div class="row">
                        <div class="col-md-6">
                            <strong>Total Amount:</strong> <span id="modal-total-amount"></span>
                        </div>
                        <div class="col-md-6">
                            <strong>Remarks:</strong> <span id="modal-remarks"></span>
                        </div>
                    </div>
                    <hr>
                    <div class="row">
                        <div class="col-md-12">
                            <strong>Invoice Details:</strong>
                            <div id="modal-invoices-list" style="margin-top: 10px;">
                                <!-- Invoices will be loaded here via AJAX -->
                            </div>
                        </div>
                    </div>
                    <hr>
                    <div class="row">
                        <div class="col-md-12">
                            <strong>Attachment:</strong>
                            <div id="modal-attachment" style="margin-top: 10px;">
                                <!-- Attachment link will be shown here -->
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Attachment Modal -->
    <div class="modal fade" id="attachmentModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <h4 class="modal-title">Payment Attachment</h4>
                </div>
                <div class="modal-body">
                    <iframe id="attachmentFrame" src="" style="width: 100%; height: 500px; border: none;"></iframe>
                </div>
                <div class="modal-footer">
                    <a id="downloadAttachment" href="#" target="_blank" class="btn btn-primary">
                        <i class="voyager-download"></i> Download
                    </a>
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Send to Odoo Modal -->
    <div class="modal fade" id="sendToOdooModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <h4 class="modal-title">Send Invoice to Odoo</h4>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to send invoice <strong id="modal-invoice-ref"></strong> to Odoo?</p>
                    <p class="text-warning"><i class="voyager-warning"></i> This action cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-warning" id="confirmSendToOdoo">
                        <i class="voyager-external"></i> Send to Odoo
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Payment Modal -->
    <div class="modal fade" id="deletePaymentModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <h4 class="modal-title">Delete Payment</h4>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete payment <strong id="modalPaymentRef"></strong>?</p>
                    <p class="text-danger"><i class="voyager-warning"></i> This action will soft delete the payment head.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" id="confirmDeletePayment">
                        <i class="voyager-trash"></i> Delete
                    </button>
                </div>
            </div>
        </div>
    </div>
@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan
@section('javascript')
    <script>
        $(document).ready(function() {
            // Optimize DataTable performance
            $('#example').DataTable({
                "order": false,
                "pageLength": 25,
                "dom": '<"top"flp>rt<"bottom"ip><"clear">',
                "processing": true,
                "deferRender": true,
                "language": {
                    "processing": "Loading..."
                },
                // Performance optimizations
                "serverSide": false,
                "autoWidth": false,
                "scrollCollapse": true,
                "pagingType": "simple_numbers",
                // Cache for better performance
                "bCache": true,
                "searching": true, // Enable client-side search
                "info": true,
                "lengthChange": true,
                "lengthMenu": [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]]
            });

            // Auto-submit on filter change after delay (debounce)
            let timeoutId;
            $('#search').on('keyup', function() {
                clearTimeout(timeoutId);
                timeoutId = setTimeout(function() {
                    $('#filterForm').submit();
                }, 1000); // Wait 1 second after user stops typing
            });

            // Initialize select2 for customer dropdown
            $('#customer_id').select2({
                placeholder: 'Select Customer',
                allowClear: true,
                width: '100%'
            });

            // Submit on filter changes
            $('#customer_id, #type, #date_from, #date_to').on('change', function() {
                $('#filterForm').submit();
            });

            // Handle tab switching
            $('.payment-tab').on('click', function(e) {
                e.preventDefault();
                const tab = $(this).data('tab');

                // Remove active class from all tabs
                $('.payment-tab').parent().removeClass('active');
                $(this).parent().addClass('active');

                // Remove active class from all tab panes
                $('.tab-pane').removeClass('active');

                if (tab === 'pending_odoo') {
                    $('#pending-odoo').addClass('active');
                    loadPendingOdooInvoices();
                } else {
                    $('#all-payments').addClass('active');
                }
            });
        });

        // Function to load pending Odoo invoices
        function loadPendingOdooInvoices() {
            $('#pendingOdooTbody').html('<tr><td colspan="7" class="text-center"><i class="voyager-refresh"></i> Loading...</td></tr>');

            $.ajax({
                url: '/admin/pending-odoo-invoices',
                type: 'GET',
                success: function(response) {
                    console.log('Pending response:', response); // Debug log
                    if (response && response.length > 0) {
                        let html = '';
                        $.each(response, function(index, payment) {
                            let pendingInvoicesHtml = '';
                            let pendingCount = 0;

                            if (payment.payment_details && payment.payment_details.length > 0) {
                                pendingInvoicesHtml += '<div style="max-height: 120px; overflow-y: auto;">';
                                pendingInvoicesHtml += '<table class="table table-condensed table-bordered" style="margin-bottom: 0;">';
                                pendingInvoicesHtml += '<thead style="background: #d9534f; color: white;">';
                                pendingInvoicesHtml += '<tr><th style="font-size: 10px; padding: 2px 4px;">Invoice #</th><th style="font-size: 10px; padding: 2px 4px;">Amount</th><th style="font-size: 10px; padding: 2px 4px;">Action</th></tr>';
                                pendingInvoicesHtml += '</thead><tbody>';

                                $.each(payment.payment_details, function(idx, detail) {
                                    if (!detail.invoice || !detail.invoice.odoo_id) {
                                        pendingCount++;
                                        pendingInvoicesHtml += '<tr>';
                                        pendingInvoicesHtml += '<td style="font-size: 10px; padding: 2px 4px;">' + (detail.invoice ? detail.invoice.invoice_number : detail.invoice_id) + '</td>';
                                        pendingInvoicesHtml += '<td style="font-size: 10px; padding: 2px 4px;">$' + parseFloat(detail.amount).toFixed(2) + '</td>';
                                        pendingInvoicesHtml += '<td style="font-size: 10px; padding: 2px 4px;">';

                                        if (detail.has_production_order) {
                                            pendingInvoicesHtml += '<button type="button" class="btn btn-xs btn-warning send-to-odoo-pending" ';
                                            pendingInvoicesHtml += 'data-invoice-id="' + (detail.invoice ? detail.invoice.id : detail.invoice_id) + '" ';
                                            pendingInvoicesHtml += 'data-invoice-ref="' + (detail.invoice ? detail.invoice.invoice_number : detail.invoice_id) + '">';
                                            pendingInvoicesHtml += '<i class="voyager-external"></i> Send</button>';
                                        } else {
                                            pendingInvoicesHtml += '<span class="text-danger" style="font-size: 9px;">Has not in production</span>';
                                        }

                                        pendingInvoicesHtml += '</td></tr>';
                                    }
                                });

                                pendingInvoicesHtml += '</tbody></table></div>';
                            }

                            if (pendingCount > 0) {
                                html += '<tr>';
                                html += '<td>' + payment.payment_ref + '</td>';
                                html += '<td>' + payment.date_formatted + '</td>';
                                html += '<td>' + payment.customer_name + '</td>';
                                html += '<td><span class="label label-' + (payment.type === 'old' ? 'warning' : 'success') + '">' + payment.type + '</span></td>';
                                html += '<td>$' + parseFloat(payment.total_amount).toFixed(2) + '</td>';
                                html += '<td>' + pendingInvoicesHtml + '</td>';
                                html += '<td>';
                                html += '<button type="button" class="btn btn-xs btn-primary view-details" ';
                                html += 'data-id="' + payment.id + '" ';
                                html += 'data-payment-ref="' + payment.payment_ref + '" ';
                                html += 'data-date="' + payment.date_formatted + '" ';
                                html += 'data-customer="' + payment.customer_name + '" ';
                                html += 'data-type="' + payment.type + '" ';
                                html += 'data-total-amount="$' + parseFloat(payment.total_amount).toFixed(2) + '" ';
                                html += 'data-remarks="' + (payment.remarks || '') + '" ';
                                html += 'data-attachment="' + (payment.attachment || '') + '">';
                                html += '<i class="voyager-eye"></i> View</button>';
                                html += '</td>';
                                html += '</tr>';
                            }
                        });

                        if (html === '') {
                            html = '<tr><td colspan="7" class="text-center text-muted">No pending Odoo invoices found</td></tr>';
                        }

                        $('#pendingOdooTbody').html(html);

                        // Initialize DataTable for pending invoices
                        if ($.fn.DataTable.isDataTable('#pendingOdooTable')) {
                            $('#pendingOdooTable').DataTable().destroy();
                        }
                        $('#pendingOdooTable').DataTable({
                            "order": false,
                            "pageLength": 25,
                            "dom": '<"top"flp>rt<"bottom"ip><"clear">',
                            "processing": true,
                            "deferRender": true,
                            "language": {
                                "processing": "Loading..."
                            },
                            "serverSide": false,
                            "autoWidth": false,
                            "scrollCollapse": true,
                            "pagingType": "simple_numbers",
                            "bCache": true,
                            "searching": true,
                            "info": true,
                            "lengthChange": true,
                            "lengthMenu": [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]]
                        });
                    } else {
                        $('#pendingOdooTbody').html('<tr><td colspan="7" class="text-center text-muted">No pending Odoo invoices found</td></tr>');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Error loading pending invoices:', xhr.responseText);
                    $('#pendingOdooTbody').html('<tr><td colspan="7" class="text-center text-danger">Error loading pending invoices: ' + error + '</td></tr>');
                }
            });
        }

        // Handle Send to Odoo button click in pending tab
        $(document).on('click', '.send-to-odoo-pending', function() {
            currentInvoiceId = $(this).data('invoice-id');
            const invoiceRef = $(this).data('invoice-ref');

            $('#modal-invoice-ref').text(invoiceRef);
            $('#sendToOdooModal').modal('show');
        });

        // View details modal
        $(document).on('click', '.view-details', function() {
            const paymentId = $(this).data('id');
            const paymentRef = $(this).data('payment-ref');
            const date = $(this).data('date');
            const customer = $(this).data('customer');
            const type = $(this).data('type');
            const totalAmount = $(this).data('total-amount');
            const remarks = $(this).data('remarks');
            const attachment = $(this).data('attachment');

            // Populate modal with basic info
            $('#modal-payment-ref').text(paymentRef);
            $('#modal-date').text(date);
            $('#modal-customer').text(customer);
            $('#modal-type').html('<span class="label label-' + (type === 'old' ? 'warning' : 'success') + '">' + type + '</span>');
            $('#modal-total-amount').text(totalAmount);
            $('#modal-remarks').text(remarks || 'N/A');

            // Handle attachment
            if (attachment) {
                $('#modal-attachment').html('<button type="button" class="btn btn-xs btn-info view-attachment" data-url="' + attachment + '"><i class="voyager-eye"></i> View Attachment</button>');
            } else {
                $('#modal-attachment').html('<span class="text-muted">No attachment</span>');
            }

            // Load invoice details via AJAX
            $('#modal-invoices-list').html('<div class="text-center"><i class="voyager-refresh"></i> Loading...</div>');

            $.ajax({
                url: '/admin/invoice-payment-heads/' + paymentId + '/invoices',
                type: 'GET',
                success: function(response) {
                    if (response && response.length > 0) {
                        let html = '<table class="table table-bordered table-striped">';
                        html += '<thead><tr><th>Invoice #</th><th>Amount</th><th>Odoo ID</th><th>Actions</th></tr></thead><tbody>';
                        $.each(response, function(index, invoice) {
                            let odooIdHtml = invoice.odoo_id ?
                                '<span style="color: green; font-weight: bold;">' + invoice.odoo_id + '</span>' :
                                '<span style="color: red; font-weight: bold;">Not Posted</span>';

                            let actionHtml = '';
                            if (!invoice.odoo_id) {
                                if (invoice.has_production_order) {
                                    actionHtml = '<button type="button" class="btn btn-xs btn-warning send-to-odoo-modal" ' +
                                        'data-invoice-id="' + invoice.invoice_number + '" ' +
                                        'data-invoice-ref="' + invoice.invoice_number + '">' +
                                        '<i class="voyager-external"></i> Send to Odoo</button>';
                                } else {
                                    actionHtml = '<span class="text-danger">Has not in production</span>';
                                }
                            } else {
                                actionHtml = '<span class="text-muted">Already in Odoo</span>';
                            }

                            html += '<tr><td>' + invoice.invoice_number + '</td><td>$' + parseFloat(invoice.amount).toFixed(2) + '</td><td>' + odooIdHtml + '</td><td>' + actionHtml + '</td></tr>';
                        });
                        html += '</tbody></table>';
                        $('#modal-invoices-list').html(html);
                    } else {
                        $('#modal-invoices-list').html('<span class="text-muted">No invoices assigned</span>');
                    }
                },
                error: function() {
                    $('#modal-invoices-list').html('<span class="text-danger">Error loading invoices</span>');
                }
            });

            $('#viewDetailsModal').modal('show');
        });

        // View attachment in modal (from within details modal)
        $(document).on('click', '#modal-attachment .view-attachment', function(e) {
            e.stopPropagation();
            const url = $(this).data('url');
            $('#attachmentFrame').attr('src', url);
            $('#downloadAttachment').attr('href', url);
            $('#attachmentModal').modal('show');
        });

        // Handle Send to Odoo button click in modal
        let currentInvoiceId = null;
        $(document).on('click', '.send-to-odoo-modal', function() {
            currentInvoiceId = $(this).data('invoice-id');
            const invoiceRef = $(this).data('invoice-ref');

            $('#modal-invoice-ref').text(invoiceRef);
            $('#sendToOdooModal').modal('show');
        });

        // Handle confirmation
        $('#confirmSendToOdoo').on('click', function() {
            if (!currentInvoiceId) {
                alert('Error: Invoice ID not found');
                return;
            }

            // Disable button to prevent double submission
            $(this).prop('disabled', true).html('<i class="voyager-refresh"></i> Sending...');

            // Send AJAX request to send invoice to Odoo
            $.ajax({
                url: '/admin/customer-invoice-in-oddo/' + currentInvoiceId,
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    // Show success message
                    toastr.success('Invoice sent to Odoo successfully!');

                    // Close modal
                    $('#sendToOdooModal').modal('hide');

                    // Close the main details modal and reload page
                    $('#viewDetailsModal').modal('hide');
                    location.reload();
                },
                error: function(xhr) {
                    let errorMessage = 'Error sending invoice to Odoo';

                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    } else if (xhr.responseText) {
                        try {
                            const response = JSON.parse(xhr.responseText);
                            if (response.message) {
                                errorMessage = response.message;
                            }
                        } catch (e) {
                            // Use default error message
                        }
                    }

                    toastr.error(errorMessage);

                    // Re-enable button
                    $('#confirmSendToOdoo').prop('disabled', false)
                        .html('<i class="voyager-external"></i> Send to Odoo');
                }
            });
        });

        // Reset modal when closed
        $('#sendToOdooModal').on('hidden.bs.modal', function() {
            currentInvoiceId = null;
            $('#confirmSendToOdoo').prop('disabled', false)
                .html('<i class="voyager-external"></i> Send to Odoo');
        });

        // Handle Delete Payment button click
        $(document).on('click', '.delete-payment', function() {
            const paymentId = $(this).data('id');
            const paymentRef = $(this).data('payment-ref');

            $('#modalPaymentRef').text(paymentRef);
            $('#deletePaymentModal').modal('show');

            // Store the payment ID for the confirmation
            window.currentPaymentId = paymentId;
        });

        // Handle Delete Payment confirmation
        $('#confirmDeletePayment').on('click', function() {
            if (!window.currentPaymentId) {
                alert('Error: Payment ID not found');
                return;
            }

            // Disable button to prevent double submission
            $(this).prop('disabled', true).html('<i class="voyager-refresh"></i> Deleting...');

            // Send AJAX request to delete payment
            $.ajax({
                url: '/admin/invoice-payment-heads/' + window.currentPaymentId,
                type: 'DELETE',
                data: {
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    // Show success message
                    toastr.success('Payment deleted successfully!');

                    // Close modal
                    $('#deletePaymentModal').modal('hide');

                    // Reload page to reflect changes
                    location.reload();
                },
                error: function(xhr) {
                    let errorMessage = 'Error deleting payment';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }

                    toastr.error(errorMessage);

                    // Re-enable button
                    $('#confirmDeletePayment').prop('disabled', false).html('<i class="voyager-trash"></i> Delete');
                }
            });
        });

        // Reset delete modal when closed
        $('#deletePaymentModal').on('hidden.bs.modal', function() {
            window.currentPaymentId = null;
            $('#confirmDeletePayment').prop('disabled', false)
                .html('<i class="voyager-trash"></i> Delete');
        });

        // Handle Sync with Odoo button click
        $(document).on('click', '.sync-with-odoo', function(e) {
            console.log('Sync with Odoo button clicked');
            e.preventDefault();
            const paymentId = $(this).data('id');
            if (!paymentId) {
                toastr.error('Payment ID is missing.');
                return;
            }
            var isConfirmed = confirm("Are you sure, you want to sync this payment with Odoo?");
            if (isConfirmed) {
                $.ajax({
                    url: '/admin/invoice-payment-heads/' + paymentId + '/sync-with-odoo',
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        toastr.success('Payment synced with Odoo successfully!');
                        location.reload();
                    },
                    error: function(xhr) {
                        toastr.error('Error syncing payment with Odoo: ' + xhr.responseText);
                    }
                }); 
            }
        });
    </script>



@stop
