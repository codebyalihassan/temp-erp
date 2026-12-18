@extends('voyager::master')

@php  $customerset=App\Models\UsCustomer::first(); @endphp
@can('browse', $customerset)
    @section('page_title', 'Customers')
@section('page_header')
    <style>
        .odoo_id_input {
            border: none;
            outline: none;
            padding: 8px;
            border-radius: 4px;
            transition: border 0.3s ease;
        }

        .odoo_id_input:focus {
            border: 1px solid black;
            box-shadow: 0 0 5px rgba(0, 0, 0, 0.5);
            background-color: #f9f9f9;
        }

        input[type="number"]::-webkit-inner-spin-button,
        input[type="number"]::-webkit-outer-spin-button {
            -webkit-appearance: none;
            /* Remove default appearance */
            margin: 0;
            /* Remove margin */
        }

        /* Hide the up and down buttons for input type number in Firefox */
        input[type="number"] {
            -moz-appearance: textfield;
            /* Change appearance to textfield */
        }

        .odoo-things {
            height: 40px;
            margin-top: 0;
        }

        #customersTable td:first-child,
        #customersTable th:first-child {
            text-align: center;
            vertical-align: middle;
        }

        #customersTable td:first-child .agent-name {
            display: block;
            text-align: center;
            width: 100%;
        }

        #customersTable td:first-child .profile-name-icon {
            margin-left: auto;
            margin-right: auto;
        }

        .customer-loader {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }

        .customers-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            padding-bottom: 4px;
        }
        .customers-header .page-title {
            margin: 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .customers-header-actions {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            margin-left: auto;
        }
        .customers-header-actions .btn-header-action {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 34px;
            padding: 0 12px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            line-height: 1;
            border: 1px solid #d1d5db;
            background: #fff;
            color: #374151;
            text-decoration: none;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            transition: background .15s ease, border-color .15s ease, color .15s ease;
        }
        .customers-header-actions .btn-header-action:hover,
        .customers-header-actions .btn-header-action:focus {
            background: #f9fafb;
            border-color: #9ca3af;
            color: #111827;
            text-decoration: none;
        }
        .customers-header-actions .btn-header-action i {
            font-size: 13px;
            opacity: .85;
        }
        .customers-header-actions .btn-header-action.is-conversion {
            border-color: #fdba74;
            background: #fff7ed;
            color: #c2410c;
        }
        .customers-header-actions .btn-header-action.is-conversion:hover {
            background: #ffedd5;
            border-color: #fb923c;
            color: #9a3412;
        }
        .customers-header-actions .btn-header-action.is-bd {
            border-color: #93c5fd;
            background: #eff6ff;
            color: #1d4ed8;
        }
        .customers-header-actions .btn-header-action.is-bd:hover {
            background: #dbeafe;
            border-color: #60a5fa;
            color: #1e40af;
        }
        .customers-header-actions .btn-header-action.is-info {
            border-color: #7dd3fc;
            background: #f0f9ff;
            color: #0369a1;
        }
        .customers-header-actions .btn-header-action.is-success {
            border-color: #86efac;
            background: #f0fdf4;
            color: #15803d;
        }
    </style>
    <div class="container-fluid">
        <div class="customers-header">
            <p class="page-title">
                <i class="voyager-people"></i>
                Customers
            </p>

            <div class="customers-header-actions">
                @if (Auth::user()->hasRole('admin'))
                    <a target="_blank" href="{{ route('customer_assign_sale_report') }}" class="btn-header-action is-info">
                        <i class="voyager-info-circled"></i>
                        <span>Sales Report</span>
                    </a>
                    <a href="{{ route('admin.us-customers.export-ordered-csv') }}" class="btn-header-action is-success">
                        <i class="voyager-download"></i>
                        <span>Export Production</span>
                    </a>
                @endif
                @if (checkUserRoles('admin', 'supervisor'))
                    <a href="{{ url('admin/customer-conversion') }}" class="btn-header-action is-conversion">
                        <i class="voyager-refresh"></i>
                        <span>Customer Conversion</span>
                    </a>
                    <a href="{{ url('admin/bd-edit-access') }}" class="btn-header-action is-bd">
                        <i class="voyager-lock"></i>
                        <span>BD Edit Access</span>
                    </a>
                @endif
            </div>
        </div>

        @if ($message = Session::get('info'))
            <div class="alert alert-success alert-block" style="opacity: 0.7; margin-top: 10px;">
                <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×</button>
                <strong>{{ $message }}</strong>
            </div>
        @endif
    </div>
@stop

@section('content')
    <div class="page-content browse container-fluid">
        <div class="row">
            <div class="col-md-12">

                <div class="panel panel-bordered">
                    <div class="panel-body">

                        <style>
                            .dataTables_wrapper .dataTables_filter input {}
                            #payment-term-subtabs .payment-term-filter > a,
                            #dispute-subtabs .dispute-filter > a {
                                color: #374151;
                                background: #fff;
                                border: 1px solid #d1d5db;
                                text-decoration: none;
                                display: inline-block;
                            }
                            #payment-term-subtabs .payment-term-filter.active > a,
                            #dispute-subtabs .dispute-filter.active > a {
                                background: #2563eb;
                                border-color: #2563eb;
                                color: #fff;
                                font-weight: 600;
                            }
                            #payment-term-subtabs .payment-term-filter.active .term-counter,
                            #dispute-subtabs .dispute-filter.active .dispute-counter {
                                background: rgba(255,255,255,0.25) !important;
                            }
                            .tab-filter[data-tab="dispute"] > a {
                                color: #b45309 !important;
                            }
                        </style>
                        <ul class="nav nav-tabs" id="myTab"
                            style="display: flex; justify-content: center; gap:20px;background-color: #f1f1f1; padding: 10px;border-radius: 25px;box-shadow: 0px 2px 4px rgba(0, 0, 0, 0.25); flex-wrap: wrap;">
                            @foreach ($tabs as $tab)
                                <li data-tab="{{ $tab }}"
                                    class="tab-filter @if ($tab == 'approve') active @endif">
                                    <a data-toggle="tab" href="#{{ $tab }}"
                                        style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">{{ $tab === 'payment_term' ? 'Payment Term' : ucwords(str_replace('_', ' ', $tab)) }}
                                        <span class="counter"
                                            style="background-color: #ccc; color: #fff; padding: 2px 5px; margin-left: 5px;"></span></a>
                                </li>
                            @endforeach
                        </ul>

                        @if(!empty($paymentTermTabs))
                        <div id="payment-term-subtabs" class="hide"
                            style="margin: 12px 0 0; padding: 8px; background: #fafafa; border-radius: 12px; border: 1px solid #e5e7eb;">
                            <ul class="nav nav-pills" style="display:flex; flex-wrap:wrap; gap:8px; justify-content:center; margin:0;">
                                <li class="payment-term-filter active" data-term-id="all">
                                    <a href="javascript:void(0)" style="padding:6px 12px; border-radius:16px;">
                                        All Terms <span class="term-counter" style="background:#6b7280;color:#fff;padding:1px 6px;border-radius:10px;margin-left:4px;">0</span>
                                    </a>
                                </li>
                                @foreach($paymentTermTabs as $termTab)
                                    <li class="payment-term-filter" data-term-id="{{ $termTab['id'] }}">
                                        <a href="javascript:void(0)" style="padding:6px 12px; border-radius:16px;{{ empty($termTab['active']) ? 'opacity:0.75;' : '' }}">
                                            {{ $termTab['name'] }}
                                            @if(empty($termTab['active']))
                                                <small>(legacy)</small>
                                            @endif
                                            <span class="term-counter" style="background:#6b7280;color:#fff;padding:1px 6px;border-radius:10px;margin-left:4px;">0</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                        @endif

                        @if(checkUserRoles('admin'))
                        <div id="dispute-subtabs" class="hide"
                            style="margin: 12px 0 0; padding: 8px; background: #fffbeb; border-radius: 12px; border: 1px solid #fde68a;">
                            <ul class="nav nav-pills" style="display:flex; flex-wrap:wrap; gap:8px; justify-content:center; margin:0;">
                                <li class="dispute-filter active" data-dispute-type="both">
                                    <a href="javascript:void(0)" style="padding:6px 12px; border-radius:16px;">
                                        Email + Phone <span class="dispute-counter" style="background:#6b7280;color:#fff;padding:1px 6px;border-radius:10px;margin-left:4px;">0</span>
                                    </a>
                                </li>
                                <li class="dispute-filter" data-dispute-type="email">
                                    <a href="javascript:void(0)" style="padding:6px 12px; border-radius:16px;">
                                        Duplicate Email <span class="dispute-counter" style="background:#6b7280;color:#fff;padding:1px 6px;border-radius:10px;margin-left:4px;">0</span>
                                    </a>
                                </li>
                                <li class="dispute-filter" data-dispute-type="phone">
                                    <a href="javascript:void(0)" style="padding:6px 12px; border-radius:16px;">
                                        Duplicate Phone <span class="dispute-counter" style="background:#6b7280;color:#fff;padding:1px 6px;border-radius:10px;margin-left:4px;">0</span>
                                    </a>
                                </li>
                            </ul>
                        </div>
                        @endif

                        @include('vendor.voyager.filters', ['__product_filter' => false])

                        <div id="filtered-tab-data" class="tab-content"
                            style="margin-top: 10px;margin: -13px;border-radius: 5px">
                            <div class="table-responsive">
                                <table id="customersTable" class="table table-hover table-custom">
                                    <thead>
                                        <tr id="customersTableHeadRow">
                                            @foreach ($columns as $value)
                                                <th data-key="{{ $value }}"
                                                    class="{{ $value == 'actions' ? 'actions text-right' : '' }}{{ in_array($value, ['payment_term','schedule','credit_limit','contract'], true) ? ' credit-only-col' : '' }}{{ $value === 'match' ? ' dispute-only-col' : '' }}">
                                                    {{ ucwords(str_replace('_', ' ', $value)) }}</th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody>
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
    <div class="modal fade" id="dynamicmyModal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header" style="color: white; background-color: gray;">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span
                            aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title" id="dynamicmodalTitle"></h4>
                </div>
                <div class="modal-body" id="dynamicmodalBody">
                    <!-- Body content dynamically set using jQuery -->
                </div>
            </div>
        </div>
    </div>

    {{-- Customer owner transfer --}}
    <div class="modal fade" id="transfer-owner-modal" tabindex="-1" role="dialog" aria-labelledby="transferOwnerModalLabel">
        <div class="modal-dialog" role="document" style="max-width: 480px;">
            <div class="modal-content" style="border-radius: 12px; overflow: hidden; border: none; box-shadow: 0 12px 40px rgba(15,23,42,.18);">
                <div class="modal-header" style="background: linear-gradient(135deg, #7c3aed 0%, #5b21b6 100%); color: #fff; border: none; padding: 16px 20px;">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color:#fff;opacity:1;"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title" id="transferOwnerModalLabel" style="font-weight: 600; margin: 0;">
                        <i class="voyager-people"></i> Transfer Owner
                    </h4>
                    <div id="transfer-owner-company" style="font-size: 13px; opacity: .9; margin-top: 4px;"></div>
                </div>
                <form id="transfer-owner-form">
                    <div class="modal-body" style="padding: 20px;">
                        <input type="hidden" id="transfer_customer_id" name="customer_id" value="">
                        <div class="form-group">
                            <label style="font-weight: 600; color: #374151;">Current owner</label>
                            <input type="text" id="transfer_current_owner" class="form-control" readonly
                                style="background: #f3f4f6; cursor: not-allowed;">
                        </div>
                        <div class="form-group">
                            <label style="font-weight: 600; color: #374151;">Assign new owner <span style="color:#dc2626;">*</span></label>
                            <select id="transfer_new_owner" name="new_owner_id" class="form-control" required>
                                <option value="">Choose an owner…</option>
                            </select>
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label style="font-weight: 600; color: #374151;">Comment <span style="color:#dc2626;">*</span></label>
                            <textarea id="transfer_comment" name="comment" class="form-control" rows="3"
                                placeholder="Why is this customer being transferred?" required minlength="3"></textarea>
                        </div>
                        <div id="transfer-owner-error" class="text-danger" style="display:none; margin-top: 10px; font-size: 13px;"></div>
                    </div>
                    <div class="modal-footer" style="border-top: 1px solid #e5e7eb; padding: 12px 20px;">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                        <button type="submit" id="transfer-owner-submit" class="btn btn-primary" style="background:#7c3aed;border-color:#7c3aed;">
                            Transfer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Clone Colorwing customer onto Print247 --}}
    <div class="modal fade" id="clone-print247-modal" tabindex="-1" role="dialog" aria-labelledby="clonePrint247ModalLabel">
        <div class="modal-dialog" role="document" style="max-width: 520px;">
            <div class="modal-content" style="border-radius: 12px; overflow: hidden; border: none; box-shadow: 0 12px 40px rgba(15,23,42,.18);">
                <div class="modal-header" style="background: linear-gradient(135deg, #0f766e 0%, #115e59 100%); color: #fff; border: none; padding: 16px 20px;">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color:#fff;opacity:1;"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title" id="clonePrint247ModalLabel" style="font-weight: 600; margin: 0;">
                        <i class="voyager-documentation"></i> Clone to Print247
                    </h4>
                    <div id="clone-print247-company" style="font-size: 13px; opacity: .9; margin-top: 4px;"></div>
                </div>
                <form id="clone-print247-form">
                    <div class="modal-body" style="padding: 20px;">
                        <input type="hidden" id="clone_customer_id" name="customer_id" value="">
                        <p style="font-size: 13px; color: #4b5563; margin-top: 0;">
                            Copies this Colorwing customer onto Print247, assigns a Print247 sale rep, and creates the account in Zoho CRM.
                            Orders and invoices stay on the Colorwing customer.
                        </p>
                        <div class="form-group">
                            <label style="font-weight: 600; color: #374151;">Current Colorwing owner</label>
                            <input type="text" id="clone_current_owner" class="form-control" readonly
                                style="background: #f3f4f6; cursor: not-allowed;">
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label style="font-weight: 600; color: #374151;">Print247 sale rep <span style="color:#dc2626;">*</span></label>
                            <select id="clone_sale_rep" name="sale_representative_id" class="form-control" required>
                                <option value="">Choose a sale rep…</option>
                            </select>
                        </div>
                        <div id="clone-print247-error" class="text-danger" style="display:none; margin-top: 10px; font-size: 13px;"></div>
                    </div>
                    <div class="modal-footer" style="border-top: 1px solid #e5e7eb; padding: 12px 20px;">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                        <button type="submit" id="clone-print247-submit" class="btn btn-primary" style="background:#0f766e;border-color:#0f766e;">
                            Clone &amp; Sync
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Customer Summary Modal - Full Screen -->
    <div class="modal fade" id="customer-summary-modal" tabindex="-1" role="dialog"
        aria-labelledby="customerSummaryModalLabel" aria-hidden="true"
        style="padding: 0 !important;overflow-y: hidden !important;">
        <div class="modal-dialog modal-fullscreen" role="document"
            style="width: 100vw !important; max-width: 100vw !important; height: 100vh !important; margin: 0 !important; padding: 0 !important;">
            <div class="modal-content"
                style="border-radius: 0 !important; border: none !important; box-shadow: none !important; width: 100vw !important; height: 100vh !important; min-height: 100vh !important; max-height: 100vh !important; margin: 0 !important;">
                <div class="modal-header"
                    style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 0; padding: 20px 30px; border: none; width: 100%;">
                    <h4 class="modal-title" id="customerSummaryModalLabel"
                        style="color: #fff; font-weight: 700; font-size: 22px;">
                        <i class="voyager-person"></i> <span id="summary-customer-name"></span> - Customer Summary
                    </h4>
                    <button type="button" class="close"
                        onclick="$('#customer-summary-modal').modal('hide'); $('body').css('overflow', 'auto');"
                        aria-label="Close"
                        style="color: #fff; opacity: 1; font-size: 28px; font-weight: 300; padding: 0; margin: 0; cursor: pointer;">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body"
                    style="padding: 25px; width: 100%; height: calc(100vh - 80px) !important; max-height: calc(100vh - 80px) !important; overflow-y: auto; overflow-x: hidden;">
                    <div id="summary-content-container">
                        <!-- Summary content will be loaded here via iframe -->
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
    var isAdmin = {{ checkUserRoles('admin') ? 1 : 0 }};
    var canSeeCreditCols = {{ checkUserRoles('admin', 'accountant') ? 1 : 0 }};
    var dataTable = null;
    var selectedPaymentTermId = 'all';
    var selectedDisputeType = 'both';

    function isPaymentTermTab(tab) {
        return tab === 'payment_term' || tab === 'credit';
    }

    function isDisputeTab(tab) {
        return tab === 'dispute';
    }

    function syncPaymentTermSubtabs(tab) {
        var $wrap = $('#payment-term-subtabs');
        if (!$wrap.length) {
            return;
        }
        if (isPaymentTermTab(tab)) {
            $wrap.removeClass('hide').show();
        } else {
            $wrap.addClass('hide').hide();
        }
    }

    function syncDisputeSubtabs(tab) {
        var $wrap = $('#dispute-subtabs');
        if (!$wrap.length) {
            return;
        }
        if (isDisputeTab(tab)) {
            $wrap.removeClass('hide').show();
        } else {
            $wrap.addClass('hide').hide();
        }
    }

    function updatePaymentTermCounters(counts) {
        if (!counts) {
            return;
        }
        $('.payment-term-filter').each(function() {
            var termId = String($(this).data('term-id'));
            var count = counts[termId] != null ? counts[termId] : 0;
            $(this).find('.term-counter').text(count);
        });
    }

    function updateDisputeCounters(counts) {
        if (!counts) {
            return;
        }
        $('.dispute-filter').each(function() {
            var type = String($(this).data('dispute-type') || 'all');
            var count = counts[type] != null ? counts[type] : 0;
            $(this).find('.dispute-counter').text(count);
        });
    }

    function getDataTableColumns() {
        var columns = [];
        $("#customersTable").find("thead tr th").each(function(index, th) {
            var columnName = $(th).data("key");
            var isCreditCol = $(th).hasClass('credit-only-col');
            var isDisputeCol = $(th).hasClass('dispute-only-col');
            var htmlCols = ['rep', 'status', 'actions', 'payment_term', 'schedule', 'credit_limit', 'contract', 'company', 'match'];
            var col = {
                data: columnName,
                name: columnName,
                defaultContent: '-',
                orderable: columnName !== 'actions' && columnName !== 'contract' && columnName !== 'rep' && columnName !== 'match',
                searchable: columnName !== 'actions' && columnName !== 'contract' && columnName !== 'rep' && columnName !== 'match',
                visible: (isCreditCol || isDisputeCol) ? false : true
            };
            if (htmlCols.indexOf(columnName) !== -1) {
                col.render = function(data, type) {
                    if (type === 'display' || type === 'type') {
                        return (data == null || data === '') ? '-' : data;
                    }
                    return data == null ? '' : $('<div>').html(data).text();
                };
            }
            columns.push(col);
        });
        return columns;
    }

    function setCreditColumnsVisible(show) {
        if (!dataTable || !canSeeCreditCols) {
            return;
        }
        dataTable.columns('.credit-only-col').visible(!!show, false);
        dataTable.columns.adjust();
    }

    function setDisputeColumnsVisible(show) {
        if (!dataTable) {
            return;
        }
        dataTable.columns('.dispute-only-col').visible(!!show, false);
        dataTable.columns.adjust();
    }

    var activeTabKey = (typeof getUrlPrefix === 'function' ? getUrlPrefix() : 'us-customers') + '_tab';

    function refreshTable() {
        if (typeof dataTable !== 'undefined' && dataTable && $.fn.DataTable.isDataTable('#customersTable')) {
            dataTable.ajax.reload(null, false);
            return;
        }
        initializeDataTable();
    }
    window.refreshTable = refreshTable;

    function initializeDataTable() {
        var tab = $(".tab-filter.active").data("tab");
        syncPaymentTermSubtabs(tab);
        syncDisputeSubtabs(tab);
        var urlParams = new URLSearchParams(window.location.search);
        var url = '/admin/us-customers/data-table/' + tab + '?' + urlParams.toString();
        var columns = getDataTableColumns();

        try {
            if ($.fn.DataTable && $.fn.DataTable.isDataTable('#customersTable')) {
                $('#customersTable').DataTable().destroy();
            }
            $('#customersTable tbody').empty();

            dataTable = $('#customersTable').DataTable({
                searchDelay: 0,
                processing: true,
                serverSide: true,
                ajax: {
                    url: url,
                    type: 'GET',
                    data: function(d) {
                        var filterKey = (typeof activeTabKey !== 'undefined' ? activeTabKey : 'us-customers_tab');
                        d.tab = $(".tab-filter.active").data("tab");
                        d.department_filter = localStorage.getItem(filterKey + 'department_filter') || 'all';
                        d.customer_filter = 'all';
                        if (isAdmin) {
                            d.representative_filter = localStorage.getItem(filterKey + 'representative_filter') || 'all';
                            d.date_filter = localStorage.getItem(filterKey + 'date_filter') || 'last_30_days';
                            if (d.date_filter === 'custom') {
                                d.from_date = localStorage.getItem(filterKey + 'custom_from_date') || '';
                                d.to_date = localStorage.getItem(filterKey + 'custom_to_date') || '';
                            }
                        } else {
                            d.representative_filter = 'all';
                            d.date_filter = 'all';
                        }
                        if (isPaymentTermTab(d.tab)) {
                            d.payment_term_id = selectedPaymentTermId === 'all' ? '' : selectedPaymentTermId;
                        }
                        if (isDisputeTab(d.tab)) {
                            d.dispute_type = selectedDisputeType || 'both';
                        }
                    },
                    error: function(xhr, error, thrown) {
                        console.error('DataTable AJAX Error:', error, thrown);
                        $(".tab-filter").prop("disabled", false);
                        $(".tab-filter").css({"pointer-events": "auto", "opacity": "1", "cursor": "pointer"});
                        $(".tab-filter").removeClass("processing");
                    }
                },
                columns: columns,
                order: [[1, 'desc']],
                pageLength: 25,
                lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
                autoWidth: false,
                language: {
                    processing: 'Processing...',
                    emptyTable: "No customer found",
                    info: "Showing _START_ to _END_ of _TOTAL_ customers",
                    infoEmpty: "Showing 0 to 0 of 0 customers",
                    infoFiltered: "(filtered from _MAX_ total customers)",
                    lengthMenu: "Show _MENU_ customers per page",
                    search: "Search:",
                    zeroRecords: "No matching customers found"
                },
                drawCallback: function(settings) {
                    $(".tab-filter").prop("disabled", false);
                    $(".tab-filter").css({"pointer-events": "auto", "opacity": "1", "cursor": "pointer"});
                    $(".tab-filter").removeClass("processing");

                    if (settings.json && settings.json.overAllCounts) {
                        var overAllCounts = settings.json.overAllCounts;
                        $(".tab-filter").each(function(index, tabEl) {
                            var tabData = $(tabEl).data("tab");
                            $(tabEl).find("span.counter").text(overAllCounts[tabData]);
                        });
                    }
                    if (settings.json && settings.json.paymentTermCounts) {
                        updatePaymentTermCounters(settings.json.paymentTermCounts);
                    }
                    if (settings.json && settings.json.disputeCounts) {
                        updateDisputeCounters(settings.json.disputeCounts);
                    }
                }
            });

            setCreditColumnsVisible(isPaymentTermTab(tab));
            setDisputeColumnsVisible(isDisputeTab(tab));

            var searchInput = $('.dataTables_filter input').unbind();
            var searchTimeout;
            searchInput.on('keyup', function(e) {
                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation();
                var searchValue = $(this).val().trim();
                clearTimeout(searchTimeout);
                if (searchValue.length > 0 && searchValue.length < 3) {
                    if (dataTable && dataTable.search() !== '') {
                        dataTable.search('').draw(false);
                    }
                    return false;
                }
                if (searchValue.length >= 3) {
                    searchTimeout = setTimeout(function() {
                        if (dataTable && dataTable.search() !== searchValue) {
                            dataTable.search(searchValue).draw();
                        }
                    }, 1000);
                } else if (searchValue.length === 0) {
                    if (dataTable && dataTable.search() !== '') {
                        dataTable.search('').draw();
                    }
                }
                return false;
            });
        } catch (error) {
            console.error('Error creating DataTable:', error);
        }
    }

    function refreshTable() {
        var tab = $(".tab-filter.active").data("tab");
        syncPaymentTermSubtabs(tab);
        syncDisputeSubtabs(tab);
        setCreditColumnsVisible(isPaymentTermTab(tab));
        setDisputeColumnsVisible(isDisputeTab(tab));
        if (dataTable) {
            dataTable.ajax.reload(null, false);
        } else {
            initializeDataTable();
        }
    }

    $(document).ready(function() {
        try {
            initializeDataTable();
        } catch (error) {
            console.error('Error during initialization:', error);
        }
    });

    $(document).on('click', '.payment-term-filter', function(e) {
        e.preventDefault();
        if (!$(".tab-filter.active").length || !isPaymentTermTab($(".tab-filter.active").data("tab"))) {
            return;
        }
        $('.payment-term-filter').removeClass('active');
        $(this).addClass('active');
        selectedPaymentTermId = String($(this).data('term-id') || 'all');
        refreshTable();
    });

    $(document).on('click', '.dispute-filter', function(e) {
        e.preventDefault();
        if (!$(".tab-filter.active").length || !isDisputeTab($(".tab-filter.active").data("tab"))) {
            return;
        }
        $('.dispute-filter').removeClass('active');
        $(this).addClass('active');
        selectedDisputeType = String($(this).data('dispute-type') || 'both');
        refreshTable();
    });

    function updateOdooId(button) {
        const td = button.closest("td");
        const tr = button.closest("tr");
        const input = td.querySelector("input");
        const actualVal = tr.getAttribute("data-odoo-id");
        const customer_id = tr.getAttribute("data-id");
        if (input.value === actualVal) {
            toastr.error("Odoo Id is Same as Previous Odoo Id")
        } else {
            const newValue = input.value
            $.ajax({
                url: `${baseURL}/admin/us-customers/${customer_id}/update-odoo-id/${newValue}`,
                type: 'POST',
                success: function(response) {
                    if (response.status) {
                        tr.setAttribute("data-odoo-id", newValue)
                        button.classList.add("hide")
                        toastr.success(response.message)
                        refreshTable()
                    } else {
                        toastr.error(response.message)
                    }
                    console.log('Success:', response);
                },
                error: function(xhr, status, error) {
                    console.error('Error:', error);
                }
            });

        }
    }

    function showHideOdooIdSave(e) {
        const input = e.target
        const td = input.closest("td");
        const tr = input.closest("tr");
        const button = td.querySelector("button");
        const actualVal = tr.getAttribute("data-odoo-id");
        if (input.value === actualVal) {
            button.classList.add("hide")
        } else {
            button.classList.remove("hide")
        }
    }

    function changeCreditCharge(element) {
        const credit_charge = element.checked ? 1 : 0;
        const customer_id = $(element).data("id")
        console.log("customer_id", customer_id)
        const token = $('meta[name="csrf-token"]').attr('content');
        // add url params to the ajax request also add the url params to the url
        const urlParams = new URLSearchParams(window.location.search);
        const urlParamsArray = [];
        urlParams.forEach((value, key) => {
            urlParamsArray.push(`${key}=${value}`);
        });
        const url = `/admin/us-customers/${customer_id}/change-credit-charge?${urlParams.toString()}`;
        console.log("url", url)

        if (parseInt(customer_id)) {
            const url = `/admin/us-customers/${customer_id}/change-credit-charge`
            $.ajax({
                url: url,
                type: 'POST',
                data: {
                    credit_charge: credit_charge,
                    _token: token
                },
                success: function(response) {
                    if (response.status) {
                        toastr.success(response.message)
                        refreshTable()
                    } else {
                        toastr.error(response.message)
                    }
                },
                error: function(xhr, status, error) {
                    // Handle error response
                    console.error('Error:', xhr, status, error);
                }
            });
        }
    }

    $(document).on("change keyup", ".odoo_id_input", showHideOdooIdSave)

    $(document).on('click', '.updatecustomerstatus', function() {

        var old_status = $(this).attr('data-browse');
        var selected_status = $(this).attr('data-action');
        if (old_status == selected_status) {
            alert('Selected Status is already applied.')
            return false;
        }


        var isConfirmed = confirm("Are you sure, you want to change customer status?");
        if (isConfirmed) {

            var customer_id = $(this).attr('data-id');


            if (selected_status == 'active') {

                var get_sales_rep_url = "/admin/get/sale_reps/" + customer_id;


                $.ajax({
                    type: 'GET',
                    url: get_sales_rep_url,
                    data: '',
                    success: function(response) {

                        $("#dynamicmodalTitle").text("Select sale Representative");
                        $("#dynamicmodalBody").html(response);


                        $("#dynamicmyModal").modal('show');

                    },
                    error: function(error) {

                        console.error('Error:', error);
                    }
                });


            } else {
                var url = "/admin/change/dynamic/customer-status";
                var data = {
                    customer_id: customer_id,
                    selected_status: selected_status
                };

                fetch(url, {
                        method: "POST",
                        headers: {
                            "Content-Type": "application/json",
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                        },
                        body: JSON.stringify(data)
                    })
                    .then(response => {
                        console.log(response)
                        if (response.status == 200) {
                            // alert(response.message)
                            alert('status changed successfully')
                            refreshTable()
                        } else {
                            alert('something went wrong')
                            return false
                        }
                    })
                    .then(data => {
                        // table.ajax.reload();
                    })
                    .catch(error => {
                        console.error(error);
                    });
            }

        }


    })
    $(document).on('click', '.sale-rep-checkbox', function() {

        if ($(this).is(':checked')) {
            $('.sale-rep-checkbox').prop('checked', false);
            $(this).prop('checked', true);
            $('.sale-rep-checkbox').prop('disabled', true);
            $(this).prop('disabled', false);
            $(this).closest('div.container').find('.sale-rep-submit').prop('disabled', false);

        } else {
            $('.sale-rep-checkbox').prop('disabled', false);
            $(this).closest('div.container').find('.sale-rep-submit').prop('disabled', true);
        }


    })
    $(document).on('click', '.sale-rep-submit', function() {
        var isConfirmed = confirm("Are you sure, you want to change sale Rep. of customer?");
        if (isConfirmed) {
            change_rep_url = '/admin/cahnge/customer/rep';
            var sale_rep_id = $('.sale-rep-checkbox:checked').val();
            var customer_id = $('#customer_id').val();
            console.log(sale_rep_id, customer_id)
            var requestData = {
                sale_rep_id: sale_rep_id,
                customer_id: customer_id
            };
            $.ajax({
                url: change_rep_url,
                type: 'POST',
                // headers: headers,
                data: JSON.stringify(requestData), // Convert data to JSON string
                contentType: 'application/json', // Set content type
                success: function(response) {
                    if (response.success) {
                        $("#dynamicmyModal").modal('hide');
                        alert(response.message);

                        refreshTable()
                    }
                    console.log('Success:', response);
                },
                error: function(xhr, status, error) {
                    // Handle error response
                    console.error('Error:', xhr, status, error);
                }
            });
        }


    })

    // ----- Transfer customer owner -----
    function resetTransferOwnerModal() {
        $('#transfer-owner-error').hide().text('');
        $('#transfer_comment').val('');
        $('#transfer_new_owner').html('<option value="">Choose an owner…</option>');
        $('#transfer-owner-submit').prop('disabled', false).text('Transfer');
    }

    $(document).on('click', '.transfer-customer-owner-btn', function(e) {
        e.preventDefault();
        e.stopPropagation();

        var customerId = $(this).data('customer-id');
        var company = $(this).data('company') || ('Customer #' + customerId);
        var currentOwnerName = $(this).data('current-owner-name') || 'Unassigned';

        resetTransferOwnerModal();
        $('#transfer_customer_id').val(customerId);
        $('#transfer-owner-company').text(company);
        $('#transfer_current_owner').val(currentOwnerName);
        $('#transfer_new_owner').prop('disabled', true).html('<option value="">Loading owners…</option>');
        $('#transfer-owner-modal').modal('show');

        $.ajax({
            url: '{{ url('admin/us-customers') }}/' + customerId + '/transfer-owner',
            type: 'GET',
            dataType: 'json',
            success: function(res) {
                if (!res || !res.success) {
                    $('#transfer-owner-error').text((res && res.message) || 'Failed to load owners.').show();
                    return;
                }
                $('#transfer_current_owner').val(res.customer.current_owner_name || 'Unassigned');
                var $select = $('#transfer_new_owner').prop('disabled', false).empty();
                $select.append('<option value="">Choose an owner…</option>');
                (res.owners || []).forEach(function(owner) {
                    $select.append($('<option></option>').val(owner.id).text(owner.name));
                });
                if (!res.owners || !res.owners.length) {
                    $('#transfer-owner-error').text('No other owners available to assign.').show();
                }
                if ($.fn.select2) {
                    if ($select.hasClass('select2-hidden-accessible')) {
                        $select.select2('destroy');
                    }
                    $select.select2({
                        dropdownParent: $('#transfer-owner-modal'),
                        width: '100%',
                        placeholder: 'Choose an owner…',
                        allowClear: false
                    });
                }
            },
            error: function(xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Failed to load owners.';
                $('#transfer-owner-error').text(msg).show();
                $('#transfer_new_owner').prop('disabled', true).html('<option value="">Unavailable</option>');
            }
        });
    });

    $(document).on('submit', '#transfer-owner-form', function(e) {
        e.preventDefault();
        var customerId = $('#transfer_customer_id').val();
        var newOwnerId = $('#transfer_new_owner').val();
        var comment = $.trim($('#transfer_comment').val());
        var $error = $('#transfer-owner-error').hide().text('');
        var $btn = $('#transfer-owner-submit');

        if (!newOwnerId) {
            $error.text('Please select a new owner.').show();
            return;
        }
        if (comment.length < 3) {
            $error.text('Please enter a comment (at least 3 characters).').show();
            return;
        }

        $btn.prop('disabled', true).text('Transferring…');

        $.ajax({
            url: '{{ url('admin/us-customers') }}/' + customerId + '/transfer-owner',
            type: 'POST',
            dataType: 'json',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content'),
                new_owner_id: newOwnerId,
                comment: comment
            },
            success: function(res) {
                if (res && res.success) {
                    $('#transfer-owner-modal').modal('hide');
                    toastr && toastr.success ? toastr.success(res.message) : alert(res.message);
                    if (typeof refreshTable === 'function') {
                        refreshTable();
                    } else if (dataTable) {
                        dataTable.ajax.reload(null, false);
                    }
                } else {
                    $error.text((res && res.message) || 'Transfer failed.').show();
                    $btn.prop('disabled', false).text('Transfer');
                }
            },
            error: function(xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Transfer failed.';
                if (xhr.responseJSON && xhr.responseJSON.errors) {
                    var first = Object.values(xhr.responseJSON.errors)[0];
                    if (first && first[0]) msg = first[0];
                }
                $error.text(msg).show();
                $btn.prop('disabled', false).text('Transfer');
            }
        });
    });

    $('#transfer-owner-modal').on('hidden.bs.modal', function() {
        var $select = $('#transfer_new_owner');
        if ($.fn.select2 && $select.hasClass('select2-hidden-accessible')) {
            $select.select2('destroy');
        }
        resetTransferOwnerModal();
    });

    function resetClonePrint247Modal() {
        $('#clone-print247-error').hide().text('');
        $('#clone_sale_rep').html('<option value="">Choose a sale rep…</option>');
        $('#clone-print247-submit').prop('disabled', false).text('Clone & Sync');
    }

    $(document).on('click', '.clone-print247-btn', function(e) {
        e.preventDefault();
        e.stopPropagation();

        var customerId = $(this).data('customer-id');
        var company = $(this).data('company') || ('Customer #' + customerId);
        var mode = $(this).data('mode') || 'clone';

        resetClonePrint247Modal();
        $('#clone_customer_id').val(customerId);
        $('#clone-print247-company').text(company);
        $('#clonePrint247ModalLabel').html(
            '<i class="voyager-documentation"></i> ' + (mode === 'retry' ? 'Retry CRM Sync' : 'Clone to Print247')
        );
        $('#clone-print247-submit').text(mode === 'retry' ? 'Sync CRM' : 'Clone & Sync');
        $('#clone_current_owner').val('Loading…');
        $('#clone_sale_rep').prop('disabled', true).html('<option value="">Loading sale reps…</option>');
        $('#clone-print247-modal').modal('show');

        $.ajax({
            url: '{{ url('admin/us-customers') }}/' + customerId + '/clone-print247',
            type: 'GET',
            dataType: 'json',
            success: function(res) {
                if (!res || !res.success) {
                    $('#clone-print247-error').text((res && res.message) || 'Failed to load sale reps.').show();
                    return;
                }
                if (res.customer && res.customer.crm_synced) {
                    $('#clone-print247-error').text('This customer is already on Print247 and synced to CRM.').show();
                    $('#clone-print247-submit').prop('disabled', true);
                }
                $('#clone_current_owner').val((res.customer && res.customer.current_owner_name) || 'Unassigned');
                var $select = $('#clone_sale_rep').prop('disabled', false).empty();
                $select.append('<option value="">Choose a sale rep…</option>');
                (res.sale_reps || []).forEach(function(rep) {
                    var label = rep.name + (rep.has_zoho ? '' : ' (no CRM user)');
                    $select.append($('<option></option>').val(rep.id).text(label));
                });
                if (res.selected_sale_rep_id) {
                    $select.val(String(res.selected_sale_rep_id));
                }
                if (!res.sale_reps || !res.sale_reps.length) {
                    $('#clone-print247-error').text('No active Print247 sale reps found.').show();
                }
                if ($.fn.select2) {
                    if ($select.hasClass('select2-hidden-accessible')) {
                        $select.select2('destroy');
                    }
                    $select.select2({
                        dropdownParent: $('#clone-print247-modal'),
                        width: '100%',
                        placeholder: 'Choose a sale rep…',
                        allowClear: false
                    });
                }
            },
            error: function(xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Failed to load sale reps.';
                $('#clone-print247-error').text(msg).show();
                $('#clone_sale_rep').prop('disabled', true).html('<option value="">Unavailable</option>');
            }
        });
    });

    $(document).on('submit', '#clone-print247-form', function(e) {
        e.preventDefault();
        var customerId = $('#clone_customer_id').val();
        var saleRepId = $('#clone_sale_rep').val();
        var $error = $('#clone-print247-error').hide().text('');
        var $btn = $('#clone-print247-submit');

        if (!saleRepId) {
            $error.text('Please select a Print247 sale rep.').show();
            return;
        }

        $btn.prop('disabled', true).text('Working…');

        $.ajax({
            url: '{{ url('admin/us-customers') }}/' + customerId + '/clone-print247',
            type: 'POST',
            dataType: 'json',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content'),
                sale_representative_id: saleRepId
            },
            success: function(res) {
                if (res && res.success) {
                    $('#clone-print247-modal').modal('hide');
                    var msg = res.message || 'Customer cloned.';
                    if (res.crm_synced === false && toastr && toastr.warning) {
                        toastr.warning(msg);
                    } else if (toastr && toastr.success) {
                        toastr.success(msg);
                    } else {
                        alert(msg);
                    }
                    if (typeof refreshTable === 'function') {
                        refreshTable();
                    } else if (typeof dataTable !== 'undefined' && dataTable) {
                        dataTable.ajax.reload(null, false);
                    }
                } else {
                    $error.text((res && res.message) || 'Clone failed.').show();
                    $btn.prop('disabled', false).text('Clone & Sync');
                }
            },
            error: function(xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Clone failed.';
                if (xhr.responseJSON && xhr.responseJSON.errors) {
                    var first = Object.values(xhr.responseJSON.errors)[0];
                    if (first && first[0]) msg = first[0];
                }
                $error.text(msg).show();
                $btn.prop('disabled', false).text('Clone & Sync');
            }
        });
    });

    $('#clone-print247-modal').on('hidden.bs.modal', function() {
        var $select = $('#clone_sale_rep');
        if ($.fn.select2 && $select.hasClass('select2-hidden-accessible')) {
            $select.select2('destroy');
        }
        resetClonePrint247Modal();
    });

    $(document).on('click', '.sync-in-odoo', function(e) {
        e.preventDefault();
        var isConfirmed = confirm("Are you sure, you want to sync this customer?");
        if (isConfirmed) {
            const customer_id = $(this).data("id")
            if (parseInt(customer_id)) {
                const url = `/admin/us-customers/${customer_id}/sync-in-odoo`
                $.ajax({
                    url: url,
                    type: 'POST',
                    success: function(response) {
                        console.log("response", response)
                        if (response.success) {
                            toastr.success(response.message)
                            refreshTable()
                        }
                        console.log('Success:', response);
                    },
                    error: function(xhr, status, error) {
                        // Handle error response
                        console.error('Error:', xhr, status, error);
                    }
                });
            }
        }
    })
    $(document).on('click', '.tab-filter', function(e) {
        // Prevent multiple clicks if already processing
        if ($(this).hasClass('processing')) {
            return false;
        }

        $(".tab-filter").removeClass("active");
        $(this).addClass("active");

        // Disable all tab buttons and add visual feedback
        $(".tab-filter").prop("disabled", true);
        $(".tab-filter").css("pointer-events", "none");
        $(".tab-filter").css("opacity", "0.6");
        $(".tab-filter").css("cursor", "not-allowed");
        $(".tab-filter").addClass("processing");

        refreshTable();
    })

    // View Customer Summary button click handler
    $(document).on('click', '.view-customer-summary-btn', function(e) {
        e.preventDefault();
        e.stopPropagation();

        var $btn = $(this);
        var customerId = $btn.attr('data-customer-id') || $btn.data('customer-id');
        var customerName = $btn.attr('data-customer-name') || $btn.data('customer-name');

        if (!customerId) {
            console.error('Customer ID not found');
            return false;
        }

        // Set customer name
        $('#summary-customer-name').text(customerName || 'N/A');

        // Show modal
        var $modal = $('#customer-summary-modal');

        if ($modal.length === 0) {
            console.error('Modal element not found');
            return false;
        }

        // Remove any existing backdrop
        $('.modal-backdrop').remove();
        $('body').removeClass('modal-open');

        // Hide body overflow when modal opens
        $('body').css('overflow', 'hidden');

        // Show modal - full screen
        if (typeof $modal.modal === 'function') {
            $modal.modal('show');
            // Ensure full screen after modal is shown
            setTimeout(function() {
                $modal.find('.modal-dialog').css({
                    'width': '100vw',
                    'max-width': '100vw',
                    'height': '100vh',
                    'margin': '0',
                    'padding': '0'
                });
                $modal.find('.modal-content').css({
                    'width': '100vw',
                    'height': '100vh',
                    'min-height': '100vh',
                    'max-height': '100vh',
                    'margin': '0'
                });
            }, 100);
        } else {
            // Fallback method - full screen
            $modal.css({
                'display': 'block',
                'z-index': 99999,
                'opacity': 1,
                'position': 'fixed',
                'top': '0',
                'left': '0',
                'width': '100vw',
                'height': '100vh',
                'padding': '0',
                'margin': '0'
            });
            $modal.find('.modal-dialog').css({
                'width': '100vw',
                'max-width': '100vw',
                'height': '100vh',
                'margin': '0',
                'padding': '0'
            });
            $modal.find('.modal-content').css({
                'width': '100vw',
                'height': '100vh',
                'margin': '0'
            });
            $('body').append(
                '<div class="modal-backdrop" style="position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: rgba(0,0,0,0.5); z-index: 99998;"></div>'
                );
            $('body').addClass('modal-open');
        }

        // Load summary data in iframe
        loadCustomerSummaryInModal(customerId);

        return false;
    });

    // Handle modal close - restore body overflow
    $('#customer-summary-modal').on('hidden.bs.modal', function() {
        $('body').css('overflow', 'auto');
    });

    // Also handle when close button is clicked
    $(document).on('click', '#customer-summary-modal .close, #customer-summary-modal [data-dismiss="modal"]',
    function() {
        setTimeout(function() {
            $('body').css('overflow', 'auto');
        }, 300);
    });

    // Load customer summary data in iframe
    function loadCustomerSummaryInModal(customerId) {
        if (!customerId) {
            console.error('Customer ID is required');
            return;
        }

        var summaryUrl = '{{ url('admin/customer-reports') }}/' + customerId + '/summary';
        console.log('Loading summary page in iframe:', summaryUrl);

        // Load summary page in iframe
        var iframeHTML = '<iframe src="' + summaryUrl +
            '" style="width: 100%; height: calc(100vh - 80px); border: none; overflow: auto;"></iframe>';
        $('#summary-content-container').html(iframeHTML);
    }
</script>

@stop
