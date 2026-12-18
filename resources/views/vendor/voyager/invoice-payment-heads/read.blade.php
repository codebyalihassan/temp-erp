@extends('voyager::master')
@php  $customerset=new App\InvoicePaymentHead(); @endphp
@can('browse',$customerset)
    @section('page_header')
        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-6" style="margin-bottom: 0px">
                    <p class="page-title">
                        <i class="voyager-people"></i>
                        Payment Head Details
                    </p>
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
            <div class="row">
                <div class="col-md-12">
                    <div class="panel panel-bordered">
                        <div class="panel-heading" style="padding: 10px;">
                            <h4 style="margin: 0;"><i class="voyager-info"></i> Payment Head Information</h4>
                        </div>
                        <div class="panel-body" style="padding: 15px;">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold">Payment Reference:</label>
                                        <p>{{ $paymentHead->payment_ref }}</p>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold">Date:</label>
                                        <p>{{ date('m-d-Y', strtotime($paymentHead->date)) }}</p>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold">Customer:</label>
                                        <p>{{ @$paymentHead->customer->company_name }}</p>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold">Type:</label>
                                        <p>
                                            @if(isset($paymentHead->type))
                                                <span class="label label-{{$paymentHead->type == 'old' ? 'warning' : 'success'}}">
                                                    {{ucfirst($paymentHead->type)}}
                                                </span>
                                            @else
                                                <span class="label label-info">New</span>
                                            @endif
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold">Total Amount:</label>
                                        <p>${{ number_format($paymentHead->total_amount ?? 0, 2) }}</p>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold">Amount Used:</label>
                                        <p>${{ number_format($paymentHead->total_payment_used ?? 0, 2) }}</p>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold">Remaining Amount:</label>
                                        @php
                                            $totalAmount = $paymentHead->total_amount ?? 0;
                                            $usedAmount = $paymentHead->total_payment_used ?? 0;
                                            $remaining = $totalAmount - $usedAmount;
                                            $class = $remaining > 0 ? 'text-success' : ($remaining < 0 ? 'text-danger' : 'text-dark');
                                        @endphp
                                        <p class="{{ $class }}"><strong>${{ number_format($remaining, 2) }}</strong></p>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold">Remarks:</label>
                                        <p>{{ $paymentHead->remarks ?? 'N/A' }}</p>
                                    </div>
                                </div>
                            </div>
                            @if($paymentHead->attachment)
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label class="font-weight-bold">Attachment:</label>
                                        <p>
                                            <a href="{{ $paymentHead->attachment }}" target="_blank" class="btn btn-xs btn-info">
                                                <i class="voyager-eye"></i> View Attachment
                                            </a>
                                        </p>
                                    </div>
                                </div>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Invoice Details Section -->
            <div class="row">
                <div class="col-md-12">
                    <div class="panel panel-bordered">
                        <div class="panel-heading" style="padding: 10px;">
                            <h4 style="margin: 0;"><i class="voyager-list"></i> Invoice Details</h4>
                        </div>
                        <div class="panel-body" style="padding: 15px;">
                            @if($paymentHead->paymentDetails && count($paymentHead->paymentDetails) > 0)
                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped">
                                        <thead style="background: #337ab7; color: white;">
                                            <tr>
                                                <th style="text-align: center;">Invoice #</th>
                                                <th style="text-align: center;">Amount</th>
                                                <th style="text-align: center;">Odoo ID</th>
                                                <th style="text-align: center;">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($paymentHead->paymentDetails as $detail)
                                                <tr>
                                                    <td style="text-align: center;">
                                                        {{ $detail->invoice ? $detail->invoice->invoice_number : $detail->invoice_id }}
                                                    </td>
                                                    <td style="text-align: center;">
                                                        ${{ number_format($detail->amount ?? 0, 2) }}
                                                    </td>
                                                    <td style="text-align: center;">
                                                        @if($detail->invoice && $detail->invoice->odoo_id)
                                                            <span style="color: green; font-weight: bold;">{{ $detail->invoice->odoo_id }}</span>
                                                        @else
                                                            <span style="color: red; font-weight: bold;">Not Posted</span>
                                                        @endif
                                                    </td>
                                                    <td style="text-align: center;">
                                                        @if($detail->invoice && !$detail->invoice->odoo_id)
                                                            @if(auth()->user()->hasRole(['admin', 'manager', 'accountant']))
                                                                <button type="button" class="btn btn-xs btn-warning send-to-odoo" 
                                                                        data-invoice-id="{{ $detail->invoice->id }}"
                                                                        data-invoice-ref="{{ $detail->invoice->invoice_number }}">
                                                                    <i class="voyager-external"></i> Send to Odoo
                                                                </button>
                                                            @endif
                                                        @else
                                                            <span class="text-muted">Already in Odoo</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <p class="text-muted">No invoices assigned to this payment head.</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="row">
                <div class="col-md-12">
                    <div class="panel panel-bordered">
                        <div class="panel-body" style="padding: 15px;">
                            <a href="{{ route('invoice-payment-heads.index') }}" class="btn btn-default">
                                <i class="voyager-arrow-left"></i> Back to List
                            </a>
                            @if(auth()->user()->hasRole('admin') || checkUserRoles('accounts-manager'))
                                <a href="{{ route('invoice-payment-heads.edit', $paymentHead->id) }}" class="btn btn-success">
                                    <i class="voyager-edit"></i> Edit
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @stop

    <!-- Send to Odoo Confirmation Modal -->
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

@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan

@section('javascript')
    <script>
        $(document).ready(function() {
            let currentInvoiceId = null;

            // Handle Send to Odoo button click
            $(document).on('click', '.send-to-odoo', function() {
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
                        
                        // Reload page to show updated Odoo ID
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
        });
    </script>
@stop