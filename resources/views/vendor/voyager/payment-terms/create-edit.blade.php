@extends('voyager::master')
@php
    $access = new App\PaymentTerm();
    $accesmenu = @$view ? 'read' : (@$paymentTerm->id ? 'edit' : 'add');
    $isViewMode = @$view == 1;
    $isEditMode = isset($paymentTerm) && $paymentTerm && $paymentTerm->id;
    $pageHeading = $isViewMode ? 'View payment term' : ($isEditMode ? 'Edit payment term' : 'Add payment term');
    $types = App\PaymentTerm::paymentTypes();
    $oldType = old('payment_type', $paymentTerm->payment_type ?? 'full');
    $oldStatus = old('status', $paymentTerm->status ?? 1);
    $oldAfterDelivered = old('after_delivered', $paymentTerm->after_delivered ?? 0);
    $oldProdAny = old('before_production_any', $paymentTerm->before_production_any ?? 0);
@endphp

@can($accesmenu, $access)
    @section('page_title', $isEditMode ? 'Edit payment term' : 'New payment term')

    @section('page_header')
        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-8">
                    <div class="d-flex align-items-center" style="margin-top: 15px;">
                        <h1 class="page-title" style="margin: 0; padding: 0;">
                            <i class="voyager-edit"></i>
                            {{ $pageHeading }}
                        </h1>
                        <a href="{{ url('admin/payment-terms') }}" class="btn btn-default" style="margin-left: 15px;">
                            <i class="voyager-angle-left"></i> <span>Return Back</span>
                        </a>
                        @if ($isViewMode)
                            @can('edit', $access)
                                <a href="{{ url('admin/payment-terms/' . $paymentTerm->id . '/edit') }}" class="btn btn-primary">
                                    <i class="voyager-edit"></i> <span>Edit</span>
                                </a>
                            @endcan
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @stop

    @section('content')
        <style>
            .payment-term-form-panel {
                border: 0;
                border-radius: 12px;
                box-shadow: 0 4px 15px rgba(0,0,0,0.05);
                background: #fff;
                margin-bottom: 30px;
            }
            .payment-term-form-panel .panel-body { padding: 25px; }
            .payment-term-form-panel .panel-footer {
                background: #fcfcfc;
                border-top: 1px solid #f0f0f0;
                padding: 20px 25px;
                border-bottom-left-radius: 12px;
                border-bottom-right-radius: 12px;
            }
            .section-label {
                font-size: 14px;
                font-weight: 700;
                color: #242d3e;
                margin-bottom: 20px;
                display: flex;
                align-items: center;
                border-bottom: 1px solid #f0f0f0;
                padding-bottom: 10px;
            }
            .section-label i { margin-right: 8px; color: #ff4d0a; }
            .form-label {
                font-size: 13px;
                color: #555;
                font-weight: 600;
                margin-bottom: 8px;
                display: block;
            }
            .help-text { font-size: 12px; color: #8893a7; margin-top: 6px; }
            .color { color: red; }
            .pt-schedule-table { width: 100%; border-collapse: separate; border-spacing: 0; }
            .pt-schedule-table th {
                background: #f6f9ff;
                font-size: 12px;
                font-weight: 700;
                color: #2a3550;
                padding: 10px 8px;
                border: 1px solid #dde6f4;
                text-align: center;
                white-space: nowrap;
            }
            .pt-schedule-table td {
                padding: 10px 8px;
                border: 1px solid #edf2fb;
                vertical-align: middle;
            }
            .pt-schedule-table input.form-control { min-width: 70px; text-align: center; }
            .pt-preset-note { font-size: 12px; color: #5b6b86; margin-top: 12px; }
        </style>

        <div class="page-content container-fluid">
            <div class="row">
                <div class="col-md-10 col-md-offset-1">
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul style="margin-bottom: 0;">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="panel panel-bordered payment-term-form-panel">
                        <form method="POST"
                              action="{{ $isEditMode ? url('admin/payment-terms/' . $paymentTerm->id) : url('admin/payment-terms') }}">
                            @csrf
                            @if($isEditMode)
                                @method('PUT')
                            @endif

                            <div class="panel-body">
                                <div class="section-label">
                                    <i class="voyager-credit-card"></i> Payment Term Details
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="form-label">Name <span class="color">*</span></label>
                                            <input type="text"
                                                   name="name"
                                                   class="form-control"
                                                   value="{{ old('name', $paymentTerm->name ?? '') }}"
                                                   {{ $isViewMode ? 'readonly' : 'required' }}
                                                   placeholder="e.g. Credit 15 / 50-50 / COD">
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="form-label">Customer display name</label>
                                            <input type="text"
                                                   name="customer_display_name"
                                                   class="form-control"
                                                   value="{{ old('customer_display_name', $paymentTerm->customer_display_name ?? '') }}"
                                                   {{ $isViewMode ? 'readonly' : '' }}
                                                   placeholder="Shown on invoice PDF">
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="form-label">Payment Type <span class="color">*</span></label>
                                            <select name="payment_type" class="form-control" id="payment_type" {{ $isViewMode ? 'disabled' : 'required' }}>
                                                @foreach($types as $value => $label)
                                                    <option value="{{ $value }}" @if($oldType === $value) selected @endif>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                            <div class="help-text">Preset fills the schedule below. You can still edit every cell.</div>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="form-label">Status</label>
                                            <select name="status" class="form-control" {{ $isViewMode ? 'disabled' : '' }}>
                                                <option value="1" @if((int)$oldStatus === 1) selected @endif>Active</option>
                                                <option value="0" @if((int)$oldStatus === 0) selected @endif>InActive</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="section-label" style="margin-top: 10px;">
                                    <i class="voyager-calendar"></i> Payment schedule
                                </div>
                                <div class="table-responsive">
                                    <table class="pt-schedule-table">
                                        <thead>
                                        <tr>
                                            <th>Credit days</th>
                                            <th>Before production %</th>
                                            <th>Any pay (prod)</th>
                                            <th>Before shipment %</th>
                                            <th>After ship credit days</th>
                                            <th>After delivered</th>
                                            <th>Deliver days</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        <tr>
                                            <td>
                                                <input type="number" name="due_days" id="due_days" class="form-control"
                                                       min="0" max="365"
                                                       value="{{ old('due_days', $paymentTerm->due_days ?? '') }}"
                                                       {{ $isViewMode ? 'readonly' : '' }}
                                                       placeholder="15">
                                            </td>
                                            <td>
                                                <input type="number" name="before_production_percent" id="before_production_percent" class="form-control"
                                                       step="0.01" min="0" max="100"
                                                       value="{{ old('before_production_percent', $paymentTerm->before_production_percent ?? 0) }}"
                                                       {{ $isViewMode ? 'readonly' : '' }}
                                                       placeholder="50">
                                            </td>
                                            <td class="text-center">
                                                <input type="checkbox" name="before_production_any" id="before_production_any" value="1"
                                                       @if($oldProdAny) checked @endif
                                                       {{ $isViewMode ? 'disabled' : '' }}>
                                            </td>
                                            <td>
                                                <input type="number" name="before_shipment_percent" id="before_shipment_percent" class="form-control"
                                                       step="0.01" min="0" max="100"
                                                       value="{{ old('before_shipment_percent', $paymentTerm->before_shipment_percent ?? 0) }}"
                                                       {{ $isViewMode ? 'readonly' : '' }}
                                                       placeholder="50">
                                            </td>
                                            <td>
                                                <input type="number" name="after_ship_credit_days" id="after_ship_credit_days" class="form-control"
                                                       min="0" max="365"
                                                       value="{{ old('after_ship_credit_days', $paymentTerm->after_ship_credit_days ?? '') }}"
                                                       {{ $isViewMode ? 'readonly' : '' }}
                                                       placeholder="15">
                                            </td>
                                            <td class="text-center">
                                                <input type="checkbox" name="after_delivered" id="after_delivered" value="1"
                                                       @if($oldAfterDelivered) checked @endif
                                                       {{ $isViewMode ? 'disabled' : '' }}>
                                            </td>
                                            <td>
                                                <input type="number" name="deliver_days" id="deliver_days" class="form-control"
                                                       min="0" max="365"
                                                       value="{{ old('deliver_days', $paymentTerm->deliver_days ?? '') }}"
                                                       {{ $isViewMode ? 'readonly' : '' }}
                                                       placeholder="15">
                                            </td>
                                        </tr>
                                        </tbody>
                                    </table>
                                </div>
                                <p class="pt-preset-note">
                                    Example: 50% before production + 15 day credit = production <strong>50</strong>, shipment <strong>0</strong>, after ship credit days <strong>15</strong> (remaining 50% Net 15 after ship).
                                    Half payment is different: 50% production and 100% before shipment.
                                    After delivered: remaining balance clock starts from tracking delivery date + deliver days (Account Hold).
                                </p>
                            </div>

                            @if(!$isViewMode)
                                <div class="panel-footer text-right">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="voyager-check"></i>
                                        {{ $isEditMode ? 'Update' : 'Save' }}
                                    </button>
                                </div>
                            @endif
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @stop

    @section('javascript')
        <script>
            (function () {
                var typeEl = document.getElementById('payment_type');
                if (!typeEl) return;
                var prod = document.getElementById('before_production_percent');
                var ship = document.getElementById('before_shipment_percent');
                var prodAny = document.getElementById('before_production_any');
                var due = document.getElementById('due_days');
                var afterShip = document.getElementById('after_ship_credit_days');
                var afterDel = document.getElementById('after_delivered');
                var delDays = document.getElementById('deliver_days');

                var presets = {
                    no_payment: { prod: 0, ship: 0, any: false, afterShip: '', afterDel: false, del: '' },
                    full: { prod: 100, ship: 0, any: false, afterShip: '', afterDel: false, del: '' },
                    partial: { prod: 0, ship: 100, any: true, afterShip: '', afterDel: false, del: '' },
                    cod: { prod: 0, ship: 100, any: false, afterShip: '', afterDel: false, del: '' },
                    credit: { prod: 0, ship: 0, any: false, afterShip: '15', afterDel: false, del: '' },
                    deposit_credit: { prod: 50, ship: 0, any: false, afterShip: '15', afterDel: false, del: '' },
                    half: { prod: 50, ship: 100, any: false, afterShip: '', afterDel: false, del: '' },
                    split: { prod: 50, ship: 50, any: false, afterShip: '', afterDel: false, del: '' }
                };

                function applyPreset(type) {
                    var p = presets[type];
                    if (!p) return;
                    if (prod) prod.value = p.prod;
                    if (ship) ship.value = p.ship;
                    if (prodAny) prodAny.checked = p.any;
                    if (afterShip) {
                        afterShip.value = p.afterShip || (due && due.value ? due.value : '');
                    }
                    if (afterDel) afterDel.checked = p.afterDel;
                    if (delDays && p.del !== undefined) delDays.value = p.del;
                    if (type === 'credit' || type === 'deposit_credit') {
                        if (due && !due.value) due.value = 15;
                        if (afterShip && due && due.value) afterShip.value = due.value;
                    }
                }

                typeEl.addEventListener('change', function () {
                    applyPreset(typeEl.value);
                });

                if (due && afterShip) {
                    due.addEventListener('change', function () {
                        if (!afterShip.value && due.value) afterShip.value = due.value;
                    });
                }
            })();
        </script>
    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan
