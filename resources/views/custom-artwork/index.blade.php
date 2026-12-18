<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Custom Artwork Management</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- DataTables CSS -->
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <!-- DateRangePicker CSS -->
    <link href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" rel="stylesheet">
    
    <style>
        .status-badge {
            font-size: 0.8rem;
            padding: 0.25rem 0.5rem;
        }
        
        .btn-group .btn {
            margin-right: 2px;
        }
        
        .btn-group .btn:last-child {
            margin-right: 0;
        }
        
        .filters-section {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 0.375rem;
            margin-bottom: 1rem;
        }
        

        
        .table-responsive {
            border-radius: 0.375rem;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        }
        
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.8);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }
        
        .spinner-border {
            width: 3rem;
            height: 3rem;
        }
    </style>
</head>
<body>
    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="spinner-border text-primary" role="status">
            <span class="visually-hidden">Loading...</span>
        </div>
    </div>

    <div class="container-fluid py-4">
        <!-- Header -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center">
                    <h1 class="h3 mb-0">
                        <i class="fas fa-palette text-primary"></i> Custom Artwork Management
                    </h1>
                </div>
            </div>
        </div>



        <!-- Filters Section -->
        <div class="filters-section">
            <div class="row">
                <div class="col-md-4">
                    <label for="statusFilter" class="form-label">Status Filter</label>
                    <select class="form-select" id="statusFilter">
                        <option value="all">All Statuses</option>
                        <option value="pending">Pending</option>
                        <option value="active">Active</option>
                        <option value="hold">On Hold</option>
                        <option value="complete">Complete</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="dateRange" class="form-label">Date Range</label>
                    <input type="text" class="form-control" id="dateRange" placeholder="Select date range">
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button class="btn btn-outline-secondary w-100" id="clearFilters">
                        <i class="fas fa-times"></i> Clear Filters
                    </button>
                </div>
            </div>
        </div>

        <!-- DataTable -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-table"></i> Artworks List
                </h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover" id="artworksTable">
                        <thead class="table-dark">
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Status</th>
                                <th>Customer</th>
                                <th>Designer</th>
                                <th>Created At</th>
                                <th>Actions</th>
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

    <!-- Status Change Modal -->
    <div class="modal fade" id="statusModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Change Artwork Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="statusForm">
                        <div class="mb-3">
                            <label for="newStatus" class="form-label">New Status</label>
                            <select class="form-select" id="newStatus" required>
                                <option value="">Select Status</option>
                                <option value="pending">Pending</option>
                                <option value="active">Active</option>
                                <option value="hold">On Hold</option>
                                <option value="complete">Complete</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="saveStatus">Save Changes</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/moment@2.29.4/moment.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        $(document).ready(function() {
            let dataTable;
            let currentArtworkId;

            // Initialize DataTable
            function initializeDataTable() {
                dataTable = $('#artworksTable').DataTable({
                    processing: true,
                    serverSide: true, // Enable server-side processing for pagination
                    ajax: {
                        url: '{{ route("custom-artwork.getArtworks") }}',
                        type: 'GET',
                        data: function(d) {
                            d.status = $('#statusFilter').val();
                            d.start_date = $('#dateRange').data('daterangepicker')?.startDate.format('YYYY-MM-DD');
                            d.end_date = $('#dateRange').data('daterangepicker')?.endDate.format('YYYY-MM-DD');
                        }
                    },
                    columns: [
                        { data: 'id' },
                        { data: 'name' },
                        { data: 'status' },
                        { data: 'customer' },
                        { data: 'designer' },
                        { data: 'created_at' },
                        { data: 'actions', orderable: false, searchable: false }
                    ],
                    order: [[5, 'desc']], // Sort by created_at by default
                    pageLength: 25,
                    lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
                    language: {
                        processing: '<div class="spinner-border spinner-border-sm" role="status"></div> Processing...',
                        emptyTable: "No artworks found",
                        info: "Showing _START_ to _END_ of _TOTAL_ artworks",
                        infoEmpty: "Showing 0 to 0 of 0 artworks",
                        infoFiltered: "(filtered from _MAX_ total artworks)",
                        lengthMenu: "Show _MENU_ artworks per page",
                        search: "Search:",
                        zeroRecords: "No matching artworks found"
                    },
                    drawCallback: function(settings) {
                        // Reinitialize tooltips and other Bootstrap components
                        $('[data-bs-toggle="tooltip"]').tooltip();
                    }
                });
            }

            // Initialize DateRangePicker
            function initializeDateRangePicker() {
                $('#dateRange').daterangepicker({
                    startDate: moment('2023-01-01'),
                    endDate: moment(),
                    ranges: {
                        'All': [moment('2023-01-01'), moment()],
                        'Today': [moment(), moment()],
                        'Yesterday': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                        'Last 7 Days': [moment().subtract(6, 'days'), moment()],
                        'Last 30 Days': [moment().subtract(29, 'days'), moment()],
                        'This Month': [moment().startOf('month'), moment().endOf('month')],
                        'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')]
                    },
                    locale: {
                        format: 'MM/DD/YYYY'
                    }
                });
            }


            // Refresh DataTable
            function refreshTable() {
                if (dataTable) {
                    dataTable.ajax.reload();
                }
            }

            // Event Handlers
            $('#statusFilter').on('change', function() {
                refreshTable();
            });

            $('#dateRange').on('apply.daterangepicker', function() {
                refreshTable();
            });

            $('#clearFilters').on('click', function() {
                $('#statusFilter').val('all');
                $('#dateRange').data('daterangepicker').setStartDate(moment('2023-01-01'));
                $('#dateRange').data('daterangepicker').setEndDate(moment());
                refreshTable();
            });

            // Handle delete button clicks
            $(document).on('click', '.delete-btn', function() {
                const artworkId = $(this).data('id');
                
                Swal.fire({
                    title: 'Are you sure?',
                    text: "This action cannot be undone!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Yes, delete it!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        deleteArtwork(artworkId);
                    }
                });
            });

            // Handle status change
            $(document).on('click', '.status-change-btn', function() {
                currentArtworkId = $(this).data('id');
                $('#statusModal').modal('show');
            });

            $('#saveStatus').on('click', function() {
                const newStatus = $('#newStatus').val();
                if (!newStatus) {
                    alert('Please select a status');
                    return;
                }

                changeArtworkStatus(currentArtworkId, newStatus);
            });

            // AJAX Functions
            function deleteArtwork(artworkId) {
                showLoading();
                
                $.ajax({
                    url: `/custom-artwork/${artworkId}`,
                    type: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    }
                })
                .done(function(response) {
                    hideLoading();
                    Swal.fire('Deleted!', response.message, 'success');
                    refreshTable();
                    // loadStats();
                })
                .fail(function(xhr) {
                    hideLoading();
                    Swal.fire('Error!', xhr.responseJSON?.message || 'Failed to delete artwork', 'error');
                });
            }

            function changeArtworkStatus(artworkId, newStatus) {
                showLoading();
                
                $.ajax({
                    url: `/custom-artwork/${artworkId}/status`,
                    type: 'PATCH',
                    data: { status: newStatus },
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    }
                })
                .done(function(response) {
                    hideLoading();
                    $('#statusModal').modal('hide');
                    Swal.fire('Success!', response.message, 'success');
                    refreshTable();
                    // loadStats();
                })
                .fail(function(xhr) {
                    hideLoading();
                    Swal.fire('Error!', xhr.responseJSON?.message || 'Failed to update status', 'error');
                });
            }

            // Utility Functions
            function showLoading() {
                $('#loadingOverlay').css('display', 'flex');
            }

            function hideLoading() {
                $('#loadingOverlay').hide();
            }

            // Initialize everything
            initializeDateRangePicker();
            initializeDataTable();
            // loadStats();

            // Refresh stats every 5 minutes
            // setInterval(loadStats, 300000);
        });
    </script>
</body>
</html>
