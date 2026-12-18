@extends('voyager::master')

@php  $expensehead=new App\Pdf(); @endphp
@can('browse', $expensehead)

    @section('page_header')
        <style>
            .table {
                min-height: 10vh;
            }
        </style>

        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-6" style="margin-bottom: 0px">
                    <p class="page-title">
                        <i class="voyager-upload"></i>
                        Dieline
                    </p>
                    @if (Auth::user()->hasRole('sales') || Auth::user()->hasRole('admin'))
                        <a href="{{ url('admin/pending-dielines/create') }}" class="btn btn-success btn-add-new"
                            style="box-shadow: 0px 2px 4px rgba(0, 0, 0, 0.25);">
                            <i class="voyager-plus"></i> <span>Request Dieline</span>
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

        <div class="modal fade" id="approvePdfModal">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true"></span></button>
                        <h4 class="modal-title alert alert-success">
                            Approve Dieline
                        </h4>
                    </div>
                    <form id="approvePdfModalForm" method="post">
                        @csrf
                        <input type="hidden" name="is_dieline" value="yes">
                        <div class="modal-body" style="display:flex;gap:10px;margin-top: -24px">
                            <div style="padding: 0px ;margin-bottom: 0px;" class=" fire" id="fire" data-dir="dieline">
                                <div class="col-md-12 ">

                                    <label class="font-weight-bold" for="name">Approve Image:<span
                                            class="color">*</span></label>
                                </div>

                                <div class="col-sm-12" style="    display: flex;position: relative;">
                                    <div>
                                        <input type='file' accept="image/*" class='imageInput firebase-upload-file'>
                                        <input type="text" class="form-control file-text-input"
                                            placeholder="Or paste image here (Ctrl+V or Cmd+V)" autocomplete="off">
                                        <progress style="width: 100%; margin-top: 5px;" value='0' max='100'
                                            id='progressBar'></progress>
                                    </div>
                                    <input type='hidden' class='image-url-input' name="proof">
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer" style="display:flex;justify-content: end;gap:10px">
                            <button type="submit" class="btn btn-success">Approve
                            </button>
                            <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close
                            </button>

                        </div>
                    </form>
                </div>
            </div>
            <!-- /.modal-dialog -->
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
            const url = `/admin/pending-dielines/get/data-table?${urlParams.toString()}`;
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
                            d.product_filter = localStorage.getItem(activeTabKey + 'products_filter') ||
                                $('#products_filter')?.val() || 'all';
                            d.hide_testing = localStorage.getItem(activeTabKey + 'hide_testing_filter') || '0';

                            // Prevent search if length < 3
                            if (d.search && d.search.value && d.search.value.trim().length < 3) {
                                d.search.value = '';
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
                        emptyTable: "No Dieline found",
                        info: "Showing _START_ to _END_ of _TOTAL_ Dieline",
                        infoEmpty: "Showing 0 to 0 of 0 Dieline",
                        infoFiltered: "(filtered from _MAX_ total Dieline)",
                        lengthMenu: "Show _MENU_ Dieline per page",
                        search: "Search:",
                        zeroRecords: "No matching Dieline found"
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
            refreshTable();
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
                            dataTable.ajax.reload(null, false);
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

        // Reinitialize designer edit handlers after DataTable draw
        if (typeof dataTable !== 'undefined') {
            // This will be called after DataTable is initialized in drawCallback
        }

        // Status Inline Edit Functionality
        $(document).on('click', '.status-display', function(e) {
            e.stopPropagation();
            const $editable = $(this).closest('.status-editable');
            if (!$editable.length) return;

            const $display = $editable.find('.status-display');
            const $select = $editable.find('.status-select');

            // Hide display, show select
            $display.hide();
            $select.show().focus();
        });

        // Handle status select change
        $(document).on('change', '.status-select', function(e) {
            e.stopPropagation();
            const $select = $(this);
            const $editable = $select.closest('.status-editable');
            const $display = $editable.find('.status-display');
            const serial = $editable.data('serial');
            const statusId = $select.val();
            const selectedOption = $select.find('option:selected');
            const statusText = selectedOption.text();
            const requiresComment = selectedOption.data('check') === 'comment';

            if (!statusId) {
                // If no status selected, show display again
                $select.hide();
                $display.show();
                return;
            }

            // Check if comments are required
            if (requiresComment) {
                const comments = prompt('Please enter comments (required):');
                if (!comments || comments.trim() === '') {
                    toastr.error('Comments are required to proceed.');
                    // Reset to original value
                    const originalStatusId = $editable.data('status-id');
                    $select.val(originalStatusId);
                    $select.hide();
                    $display.show();
                    return;
                }
                updateStatus(serial, statusId, comments, $editable, $select, $display, statusText);
            } else {
                if (confirm("Are you sure you want to proceed?")) {
                    updateStatus(serial, statusId, '', $editable, $select, $display, statusText);
                } else {
                    // Reset to original value
                    const originalStatusId = $editable.data('status-id');
                    $select.val(originalStatusId);
                    $select.hide();
                    $display.show();
                }
            }
        });

        $('#approvePdfModal').on('hidden.bs.modal', function() {
            const form = $('#approvePdfModalForm');
            form[0].reset();
            form.find('.image-url-input').val('');
            form.find('.file-text-input').val('');
            form.find('button[type="submit"]').prop('disabled', false).text('Approve');
        });

        $(document).on('click', '.approveArtwork', function() {
            const url = $(this).data("url");
            $("#approvePdfModalForm").attr('action', url);
        });

        function updateStatus(serial, statusId, comments, $editable, $select, $display, statusText) {
            // Show loading state
            $select.prop('disabled', true);
            $select.css('opacity', '0.6');

            // Prepare data
            const data = {
                _token: csrfToken,
                status: statusId
            };

            if (comments) {
                data.comments = comments;
            }

            // Update status via AJAX
            $.ajax({
                url: `${baseURL}/admin/pending-dielines/${serial}/change-status`,
                method: 'POST',
                data: data,
                success: function(response) {
                    if (response.status === "success") {
                        // Update the display with new status text
                        $display.find('.status-name-text').text(statusText);
                        $editable.data('status-id', statusId);

                        // Hide select, show display
                        $select.hide();
                        $display.show();

                        toastr.success(response.message || 'Status updated successfully!');

                        // Reload DataTable to refresh data
                        if (dataTable) {
                            dataTable.ajax.reload(null, false);
                        }
                    } else {
                        toastr.error(response.message || 'Failed to update status');
                        $select.prop('disabled', false);
                        $select.css('opacity', '1');
                        // Reset to original value
                        const originalStatusId = $editable.data('status-id');
                        $select.val(originalStatusId);
                        $select.hide();
                        $display.show();
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Error updating status:', error);
                    toastr.error('An error occurred while updating the status');
                    $select.prop('disabled', false);
                    $select.css('opacity', '1');
                    // Reset to original value
                    const originalStatusId = $editable.data('status-id');
                    $select.val(originalStatusId);
                    $select.hide();
                    $display.show();
                }
            });
        }

        // Close status select when clicking outside
        $(document).on('click', function(e) {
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
        });
    </script>

@stop
