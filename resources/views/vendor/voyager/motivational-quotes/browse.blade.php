@extends('voyager::master')

@section('page_title', 'Motivational Quotes')
@section('page_header')
    <div class="row" style="padding-bottom: 0px">
        <div class="col-md-12" style="margin-bottom: 0px">
            <p class="page-title">
                <i class="voyager-quote"></i>
                Motivational Quotes Management
            </p>
        </div>
    </div>
@endsection

@section('content')
    <div class="container-fluid">
        <div class="page-content browse container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <div class="panel panel-bordered">
                        <div class="panel-body">
                            <ul class="nav nav-tabs" id="myTab"
                                style="display: flex; justify-content: center; background-color: #f1f1f1; padding: 10px;">
                                @foreach($tabs as $key => $tab)
                                    <li style="margin-right: 10px;cursor: pointer;" class="browse-heading-tab" data-tabname="{{$tab}}">
                                        <a data-tab="{{$tab}}" 
                                           style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">
                                            {{$tab}}
                                            <span class="counter" id="{{ $tab }}_count"
                                                style="background-color: #ccc; color: #fff; padding: 2px 5px; margin-left: 5px;">(0)</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                            <div class="table-responsive">
                                <table class="table table-hover" id="quotesTable" style="width: 100% !important;">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Quote</th>
                                            <th>Day</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tableBody">
                                        <tr>
                                            <td colspan="6" class="text-center" style="padding: 20px;">
                                                <i class="fa fa-spinner fa-spin"></i> Loading quotes...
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

    <!-- Edit Quote Modal -->
    <div class="modal fade" id="editQuoteModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">Edit Quote</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="editQuoteForm" method="POST">
                    @csrf
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="edit_quote_text">Quote Text:</label>
                            <textarea class="form-control" id="edit_quote_text" name="quote" rows="4" required maxlength="1000"></textarea>
                            <small class="form-text text-muted">Maximum 1000 characters</small>
                        </div>
                        <div class="form-group">
                            <label for="edit_quote_date">Quote Date:</label>
                            <input type="date" class="form-control" id="edit_quote_date" name="quote_date" required>
                        </div>
                        <div class="form-group">
                            <label for="edit_department">Department:</label>
                            <select class="form-control" id="edit_department" name="department" required>
                                <option value="IT">IT</option>
                                <option value="Sales">Sales</option>
                                <option value="Design">Design</option>
                                <option value="Accounts">Accounts</option>
                                <option value="Logistics">Logistics</option>
                            </select>
                        </div>
                        <input type="hidden" id="edit_quote_id" name="quote_id">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Quote</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('javascript')
    <script>
        const activeTabKey = 'motivational_quotes_tab';
        let dataTable;

        $(document).ready(function() {
            // Set default tab
            let activeTab = localStorage.getItem(activeTabKey) ?? 'IT';
            $('.browse-heading-tab').each(function(index, element) {
                const tabName = $(element).data('tabname');
                $(element).toggleClass('active', tabName === activeTab);
            });
            
            refreshTable();
        });

        function refreshTable() {
            const tableBody = $('#tableBody');
            const activeTab = $('.browse-heading-tab.active')?.data('tabname') || 'IT';
            
            // Get previous search value from DataTable before destroying
            let previousSearch = '';
            if ($.fn.DataTable.isDataTable('#quotesTable')) {
                previousSearch = $('#quotesTable').DataTable().search();
                $('#quotesTable').DataTable().destroy();
            }
            
            tableBody.html(
                '<tr><td colspan="6" class="text-center" style="padding: 20px;"><i class="fa fa-spinner fa-spin"></i> Loading quotes...</td></tr>'
            );

            $.ajax({
                url: '/admin/motivational-quotes/get/table-data',
                type: 'GET',
                data: {
                    tab: activeTab
                },
                success: function(response) {
                    if(response.status !== 'success'){
                        tableBody.html(
                            '<tr><td colspan="6" class="text-center alert alert-danger">Error loading quotes. Please try again.</td></tr>'
                        );
                        return;
                    }
                    
                    tableBody.html(response.html);
                    dataTable = $('#quotesTable').DataTable({
                        order: [[2, 'desc']], // Order by date descending
                        pageLength: 25,
                        lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]]
                    });
                    
                    // Restore previous search value
                    if(previousSearch) {
                        dataTable.search(previousSearch).draw();
                    }

                    // Update counts
                    Object.entries(response.counts).forEach(([key, countData]) => {
                        $(`#${key}_count`).text(`(${countData})`);
                    });
                },
                error: function(xhr, status, error) {
                    tableBody.html(
                        '<tr><td colspan="6" class="text-center alert alert-danger">Error loading quotes. Please try again.</td></tr>'
                    );
                    console.error('Error loading quotes:', error);
                },
                complete: function() {
                    // Re-enable all tabs
                    $('.browse-heading-tab').css('pointer-events', 'auto').removeClass('disabled');
                }
            });
        }

        // Tab click handler
        $(document).on('click', '.browse-heading-tab', function() {
            const $tab = $(this);
            $tab.css('pointer-events', 'none').addClass('disabled');
            const activeTab = $tab?.data('tabname');
            localStorage.setItem(activeTabKey, activeTab);
            
            $('.browse-heading-tab').each(function(index, element) {
                const tabName = $(element).data('tabname');
                $(element).toggleClass('active', tabName === activeTab);
            });
            
            refreshTable();
        });

        // Toggle status handler
        $(document).on('click', '.toggle-quote-status', function() {
            const quoteId = $(this).data('id');
            const newStatus = $(this).data('status');
            const $button = $(this);
            const originalHtml = $button.html();
            
            $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Updating...');
            
            $.ajax({
                url: `/admin/motivational-quotes/${quoteId}/toggle-status`,
                type: 'POST',
                data: {
                    status: newStatus,
                    _token: $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    if(response.status === 'success') {
                        toastr.success(response.message);
                        refreshTable();
                    } else {
                        toastr.error(response.message);
                        $button.prop('disabled', false).html(originalHtml);
                    }
                },
                error: function(xhr) {
                    toastr.error('Failed to update quote status.');
                    $button.prop('disabled', false).html(originalHtml);
                }
            });
        });

        // Edit quote handler
        $(document).on('click', '.edit-quote', function() {
            const quoteId = $(this).data('id');
            const quote = $(this).data('quote');
            const department = $(this).data('department');
            const day = $(this).data('day');
            
            $('#edit_quote_id').val(quoteId);
            $('#edit_quote_text').val(quote);
            $('#edit_quote_date').val(day);
            $('#edit_department').val(department);
            $('#editQuoteForm').attr('action', `/admin/motivational-quotes/${quoteId}/update`);
            
            $('#editQuoteModal').modal('show');
        });

        // Edit quote form submission
        $('#editQuoteForm').on('submit', function(e) {
            e.preventDefault();
            const form = $(this);
            const submitBtn = form.find('button[type="submit"]');
            const originalText = submitBtn.html();
            
            submitBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Updating...');
            
            $.ajax({
                url: form.attr('action'),
                type: 'POST',
                data: form.serialize(),
                success: function(response) {
                    if(response.status === 'success') {
                        $('#editQuoteModal').modal('hide');
                        toastr.success(response.message);
                        refreshTable();
                    } else {
                        toastr.error(response.message);
                        submitBtn.prop('disabled', false).html(originalText);
                    }
                },
                error: function(xhr) {
                    let errorMessage = 'Failed to update quote.';
                    if(xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }
                    toastr.error(errorMessage);
                    submitBtn.prop('disabled', false).html(originalText);
                }
            });
        });

    </script>

    <style>
        .browse-heading-tab.active a {
            background-color: #007cba !important;
            color: white !important;
        }
        
        .browse-heading-tab.disabled {
            opacity: 0.6;
            cursor: not-allowed !important;
        }
        
        #quotesTable tbody tr:hover {
            background-color: #f5f5f5;
        }
        
        .badge-success {
            background-color: #28a745;
        }
        
        .badge-secondary {
            background-color: #6c757d;
        }
    </style>
@stop

