@extends('voyager::master')

@php  $expensehead=new App\Pdf(); @endphp
@can('browse', $expensehead)
    @section('page_title', 'Share & Approve')
@section('page_header')
    <style>
        .table {
            min-height: 10vh;
        }

        .progress-bar {
            position: relative;
            width: 150px;
            height: 18px;
            background-color: #5c5f60;
            border-radius: 5px;
            overflow: hidden;
        }

        .progress-bar-fill {
            height: 100%;
            width: 0%;
            transition: width 0.5s ease-in-out;
        }

        .progress-bar-text {
            position: absolute;
            width: 100%;
            top: 0;
            text-align: center;
            line-height: 18px;
            color: #fff;
            font-weight: bold;
        }

        .tooltips {
            position: relative;
            color: red;
            font-weight: bold;
            font-style: italic;
        }

        .tooltips .tooltiptext {
            visibility: hidden;
            width: 400px;
            background-color: #555;
            color: #fff;
            text-align: center;
            border-radius: 6px;
            padding: 5px 0;
            position: absolute;
            z-index: 1;
            top: 100%;
            right: 50%;
            margin-left: -60px;
        }

        .tooltips:hover .tooltiptext {
            visibility: visible;
        }

        .custom-loader {
            position: relative;
        }

        .loader {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            border: 6px solid #22a7f0;
            border-top: 6px solid #262d33;
            border-radius: 50%;
            width: 60px;
            height: 60px;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }

        .pdfFileVersionBtn {
            background-color: #f44336;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 4px;
            font-size: 16px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .tab-link {
            color: #333;
            font-weight: bold;
            text-decoration: none;
            padding: 10px;
            border-radius: 5px;
        }

        .tab-link .badge {
            background-color: #ccc;
            color: #fff;
            padding: 2px 5px;
            margin-left: 5px;
        }

        .filter-select {
            color: #38b0f1;
            font-weight: bold;
            width: 154px;
            height: 36px;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
        }

        .modal-footer {
            justify-content: flex-end;
        }

        .start-button {
            background: linear-gradient(45deg, #4CAF50, #66BB6A);
        }

        .start-button:hover {
            background: linear-gradient(45deg, #66BB6A, #81C784);
        }

        .hold-button {
            background: linear-gradient(45deg, #FF9800, #FFB74D);
        }

        .hold-button:hover {
            background: linear-gradient(45deg, #FFB74D, #FFCC02);
        }

        .resume-button {
            background: linear-gradient(45deg, #2196F3, #64B5F6);
        }

        .resume-button:hover {
            background: linear-gradient(45deg, #64B5F6, #90CAF9);
        }

        .complete-button {
            background: linear-gradient(45deg, #9C27B0, #BA68C8);
        }

        .complete-button:hover {
            background: linear-gradient(45deg, #BA68C8, #CE93D8);
        }

        /* Compact Button Row */
        .compact-buttons {
            display: flex;
            justify-content: center;
            gap: 5px;
            /*flex-wrap: wrap;*/
        }

        .compact-button {
            padding: 8px 12px;
            border: none;
            border-radius: 50px;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            color: white;
        }

        .compact-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
        }

        /* Beautiful Status Badges */
        .status-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
            transition: all 0.3s ease;
            min-width: 80px;
        }

        .status-badge:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
        }

        .status-badge.status-pending {
            background: linear-gradient(135deg, #ffa726 0%, #fb8c00 100%);
            color: #fff;
        }

        .status-badge.status-approved {
            background: linear-gradient(135deg, #66bb6a 0%, #43a047 100%);
            color: #fff;
        }

        .status-badge.status-rejected {
            background: linear-gradient(135deg, #ef5350 0%, #e53935 100%);
            color: #fff;
        }

        .status-badge.status-canceled {
            background: linear-gradient(135deg, #ef5350 0%, #e53935 100%);
            color: #fff;
        }

        .status-badge.status-revision {
            background: linear-gradient(135deg, #ab47bc 0%, #8e24aa 100%);
            color: #fff;
            cursor: pointer;
        }

        .status-badge.status-working {
            background: linear-gradient(135deg, #007bff 0%, #22A7F0 100%);
            color: #fff;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {

            0%,
            100% {
                opacity: 1;
            }

            50% {
                opacity: 0.8;
            }
        }

        .status-badge i {
            margin-right: 6px;
            font-size: 11px;
        }

        /* Beautiful Status Dropdown */
        .status-action-dropdown {
            margin-top: 10px;
            width: 100%;
        }

        .status-action-dropdown select.changestatus {
            width: 100%;
            padding: 8px 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            background: linear-gradient(to bottom, #ffffff 0%, #f9f9f9 100%);
            color: #333;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .status-action-dropdown select.changestatus:hover {
            border-color: #007bff;
            box-shadow: 0 4px 8px rgba(0, 123, 255, 0.15);
            transform: translateY(-1px);
        }

        .status-action-dropdown select.changestatus:focus {
            outline: none;
            border-color: #007bff;
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
        }

        .status-action-dropdown select.changestatus option {
            padding: 10px;
            background: #fff;
            color: #333;
        }

        /* Status Column Container */
        .status-column {
            padding: 12px 8px;
            vertical-align: middle;
        }

        .status-wrapper {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
        }

        /* Tooltip Enhancement */
        .tooltips {
            cursor: pointer;
        }

        .tooltips .tooltiptext {
            visibility: hidden;
            width: 350px;
            height: fit-content;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
            text-align: left;
            border-radius: 8px;
            padding: 12px 16px;
            position: absolute;
            z-index: 1000;
            bottom: 125%;
            left: 50%;
            margin-left: -175px;
            opacity: 0;
            transition: opacity 0.3s, visibility 0.3s;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
        }

        .tooltips .tooltiptext::after {
            content: "";
            position: absolute;
            top: 100%;
            left: 50%;
            margin-left: -5px;
            border-width: 5px;
            border-style: solid;
            border-color: #764ba2 transparent transparent transparent;
        }

        .tooltips:hover .tooltiptext {
            visibility: visible;
            opacity: 1;
        }

        .data-tab-heading.active>a:hover {
            cursor: pointer !important;
        }
    </style>

    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-6" style="margin-bottom: 0px">
                <p class="page-title">
                    <i class="voyager-upload"></i>
                    Share & Approve
                </p>
                @if (checkUserRoles('admin', 'sales'))
                    <a href="{{ url('admin/pending-dielines/create') }}" class="btn btn-success btn-add-new"
                        style="box-shadow: 0px 2px 4px rgba(0, 0, 0, 0.25);">
                        <i class="voyager-plus"></i> <span>Dieline Request</span>
                    </a>
                @endif

                @if (checkUserRoles('admin', 'sales', 'design-manager'))
                    <a href="{{ url('admin/pending-designs/create') }}" class="btn btn-success btn-add-new"
                        style="box-shadow: 0px 2px 4px rgba(0, 0, 0, 0.25);">
                        <i class="voyager-plus"></i> <span>Design Request</span>
                    </a>
                @endif

            </div>
            <div class="col-md-6" style="margin-bottom: 0px">

                @if ($message = Session::get('info'))
                    <div class="alert alert-success alert-block" style="opacity: 0.7">
                        <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">
                            ×
                        </button>
                        <strong>{{ $message }}</strong>
                    </div>
                @endif

                @if ($message = Session::get('danger'))
                    <div class="alert alert-danger alert-block" style="opacity: 0.7">
                        <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">
                            ×
                        </button>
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
                <div class="panel panel-bordered" style="border-radius: 10px">
                    <div class="panel-body" style="padding-top: 5px;padding-bottom: 5px;">
                        @include('vendor.voyager.filters')
                    </div>
                    <div class="panel-body">
                        <ul class="nav nav-tabs" id="myTab"
                            style="display: flex; justify-content: center; background-color: #f1f1f1; padding: 10px;border-radius: 25px;box-shadow: 0px 2px 4px rgba(0, 0, 0, 0.25)">
                            @foreach ($tabs as $key => $tab)
                                <li class="tab-filter" data-tab="{{ $key }}" style="margin-right: 10px;">
                                    <a data-toggle="tab" href="#pak{{ $key }}"
                                        style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">{{ $tab }}
                                        <span class="counter"
                                            style="background-color: #ccc; color: #fff; padding: 2px 5px; margin-left: 5px;"></span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                        <div class="table-responsive">
                            <table id="customersTable" class="table table-hover">
                                <thead>
                                    <tr>
                                        @foreach ($columns as $key => $column)
                                            <th data-key="{{ $key }}">
                                                {{ $column }}
                                            </th>
                                        @endforeach
                                        <th data-key="actions" class="actions text-right">
                                            {{ __('voyager::generic.actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="custom-style-select"></tbody>

                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- DocuSeal email -->
    <div class="modal fade" id="docusealEmailModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="docusealEmailForm" method="post">
                    @csrf
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                        <h4 class="modal-title">Send proof to DocuSeal</h4>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="signer_email" class="form-control" required maxlength="180" placeholder="name@email.com" autocomplete="email">
                        </div>
                        <div class="form-group">
                            <label>Name</label>
                            <input type="text" name="signer_name" class="form-control" maxlength="120" placeholder="Signer name">
                        </div>
                        <div id="docusealEmailResult" class="alert" style="display:none;"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success" id="docusealEmailSubmit">Send email</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Approve Artwork Modal -->
    <div class="modal fade" id="approvePdfModal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <h4 class="modal-title alert alert-success">Approve Artwork</h4>
                </div>
                <form id="approvePdfModalForm" method="post">
                    @csrf
                    <div class="modal-body d-flex justify-content-end gap-10">
                        <div id="fire" class="fire" data-dir="pdfs">
                            <div class="col-md-6">
                                <label for="name" class="font-weight-bold">Proof: <span class="color">*</span></label>
                            </div>
                            <div class="col-sm-12 d-flex position-relative">
                                <input type="file" accept="image/*" class="imageInput firebase-upload-file" />
                                <!-- Paste input field (like WhatsApp) -->
                                <input type="text" class="form-control file-text-input"
                                    placeholder="Or paste image here (Ctrl+V or Cmd+V)" style="margin-top: 5px;"
                                    autocomplete="off">
                                <progress style="width: 100%; margin-top: 5px;" value="0" max="100"
                                    id="progressBar"></progress>
                                <input type="hidden" name="proof" class="image-url-input" />
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer d-flex justify-content-end gap-10">
                        <button type="button" class="btn btn-success approve-pdf-button">Approve</button>
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Download File Modal -->
    <div class="modal fade" id="downloadFileModal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true"></span>
                    </button>
                    <h4 class="modal-title alert alert-danger">Download File Version</h4>
                </div>
                <div class="modal-body">
                    <div id="downloadButtonsV"></div>
                </div>
                <div class="modal-footer d-flex justify-content-end gap-10">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Revision Modal -->
    <div class="modal fade" id="revisionModal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true"></span>
                    </button>
                    <h4 class="modal-title alert alert-warning">Revision</h4>
                </div>
                <form id="revisionModalForm" method="post">
                    @csrf
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Comment</label>
                            <textarea class="form-control" name="revision"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer d-flex justify-content-end gap-10">
                        <button type="button" class="btn btn-warning revision-pdf-button">Revision</button>
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Spell Check Logs Modal -->
    <div class="modal fade" id="spellCheckLogsModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header" style="background-color: #17a2b8; color: white;">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"
                        style="color: white;">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <h4 class="modal-title">
                        <i class="voyager-eye"></i> Spell Check Logs - <span id="modal-artwork-serial"></span>
                    </h4>
                </div>
                <div class="modal-body" style="max-height: 70vh; overflow-y: auto;">
                    <div id="spell-logs-loader" class="text-center" style="display: none;">
                        <i class="fa fa-spinner fa-spin fa-3x"></i>
                        <p>Loading logs...</p>
                    </div>
                    <div id="spell-logs-content">
                        <!-- Logs will be loaded here -->
                    </div>
                </div>
                <div class="modal-footer">
                    <a href="#" id="spell-checker-link" class="btn btn-success" target="_blank">
                        <i class="voyager-play"></i> Run Spell Check
                    </a>
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    @include('vendor.voyager.pdf.keyword-scan')
    <input type="hidden" id="isDeveloper" value="{{ checkUserRoles('developer') ? 1 : 0 }}">
@endsection
@else
@include('vendor.voyager.errors.authenticate_error')

@endcan

@section('javascript')
<script>
    const activeTabKey = getUrlPrefix() + '_tab';
    const isDeveloper = document.getElementById("isDeveloper").value === "1";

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
    // Function to show error row in table
    function showErrorRow(xhr, error, thrown) {
        // Stop DataTables processing
        if (typeof dataTable !== 'undefined' && dataTable) {
            dataTable.processing = false;
        }

        // Re-enable all tabs on error
        $(".tab-filter").removeClass("disabled").css({
            'pointer-events': 'auto',
            'opacity': '1',
            'cursor': 'pointer'
        });

        // Clear tbody first
        const tbody = $('#customersTable tbody');
        tbody.empty();

        // Show error row in table
        let errorMessage = 'Unknown error occurred';
        if (!xhr || xhr.status === 0) {
            errorMessage = 'Network error. Please check your connection.';
        } else if (xhr.status >= 400 && xhr.status < 500) {
            errorMessage = `Client Error ${xhr.status}: ${xhr.statusText || error || 'Bad Request'}`;
        } else if (xhr.status >= 500) {
            errorMessage = `Server Error ${xhr.status}: ${xhr.statusText || error || 'Internal Server Error'}`;
        } else {
            errorMessage = `Error ${xhr.status}: ${xhr.statusText || error || thrown || 'Unknown error'}`;
        }

        // Get column count dynamically
        const columnCount = $('#customersTable thead th').length;

        const errorRow = `<tr class="error-row" style="background-color: #f8d7da !important;">
        <td colspan="${columnCount}" style="text-align: center; padding: 20px; color: #dc3545; background-color: #f8d7da; border: 1px solid #f5c6cb;">
            <i class="voyager-warning" style="font-size: 24px; margin-right: 10px;"></i>
            <strong>Error loading data:</strong> ${errorMessage}
            <br>
            <small style="color: #721c24; margin-top: 5px; display: block;">
                Please try refreshing the page or contact support if the issue persists.
            </small>
        </td>
    </tr>`;

        tbody.html(errorRow);
    }

    // Initialize DataTable
    function initializeDataTable() {
        console.log('Starting DataTable initialization...');

        const urlParams = new URLSearchParams(window.location.search);
        const urlParamsArray = [];
        urlParams.forEach((value, key) => {
            urlParamsArray.push(`${key}=${value}`);
        });
        const url = `/admin/pdfs/get/data-table?${urlParams.toString()}`;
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
                        d.tab = localStorage.getItem(activeTabKey) || $('.tab-filter.active').data('tab') ||
                            'all';

                        // Get filter values from localStorage, fallback to input values if not in localStorage
                        d.date_filter = localStorage.getItem(activeTabKey + 'date_filter') || $(
                            '#date_filter').val() || '';
                        if (d.date_filter === 'custom') {
                            d.from_date = localStorage.getItem(activeTabKey + 'custom_from_date');
                            d.to_date = localStorage.getItem(activeTabKey + 'custom_to_date');
                        }
                        d.customer_filter = localStorage.getItem(activeTabKey + 'customer_filter') || $(
                            '#customer_filter')?.val() || 'all';
                        d.sale_rep_filter = localStorage.getItem(activeTabKey + 'representative_filter') ||
                            $('#representative_filter')?.val() || 'all';
                        d.designer_filter = localStorage.getItem(activeTabKey + 'designer_filter') ||
                            $('#designer_filter')?.val() || 'all';
                        d.design_type_filter = localStorage.getItem(activeTabKey + 'design_type_filter') ||
                            $('#design_type_filter')?.val() || 'all';
                        d.product_filter = localStorage.getItem(activeTabKey + 'products_filter') || 'all';
                        d.type_filter = localStorage.getItem(activeTabKey + 'type_filter') || 'all';
                        d.hide_testing = localStorage.getItem(activeTabKey + 'hide_testing_filter') || '0';

                        // Prevent search if length < 3
                        if (d.search && d.search.value && d.search.value.trim().length < 3) {
                            d.search.value = '';
                        }
                        const searchWithRefNo = document.getElementById("ref_no_search");
                        if(searchWithRefNo && searchWithRefNo.value.trim().length > 0){
                            d.search.value = searchWithRefNo.value;
                            d.searchWithRefNo = 1;
                        }
                    },
                    dataSrc: function(json) {
                        // This handles successful responses
                        if (json && json.data) {
                            return json.data;
                        }
                        return [];
                    },
                    xhr: function() {
                        const xhr = new window.XMLHttpRequest();
                        const originalXhr = xhr;
                        xhr.addEventListener('readystatechange', function() {
                            if (xhr.readyState === 4 && xhr.status !== 200) {
                                setTimeout(function() {
                                    showErrorRow(originalXhr);
                                }, 100);
                            }
                        });
                        return xhr;
                    },
                    error: function(xhr, error, thrown) {
                        console.error('DataTable AJAX Error:', error, thrown);
                        console.error('Response:', xhr.responseText);
                        console.error('Status:', xhr.status);
                        setTimeout(function() {
                            showErrorRow(xhr, error, thrown);
                        }, 100);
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
                    emptyTable: "No Designs found",
                    info: "Showing _START_ to _END_ of _TOTAL_ Designs",
                    infoEmpty: "Showing 0 to 0 of 0 Designs",
                    infoFiltered: "(filtered from _MAX_ total Designs)",
                    lengthMenu: "Show _MENU_ Designs per page",
                    search: "Search:",
                    zeroRecords: "No matching Designs found"
                },
                // Clear table when processing starts
                preDrawCallback: function(settings) {
                    // Clear table when processing starts
                    if (settings.bProcessing || settings.ajax) {
                        $('#customersTable tbody').empty();
                    }
                },
                drawCallback: function(settings) {
                    // Re-enable all tabs after data is loaded
                    $(".tab-filter").removeClass("disabled").css({
                        'pointer-events': 'auto',
                        'opacity': '1',
                        'cursor': 'pointer'
                    });
                    const activeTab = localStorage.getItem(activeTabKey) ?? 'all';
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
                            const count = overAllCounts[tabData] ?? 0;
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
        const searchWithRefNo = document.getElementById("ref_no_search");
        if(searchWithRefNo){
            searchWithRefNo.value = "";
        }
        refreshTable();
    });




    // Handle Spell Check Logs Modal
    $(document).on('click', '.view-spell-logs', function() {
        const artworkId = $(this).data('artwork-id');
        const artworkSerial = $(this).data('artwork-serial');

        console.log('Loading spell check logs for:', {
            artworkId,
            artworkSerial
        });

        $('#modal-artwork-serial').text(artworkSerial);
        $('#spell-checker-link').attr('href',
            `/admin/spell-checkers?artwork_ref=${artworkSerial}&id=${artworkId}`);

        // Show loader
        $('#spell-logs-loader').show();
        $('#spell-logs-content').html('');

        const ajaxUrl = `/admin/pdfs/${artworkId}/spell-check-logs`;
        console.log('AJAX URL:', ajaxUrl);

        // Load logs via AJAX
        $.ajax({
            url: ajaxUrl,
            type: 'GET',
            data: {
                artwork_id: artworkId,
                artwork_ref: artworkSerial
            },
            success: function(response) {
                console.log('Spell check logs response:', response);
                $('#spell-logs-loader').hide();
                if (response.success) {
                    if (response.logs && response.logs.length > 0) {
                        let html = `
                            <div class="alert alert-info">
                                <strong>Total Spell Checks:</strong> ${response.total_count}
                            </div>
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped">
                                    <thead style="background-color: #17a2b8; color: white;">
                                        <tr>
                                            <th>#</th>
                                            <th>Date & Time</th>
                                            <th>Status</th>
                                            <th>Words</th>
                                            <th>Spell Errors</th>
                                            <th>Grammar Errors</th>
                                            <th>Sentences</th>
                                            <th>User</th>
                                            <th>IP Address</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                        `;

                        response.logs.forEach(function(log, index) {
                            const statusBadge = log.status === 'success' ?
                                '<span class="badge badge-success">Success</span>' :
                                '<span class="badge badge-danger">Error</span>';

                            const userInfo = log.user ? log.user.name : 'Guest';
                            const extractedTextPreview = log.extracted_text ?
                                (log.extracted_text.length > 50 ? log.extracted_text
                                    .substring(0, 50) + '...' : log.extracted_text) :
                                'N/A';

                            html += `
                                <tr>
                                    <td>${index + 1}</td>
                                    <td>${log.created_at_formatted}</td>
                                    <td>${statusBadge}</td>
                                    <td>${log.words_count || 0}</td>
                                    <td><span class="badge badge-warning">${log.spell_errors_count || 0}</span></td>
                                    <td><span class="badge badge-danger">${log.grammar_errors_count || 0}</span></td>
                                    <td>${log.sentences_count || 0}</td>
                                    <td>${userInfo}</td>
                                    <td><small>${log.ip_address || 'N/A'}</small></td>
                                    <td>
                                        <a href="/admin/pdfs/spell-check-logs/${log.id}/details" 
                                           class="btn btn-sm btn-info" 
                                           target="_blank">
                                            <i class="voyager-eye"></i> Details
                                        </a>
                                    </td>
                                </tr>
                            `;
                        });

                        html += `
                                    </tbody>
                                </table>
                            </div>
                        `;

                        $('#spell-logs-content').html(html);
                    } else {
                        $('#spell-logs-content').html(`
                                <div class="alert alert-warning text-center">
                                    <i class="voyager-info-circled"></i> No spell check logs found for this artwork.
                                    ${response.message ? '<br><small>' + response.message + '</small>' : ''}
                                </div>
                            `);
                    }
                } else {
                    $('#spell-logs-content').html(`
                            <div class="alert alert-danger text-center">
                                <i class="voyager-error"></i> ${response.message || 'Error loading logs. Please try again.'}
                            </div>
                        `);
                }
            },
            error: function(xhr, status, error) {
                console.error('Spell check logs error:', {
                    xhr,
                    status,
                    error,
                    response: xhr.responseJSON
                });
                $('#spell-logs-loader').hide();
                let errorMessage = 'Error loading logs. Please try again.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                } else if (xhr.status === 404) {
                    errorMessage =
                        'Route not found. Please check if the route is properly configured.';
                } else if (xhr.status === 500) {
                    errorMessage = 'Server error. Please check server logs.';
                }
                $('#spell-logs-content').html(`
                        <div class="alert alert-danger text-center">
                            <i class="voyager-error"></i> ${errorMessage}
                            <br><small>Status: ${xhr.status} | Error: ${error}</small>
                            ${xhr.responseJSON && xhr.responseJSON.message ? '<br><small>Details: ' + xhr.responseJSON.message + '</small>' : ''}
                        </div>
                    `);
            }
        });
    });

    $(document).on('change', '.changestatus', handleChangeStatus);

    $(document).on('click', '.compact-button', function(e) {
        const button = e.currentTarget
        const icon = button.querySelector('i');
        const originalClass = icon.className;
        icon.className = 'fas fa-spinner fa-spin';
        const serial = button.closest(".compact-buttons").getAttribute("data-serial")
        console.log("serial", serial)
        const status = button.title.toLowerCase()
        console.log("status", status)
        $.ajax({
            url: `/admin/pdfs/${serial}/change-job-status/${status}`,
            type: 'post',
            success: function(response) {
                console.log("response", response)
                if (response.status === "success") {
                    toastr.success(response.message)
                } else {
                    toastr.error(response.message)
                }
                refreshTable()
            },
            error: function() {}
        })
        setTimeout(() => {
            icon.className = originalClass;
        }, 1000);
    });



    function handleChangeStatus() {
        const selection = $(this).find('option:selected');


        const request = $(selection).attr("data-request")
        const isRequestFor = request === "1" ? 1 : 0
        var resourceId = selection.data('id');
        var newStatus = $(this).val();

        if (newStatus === "") {
            alert("Please Select Status");
        } else {
            let goOn
            let comments = ""
            const askReason = this.classList.contains("ask-reason")
            if (askReason) {
                comments = prompt("Enter Reason")
                goOn = comments !== null
            } else {
                goOn = confirm("Are you sure you want to proceed?")
            }
            let data = {
                status: newStatus,
                isRequestFor: isRequestFor,
                comments: comments
            }
            const design_status = selection.data('design_status');
            if (design_status) {
                data = {
                    ...data,
                    design_status: design_status
                }
            }
            if (goOn) {
                $.ajax({
                    url: `/admin/pdfs/${resourceId}/change-status`,
                    type: 'post',
                    data: data,
                    success: function(response) {
                        console.log("response", response)
                        if (response.status === "success") {
                            toastr.success(response.message)
                        } else {
                            toastr.error(response.message)
                        }
                        refreshTable()
                    },
                    error: function() {}
                });
            }
        }

    }

    $(document).on('click', '.docuseal-send-proof', function (e) {
        e.preventDefault();
        e.stopPropagation();
        const button = $(this);
        const form = $('#docusealEmailForm');
        form.attr('action', button.data('url'));
        form.find('[name="signer_email"]').val(button.data('email') || '');
        form.find('[name="signer_name"]').val(button.data('name') || '');
        $('#docusealEmailModal').modal('show');
        setTimeout(function () {
            form.find('[name="signer_email"]').trigger('focus');
        }, 200);
    });

    $('#docusealEmailForm').on('submit', function (e) {
        e.preventDefault();
        const form = $(this);
        const button = $('#docusealEmailSubmit');
        const result = $('#docusealEmailResult');
        button.prop('disabled', true).text('Sending...');
        result.hide();
        $.ajax({
            url: form.attr('action'),
            type: 'POST',
            data: form.serialize(),
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            success: function (response) {
                result.removeClass('alert-danger').addClass('alert-success').text(response.message || 'Email sent.').show();
                if (window.toastr) {
                    toastr.success(response.message || 'Email sent.');
                }
            },
            error: function (xhr) {
                let message = 'Email was not sent.';
                if (xhr.responseJSON) {
                    message = xhr.responseJSON.message
                        || (xhr.responseJSON.errors && Object.values(xhr.responseJSON.errors)[0][0])
                        || message;
                }
                result.removeClass('alert-success').addClass('alert-danger').text(message).show();
                if (window.toastr) {
                    toastr.error(message);
                }
            },
            complete: function () {
                button.prop('disabled', false).text('Send email');
            }
        });
    });

    $(document).on('click', '.approveArtwork', function() {
        const url = $(this).data("url");
        $("#approvePdfModalForm").attr('action', url);
    });

    $(document).on('click', '.approve-pdf-button', function(e) {
        e.preventDefault();
        const submitBtn = $(this);
        const form = $(this).closest('form');
        const originalText = submitBtn.text();
        const actionUrl = form.attr('action');

        // Validate proof field
        const proof = form.find('input[name="proof"]').val();
        if (!proof && !isDeveloper) {
            toastr.error('Please upload or paste a proof image');
            return;
        }

        // Disable submit button and show loading
        submitBtn.prop('disabled', true).text('Processing...');

        $.ajax({
            url: actionUrl,
            method: 'POST',
            data: form.serialize(),
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            success: function(response) {
                if (response.status === 'success') {
                    toastr.success(response.message || 'Artwork Approved Successfully');
                    $('#approvePdfModal').modal('hide');
                    form[0].reset();
                    form.find('.image-url-input').val('');
                    form.find('.file-text-input').val('');

                    // Reload DataTable if it exists
                    if (typeof dataTable !== 'undefined' && dataTable) {
                        refreshTable()
                    }
                } else {
                    toastr.error(response.message || 'Failed to approve artwork');
                }
            },
            error: function(xhr) {
                let errorMessage = 'An error occurred while approving artwork';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                } else if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                    errorMessage = Object.values(xhr.responseJSON.errors).flat().join(', ');
                }
                toastr.error(errorMessage);
            },
            complete: function() {
                submitBtn.prop('disabled', false).text(originalText);
            }
        });
    });

    // AJAX form submission for Revision Modal
    $(document).on('click', '.revision-pdf-button', function(e) {
        e.preventDefault();
        const submitBtn = $(this);
        const form = $(this).closest('form');
        const originalText = submitBtn.text();
        const actionUrl = form.attr('action');

        // Validate revision comment
        const revision = form.find('textarea[name="revision"]').val();
        if (!revision || !revision.trim()) {
            toastr.error('Please enter a revision comment');
            return;
        }

        // Disable submit button and show loading
        submitBtn.prop('disabled', true).text('Processing...');

        $.ajax({
            url: actionUrl,
            method: 'POST',
            data: form.serialize(),
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            success: function(response) {
                if (response.status === 'success') {
                    toastr.success(response.message || 'Revision Requested Successfully');
                    $('#revisionModal').modal('hide');
                    form[0].reset();

                    // Reload DataTable if it exists
                    if (typeof dataTable !== 'undefined' && dataTable) {
                        refreshTable()
                    }
                } else {
                    toastr.error(response.message || 'Failed to submit revision');
                }
            },
            error: function(xhr) {
                let errorMessage = 'An error occurred while submitting revision';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                } else if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                    errorMessage = Object.values(xhr.responseJSON.errors).flat().join(', ');
                }
                toastr.error(errorMessage);
            },
            complete: function() {
                submitBtn.prop('disabled', false).text(originalText);
            }
        });
    });




    // Designer Inline Edit Functionality
    $(document).on('click', '.designer-display', function(e) {
        e.stopPropagation();
        const $editable = $(this).closest('.designer-editable');
        const $display = $editable.find('.designer-display');
        const $select = $editable.find('.designer-select');

        // Hide display, show select
        $display.hide();
        $select.show().focus();
    });

    // Handle designer select change
    $(document).on('change', '.designer-select', function(e) {
        e.stopPropagation();
        const $select = $(this);
        const $editable = $select.closest('.designer-editable');
        const $display = $editable.find('.designer-display');
        const serial = $editable.data('serial');
        const designerId = $select.val();
        const designerName = $select.find('option:selected').text();

        if (!designerId) {
            // If no designer selected, show display again
            $select.hide();
            $display.show();
            return;
        }

        // Show loading state
        $select.prop('disabled', true);
        $select.css('opacity', '0.6');

        // Update designer via AJAX
        $.ajax({
            url: `/admin/pdf/update-designer?serial=${serial}&status=${designerId}`,
            method: 'GET',
            headers: {
                'Content-Type': 'application/json',
            },
            success: function(response) {
                if (response.data) {
                    // Update the display with new designer name
                    $display.find('.designer-name-text').text(designerName);
                    $editable.data('designer-id', designerId);

                    // Hide select, show display
                    $select.hide();
                    $display.show();

                    toastr.success(response.message || 'Designer updated successfully!');

                    // Reload DataTable to refresh data
                    if (dataTable) {
                        refreshTable()
                    }
                } else {
                    toastr.error(response.message || 'Failed to update designer');
                    $select.prop('disabled', false);
                    $select.css('opacity', '1');
                }
            },
            error: function(xhr, status, error) {
                console.error('Error updating designer:', error);
                toastr.error('An error occurred while updating the designer');
                $select.prop('disabled', false);
                $select.css('opacity', '1');
            }
        });
    });

    // Close select when clicking outside
    $(document).on('click', function(e) {
        if (!$(e.target).closest('.designer-editable').length) {
            $('.designer-select').each(function() {
                const $select = $(this);
                if ($select.is(':visible')) {
                    const $editable = $select.closest('.designer-editable');
                    const $display = $editable.find('.designer-display');
                    // Reset to original value
                    const originalDesignerId = $editable.data('designer-id');
                    $select.val(originalDesignerId);
                    $select.hide();
                    $display.show();
                }
            });
        }

        if (!$(e.target).closest('.status-editable').length) {
            $('.status-select').each(function() {
                const $select = $(this);
                if ($select.is(':visible')) {
                    const $editable = $select.closest('.status-editable');
                    const $display = $editable.find('.status-display');
                    // Reset to original value
                    const originalStatusId = $editable.data('status-id');
                    $select.val(originalStatusId);
                    $select.hide();
                    $display.show();
                }
            });
        }
    });


    function handelDownloadFile(button) {
        const downloadButtonsV = document.getElementById("downloadButtonsV")
        const serial = button.getAttribute("data-serial")
        const count = button.getAttribute("data-count")
        let html = '<div class="row">'
        for (let i = 1; i <= count; i++) {
            html +=
                `<div class="col-md-4" style="display: flex;justify-content: center"><button type="button" class="pdfFileVersionBtn" data-serial="${serial}-${i}">File (V${i})</button></div>`
        }
        html += "</div>"
        downloadButtonsV.innerHTML = html
    }


    function handelRevisionModal(button) {
        const revisionModal = document.getElementById("revisionModal")
        const serial = button.getAttribute("data-serial")
        const form = revisionModal.querySelector("form")
        form.action = `${baseURL}/admin/pdfs/${serial}/revision`
    }

    // Reset forms when modals are closed
    $('#approvePdfModal').on('hidden.bs.modal', function() {
        const form = $('#approvePdfModalForm');
        form[0].reset();
        form.find('.image-url-input').val('');
        form.find('.file-text-input').val('');
        form.find('button[type="submit"]').prop('disabled', false).text('Approve');
    });

    $('#revisionModal').on('hidden.bs.modal', function() {
        const form = $('#revisionModalForm');
        form[0].reset();
        form.find('button[type="submit"]').prop('disabled', false).text('Revision');
    });
</script>
@stop
