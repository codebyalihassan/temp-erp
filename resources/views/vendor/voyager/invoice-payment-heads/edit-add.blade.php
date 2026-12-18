@extends('voyager::master')
@php
    $customerset = new App\InvoicePaymentHead();
    $canAccessPaymentHeadForm = auth()->check() && (
        auth()->user()->can('add', $customerset)
        || (
            isset($paymentHead)
            && (
                auth()->user()->can('edit', $customerset)
                || checkUserRoles('accounts-manager')
            )
        )
    );
@endphp
@if($canAccessPaymentHeadForm)
    @php
        $customers = \App\Models\Customer::with(['representative_name:id,name', 'bd_user:id,name'])
            ->where('company_name', '!=', null)
            ->get(['id', 'company_name', 'company_id', 'sale_representative', 'bd_id']);
        $payment_reference = \App\CustomerPaymentMethod::get();
        $saleReps = $saleReps ?? collect();
    @endphp
    @section('css')
        <style>
            .color {
                color: red;
            }

            .invoice-row {
                border: 1px solid #ddd;
                padding: 15px;
                margin-bottom: 10px;
                background-color: #f9f9f9;
            }

            /* Better styling for invoice select dropdown */
            .invoice-select {
                font-size: 13px;
            }

            .invoice-select option {
                padding: 8px;
                border-bottom: 1px solid #eee;
            }

            .select2-container--default .select2-results__option {
                padding: 10px;
                font-size: 13px;
            }

            .select2-container--default .select2-results__option--highlighted {
                background-color: #337ab7;
            }

            .send-to-odoo-toggle {
                display: flex;
                align-items: center;
                gap: 10px;
            }
            .odoo-switch {
                position: relative;
                display: inline-block;
                width: 46px;
                height: 24px;
                margin: 0;
            }
            .odoo-switch input {
                opacity: 0;
                width: 0;
                height: 0;
            }
            .odoo-slider {
                position: absolute;
                cursor: pointer;
                inset: 0;
                background-color: #ccc;
                transition: .2s;
                border-radius: 24px;
            }
            .odoo-slider:before {
                position: absolute;
                content: "";
                height: 18px;
                width: 18px;
                left: 3px;
                bottom: 3px;
                background-color: white;
                transition: .2s;
                border-radius: 50%;
            }
            .odoo-switch input:checked + .odoo-slider {
                background-color: #28a745;
            }
            .odoo-switch input:checked + .odoo-slider:before {
                transform: translateX(22px);
            }
            .odoo-switch-label {
                font-weight: 600;
                color: #333;
            }
        </style>
    @stop

    @section('page_header')
        <div class="container-fluid">
            <h1 class="page-title">
                <i class="voyager-people"></i>
                @if (isset($paymentHead))
                    @if (@$view == 1)
                        View Payment Head
                    @else
                        Edit Payment Head
                    @endif
                    @if ($paymentHead->is_verified)
                        <span class="label label-success" style="font-size: 14px; vertical-align: middle; margin-left: 8px;">
                            <i class="voyager-check"></i> Verified
                        </span>
                    @else
                        <span class="label label-default" style="font-size: 14px; vertical-align: middle; margin-left: 8px;">
                            Unverified
                        </span>
                    @endif
                @else
                    Create Payment Head
                @endif
            </h1>
        </div>
    @stop

    @section('content')
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <div class="panel panel-bordered">
                        <!-- form start -->
                        <form id="paymentHeadForm"
                            action="@if (isset($paymentHead)) {{ route('invoice-payment-heads.update', $paymentHead->id) }}@else{{ route('invoice-payment-heads.store') }} @endif"
                            method="POST" enctype="multipart/form-data">
                            {{ csrf_field() }}
                            <input type="hidden" name="submit_action" id="submitAction" value="save">
                            @if (isset($paymentHead))
                                {{ method_field('PUT') }}
                            @endif

                            <div class="panel-body">
                                <legend>Payment Head Information</legend>
                                @php
                                    $isVerifiedLocked = isset($paymentHead) && (bool) $paymentHead->is_verified;
                                    $isFieldReadonly = (@$view == 1) || $isVerifiedLocked;
                                    $date = now('America/Chicago');
                                @endphp

                                <!-- Date Field -->
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="date">
                                            Date<span class="color">*</span>
                                        </label>
                                        <input type="date" @if ($isFieldReadonly) readonly @endif
                                            class="form-control" id="date" name="date"
                                            value="{{ @$paymentHead->date ?? (old('date') ?? $date->format('Y-m-d')) }}" required>
                                    </div>
                                </div>

                                <!-- Customer Field -->
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="customer_id">
                                            Customer<span class="color">*</span>
                                        </label>
                                        <select class="form-control select2" @if ($isFieldReadonly || @$paymentHead->customer_id) disabled @endif
                                            id="customer_id" name="customer_id" required style="width: 100%;">
                                            <option value="">Select Customer</option>
                                            @foreach ($customers as $customer)
                                                <option value="{{ $customer->id }}"
                                                    data-company="{{ $customer->company_id }}"
                                                    data-sale-rep="{{ $customer->sale_representative }}"
                                                    data-sale-rep-name="{{ optional($customer->representative_name)->name }}"
                                                    data-bd-id="{{ $customer->bd_id }}"
                                                    data-bd-name="{{ optional($customer->bd_user)->name }}"
                                                    {{ (isset($paymentHead) && $paymentHead->customer_id == $customer->id) || old('customer_id') == $customer->id ? 'selected' : '' }}>
                                                    {{ $customer->company_name }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @if($isFieldReadonly || @$paymentHead->customer_id)
                                        <input type="hidden" name="customer_id" value="{{ @$paymentHead->customer_id }}">
                                        @endif
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            Payment Method<span class="color">*</span>
                                        </label>
                                        <select class="form-control select2" @if (@$view == 1) disabled @endif
                                            id="customer_payment_method_id" name="customer_payment_method_id" required style="width: 100%;">
                                            <option value="">Select Payment Reference</option>
                                            @foreach ($payment_reference as $paymentref)
                                                <option value="{{ $paymentref->id }}" class="@if(checkUserRoles('admin') && in_array($paymentref->id,[3,7])) select-for-admin @endif"
                                                    data-company="{{ $paymentref->company_id }}"
                                                    {{ (isset($paymentHead) && $paymentHead->customer_payment_method_id == $paymentref->id) || old('customer_payment_method_id') == $paymentref->id ? 'selected' : '' }}>
                                                    {{ $paymentref->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="total_amount">
                                            Memo<span class="color">*</span>
                                        </label>
                                        <input type="text" class="form-control"
                                            @if (@$view == 1) readonly @endif name="memo"
                                            value="{{ @$paymentHead->memo ?? old('memo','Adjustment') }}" required placeholder="Enter Memo">
                                    </div>
                                </div>

                                <!-- Sale Rep Field -->
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="sale_rep">
                                            Sale Rep<span class="color">*</span>
                                        </label>
                                        @php
                                            $selectedSaleRep = (int) old('sale_rep', @$paymentHead->sale_rep);
                                        @endphp
                                        <select class="form-control select2" id="sale_rep" name="sale_rep"
                                            @if (@$view == 1) disabled @endif required style="width: 100%;">
                                            <option value="">Select Sale Rep</option>
                                            @foreach ($saleReps as $saleRep)
                                                <option value="{{ $saleRep->id }}"
                                                    {{ $selectedSaleRep === (int) $saleRep->id ? 'selected' : '' }}>
                                                    {{ $saleRep->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @if (@$view == 1)
                                            <input type="hidden" name="sale_rep" value="{{ @$paymentHead->sale_rep }}">
                                        @endif
                                    </div>
                                </div>

                                <!-- Amount Field -->
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="total_amount">
                                            Total Amount<span class="color">*</span>
                                        </label>
                                        <input type="number" step="0.01" class="form-control"
                                            @if ($isFieldReadonly && !checkUserRoles('admin')) readonly @endif id="total_amount"
                                            name="total_amount"
                                            value="{{ @$paymentHead->total_amount ?? old('total_amount') }}" required
                                            placeholder="Enter amount">
                                    </div>
                                </div>

                                <!-- Type hidden field for edit -->
                                @if (isset($paymentHead))
                                    <input type="hidden" name="type" value="{{ $paymentHead->type }}">
                                @endif

                                <!-- Attachment Field -->
                                <div class="col-md-4">
                                    <div class="form-group fire" data-dir="invoice-payment-heads" data-options='{"isPaymentHead": true}'>
                                        <label class="font-weight-bold" for="attachment">
                                            Attachment
                                        </label>
                                        <input type="file" id="attachment" class="form-control firebase-upload-file"
                                            accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                                            @if (!isset($paymentHead) && !checkUserRoles('developer')) required @endif
                                            @if ($isVerifiedLocked) disabled @endif>
                                        <!-- Paste input field (like WhatsApp) -->
                                        <input type="text" class="form-control file-text-input"
                                            placeholder="Or paste image here (Ctrl+V or Cmd+V)" style="margin-top: 5px;"
                                            autocomplete="off"
                                            @if ($isVerifiedLocked) disabled @endif>
                                        <input type="hidden" id="attachment_url" name="attachment" class="image-url-input"
                                            value="{{ @$paymentHead->attachment ?? old('attachment','https://firebasestorage.googleapis.com/v0/b/print247-8124b.appspot.com/o/invoice-payment-heads%2F2026%2FSeptember_2026%2F24_September_2026%2F1790199621979_pasted-image-1790199621973.png?alt=media&token=44fcdaf0-a10b-41f5-b5db-c08f5e08db6c') }}">
                                        <progress style="width: 100%; margin-top: 5px;{{ $isVerifiedLocked ? ' display:none;' : '' }}" value='0' max='100'
                                            id='progressBar'></progress>
                                        <div id="attachment_preview" style="margin-top: 10px;">
                                            @if (isset($paymentHead) && $paymentHead->attachment)
                                                <button type="button" class="btn btn-xs btn-info view-current-attachment"
                                                    data-url="{{ $paymentHead->attachment }}">
                                                    <i class="voyager-eye"></i> View Current Attachment
                                                </button>
                                            @endif
                                            @if ($isVerifiedLocked)
                                                <div class="text-muted" style="margin-top: 6px; font-size: 12px;">
                                                    Attachment is locked because this payment is verified.
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <!-- Commision Month Field -->
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="commision_month">
                                            Commision Month
                                        </label>
                                        <input type="month" class="form-control"
                                            @if (@$view == 1) readonly @endif id="commision_month"
                                            name="commision_month"
                                            value="{{ @$paymentHead->commision_month ?? old('commision_month', $date->format('Y-m')) }}">
                                    </div>
                                </div>

                                <!-- Remarks Field -->
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="remarks">
                                            Remarks
                                        </label>
                                        <textarea class="form-control" id="remarks" name="remarks" rows="2" placeholder="Enter remarks" @if (@$view == 1) readonly @endif>{{ @$paymentHead->remarks ?? old('remarks') }}</textarea>
                                    </div>
                                </div>

                                @if (checkUserRoles('developer') && @$view != 1)
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="send_to_odoo">
                                            Send to Odoo
                                        </label>
                                        <div class="send-to-odoo-toggle" style="margin-top: 8px;">
                                            <input type="hidden" name="send_to_odoo" value="0">
                                            <label class="odoo-switch" for="send_to_odoo">
                                                <input type="checkbox" id="send_to_odoo" name="send_to_odoo" value="1"
                                                    {{ old('send_to_odoo', '1') == '1' ? 'checked' : '' }}>
                                                <span class="odoo-slider"></span>
                                            </label>
                                            <span class="odoo-switch-label" id="send_to_odoo_label">
                                                {{ old('send_to_odoo', '1') == '1' ? 'Yes — sync to Odoo' : 'No — skip Odoo sync' }}
                                            </span>
                                        </div>
                                        <small class="text-muted">Developer only. Off skips Odoo sync for this save.</small>
                                    </div>
                                </div>
                                @endif

                                @if (isset($paymentHead) && checkUserRoles('admin') && @$view != 1)
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="is_verified">
                                            Verification
                                        </label>
                                        <div class="checkbox" style="margin-top: 8px;">
                                            <label style="font-weight: normal;">
                                                <input type="hidden" name="is_verified" value="0">
                                                <input type="checkbox" id="is_verified" name="is_verified" value="1"
                                                    {{ old('is_verified', $paymentHead->is_verified) ? 'checked' : '' }}>
                                                Mark as verified
                                            </label>
                                        </div>
                                        @if ($paymentHead->is_verified && $paymentHead->verified_at)
                                            <small class="text-muted">
                                                Verified on {{ date('m-d-Y h:i A', strtotime($paymentHead->verified_at)) }}
                                            </small>
                                        @endif
                                    </div>
                                </div>
                                @elseif (isset($paymentHead) && $paymentHead->is_verified)
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold">Verification</label>
                                        <div style="margin-top: 8px;">
                                            <span class="label label-success"><i class="voyager-check"></i> Verified</span>
                                            @if ($paymentHead->verified_at)
                                                <small class="text-muted" style="margin-left: 6px;">
                                                    on {{ date('m-d-Y h:i A', strtotime($paymentHead->verified_at)) }}
                                                </small>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                @endif

                                <!-- Invoices Section -->
                                <div class="col-md-12">
                                    <legend>Invoices @if (@$view == 1)
                                        @else<button type="button" class="btn btn-sm btn-info" id="addInvoiceRow">Add
                                                Invoice</button>
                                        @endif
                                    </legend>
                                    <div class="table-responsive" style="margin-top: 15px;">
                                        <table class="table table-bordered" id="invoiceTable">
                                            <thead>
                                                <tr>
                                                    <th>Invoice Number</th>
                                                    <th>Pending Amount</th>
                                                    <th>Amount</th>
                                                    <th>Odoo ID</th>
                                                    <th width="120">Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody id="invoiceContainer">
                                                @if (isset($paymentHead) && $paymentHead->paymentDetails)
                                                    @foreach ($paymentHead->paymentDetails as $index => $invoice)
                                                        <tr class="invoice-row" data-row="{{ $index }}">
                                                            <td>
                                                                <input type="hidden" name="invoices[{{ $index }}][payment_id]" value="{{ $invoice->id }}">
                                                                <select class="form-control invoice-select select2"
                                                                    @if (@$view == 1) disabled @endif
                                                                    name="invoices[{{ $index }}][invoice_number]"
                                                                    data-row="{{ $index }}">
                                                                    <option value="">Select Invoice</option>
                                                                    @if (isset($invoices))
                                                                        @foreach ($invoices as $inv)
                                                                            <option value="{{ $inv['invoice_number'] }}"
                                                                                data-amount="{{ $inv['remaining_balance'] }}"
                                                                                data-invoice-id="{{ $inv['id'] }}"
                                                                                {{ $invoice->invoice_id == $inv['id'] ? 'selected' : '' }}>
                                                                                Invoice #{{ $inv['invoice_number'] }}
                                                                                @if (isset($inv['first_detail_heading']) && $inv['first_detail_heading'])
                                                                                    | {{ $inv['first_detail_heading'] }}
                                                                                @endif | Total:
                                                                                ${{ number_format($inv['total'], 2) }} |
                                                                                Remaining:
                                                                                ${{ number_format($inv['remaining_balance'], 2) }}
                                                                            </option>
                                                                        @endforeach
                                                                    @endif
                                                                </select>
                                                                <input type="hidden" class="invoice-id"
                                                                    name="invoices[{{ $index }}][invoice_id]"
                                                                    value="{{ $invoice->invoice_id }}">
                                                            </td>
                                                            <td>
                                                                @php
                                                                    $pendingAmount = 0;
                                                                    // ddWithUserId(43,$invoices);
                                                                    if (isset($invoices)) {
                                                                        foreach ($invoices as $inv) {
                                                                            if (
                                                                                $inv['id'] == $invoice->invoice_id ||
                                                                                $inv['invoice_number'] ==
                                                                                    $invoice->invoice_id
                                                                            ) {
                                                                                $pendingAmount =
                                                                                    $inv['remaining_balance'];
                                                                                break;
                                                                            }
                                                                        }
                                                                    }
                                                                    // If not found in invoices list, calculate from database
                                                                    if ($pendingAmount == 0) {
                                                                        $invDetail = \App\Models\Invoice::find(
                                                                            $invoice->invoice_id,
                                                                        );
                                                                        if ($invDetail) {
                                                                            $paidAmt = \App\Models\UsCustomerAccountPaymentStatusDetail::where(
                                                                                'invoice_id',
                                                                                $invoice->invoice_id,
                                                                            )->sum('amount');
                                                                            $pendingAmount =
                                                                                $invDetail->total - $paidAmt;
                                                                        }
                                                                    }
                                                                @endphp
                                                                <input type="number" step="0.01"
                                                                    class="form-control invoice-pending-amount"  @if(!checkUserRoles("developer")) readonly @endif
                                                                    value="{{ $pendingAmount }}"
                                                                    placeholder="Pending amount">
                                                            </td>
                                                            <td>
                                                                <input type="number" step="0.01"
                                                                    class="form-control invoice-amount"
                                                                    name="invoices[{{ $index }}][amount]"
                                                                    @if (@$view == 1 || (@$paymentHead && !checkUserRoles('developer', 'accounts-manager'))) readonly @endif
                                                                    value="{{ $invoice->amount }}"
                                                                    placeholder="Enter amount">
                                                            </td>
                                                            <td class="odoo-id-cell">
                                                                @if ($invoice->invoice && $invoice->invoice->odoo_id)
                                                                    <span
                                                                        style="color: green; font-weight: bold;">{{ $invoice->invoice->odoo_id }}</span>
                                                                @else
                                                                    <span style="color: red; font-weight: bold;">Not
                                                                        Posted</span>
                                                                @endif
                                                            </td>
                                                            <td>
                                                                <div class="btn-group-vertical" style="width: 100%;">
                                                                    @if ($invoice->invoice && !$invoice->invoice->odoo_id)
                                                                        {{-- <button type="button"
                                                                            class="btn btn-xs btn-warning send-to-odoo-form"
                                                                            data-invoice-id="{{ $invoice->invoice->id }}"
                                                                            data-invoice-ref="{{ $invoice->invoice->id }}">
                                                                            <i class="voyager-external"></i> Send to Odoo
                                                                        </button> --}}
                                                                    @endif
                                                                    @if (@$view == 1)
                                                                    @else
                                                                        @if (isset($paymentHead))
                                                                            @if (checkUserRoles('admin') || (checkUserRoles('accountant', 'accounts-manager') && !$paymentHead->is_verified))
                                                                                <button type="button"
                                                                                    class="btn btn-xs btn-danger remove-row">
                                                                                    <i class="voyager-trash"></i> Remove
                                                                                </button>
                                                                            @endif
                                                                        @else
                                                                            <button type="button"
                                                                                class="btn btn-xs btn-danger remove-row">
                                                                                <i class="voyager-trash"></i> Remove
                                                                            </button>
                                                                        @endif
                                                                    @endif
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                @endif
                                            </tbody>
                                            <tfoot>
                                                <tr>
                                                    <th colspan="2" class="text-right" style="vertical-align: middle;">
                                                        Total Invoice Amount
                                                    </th>
                                                    <th>
                                                        <input type="text" id="invoiceAmountTotal"
                                                            class="form-control" value="0.00" readonly
                                                            style="font-weight: bold;">
                                                    </th>
                                                    <th colspan="2"></th>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                </div>

                            </div>

                            <div class="panel-footer">
                                <div class="form-group">
                                    @if ($errors->any())
                                        <div class="alert alert-danger">
                                            <ul>
                                                @foreach ($errors->all() as $error)
                                                    <li>{{ $error }}</li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endif

                                    @if (session('success'))
                                        <div class="alert alert-success">
                                            {{ session('success') }}
                                        </div>
                                    @endif

                                    @if (session('error'))
                                        <div class="alert alert-danger">
                                            {{ session('error') }}
                                        </div>
                                    @endif
                                </div>
                                @if (@$view == 1)
                                @else
                                    <button type="submit" class="btn btn-primary btn-lg payment-submit-btn"
                                        id="submitBtn" data-submit-action="save">

                                        @if (isset($paymentHead))
                                            Update Payment Head
                                        @else
                                            Create Payment Head
                                        @endif

                                    </button>
                                    @if (!isset($paymentHead))
                                        <button type="submit" class="btn btn-success btn-lg payment-submit-btn"
                                            id="saveAndCreateBtn" data-submit-action="save_and_create">
                                            Save and Create Another
                                        </button>
                                    @endif
                                @endif
                                <div id="form-status" class="alert alert-info" style="margin-top: 10px; display: none;">
                                    <i class="voyager-info-circled"></i> <span id="status-message">Form is ready to
                                        submit</span>
                                </div>
                                <a href="{{ url('/admin/invoice-payment-heads') }}" class="btn btn-default">
                                    Cancel
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @stop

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
                    <iframe id="attachmentFrame" src=""
                        style="width: 100%; height: 500px; border: none;"></iframe>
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
                    <p>Are you sure you want to send invoice <strong id="modalInvoiceRef"></strong> to Odoo?</p>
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
@endif

@section('javascript')
    <script>
        // Use existing Firebase configuration
        const storage = firebase.storage();
        let paymentFormSubmitting = false;

        $(document).ready(function() {
            // Initialize select2 with wide width for invoice details
            $('.select2').select2({
                width: '100%',
                dropdownAutoWidth: true
            });

            $('#send_to_odoo').on('change', function () {
                $('#send_to_odoo_label').text(
                    $(this).is(':checked') ? 'Yes — sync to Odoo' : 'No — skip Odoo sync'
                );
            });

            // Payment methods filtered by selected customer's company
            var $paymentMethodSelect = $('#customer_payment_method_id');
            var allPaymentMethodOptions = $paymentMethodSelect.find('option').clone(true);

            function filterPaymentMethodsByCompany(companyId, keepSelectedId) {
                var selectedId = keepSelectedId || $paymentMethodSelect.val();

                $paymentMethodSelect.empty();
                $paymentMethodSelect.append('<option value="">Select Payment Reference</option>');

                if (!companyId) {
                    $paymentMethodSelect.val('').trigger('change.select2');
                    return;
                }

                allPaymentMethodOptions.each(function() {
                    var $opt = $(this);
                    if (!$opt.val()) return;
                    if (String($opt.data('company')) === String(companyId)) {
                        $paymentMethodSelect.append($opt.clone(true));
                    }
                });

                if (selectedId && $paymentMethodSelect.find('option[value="' + selectedId + '"]').length) {
                    $paymentMethodSelect.val(selectedId);
                } else {
                    var $adminDefault = $paymentMethodSelect.find('option.select-for-admin').first();
                    $paymentMethodSelect.val($adminDefault.length ? $adminDefault.val() : '');
                }
                $paymentMethodSelect.trigger('change.select2');
            }

            function getSelectedCustomerCompanyId() {
                var $selected = $('#customer_id').find('option:selected');
                return $selected.length ? $selected.data('company') : null;
            }

            // Start empty until a customer is chosen (edit keeps current selection)
            filterPaymentMethodsByCompany(getSelectedCustomerCompanyId(), {{ isset($paymentHead) ? (int) @$paymentHead->customer_payment_method_id : 'null' }});

            // Get existing invoice count or start at 0
            let invoiceRowCounter = $('#invoiceContainer .invoice-row').length;

            // Add invoice row
            $('#addInvoiceRow').on('click', function() {
                const row = `
              <tr class="invoice-row" data-row="${invoiceRowCounter}">
                  <td>
                      <select class="form-control invoice-select select2"
                              name="invoices[${invoiceRowCounter}][invoice_number]"
                              data-row="${invoiceRowCounter}">
                          <option value="">Select Invoice</option>
                      </select>
                      <input type="hidden" class="invoice-id" name="invoices[${invoiceRowCounter}][invoice_id]" value="">
                  </td>
                  <td>
                      <input type="number" step="0.01" class="form-control invoice-pending-amount"
                             readonly
                             placeholder="Pending amount">
                  </td>
                  <td>
                      <input type="number" step="0.01" class="form-control invoice-amount"
                             name="invoices[${invoiceRowCounter}][amount]"
                             placeholder="Amount will auto-fill">
                  </td>
                  <td class="odoo-id-cell">
                      <span style="color: red; font-weight: bold;">Not Posted</span>
                  </td>
                  <td>
                      <div class="btn-group-vertical" style="width: 100%;">

                          <button type="button" class="btn btn-xs btn-danger remove-row">
                              <i class="voyager-trash"></i> Remove
                          </button>
                      </div>
                  </td>
              </tr>
          `;
                $('#invoiceContainer').append(row);
                loadInvoicesForSelect(invoiceRowCounter);
                invoiceRowCounter++;
            });

            function rebuildSaleRepOptions($customerOption, preferredSaleRepId) {
                var $saleRep = $('#sale_rep');
                if (!$saleRep.length) {
                    return;
                }

                var saleRepId = $customerOption.data('sale-rep');
                var saleRepName = $customerOption.data('sale-rep-name');
                var bdId = $customerOption.data('bd-id');
                var bdName = $customerOption.data('bd-name');
                var html = '<option value="">Select Sale Rep</option>';

                if (saleRepId) {
                    html += '<option value="' + saleRepId + '">' +
                        (saleRepName ? saleRepName : ('#' + saleRepId)) + ' (Sale Rep)</option>';
                }
                if (bdId && String(bdId) !== String(saleRepId)) {
                    html += '<option value="' + bdId + '">' +
                        (bdName ? bdName : ('#' + bdId)) + ' (BD)</option>';
                }

                $saleRep.html(html);

                var selectId = preferredSaleRepId || saleRepId || '';
                if (selectId && $saleRep.find('option[value="' + selectId + '"]').length) {
                    $saleRep.val(String(selectId));
                } else {
                    $saleRep.val(saleRepId ? String(saleRepId) : '');
                }
                $saleRep.trigger('change.select2');
            }

            // Load invoices when customer changes; rebuild Sale Rep options
            $('#customer_id').on('change', function() {
                const customerId = $(this).val();
                filterPaymentMethodsByCompany(getSelectedCustomerCompanyId());

                if ($('#sale_rep').length) {
                    rebuildSaleRepOptions($(this).find('option:selected'));
                }

                if (customerId) {
                    $('.invoice-select').each(function() {
                        const currentInvoiceId = $(this).closest('tr').find('.invoice-id').val();
                        loadInvoicesForSelect($(this).data('row'), currentInvoiceId);
                    });
                }
            });

            // On create, if a customer is already selected (old input), sync sale-rep options.
            @if (!isset($paymentHead))
            if ($('#customer_id').val()) {
                rebuildSaleRepOptions($('#customer_id').find('option:selected'), {{ (int) old('sale_rep', 0) ?: 'null' }});
            }
            @endif

            // Load invoices for a specific select
            function loadInvoicesForSelect(rowIndex, excludeInvoiceId = null) {
                const customerId = $('#customer_id').val();
                const select = $(`.invoice-select[data-row="${rowIndex}"]`);

                if (!customerId) {
                    select.html('<option value="">Select customer first</option>');
                    return;
                }

                select.prop('disabled', true);

                $.ajax({
                    url: `/admin/get-customer-invoices/${customerId}`,
                    type: 'GET',
                    success: function(invoices) {
                        // Get already selected invoice IDs from OTHER rows (not the current row)
                        const selectedInvoiceIds = [];
                        $('.invoice-id').each(function() {
                            const invoiceId = $(this).val();
                            const thisRowIndex = $(this).closest('tr').find('.invoice-select')
                                .data('row');
                            // Only exclude if it's in a DIFFERENT row and not the one we're excluding
                            if (invoiceId && thisRowIndex !== rowIndex && invoiceId !==
                                excludeInvoiceId) {
                                selectedInvoiceIds.push(invoiceId);
                            }
                        });

                        const currentInvoiceId = select.closest('tr').find('.invoice-id').val();
                        const currentInvoiceNumber = select.val();

                        select.html('<option value="">Select Invoice</option>');
                        invoices.forEach(function(invoice) {
                            // Skip if invoice is already selected in another row
                            if (selectedInvoiceIds.includes(invoice.id.toString())) {
                                return;
                            }

                            const displayTotal = parseFloat(invoice.total).toLocaleString(
                                'en-US', {
                                    minimumFractionDigits: 2,
                                    maximumFractionDigits: 2
                                });
                            const displayRemaining = parseFloat(invoice.remaining_balance)
                                .toLocaleString('en-US', {
                                    minimumFractionDigits: 2,
                                    maximumFractionDigits: 2
                                });
                            const selected = (currentInvoiceId && currentInvoiceId === invoice
                                .id.toString()) ? 'selected' : '';
                            const headingDisplay = invoice.first_detail_heading ?
                                ` | ${invoice.first_detail_heading}` : '';
                            select.append(`<option value="${invoice.invoice_number}"
                          data-amount="${invoice.remaining_balance}"
                          data-invoice-id="${invoice.id}"
                          ${selected}>
                          Invoice #${invoice.invoice_number}${headingDisplay} | Total: $${displayTotal} | Remaining: $${displayRemaining}
                      </option>`);
                        });
                        select.prop('disabled', false);
                    },
                    error: function() {
                        select.html('<option value="">Error loading invoices</option>');
                        select.prop('disabled', false);
                    }
                });
            }

            // Auto-fill amount when invoice is selected
            $(document).on('change', '.invoice-select', function() {
                const selectedOption = $(this).find('option:selected');
                const amount = selectedOption.data('amount');
                const invoiceId = selectedOption.data('invoice-id');
                const rowIndex = $(this).data('row');

                if (!invoiceId) {
                    // If no invoice selected, clear the fields
                    $(this).closest('tr').find('.invoice-id').val('');
                    $(this).closest('tr').find('.invoice-pending-amount').val('');
                    $(this).closest('tr').find('.invoice-amount').val('');
                    updateInvoiceAmountTotal();
                    // Reload all dropdowns to include this cleared invoice
                    $('.invoice-select').each(function() {
                        if ($(this).data('row') !== rowIndex) {
                            loadInvoicesForSelect($(this).data('row'), null);
                        }
                    });
                    return;
                }

                // Check if invoice is already selected in another row
                let isDuplicate = false;
                const currentSelect = $(this);

                $('.invoice-id').each(function() {
                    const existingInvoiceId = $(this).val();
                    const existingRowIndex = $(this).closest('tr').find('.invoice-select').data(
                        'row');

                    // Check if this invoice is already selected in a different row
                    if (existingInvoiceId === invoiceId && existingRowIndex !== rowIndex &&
                        existingInvoiceId !== '') {
                        isDuplicate = true;
                        return false; // break the loop
                    }
                });

                if (isDuplicate) {
                    toastr.error(
                        'This invoice is already selected in another row. Please select a different invoice.'
                        );
                    currentSelect.val('').trigger('change');
                    // Clear fields
                    currentSelect.closest('tr').find('.invoice-id').val('');
                    currentSelect.closest('tr').find('.invoice-pending-amount').val('');
                    currentSelect.closest('tr').find('.invoice-amount').val('');
                    return;
                }

                // Parse and format the amount for display
                const displayAmount = parseFloat(amount).toFixed(2);

                // Set the pending amount (readonly)
                $(this).closest('tr').find('.invoice-pending-amount').val(displayAmount);

                // Set the amount to pending amount by default
                $(this).closest('tr').find('.invoice-amount').val(displayAmount);
                updateInvoiceAmountTotal();

                // Set the invoice ID
                $(this).closest('tr').find('.invoice-id').val(invoiceId);

                // Check if invoice has production order and update Odoo ID display
                checkInvoiceProductionStatus(invoiceId, $(this).closest('tr'));

                // Reload other dropdowns to exclude this selected invoice
                // But preserve currently selected value in those dropdowns
                $('.invoice-select').each(function() {
                    if ($(this).data('row') !== rowIndex) {
                        const $row = $(this).closest('tr');
                        const savedInvoiceId = $row.find('.invoice-id').val();
                        const savedPendingAmount = $row.find('.invoice-pending-amount').val();
                        const savedAmount = $row.find('.invoice-amount').val();

                        // Only reload if this row has a selected invoice
                        if (savedInvoiceId && savedInvoiceId !== '') {
                            // Load invoices but exclude the newly selected one
                            loadInvoicesForSelect($(this).data('row'), savedInvoiceId);
                        }
                    }
                });
            });

            // Function to check invoice production status
            function checkInvoiceProductionStatus(invoiceId, $row) {
                console.log('Checking production status for invoice:', invoiceId);
                $.ajax({
                    url: `/admin/invoice-payment-heads/check-production-status/${invoiceId}`,
                    type: 'GET',
                    success: function(response) {
                        console.log('Production status response:', response);
                        const $odooCell = $row.find('.odoo-id-cell');
                        const $sendButton = $row.find('.send-to-odoo-form');

                        if (response.odoo_id) {
                            console.log('Invoice already has Odoo ID:', response.odoo_id);
                            $odooCell.html(
                                `<span style="color: green; font-weight: bold;">${response.odoo_id}</span>`
                                );
                            $sendButton.hide();
                        } else {
                            if (response.has_production_order) {
                                console.log('Invoice has production order, showing Send button');
                                $odooCell.html(
                                    `<span style="color: red; font-weight: bold;">Not Posted</span>`
                                    );
                                $sendButton.show().attr('data-invoice-id', invoiceId).attr(
                                    'data-invoice-ref', invoiceId);
                            } else {
                                console.log('Invoice does not have production order');
                                $odooCell.html(
                                    `<span style="color: red; font-weight: bold;">Not Posted</span><br><small style="color: orange;">Has not in production</small>`
                                    );
                                $sendButton.hide();
                            }
                        }
                    },
                    error: function(xhr) {
                        console.error('Error checking invoice production status:', xhr.responseText);
                        const $odooCell = $row.find('.odoo-id-cell');
                        const $sendButton = $row.find('.send-to-odoo-form');
                        $odooCell.html(
                        `<span style="color: red; font-weight: bold;">Not Posted</span>`);
                        $sendButton.hide();
                    }
                });
            }

            // Handle Send to Odoo button click in form
            $(document).on('click', '.send-to-odoo-form', function() {
                const invoiceId = $(this).data('invoice-id');
                const invoiceRef = $(this).data('invoice-ref');

                $('#modalInvoiceRef').text(invoiceRef);
                $('#sendToOdooModal').modal('show');

                // Store the invoice ID for the confirmation
                window.currentInvoiceId = invoiceId;
            });

            // Handle Send to Odoo confirmation
            $('#confirmSendToOdoo').on('click', function() {
                if (!window.currentInvoiceId) {
                    alert('Error: Invoice ID not found');
                    return;
                }

                // Disable button to prevent double submission
                $(this).prop('disabled', true).html('<i class="voyager-refresh"></i> Sending...');

                // Send AJAX request to send invoice to Odoo
                $.ajax({
                    url: '/admin/customer-invoice-in-oddo/' + window.currentInvoiceId,
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        // Show success message
                        toastr.success('Invoice sent to Odoo successfully!');

                        // Close modal
                        $('#sendToOdooModal').modal('hide');

                        // Update the Odoo ID display
                        const $row = $(
                            `.send-to-odoo-form[data-invoice-id="${window.currentInvoiceId}"]`
                            ).closest('tr');
                        const $odooCell = $row.find('.odoo-id-cell');
                        const $sendButton = $row.find('.send-to-odoo-form');

                        // You might want to fetch the updated Odoo ID from the response or make another call
                        $odooCell.html(
                            '<span style="color: green; font-weight: bold;">Sent to Odoo</span>'
                            );
                        $sendButton.hide();
                    },
                    error: function(xhr) {
                        let errorMessage = 'Error sending invoice to Odoo';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMessage = xhr.responseJSON.message;
                        }

                        toastr.error(errorMessage);

                        // Re-enable button
                        $('#confirmSendToOdoo').prop('disabled', false).html(
                            '<i class="voyager-external"></i> Send to Odoo');
                    }
                });
            });

            // Reset modal when closed
            $('#sendToOdooModal').on('hidden.bs.modal', function() {
                window.currentInvoiceId = null;
                $('#confirmSendToOdoo').prop('disabled', false)
                    .html('<i class="voyager-external"></i> Send to Odoo');
            });

            // Remove invoice row
            $(document).on('click', '.remove-row', function() {
                const removedInvoiceId = $(this).closest('tr').find('.invoice-id').val();
                $(this).closest('tr').remove();
                updateInvoiceAmountTotal();

                // Reload all dropdowns to show the removed invoice again
                // Preserve currently selected values
                $('.invoice-select').each(function() {
                    const savedValue = $(this).val();
                    const rowIndex = $(this).data('row');

                    // Reload without excluding any invoice (since one was removed)
                    loadInvoicesForSelect(rowIndex, null);

                    // After loading, restore the selection
                    setTimeout(() => {
                        $(this).val(savedValue);
                    }, 100);
                });
            });

            // Calculate total invoice amounts
            function calculateTotalInvoiceAmount() {
                let totalInvoiceAmount = 0;
                $('.invoice-amount').each(function() {
                    const amount = parseFloat($(this).val()) || 0;
                    totalInvoiceAmount += amount;
                });
                return totalInvoiceAmount;
            }

            function updateInvoiceAmountTotal() {
                $('#invoiceAmountTotal').val(calculateTotalInvoiceAmount().toFixed(2));
            }

            updateInvoiceAmountTotal();

            // Check if total invoice amount exceeds total amount
            function validateInvoiceAmounts() {
                const totalAmount = parseFloat($('#total_amount').val()) || 0;
                const totalInvoiceAmount = calculateTotalInvoiceAmount();

                if (totalInvoiceAmount > totalAmount) {
                    toastr.error(
                        `Total payment amount cannot exceed the total amount. Invoice payments: $${totalInvoiceAmount.toFixed(2)} vs Total Amount: $${totalAmount.toFixed(2)}`
                        );
                    return false;
                }
                return true;
            }

            // Function to check form readiness
            function checkFormReadiness() {
                if (paymentFormSubmitting) {
                    return;
                }

                const hasAttachment = $('#attachment').val();
                const hasAttachmentUrl = $('#attachment_url').val();

                if (hasAttachment && !hasAttachmentUrl) {
                    $('#form-status').removeClass('alert-info alert-success').addClass('alert-warning').show();
                    $('#status-message').text('Please wait for attachment upload to complete before submitting.');
                    $('.payment-submit-btn').prop('disabled', true);
                } else if (hasAttachment && hasAttachmentUrl) {
                    $('#form-status').removeClass('alert-warning alert-info').addClass('alert-success').show();
                    $('#status-message').text('Form is ready to submit - Attachment uploaded successfully!');
                    $('.payment-submit-btn').prop('disabled', false);
                } else {
                    $('#form-status').removeClass('alert-warning alert-success').addClass('alert-info').show();
                    $('#status-message').text('Form is ready to submit');
                    $('.payment-submit-btn').prop('disabled', false);
                }
            }

            function lockPaymentFormSubmit() {
                paymentFormSubmitting = true;
                const $buttons = $('.payment-submit-btn');
                const $activeButton = $buttons.filter(':focus');
                if ($activeButton.length && !$activeButton.data('original-text')) {
                    $activeButton.data('original-text', $activeButton.text());
                }
                $buttons.prop('disabled', true);
                if ($activeButton.length) {
                    $activeButton.text('Submitting...');
                }
            }

            // Validate on form submit — block duplicate submissions
            $('#paymentHeadForm').on('submit', function(e) {
                if (paymentFormSubmitting) {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                    return false;
                }

                paymentFormSubmitting = true;

                if (!$('#attachment').prop('required') && $('#attachment').val() && !$('#attachment_url')
                    .val()) {
                    paymentFormSubmitting = false;
                    e.preventDefault();
                    toastr.error('Please wait for attachment upload to complete before submitting.');
                    return false;
                }

                if ($('#attachment').prop('required') && !$('#attachment_url').val()) {
                    paymentFormSubmitting = false;
                    e.preventDefault();
                    toastr.error('Please upload an attachment before submitting.');
                    return false;
                }

                if (!validateInvoiceAmounts()) {
                    paymentFormSubmitting = false;
                    e.preventDefault();
                    return false;
                }

                lockPaymentFormSubmit();
            });

            $('.payment-submit-btn').on('click', function(e) {
                $('#submitAction').val($(this).data('submit-action') || 'save');
                if (paymentFormSubmitting) {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                    return false;
                }
            });

            // View attachment in modal
            $(document).on('click', '.view-current-attachment', function() {
                const url = $(this).data('url');
                $('#attachmentFrame').attr('src', url);
                $('#downloadAttachment').attr('href', url);
                $('#attachmentModal').modal('show');
            });

            // Show/hide validation warning
            function showValidationWarning() {
                const totalAmount = parseFloat($('#total_amount').val()) || 0;
                const totalInvoiceAmount = calculateTotalInvoiceAmount();

                let $warningDiv = $('#amount-warning');
                if ($warningDiv.length === 0) {
                    $warningDiv = $(
                        '<div id="amount-warning" class="alert alert-danger" style="margin-top: 10px;"></div>');
                    $('#total_amount').closest('.form-group').append($warningDiv);
                }

                if (totalInvoiceAmount > totalAmount) {
                    $warningDiv.html(`
                  <i class="voyager-warning"></i>
                  <strong>Warning:</strong> Total invoice payments ($${totalInvoiceAmount.toFixed(2)}) exceeds total amount ($${totalAmount.toFixed(2)})
              `).show();
                } else {
                    $warningDiv.hide();
                }
            }

            // Validate when amount changes
            $(document).on('input', '.invoice-amount', function() {
                updateInvoiceAmountTotal();
                showValidationWarning();
            });

            $(document).on('change', '.invoice-amount', function() {
                validateInvoiceAmounts();
            });

            // Validate when total amount changes
            $('#total_amount').on('input', function() {
                showValidationWarning();
            });

            $('#total_amount').on('change', function() {
                validateInvoiceAmounts();
            });

            // Paste image functionality (like WhatsApp)
            const attachmentFileInput = document.getElementById('attachment');
            const attachmentPasteInput = document.getElementById('attachment_paste_input');

            // Function to handle pasted image and upload to Firebase
            // function handlePastedImage(blob, clipboardData) {
            //     // Get file extension from MIME type
            //     const mimeType = blob.type;
            //     const extension = mimeType.split('/')[1] || 'png';

            //     // Convert blob to File object
            //     const file = new File([blob], `pasted-image-${Date.now()}.${extension}`, {
            //         type: mimeType,
            //         lastModified: Date.now()
            //     });

            //     const dataTransfer = new DataTransfer();
            //     dataTransfer.items.add(file);
            //     attachmentFileInput.files = dataTransfer.files;

            //     // Show loading state
            //     toastr.info('Image pasted! Starting upload...');

            //     console.log('file', file);
            //     return;

            //     // Clear the paste input if it exists
            //     if (attachmentPasteInput) {
            //         attachmentPasteInput.value = '';
            //     }

            //     // Trigger Firebase upload
            //     uploadFileToFireBase(attachmentFileInput, 'invoice-payment-heads', {
            //         isPaymentHead: true,
            //     }).then(function(url) {
            //         //   toastr.success('Image uploaded successfully!');
            //         // Update file input to show the file was selected
            //         const dataTransfer = new DataTransfer();
            //         dataTransfer.items.add(file);
            //         attachmentFileInput.files = dataTransfer.files;
            //     }).catch(function(error) {
            //         console.error('Upload error:', error);
            //         toastr.error('Failed to upload image. Please try again.');
            //     });
            // }

            // // Handle paste events on the paste input field
            // attachmentPasteInput.addEventListener('paste', function(e) {
            //     e.preventDefault();
            //     const clipboardData = e.clipboardData || window.clipboardData;
            //     const items = clipboardData.items;
            //     console.log('items', items);
            //     console.log('clipboardData', clipboardData);
            //     console.log('fireDiv', fireDiv);
            //     // return

            //     for (let i = 0; i < items.length; i++) {
            //         const item = items[i];

            //         // Check if the pasted item is an image
            //         if (item.type.indexOf('image') !== -1) {
            //             const blob = item.getAsFile();
            //             handlePastedImage(blob, clipboardData,fireDiv);
            //             break;
            //         }
            //     }
            // });

        });


    </script>
@stop
