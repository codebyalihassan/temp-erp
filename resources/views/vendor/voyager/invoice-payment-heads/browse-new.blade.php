@extends('voyager::master')
@php  $customerset=new App\InvoicePaymentHead(); @endphp
@can('browse',$customerset)
    @section('page_header')
        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-3" style="margin-bottom: 0px">
                    <p class="page-title">
                        <i class="voyager-people"></i>
                        Payment Heads
                    </p>
                    <a href="{{ route('invoice-payment-heads.create') }}" class="btn btn-success">
                        <i class="voyager-plus"></i> Create New
                    </a>
                </div>
                <div class="col-md-3" style="margin-bottom: 0px padding-left:10px;padding-right:10px;">
                    <div class="card" style="margin: 0px;padding: 0px;text-align: center;border-radius: 20px;border-top-right-radius: 20PX;max-width: 220px;">
                        <div class="card-header" style="display: flex;justify-content: center;border-top-left-radius: 20px;background-color: #4A90E2;"  >
                            <h5 class="card-title" style="margin:0px;padding:17px; 0px;color: white;">Total Amount</h5>
                        </div>
                        <div class="card-body" style="    background-color: #E3F2FD;max-height: 40px;padding-top: 10px;">
                            <p id="total_amount" class="card-text" style="margin:0px; font-size: 17px;">
                                0
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3" style="margin-bottom: 0px padding-left:10px;padding-right:10px;">
                    <div class="card" style="margin: 0px;padding: 0px;text-align: center;border-radius: 20px;border-top-right-radius: 20PX;max-width: 220px;">
                        <div class="card-header" style="display: flex;justify-content: center;border-top-left-radius: 20px;background-color: #FF9800;"  >
                            <h5 class="card-title" style="margin:0px;padding:17px; 0px;color: white;">Used</h5>
                        </div>
                        <div class="card-body" style="    background-color: #FFF3E0;max-height: 40px;padding-top: 10px;">
                            <p id="used_amount" class="card-text" style="margin:0px; font-size: 17px;">
                                0
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3" style="margin-bottom: 0px padding-left:10px;padding-right:10px;">
                    <div class="card" style="margin: 0px;padding: 0px;text-align: center;border-radius: 20px;border-top-right-radius: 20PX;max-width: 220px;">
                        <div class="card-header" style="display: flex;justify-content: center;border-top-left-radius: 20px;background-color: #4CAF50;"  >
                            <h5 class="card-title" style="margin:0px;padding:17px; 0px;color: white;">Remaining</h5>
                        </div>
                        <div class="card-body" style="    background-color: #E8F5E9;max-height: 40px;padding-top: 10px;">
                            <p id="remaining_amount" class="card-text" style="margin:0px; font-size: 17px;">
                                0
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <style>
            @media print {
                @page {
                    margin: 0;
                    size: auto;
                }

                #page-header {
                    display: none;
                }

                #status-message {
                    display: none;
                }

                #example_wrapper .row:first-child,
                #example_wrapper .row:last-child {
                    display: none;
                }

                .sorting::after {
                    display: none !important;
                }

                #example {
                    border-collapse: collapse;
                }

                #example td,
                #example th {
                    border: 1px solid black;
                    padding: 8px;
                }

                .app-footer {
                    display: none;
                }
            }

            .controls {
                padding: 0.5rem 2.5rem;
                display: flex;
                align-items: center;
                gap: 1rem;
                /* border-bottom: 1px solid #e2e8f0; */
                flex-wrap: wrap;
            }

            .filter-label {
                font-size: 0.875rem;
                color: #475569;
                font-weight: bold;
                font-family: 'Poppins', sans-serif;
                min-width: 80px;
            }

            .select-wrapper {
                min-width: 140px;
                width: 300px !important;
            }

            .month-selector {
                display: flex;
                align-items: center;
                gap: 1rem;
                flex-wrap: wrap;
            }

            .month-btn {
                padding: 0.75rem;
                width: 50px;
                text-align: center;
                border-radius: 8px;
                font-size: 0.9rem;
                font-weight: 500;
                cursor: pointer;
                transition: all 0.2s;
                color: #4a5568;
                background: #dbebf6;
                border: none;

                font-family: 'Poppins', sans-serif;
                font-weight: bold;
            }

            .month-btn:hover {
                background: #edf2f7;
                color: #4a5568;
            }

            .month-btn.active {
                background: #4299e1;
                color: white;
            }

            .date-filter-option {
                display: flex;
                align-items: center;
                gap: 0.5rem;
                cursor: pointer;
                font-size: 0.875rem;
                font-weight: 500;
                color: #4a5568;
                font-family: 'Poppins', sans-serif;
            }
            .date-filter-option input[type="radio"] {
                margin: 0;
                cursor: pointer;
            }
            .date-filter-group {
                display: flex;
                align-items: center;
                gap: 1.25rem;
                flex-wrap: wrap;
            }
            .date-filter-group .filter-label {
                margin-bottom: 0;
            }

            .payment-tabs-wrap {
                background: #f8fafc;
                border-radius: 10px;
                padding: 6px;
                margin: 0;
            }
            .payment-tabs {
                border-bottom: none !important;
                display: flex;
                flex-wrap: wrap;
                gap: 8px;
            }
            .payment-tabs > li {
                float: none !important;
                margin: 0 !important;
            }
            .payment-tabs > li > a {
                border: 1px solid #e2e8f0 !important;
                border-radius: 8px !important;
                background: #fff !important;
                color: #475569 !important;
                padding: 10px 14px !important;
                font-weight: 600;
                font-size: 13px;
                display: inline-flex !important;
                align-items: center;
                gap: 8px;
                transition: all 0.2s ease;
            }
            .payment-tabs > li > a:hover {
                background: #eff6ff !important;
                color: #1d4ed8 !important;
                border-color: #bfdbfe !important;
            }
            .payment-tabs > li.active > a,
            .payment-tabs > li.active > a:hover,
            .payment-tabs > li.active > a:focus {
                background: #2563eb !important;
                color: #fff !important;
                border-color: #2563eb !important;
                box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25);
            }
            .payment-tabs > li[data-tab="unverified"].active > a,
            .payment-tabs > li[data-tab="unverified"].active > a:hover {
                background: #dc2626 !important;
                border-color: #dc2626 !important;
                box-shadow: 0 4px 12px rgba(220, 38, 38, 0.25);
            }
            .payment-tabs > li[data-tab="pending_odoo_invoices"].active > a,
            .payment-tabs > li[data-tab="pending_odoo_invoices"].active > a:hover {
                background: #d97706 !important;
                border-color: #d97706 !important;
                box-shadow: 0 4px 12px rgba(217, 119, 6, 0.25);
            }
            .payment-tabs > li[data-tab="remaining_amount"].active > a,
            .payment-tabs > li[data-tab="remaining_amount"].active > a:hover {
                background: #059669 !important;
                border-color: #059669 !important;
                box-shadow: 0 4px 12px rgba(5, 150, 105, 0.25);
            }
            .tab-count-badge {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                min-width: 22px;
                height: 22px;
                padding: 0 7px;
                border-radius: 999px;
                font-size: 11px;
                font-weight: 700;
                background: #e2e8f0;
                color: #334155;
                line-height: 1;
            }
            .payment-tabs > li.active > a .tab-count-badge {
                background: rgba(255, 255, 255, 0.25);
                color: #fff;
            }
            .payment-tabs > li[data-tab="unverified"] .tab-count-badge {
                background: #fee2e2;
                color: #b91c1c;
            }
            .payment-tabs > li[data-tab="unverified"].active > a .tab-count-badge {
                background: rgba(255, 255, 255, 0.28);
                color: #fff;
            }
            .payment-tabs > li[data-tab="pending_odoo_invoices"] .tab-count-badge {
                background: #ffedd5;
                color: #c2410c;
            }
            .payment-tabs > li[data-tab="pending_odoo_invoices"].active > a .tab-count-badge {
                background: rgba(255, 255, 255, 0.28);
                color: #fff;
            }
            .payment-tabs > li[data-tab="remaining_amount"] .tab-count-badge {
                background: #d1fae5;
                color: #047857;
            }
            .payment-tabs > li[data-tab="remaining_amount"].active > a .tab-count-badge {
                background: rgba(255, 255, 255, 0.28);
                color: #fff;
            }

            @keyframes paymentUnverifiedPulse {
                0%, 100% {
                    background-color: rgba(254, 226, 226, 0.35);
                    box-shadow: inset 3px 0 0 #ef4444;
                }
                50% {
                    background-color: rgba(248, 113, 113, 0.28);
                    box-shadow: inset 3px 0 0 #dc2626;
                }
            }
            tr.payment-unverified-row > td {
                animation: paymentUnverifiedPulse 1.8s ease-in-out infinite;
                border-top-color: #fecaca !important;
            }
            tr.payment-unverified-row:hover > td {
                background-color: rgba(254, 202, 202, 0.55) !important;
            }
            #paymentsTable {
                table-layout: auto;
                width: 100%;
            }
            #paymentsTable > thead > tr > th,
            #paymentsTable > tbody > tr > td {
                vertical-align: middle;
            }
            #paymentsTable > thead > tr > th:nth-child(1),
            #paymentsTable > tbody > tr > td:nth-child(1) { white-space: nowrap; }
            #paymentsTable > thead > tr > th:nth-child(2),
            #paymentsTable > tbody > tr > td:nth-child(2) { white-space: nowrap; }
            #paymentsTable > thead > tr > th:nth-child(4),
            #paymentsTable > tbody > tr > td:nth-child(4) { white-space: nowrap; }
            #paymentsTable > thead > tr > th:nth-child(6),
            #paymentsTable > tbody > tr > td:nth-child(6),
            #paymentsTable > thead > tr > th:nth-child(7),
            #paymentsTable > tbody > tr > td:nth-child(7),
            #paymentsTable > thead > tr > th:nth-child(8),
            #paymentsTable > tbody > tr > td:nth-child(8) { white-space: nowrap; }
            #paymentsTable > thead > tr > th.col-invoices,
            #paymentsTable > tbody > tr > td.col-invoices {
                width: 1%;
                white-space: nowrap;
                padding: 6px 8px;
            }
            #paymentsTable > thead > tr > th:nth-child(10),
            #paymentsTable > tbody > tr > td:nth-child(10) { white-space: nowrap; }
            .payment-invoices-wrap {
                display: inline-block;
                max-width: 100%;
                max-height: 180px;
                overflow: auto;
                border: 1px solid #e2e8f0;
                border-radius: 6px;
                background: #fff;
                vertical-align: middle;
            }
            .payment-invoices-wrap::-webkit-scrollbar {
                width: 6px;
                height: 6px;
            }
            .payment-invoices-wrap::-webkit-scrollbar-thumb {
                background: #cbd5e1;
                border-radius: 4px;
            }
            .payment-invoices-table {
                margin: 0 !important;
                width: auto !important;
                min-width: 0;
                background: #fff;
                table-layout: auto;
            }
            .payment-invoices-table thead th {
                background: #1e40af;
                color: #fff;
                font-size: 11px;
                font-weight: 600;
                padding: 3px 8px;
                text-align: left;
                border: none;
                position: sticky;
                top: 0;
                z-index: 1;
                white-space: nowrap;
            }
            .payment-invoices-table tbody td {
                font-size: 12px;
                padding: 3px 8px;
                vertical-align: middle;
                border-color: #eef2f7;
                white-space: nowrap;
            }
            .payment-invoices-table tbody tr:nth-child(even) {
                background: #f8fafc;
            }
            .payment-invoices-table .inv-ref {
                font-weight: 600;
                color: #1e293b;
            }
            .payment-invoices-table .inv-amount,
            .payment-invoices-table .inv-odoo,
            .payment-invoices-table th.inv-amount-h,
            .payment-invoices-table th.inv-odoo-h {
                width: 1%;
                white-space: nowrap;
            }
            .payment-invoices-table .inv-amount {
                font-variant-numeric: tabular-nums;
                color: #334155;
                text-align: right;
            }
            .payment-invoices-table .inv-odoo,
            .payment-invoices-table th.inv-odoo-h,
            .payment-invoices-table th.inv-amount-h {
                text-align: center;
            }
            .payment-invoices-table .odoo-ok {
                color: #15803d;
                font-weight: 700;
            }
            .payment-invoices-table .odoo-missing {
                color: #dc2626;
                font-weight: 600;
                font-size: 11px;
            }
            .payment-invoices-table .odoo-pending {
                color: #b45309;
                font-weight: 600;
                font-size: 11px;
            }
            .payment-invoices-empty {
                color: #94a3b8;
                font-size: 12px;
                font-style: italic;
            }
            .unverified-alert-chip {
                display: inline-flex;
                align-items: center;
                gap: 5px;
                margin-top: 4px;
                padding: 2px 8px;
                border-radius: 999px;
                font-size: 10px;
                font-weight: 700;
                letter-spacing: 0.02em;
                color: #991b1b;
                background: #fee2e2;
                border: 1px solid #fecaca;
                animation: paymentUnverifiedChip 1.6s ease-in-out infinite;
            }
            @keyframes paymentUnverifiedChip {
                0%, 100% { opacity: 0.65; transform: scale(1); }
                50% { opacity: 1; transform: scale(1.03); }
            }
            #dateCustomRangeWrap {
                display: flex;
                align-items: center;
                gap: 0.75rem;
                flex-wrap: wrap;
            }
            #dateCustomRangeWrap .custom-date-field {
                display: flex;
                flex-direction: column;
                gap: 2px;
            }
            #dateCustomRangeWrap .custom-date-field label {
                font-size: 0.75rem;
                font-weight: 600;
                color: #475569;
                margin: 0;
                font-family: 'Poppins', sans-serif;
            }
            #dateCustomRangeWrap .custom-date-input {
                height: 34px;
                padding: 4px 10px;
                border-radius: 8px;
                border: 1px solid #e2e8f0;
                background: #dbebf6;
                font-size: 0.875rem;
                font-weight: 500;
                color: #4a5568;
                font-family: 'Poppins', sans-serif;
                min-width: 140px;
                transition: all 0.2s;
            }
            #dateCustomRangeWrap .custom-date-input:focus {
                outline: none;
                border-color: #4299e1;
                background: #fff;
                box-shadow: 0 0 0 2px rgba(66, 153, 225, 0.2);
            }
            #dateCustomRangeWrap .custom-date-sep {
                font-size: 0.875rem;
                font-weight: 600;
                color: #64748b;
                margin-top: 18px;
                font-family: 'Poppins', sans-serif;
            }

            @media (max-width: 768px) {
                .controls {
                    padding: 1.5rem;
                }
                #dateCustomRangeWrap {
                    width: 100%;
                }
            }
        </style>
    @stop

    @section('content')
        <div class="page-content browse container-fluid">
            <div class="row">
                <div class="col-md-12" style="margin-top: 0px;margin-bottom: 0px;">
                    <div class="panel panel-bordered" style="margin-bottom:0px;">
                        <div class="panel-body" style="padding-top: 15px; padding-bottom:0px;">
                            <div class="row" style="display: flex;align-items: center;">
                                <div class="col-md-10">
                                    <div class="controls">
                                        <div class="select-wrapper">
                                            <label for="department">Department</label>
                                            <select class="form-control select2 refresh-table" id="department"
                                                onchange="handleDepartmentChange(this)">
                                                @php $selectedDept = request()->department ?? 'all'; @endphp
                                                @foreach ($departments as $department)
                                                    <option value="{{ $department['value'] }}"
                                                        data-users="{{ json_encode($department['users']) }}"
                                                        @if ($selectedDept == $department['value']) selected @endif>
                                                        {{ $department['name'] }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        @php $index = array_search($selectedDept, array_column($departments, 'value')); @endphp
                                        <div class="select-wrapper">
                                            <label for="userFilter">User</label>
                                            <select class="form-control select2 refresh-table" id="userFilter">
                                                <option value="">Please Select</option>
                                                @foreach ($departments[$index]['users'] as $id => $name)
                                                    <option value="{{ $id }}"
                                                        @if (request()->user_id == $id) selected @endif>
                                                        {{ $name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="select-wrapper">
                                            <label for="customerFilter">Customer</label>
                                            <select class="form-control select2 refresh-table" id="customerFilter">
                                                {{-- <option value="">Please Select</option> --}}
                                                <option value="all" @if (request()->customer == 'all') selected @endif>All</option>
                                                @foreach ($customers as $customer)
                                                    <option value="{{ $customer->id }}" @if (request()->customer == $customer->id) selected @endif>{{ $customer->company_name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="select-wrapper">
                                            <label for="typeFilter">Type</label>
                                            <select class="form-control select2 refresh-table" id="typeFilter">
                                                <option value="new">New</option>
                                                <option value="old">Old</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="controls date-filter-controls">
                                        <span class="filter-label">Date</span>
                                        <div class="date-filter-group">
                                            <label class="date-filter-option">
                                                <input class="refresh-table" type="radio" name="dateFilterType" value="created_at" checked>
                                                <span>By Created At</span>
                                            </label>
                                            <label class="date-filter-option">
                                                <input class="refresh-table" type="radio" name="dateFilterType" value="date">
                                                <span>By Payment Date</span>
                                            </label>
                                            <label class="date-filter-option">
                                                <input class="refresh-table" type="radio" name="dateFilterType" value="commision_month">
                                                <span>By Commission Month</span>
                                            </label>
                                        </div>
                                        <div class="date-filter-group" style="border-left:2px solid;padding-left:10px">
                                            <label class="date-filter-option">
                                                <input class="refresh-table" type="radio" name="dateRangeMode" value="month_year" checked>
                                                <span>Month/Year</span>
                                            </label>
                                            <label class="date-filter-option">
                                                <input class="refresh-table" type="radio" name="dateRangeMode" value="custom">
                                                <span>Custom Range</span>
                                            </label>
                                        </div>
                                        <div id="dateMonthYearWrap" class="date-range-controls">
                                            <div class="select-wrapper" style="max-width: 60px;">
                                                <select class="form-control select2 refresh-table" id="year"
                                                    onchange="inActiveAllMonths()">
                                                    @php $currentYear = date("Y"); @endphp
                                                    @foreach (range($currentYear, 2019, -1) as $year)
                                                        <option value="{{ $year }}"
                                                            @if (request()->year == $year) selected @endif>
                                                            {{ $year }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            @php $selectedMonth = request()->month ?? date("m"); @endphp
                                            @php $months = ['','Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']; @endphp
                                            <div class="month-selector">
                                                <button type="button" data-value="all"
                                                    class="month-btn @if ($selectedMonth === 'all') active @endif">All</button>
                                                @foreach ($months as $key => $val)
                                                    @if ($key != 0)
                                                        <button type="button" data-value="{{ $key }}"
                                                            class="month-btn @if ($selectedMonth == $key) active @endif">{{ $val }}</button>
                                                    @endif
                                                @endforeach
                                            </div>
                                        </div>
                                        <div id="dateCustomRangeWrap" class="date-range-controls" style="display: none;">
                                            <div class="custom-date-field">
                                                <label for="customFromDate">From</label>
                                                <input type="date" id="customFromDate" class="custom-date-input refresh-table"
                                                    min="{{ date('Y-01-01', strtotime('-2 years')) }}" max="{{ date('Y-m-d') }}">
                                            </div>
                                            <span class="custom-date-sep">–</span>
                                            <div class="custom-date-field">
                                                <label for="customToDate">To</label>
                                                <input type="date" id="customToDate" class="custom-date-input refresh-table"
                                                    min="{{ date('Y-01-01', strtotime('-2 years')) }}" max="{{ date('Y-m-d') }}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
            <!-- Tab Navigation -->
            <div class="row" style="margin-bottom: 0px;">
                <div class="col-md-12" style="margin-top: 0px;margin-bottom: 0px;">
                    <div class="panel panel-bordered" style="margin-top: 0px;margin-bottom: 0px;">
                        <div class="panel-heading payment-tabs-wrap" style="padding: 10px;">
                            <ul class="nav nav-tabs payment-tabs" role="tablist">
                                @php
                                    $tabMeta = [
                                        'all_payments' => ['label' => 'All Payments', 'icon' => 'voyager-list'],
                                        'unverified' => ['label' => 'Unverified', 'icon' => 'voyager-warning'],
                                        'remaining_amount' => ['label' => 'Remaining Amount', 'icon' => 'voyager-dollar'],
                                        'pending_odoo_invoices' => ['label' => 'Pending Odoo Invoices', 'icon' => 'voyager-external'],
                                    ];
                                @endphp
                                @foreach ($tabs as $tab)
                                    @php $meta = $tabMeta[$tab] ?? ['label' => ucwords(str_replace('_', ' ', $tab)), 'icon' => 'voyager-list']; @endphp
                                    <li class="@if($tab == 'all_payments') active @endif tab-filter" data-tab="{{ $tab }}">
                                        <a href="javascript:void(0)">
                                            <i class="{{ $meta['icon'] }}"></i>
                                            <span>{{ $meta['label'] }}</span>
                                            <span class="tab-count-badge" data-count-tab="{{ $tab }}">0</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                        <div class="panel-body">
                            <div class="tab-content">
                                <!-- All Payments Tab -->
                                <div role="tabpanel" class="tab-pane active" id="all-payments">
                                    <div class="table-responsive">
                                        <table id="paymentsTable" class="table table-hover">
                                            <thead>
                                            <tr>
                                                <th>Payment Ref</th>
                                                <th>Date</th>
                                                <th>Company</th>
                                                <th>Sale Rep</th>
                                                <th>Verify</th>
                                                <th>Total</th>
                                                <th>Used</th>
                                                <th>Remaining</th>
                                                <th class="col-invoices">Invoices</th>
                                                <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                                            </tr>
                                            </thead>
                                            <tbody id="tableBody">
                                                <tr>
                                                    <td colspan="100%" class="text-center" style="padding: 20px;">
                                                        <i class="fa fa-spinner fa-spin"></i> Loading table data...
                                                    </td>
                                                </tr>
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
                            <strong>Verification:</strong> <span id="modal-verified"></span>
                        </div>
                        <div class="col-md-6">
                            <strong>Total Amount:</strong> <span id="modal-total-amount"></span>
                        </div>
                    </div>
                    <hr>
                    <div class="row">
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
        function handleDepartmentChange(element) {
            const users = $(element).find("option:selected").data("users");
            let options = "<option value=''>Please Select</option>";
            $.each(users, function(id, name) {
                options += `<option value="${id}">${name}</option>`;
            });
            $("#userFilter").select2('destroy');
            $("#userFilter").html(options);
            $("#userFilter").select2();
        }
        function inActiveAllMonths() {
            const allMonths = document.querySelectorAll(".month-btn");
            allMonths.forEach(function(month) {
                month.classList.remove("active");
            });
        }

        
        $(document).on("click", ".month-btn", function(e) {
            inActiveAllMonths();
            e.target.classList.add("active");
            refreshTable();
        })

        // Auto reload when date filter type changes
        $(document).on("change", ".refresh-table", function() {
            toggleDateRangeMode();
            refreshTable();
        });
        function toggleDateRangeMode() {
            var dateType = $('input[name="dateFilterType"]:checked').val();
            var $customRadio = $('input[name="dateRangeMode"][value="custom"]');
            var $monthYearRadio = $('input[name="dateRangeMode"][value="month_year"]');

            if (dateType === 'commision_month') {
                $customRadio.prop('disabled', true).parent().css('opacity', '0.5').css('cursor', 'not-allowed');
                if ($customRadio.is(':checked')) {
                    $monthYearRadio.prop('checked', true);
                }
            } else {
                $customRadio.prop('disabled', false).parent().css('opacity', '1').css('cursor', 'pointer');
            }

            var mode = $('input[name="dateRangeMode"]:checked').val();
            if (mode === 'custom') {
                $('#dateMonthYearWrap').hide();
                $('#dateCustomRangeWrap').css('display', 'flex');
                var today = new Date().toISOString().slice(0, 10);
                if (!$('#customFromDate').val()) $('#customFromDate').val(new Date(Date.now() - 30*86400000).toISOString().slice(0, 10));
                if (!$('#customToDate').val()) $('#customToDate').val(today);
                updateCustomDateLimits();
            } else {
                $('#dateMonthYearWrap').show();
                $('#dateCustomRangeWrap').hide();
            }
        }
        function updateCustomDateLimits() {
            var today = new Date().toISOString().slice(0, 10);
            var fromVal = $('#customFromDate').val();
            var toVal = $('#customToDate').val();
            $('#customFromDate').attr('max', toVal || today);
            $('#customToDate').attr('min', fromVal || '');
            $('#customToDate').attr('max', today);
        }
        $('#customFromDate, #customToDate').on('change', function() {
            updateCustomDateLimits();
            refreshTable();
        });
        $(document).ready(function() {
            toggleDateRangeMode();
            refreshTable();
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
            const isVerified = String($(this).data('is-verified')) === '1';
            const totalAmount = $(this).data('total-amount');
            const remarks = $(this).data('remarks');
            const attachment = $(this).data('attachment');

            // Populate modal with basic info
            $('#modal-payment-ref').text(paymentRef);
            $('#modal-date').text(date);
            $('#modal-customer').text(customer);
            $('#modal-type').html('<span class="label label-' + (type === 'old' ? 'warning' : 'success') + '">' + type + '</span>');
            $('#modal-verified').html(isVerified
                ? '<span class="label label-success"><i class="voyager-check"></i> Verified</span>'
                : '<span class="label label-default">Unverified</span>');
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

        $(document).on('click', '.tab-filter', function() {
            const tab = $(this).data('tab');
            $('.tab-filter').removeClass('active');
            $(this).addClass('active');
            refreshTable();
        });




        
        function refreshTable() {
            $('.tab-filter').css('pointer-events', 'none').addClass('disabled');
            const tableBody = $('#tableBody');
            const activeTab = $('.tab-filter.active')?.data('tab')
            const customer = $('#customerFilter').val();
            const type = $('#typeFilter').val();
            const dateType = $('input[name="dateFilterType"]:checked').val();
            const dateRangeMode = $('input[name="dateRangeMode"]:checked').val();
            const year = $('#year').val();
            const month = $('.month-btn.active').data('value');
            const customFrom = $('#customFromDate').val();
            const customTo = $('#customToDate').val();

            let userIds = [];

            const department = $('#department');
            const user = $('#userFilter').val();
            if(user != '' && user != 'all' && user != null && user != undefined){
                userIds.push(user);
            }else{
                userIds = Object.keys(department.find('option:selected').data('users'));
            }
            userIds = userIds.join(',');

            
            // Get previous search value from DataTable before destroying
            let previousSearch = '';
            if ($.fn.DataTable.isDataTable('#paymentsTable')) {
                previousSearch = $('#paymentsTable').DataTable().search();
            }            
            tableBody.html(
                '<tr><td colspan="100%" class="text-center" style="padding: 20px;"><i class="fa fa-spinner fa-spin"></i> Loading table data...</td></tr>'
                );

            $.ajax({
                url: '/admin/invoice-payment-heads/get/table-data',
                type: 'GET',
                data: (function() {
                    var d = {
                        customer: customer,
                        users: userIds,
                        tab: activeTab,
                        date_type: dateType,
                        type: type,
                    };
                    if (dateRangeMode === 'custom' && customFrom && customTo) {
                        d.date_range_mode = 'custom';
                        d.from_date = customFrom;
                        d.to_date = customTo;
                    } else {
                        d.year = year;
                        d.month = month || '';
                    }
                    return d;
                })(),
                success: function(response) {
                    if(response.status !== 'success'){
                        tableBody.html(
                            '<tr><td colspan="100%" class="text-center alert alert-danger">Error loading table data. Please try again.</td></tr>'
                            );
                        return;
                    }
                    console.log("Table data loaded", response.html);
                    // Reinitialize DataTable after loading data
                    if ($.fn.DataTable.isDataTable('#paymentsTable')) {
                        $('#paymentsTable').DataTable().destroy();
                    }
                    
                    tableBody.html(response.html);
                    var table = $('#paymentsTable').DataTable({
                        order: false,
                        pageLength: 50
                    });
                    
                    // Restore previous search value
                    if(previousSearch) {
                        table.search(previousSearch).draw();
                    }

                    console.log("response.totals", response.totals);

                    $.each(response.totals, function(index, countData) {
                        $(`#${index}`).text(countData);
                    });

                    if (response.counts) {
                        $.each(response.counts, function(tabKey, count) {
                            $('[data-count-tab="' + tabKey + '"]').text(count);
                        });
                    }
                },
                error: function(xhr, status, error) {
                    tableBody.html(
                        '<tr><td colspan="100%" class="text-center alert alert-danger">Error loading table data. Please try again.</td></tr>'
                        );
                    console.error('Error loading table:', error);
                },
                complete: function() {
                    $('.tab-filter').css('pointer-events', 'auto').removeClass('disabled');
                }
            });
        }


        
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
                        refreshTable();

                    },
                    error: function(xhr) {
                        toastr.error('Error syncing payment with Odoo: ' + xhr.responseText);
                    }
                }); 
            }
        });

        // Handle Verify payment button click
        $(document).on('click', '.verify-payment', function(e) {
            e.preventDefault();
            const paymentId = $(this).data('id');
            const paymentRef = $(this).data('payment-ref') || paymentId;
            if (!paymentId) {
                toastr.error('Payment ID is missing.');
                return;
            }
            if (!confirm('Verify payment ' + paymentRef + '?')) {
                return;
            }
            $.ajax({
                url: '/admin/invoice-payment-heads/' + paymentId + '/verify',
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    toastr.success(response.message || 'Payment verified successfully!');
                    refreshTable();
                },
                error: function(xhr) {
                    const message = (xhr.responseJSON && xhr.responseJSON.message)
                        ? xhr.responseJSON.message
                        : 'Error verifying payment.';
                    toastr.error(message);
                }
            });
        });
    </script>



@stop
