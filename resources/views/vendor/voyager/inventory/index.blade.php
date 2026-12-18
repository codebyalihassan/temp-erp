@extends('voyager::master')

@section('page_title', 'Mold Stock Reservation & Inventory')

@section('css')
<style>
    /* Premium Dashboard Styles */
    .inventory-dashboard {
        padding: 20px;
        font-family: 'Outfit', 'Inter', sans-serif;
        background: #f8fafc;
        min-height: 100vh;
    }
    .kpi-card {
        background: rgba(255, 255, 255, 0.9);
        border: 1px solid rgba(226, 232, 240, 0.8);
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.02);
        padding: 24px;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        overflow: hidden;
    }
    .kpi-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 12px 30px rgba(0, 0, 0, 0.05);
    }
    .kpi-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 4px;
        background: linear-gradient(90deg, #3b82f6, #8b5cf6);
    }
    .kpi-card.on-hand::before { background: linear-gradient(90deg, #10b981, #059669); }
    .kpi-card.reserved::before { background: linear-gradient(90deg, #f59e0b, #d97706); }
    .kpi-card.available::before { background: linear-gradient(90deg, #6366f1, #4f46e5); }

    .kpi-value {
        font-size: 32px;
        font-weight: 700;
        color: #1e293b;
        margin: 10px 0 5px 0;
    }
    .kpi-title {
        font-size: 14px;
        font-weight: 600;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .kpi-icon {
        float: right;
        font-size: 28px;
        color: #94a3b8;
        opacity: 0.7;
    }

    /* Tabs Styling */
    .nav-tabs-custom {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 6px;
        margin-bottom: 25px;
        display: flex;
        gap: 5px;
    }
    .nav-tabs-custom li {
        list-style: none;
    }
    .nav-tabs-custom li a {
        border: none !important;
        border-radius: 8px !important;
        padding: 10px 20px !important;
        font-weight: 600 !important;
        color: #64748b !important;
        transition: all 0.2s ease;
        display: block;
        text-decoration: none;
    }
    .nav-tabs-custom li.active a, .nav-tabs-custom li a:hover {
        background: #f1f5f9 !important;
        color: #1e293b !important;
    }
    .nav-tabs-custom li.active a {
        background: #3b82f6 !important;
        color: #ffffff !important;
    }

    /* Table styling */
    .table-container {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        overflow: hidden;
        margin-top: 15px;
    }
    .custom-table {
        width: 100%;
        margin-bottom: 0;
        border-collapse: separate;
    }
    .custom-table th {
        background: #f8fafc;
        color: #475569;
        font-weight: 600;
        text-transform: uppercase;
        font-size: 12px;
        letter-spacing: 0.5px;
        padding: 14px 18px;
        border-bottom: 1px solid #e2e8f0;
    }
    .custom-table td {
        padding: 14px 18px;
        border-bottom: 1px solid #f1f5f9;
        color: #334155;
        font-size: 14px;
        vertical-align: middle;
    }
    .custom-table tr:last-child td {
        border-bottom: none;
    }

    /* Badges */
    .badge-custom {
        padding: 6px 12px;
        border-radius: 9999px;
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
        display: inline-block;
    }
    .badge-stock-in { background: #dcfce7; color: #15803d; }
    .badge-reservation { background: #fef3c7; color: #b45309; }
    .badge-release { background: #fee2e2; color: #b91c1c; }
    .badge-consumption { background: #e0e7ff; color: #4338ca; }
    .badge-adjustment { background: #f3e8ff; color: #6b21a8; }

    /* Alert banner */
    .low-stock-banner {
        background: #fff5f5;
        border: 1px solid #feb2b2;
        border-radius: 12px;
        padding: 15px;
        margin-bottom: 20px;
    }

    /* Form Card */
    .form-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 24px;
        margin-bottom: 20px;
    }
    .form-card h4 {
        margin-top: 0;
        font-weight: 700;
        color: #1e293b;
        margin-bottom: 20px;
    }

    /* Global Ajax Loader overlay */
    .inventory-loader-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100vw;
        height: 100vh;
        background: rgba(255, 255, 255, 0.65);
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
        z-index: 99999;
        display: none;
        justify-content: center;
        align-items: center;
        transition: all 0.3s ease;
    }
    .inventory-spinner {
        border: 4px solid #e2e8f0;
        border-top: 4px solid #3b82f6;
        border-radius: 50%;
        width: 50px;
        height: 50px;
        animation: spin-anim 1s linear infinite;
    }
    @keyframes spin-anim {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
</style>
@endsection

@section('content')
<!-- Global Loader Element -->
<div class="inventory-loader-overlay" id="global-inventory-loader">
    <div class="inventory-spinner"></div>
</div>

<div class="inventory-dashboard">
    <div class="row" style="margin-bottom: 20px;">
        <div class="col-md-8">
            <h1 style="margin: 0; font-weight: 800; color: #1e293b;">Mold Inventory</h1>
        </div>
    </div>

    @if($lowStockMolds->count() > 0)
    <!-- Low Stock Alert Banner -->
    <div class="low-stock-banner">
        <h4 style="margin-top: 0; color: #c53030; font-weight: 700;"><i class="fa fa-exclamation-triangle"></i> Low Stock Warning</h4>
        <p style="color: #742a2a; margin-bottom: 10px;">The following molds are currently below the safety threshold limit of <strong>{{ $threshold }}</strong> quantity:</p>
        <div class="table-responsive">
            <table class="table table-condensed" style="margin-bottom: 0; background: transparent;">
                <thead>
                    <tr>
                        <th>Mold</th>
                        <th>On Hand</th>
                        <th>Reserved</th>
                        <th>Available Quantity</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($lowStockMolds as $item)
                    <tr style="background: rgba(254, 215, 215, 0.45);">
                        <td><strong>{{ $item->mold->mold_name }}</strong></td>
                        <td>{{ $item->on_hand_quantity }}</td>
                        <td>{{ $item->reserved_quantity }}</td>
                        <td style="color: #c53030; font-weight: 700;">{{ $item->available_quantity }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    <!-- Tabs Menu -->
    <ul class="nav-tabs-custom" id="inventory-tabs">
        <li class="active"><a href="#tab-molds" data-toggle="tab"><i class="fa fa-database"></i> Mold Master</a></li>
        <li><a href="#tab-ledger" data-toggle="tab"><i class="fa fa-history"></i> Ledger Audit Trail</a></li>
    </ul>

    <!-- Tabs Content -->
    <div class="tab-content">

        <!-- TAB: Mold Master -->
        <div class="tab-pane active" id="tab-molds">
            <div class="form-card">
                <div class="row" style="margin-bottom: 15px;">
                    <div class="col-md-3">
                        <h4 style="margin:0; line-height:36px;">Mold Inventory Grid</h4>
                    </div>
                    <div class="col-md-3">
                        <input type="text" id="search-molds" placeholder="Search Mold (e.g. 20. CT)..." class="form-control" style="border-radius: 8px;">
                    </div>
                    <div class="col-md-6 text-right">
                        <button id="btn-export-csv" class="btn btn-default" style="border-radius: 8px; font-weight:600; margin-right: 5px;">
                            <i class="fa fa-file-excel-o"></i> Export CSV
                        </button>
                        {{-- <button id="btn-export-pdf" class="btn btn-danger" style="border-radius: 8px; font-weight:600; margin-right: 5px;">
                            <i class="fa fa-file-pdf-o"></i> Export PDF
                        </button> --}}
                        @if(checkUserRoles("admin"))
                        <button class="btn btn-success" data-toggle="modal" data-target="#modal-create-mold" style="border-radius: 8px; font-weight:600; margin-right: 5px;">
                            <i class="fa fa-plus"></i> Create New Mold Profile
                        </button>
                        <button class="btn btn-warning" data-toggle="modal" data-target="#modal-adjust-stock" style="border-radius: 8px; font-weight:600;">
                            <i class="fa fa-sliders"></i> Adjust Stock Balance
                        </button>
                        @endif
                    </div>
                </div>
                <div class="table-container">
                    <table class="table custom-table">
                        <thead>
                            <tr>
                                <th>Mold</th>
                                <th>On Hand</th>
                                <th>Reserved</th>
                                <th>Available</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="molds-table-body">
                            <!-- Populated via Ajax -->
                        </tbody>
                    </table>
                </div>
                <div id="molds-pagination" style="margin-top: 15px;" class="text-right"></div>
            </div>
        </div>

        <!-- TAB: Ledger -->
        <div class="tab-pane" id="tab-ledger">
            <div class="form-card">
                <h4>Inventory Ledger Audit Trail</h4>
                <div id="ledger-customer-usage" class="alert alert-info" style="display: none; border-radius: 10px; margin-bottom: 15px;">
                    <strong><i class="fa fa-bar-chart"></i> Customer Total Usage:</strong>
                    <span id="ledger-customer-usage-value" style="font-size: 18px; font-weight: 700; margin-left: 8px;">0</span>
                    <span class="text-muted">units consumed</span>
                </div>
                <div class="row" style="margin-bottom: 20px;">
                    <div class="col-md-2">
                        <select id="ledger-mold-filter" class="form-control" style="border-radius: 8px;">
                            <option value="">-- All Molds --</option>
                            @foreach($molds as $mold)
                            <option value="{{ $mold->id }}">{{ $mold->mold_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select id="ledger-customer-filter" class="form-control" style="border-radius: 8px;">
                            <option value="">-- All Customers --</option>
                            @foreach($customers as $customer)
                            <option value="{{ $customer->id }}">{{ $customer->company_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select id="ledger-type-filter" class="form-control" style="border-radius: 8px;">
                            <option value="">-- All Types --</option>
                            <option value="stock_in">Stock In</option>
                            <option value="reservation">Reservation</option>
                            <option value="reservation_release">Reservation Release</option>
                            <option value="consumption">Consumption</option>
                            <option value="adjustment">Adjustment</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <input type="text" id="ledger-search" placeholder="Search Ref / Remarks..." class="form-control" style="border-radius: 8px;">
                    </div>
                    <div class="col-md-2">
                        <button id="btn-ledger-filter" class="btn btn-primary btn-block" style="border-radius: 8px;">Search Ledger</button>
                    </div>
                </div>
                <div class="table-container">
                    <table class="table custom-table">
                        <thead>
                            <tr>
                                <th>Date/Time</th>
                                <th>Mold</th>
                                <th>Customer</th>
                                <th>Type</th>
                                <th>Ref Number</th>
                                <th>Qty Change</th>
                                <th>Before</th>
                                <th>After</th>
                                <th>User</th>
                                <th>Remarks</th>
                            </tr>
                        </thead>
                        <tbody id="ledger-table-body">
                            <!-- Populated via Ajax -->
                        </tbody>
                    </table>
                </div>
                <div id="ledger-pagination" style="margin-top: 15px;" class="text-right"></div>
            </div>
        </div>

        </div>
    </div>
</div>

<!-- Modal: Create Mold Profile -->
<div class="modal fade" id="modal-create-mold" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content" style="border-radius: 16px;">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Create New Mold Profile</h4>
            </div>
            <form id="form-create-mold">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label>CT Size (Integer e.g. 1-100)</label>
                        <input type="number" name="ct_size" placeholder="e.g. 21" class="form-control" required min="1" max="100">
                    </div>
                    <div class="form-group">
                        <label>MM (e.g. 2mm, 3mm)</label>
                        <input type="number" name="mm" placeholder="e.g. 2" class="form-control" required min="1" max="100">
                        <p class="help-block" style="margin-bottom: 0;">Example: 3CT with 2mm is stored as CT 3 and MM 2.</p>
                    </div>
                    <div class="form-group">
                        <label>Initial On Hand Stock</label>
                        <input type="number" name="initial_on_hand" value="100" class="form-control" required min="0">
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal" style="border-radius:8px;">Close</button>
                    <button type="submit" class="btn btn-success" style="border-radius:8px; font-weight:600;">Create Mold</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Adjust Stock Balance -->
<div class="modal fade" id="modal-adjust-stock" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content" style="border-radius: 16px;">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Adjust Stock Balance</h4>
            </div>
            <form id="form-adjust-stock">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label>Select Mold</label>
                        <select name="mold_id" class="form-control" required>
                            <option value="">-- Choose Mold --</option>
                            @foreach($molds as $mold)
                            <option value="{{ $mold->id }}">{{ $mold->mold_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>New On-Hand Quantity</label>
                        <input type="number" name="new_on_hand" class="form-control" required min="0">
                    </div>
                    <div class="form-group">
                        <label>Remarks / Reason</label>
                        <input type="text" name="remarks" placeholder="Stock intake / Audit reconciliation" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal" style="border-radius:8px;">Close</button>
                    <button type="submit" class="btn btn-warning" style="border-radius:8px; font-weight:600;">Apply Adjustment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Delete Confirmation Phrase -->
<div class="modal fade" id="modal-delete-confirm" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content" style="border-radius: 16px;">
            <div class="modal-header" style="background:#fee2e2; border-top-left-radius:16px; border-top-right-radius:16px;">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title" style="color:#b91c1c; font-weight:700;"><i class="fa fa-exclamation-triangle"></i> Confirm Delete Mold</h4>
            </div>
            <div class="modal-body">
                <p>Deleting a mold profile is permanent. To confirm this action, please type the following exact phrase:</p>
                <p style="background:#f1f5f9; padding:10px; border-radius:8px; font-weight:700; color:#334155; font-family:monospace;" id="delete-confirm-phrase"></p>
                <div class="form-group">
                    <input type="text" id="delete-confirm-input" class="form-control" placeholder="Type the confirmation phrase here" autocomplete="off">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal" style="border-radius:8px;">Cancel</button>
                <button type="button" class="btn btn-danger" id="btn-confirm-delete-action" style="border-radius:8px;" disabled>Confirm Delete</button>
            </div>
        </div>
    </div>
</div>

@endsection

@section('javascript')
<script>
$(document).ready(function() {

    // Global AJAX Loader Hooks
    $(document).ajaxStart(function() {
        $('#global-inventory-loader').css('display', 'flex');
    });
    $(document).ajaxStop(function() {
        $('#global-inventory-loader').hide();
    });

    // Fetch Molds Function
    function loadMolds(search = '') {
        $.ajax({
            url: '/admin/mold-inventory/molds?search=' + encodeURIComponent(search),
            method: 'GET',
            success: function(res) {
                let html = '';
                if(res.length === 0) {
                    html = '<tr><td colspan="8" class="text-center text-muted">No mold profiles found.</td></tr>';
                } else {
                    res.forEach(function(item) {
                        let stock = item.stock || { on_hand_quantity: 0, reserved_quantity: 0, available_quantity: 0 };
                        let isLowStock = stock.available_quantity < {{ $threshold }};
                        
                        let actionBtns = `
                            <button class="btn btn-xs btn-warning btn-view-ledger" data-id="${item.id}" title="View Ledger">
                                <i class="fa fa-eye"></i>
                            </button>
                        `;

                        @if(checkUserRoles("developer"))
                        actionBtns += `
                            <button class="btn btn-xs btn-danger btn-delete-mold" data-id="${item.id}" data-size="${item.mold_name}" data-onhand="${stock.on_hand_quantity}" title="Delete"><i class="fa fa-trash"></i></button>
                        `;
                        @endif

                        let trStyle = isLowStock ? 'style="background: rgba(254, 215, 215, 0.45);"' : '';
                        let tdQtyStyle = isLowStock ? 'style="font-weight:700; color: #c53030;"' : 'style="font-weight:700;"';
                        let lowStockLabel = isLowStock ? ' <span class="label label-danger"><i class="fa fa-exclamation-triangle"></i> Low Stock</span>' : '';

                        html += `
                            <tr ${trStyle}>
                                <td><strong>${item.mold_name}</strong></td>
                                <td>${stock.on_hand_quantity}</td>
                                <td>${stock.reserved_quantity}</td>
                                <td ${tdQtyStyle}>${stock.available_quantity}</td>
                                <td>
                                    <span class="label label-${item.status === 'active' ? 'success' : 'default'}">${item.status}</span>
                                    ${lowStockLabel}
                                </td>
                                <td>${actionBtns}</td>
                            </tr>
                        `;
                    });
                }
                $('#molds-table-body').html(html);
                $('#molds-pagination').html('');
            }
        });
    }

    // Fetch Ledger (all records, no pagination)
    function loadLedger() {
        let moldId = $('#ledger-mold-filter').val();
        let customerId = $('#ledger-customer-filter').val();
        let type = $('#ledger-type-filter').val();
        let search = $('#ledger-search').val();

        $.ajax({
            url: `/admin/mold-inventory/ledger?mold_id=${moldId}&customer_id=${customerId}&type=${type}&search=${encodeURIComponent(search)}`,
            method: 'GET',
            success: function(res) {
                let rows = res.data || res;
                let html = '';

                if (customerId && res.customer_usage_total !== null && res.customer_usage_total !== undefined) {
                    $('#ledger-customer-usage-value').text(res.customer_usage_total);
                    $('#ledger-customer-usage').show();
                } else {
                    $('#ledger-customer-usage').hide();
                }

                if(rows.length === 0) {
                    html = '<tr><td colspan="10" class="text-center text-muted">No transaction logs match search criteria.</td></tr>';
                } else {
                    rows.forEach(function(item) {
                        let badgeClass = 'badge-adjustment';
                        if(item.transaction_type === 'stock_in') badgeClass = 'badge-stock-in';
                        else if(item.transaction_type === 'reservation') badgeClass = 'badge-reservation';
                        else if(item.transaction_type === 'reservation_release') badgeClass = 'badge-release';
                        else if(item.transaction_type === 'consumption') badgeClass = 'badge-consumption';

                        let user = item.user ? item.user.name : 'System';
                        let customerName = item.customer ? item.customer.company_name : '-';

                        html += `
                            <tr>
                                <td>${new Date(item.transaction_date).toLocaleString()}</td>
                                <td><strong>${item.mold ? item.mold.mold_name : 'N/A'}</strong></td>
                                <td>${customerName}</td>
                                <td><span class="badge-custom ${badgeClass}">${item.transaction_type.replace(/_/g, ' ')}</span></td>
                                <td>${item.reference_number || ''}</td>
                                <td>${item.quantity > 0 ? '+' : ''}${item.quantity}</td>
                                <td>${item.balance_before}</td>
                                <td>${item.balance_after}</td>
                                <td>${user}</td>
                                <td>${item.remarks || ''}</td>
                            </tr>
                        `;
                    });
                }
                $('#ledger-table-body').html(html);
                $('#ledger-pagination').html('');
            }
        });
    }

    // Switch to Ledger Audit Trail tab and filter by selected mold type
    $(document).on('click', '.btn-view-ledger', function() {
        let moldId = $(this).data('id');
        
        // Select the mold in filter select element
        $('#ledger-mold-filter').val(moldId);
        
        // Show/activate the Ledger tab
         $('#inventory-tabs a[href="#tab-ledger"]').tab('show');
        
        // Reload ledger with selected filter
        loadLedger(1);
    });

    // Simple Pagination Helper
    function renderPagination(res, targetSelector, callback, extraParam = '') {
        let html = '<ul class="pagination pagination-sm" style="margin:0;">';
        if(res.prev_page_url) {
            html += `<li><a href="#" data-page="${res.current_page - 1}">&laquo;</a></li>`;
        } else {
            html += `<li class="disabled"><span>&laquo;</span></li>`;
        }

        for(let i = 1; i <= res.last_page; i++) {
            if(i === res.current_page) {
                html += `<li class="active"><span>${i}</span></li>`;
            } else {
                html += `<li><a href="#" data-page="${i}">${i}</a></li>`;
            }
        }

        if(res.next_page_url) {
            html += `<li><a href="#" data-page="${res.current_page + 1}">&raquo;</a></li>`;
        } else {
            html += `<li class="disabled"><span>&raquo;</span></li>`;
        }
        html += '</ul>';

        $(targetSelector).html(html);

        $(targetSelector + ' a').off('click').on('click', function(e) {
            e.preventDefault();
            let page = $(this).data('page');
            callback(page, extraParam);
        });
    }

    // Trigger Initial Loads
    loadMolds();
    loadLedger();

    // Event Handlers for Searches
    $('#search-molds').on('keyup', function() {
        loadMolds($(this).val());
    });
    $('#btn-ledger-filter').on('click', function() {
        loadLedger();
    });
    $('#ledger-customer-filter').on('change', function() {
        loadLedger();
    });

    // Export Handlers
    $('#btn-export-csv').on('click', function() {
        let search = $('#search-molds').val() || '';
        window.location.href = "{{ route('voyager.inventory.export') }}?report_type=inventory&format=csv&search=" + encodeURIComponent(search);
    });
    $('#btn-export-pdf').on('click', function() {
        let search = $('#search-molds').val() || '';
        window.location.href = "{{ route('voyager.inventory.export') }}?report_type=inventory&format=pdf&search=" + encodeURIComponent(search);
    });

    // Form Submissions
    $('#form-create-mold').on('submit', function(e) {
        e.preventDefault();
        $.ajax({
            url: '/admin/molds',
            method: 'POST',
            data: $(this).serialize(),
            success: function(res) {
                toastr.success(res.message);
                $('#modal-create-mold').modal('hide');
                $('#form-create-mold')[0].reset();
                loadMolds();
            },
            error: function(err) {
                toastr.error(err.responseJSON.error || 'Failed to create mold.');
            }
        });
    });

    // Adjust Stock
    $('#form-adjust-stock').on('submit', function(e) {
        e.preventDefault();
        $.ajax({
            url: '/admin/mold-inventory/stock/adjust',
            method: 'POST',
            data: $(this).serialize(),
            success: function(res) {
                toastr.success(res.message);
                $('#modal-adjust-stock').modal('hide');
                $('#form-adjust-stock')[0].reset();
                loadMolds();
                loadLedger();
            },
            error: function(err) {
                toastr.error(err.responseJSON.error || 'Failed to adjust stock.');
            }
        });
    });

    // Delete Mold Confirmation Modal trigger
    $(document).on('click', '.btn-delete-mold', function() {
        let id = $(this).data('id');
        let size = $(this).data('size');
        let onhand = $(this).data('onhand');
        
        let expected = `delete mold ${size} having quantity on hand ${onhand}`;
        
        $('#delete-confirm-phrase').text(expected);
        $('#delete-confirm-input').val('');
        $('#btn-confirm-delete-action').prop('disabled', true).data('id', id).data('expected', expected);
        $('#modal-delete-confirm').modal('show');
    });

    // Match delete string validation
    $('#delete-confirm-input').on('input', function() {
        let input = $(this).val();
        let expected = $('#btn-confirm-delete-action').data('expected');
        if (input === expected) {
            $('#btn-confirm-delete-action').prop('disabled', false);
        } else {
            $('#btn-confirm-delete-action').prop('disabled', true);
        }
    });

    // Confirm Delete action
    $('#btn-confirm-delete-action').on('click', function() {
        let id = $(this).data('id');
        $.ajax({
            url: `/admin/molds/${id}`,
            method: 'DELETE',
            data: { _token: '{{ csrf_token() }}' },
            success: function(res) {
                toastr.success(res.message);
                $('#modal-delete-confirm').modal('hide');
                loadMolds();
            },
            error: function(err) {
                toastr.error(err.responseJSON.error || 'Failed to delete mold.');
            }
        });
    });

});
</script>
@endsection
