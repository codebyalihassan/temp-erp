@extends('voyager::master')

@php  $access=App\Project::first(); @endphp
@can('browse', $access)
    @section('page_title', 'Projects')
@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-6" style="margin-bottom: 0px">
                <p class="page-title">
                    <i class="voyager-people"></i>
                    Projects
                </p>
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
            </div>
        </div>


    </div>
@stop

@section('content')
    <div class="page-content browse container-fluid">
        {{-- @include('voyager::alerts') --}}
        <div class="row">
            <div class="col-md-12">

                <div class="panel panel-bordered">
                    <div class="panel-body">
                        <div class="table-responsive">
                            <table id="customersTable" class="table table-hover table-custom">
                                <thead>
                                    <tr>
                                        @foreach ($columns as $value)
                                            <th data-key="{{ $value }}"
                                                class="{{ $value == 'actions' ? 'actions text-right' : '' }}">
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
@stop
@else
@include('vendor.voyager.errors.authenticate_error')

@endcan
@section('javascript')
<script>
    const isAdmin = parseInt('{{ checkUserRoles('admin') }}')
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
    let dataTable;
    // Initialize DataTable
    function initializeDataTable() {
        console.log('Starting DataTable initialization...');

        const urlParams = new URLSearchParams(window.location.search);
        const urlParamsArray = [];
        urlParams.forEach((value, key) => {
            urlParamsArray.push(`${key}=${value}`);
        });

        const url = `/admin/projects/filter/data-table`;
        console.log("url", url);

        console.log('Getting columns...');
        const columns = getDataTableColumns();
        console.log('Columns:', columns);

        console.log('About to create DataTable...');
        try {
            dataTable = $('#customersTable').DataTable({
                searchDelay: 0,
                processing: true,
                serverSide: true, // Enable server-side processing for pagination
                ajax: {
                    url: url,
                    type: 'GET',
                    data: function(d) {
                        // Get the current active tab dynamically each time
                        const currentTab = $(".tab-filter.active").data("tab");
                        d.tab = currentTab;
                    },
                    error: function(xhr, error, thrown) {
                        console.error('DataTable AJAX Error:', error, thrown);
                        console.error('Response:', xhr.responseText);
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
                    emptyTable: "No customer found",
                    info: "Showing _START_ to _END_ of _TOTAL_ projects",
                    infoEmpty: "Showing 0 to 0 of 0 projects",
                    infoFiltered: "(filtered from _MAX_ total projects)",
                    lengthMenu: "Show _MENU_ projects per page",
                    search: "Search:",
                    zeroRecords: "No matching projects found"
                },
                // Clear table when processing starts
                preDrawCallback: function(settings) {
                    // Clear table when processing starts
                    if (settings.bProcessing || settings.ajax) {
                        $('#customersTable tbody').empty();
                    }
                },
                createdRow: function(row, data, dataIndex) {
                    const lastTd = $(row).find('td:last-child');
                    lastTd.addClass('text-right');
                },
                drawCallback: function(settings) {
                    // Reinitialize tooltips and other Bootstrap components
                    $('[data-bs-toggle="tooltip"]').tooltip();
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
                    }, 1000); // 1s delay for debouncing
                } else if (searchValue.length === 0) {
                    // If search is cleared, immediately clear the DataTable search
                    if (dataTable && dataTable.search() !== '') {
                        dataTable.search('').draw();
                    }
                }

                return false;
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
</script>

@stop
