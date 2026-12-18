@extends('voyager::master')

@php  $invoiceWeeklyPo = new App\Models\InvoiceWeeklyPo(); @endphp
@can('browse', $invoiceWeeklyPo)
    @section('page_title', 'Invoice Weekly PO')
    @section('page_header')
        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-6" style="margin-bottom: 0px">
                    <p class="page-title">
                        <i class="voyager-calendar"></i>
                        Invoice Weekly PO
                    </p>
                </div>
                @if(checkUserRoles('admin'))
                <div class="col-md-6 text-right" style="margin-bottom: 0px">
                    <a href="{{ url('admin/invoice-weekly-pos/download/all') }}" class="btn btn-success" id="downloadAllBtn">
                            <i class="voyager-download"></i> Download All
                        </a>
                    </div>
                @endif
            </div>
        </div>
    @stop

    @section('content')
        <div class="page-content browse container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <div class="panel panel-bordered">
                        <div class="panel-body">
                            <div class="table-responsive">
                                <table class="table table-hover" id="weeklyPoTable" style="width: 100% !important;">
                                    <thead>
                                        <tr>
                                            <th>P.O #</th>
                                            <th>Week Date</th>
                                            {{-- <th>Type</th> --}}
                                            <th>Total</th>
                                            <th class="no-sort text-right">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tableBody">
                                        <tr>
                                            <td colspan="5" class="text-center">
                                                <i class="fa fa-spinner fa-spin"></i> Loading...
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

        <!-- Details Modal -->
        <div class="modal fade" id="detailsModal" tabindex="-1" role="dialog" aria-labelledby="detailsModalLabel">
            <div class="modal-dialog modal-lg" role="document" style="width: 95%; max-width: 1600px;">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title" id="detailsModalLabel">Weekly PO Details</h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body" id="detailsModalBody">
                        <div class="text-center">
                            <i class="fa fa-spinner fa-spin"></i> Loading details...
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    @endsection

    @section('javascript')
    <script>
        $(document).ready(function() {
            loadTable();

            

            // Handle view button click
            $(document).on('click', '.view-details-btn', function() {
                var id = $(this).data('id');
                $('#detailsModal').modal('show');
                $('#detailsModalBody').html('<div class="text-center"><i class="fa fa-spinner fa-spin"></i> Loading details...</div>');
                
                $.ajax({
                    url: '/admin/invoice-weekly-pos/' + id + '/details',
                    type: 'GET',
                    success: function(response) {
                        if(response.status === 'success') {
                            $('#detailsModalBody').html(response.html);
                        } else {
                            $('#detailsModalBody').html('<div class="alert alert-danger">Error loading details</div>');
                        }
                    },
                    error: function() {
                        $('#detailsModalBody').html('<div class="alert alert-danger">Error loading details</div>');
                    }
                });
            });

            // Handle Download All button
            $('#downloadAllBtn').on('click', function(e) {
                var $btn = $(this);
                var originalHtml = $btn.html();
                $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Generating ZIP...');
                
                // Let the download proceed, button will be re-enabled after download starts
                setTimeout(function() {
                    $btn.prop('disabled', false).html(originalHtml);
                }, 5000);
            });
        });

        function loadTable() {
            $.ajax({
                url: '{{ url("admin/invoice-weekly-pos/get/table-data") }}',
                type: 'GET',
                success: function(response) {
                    if(response.status === 'success') {
                        $('#tableBody').html(response.html);
                        
                        // Initialize DataTable
                        if ($.fn.DataTable.isDataTable('#weeklyPoTable')) {
                            $('#weeklyPoTable').DataTable().destroy();
                        }
                        
                        $('#weeklyPoTable').DataTable({
                            order: [[0, 'desc']],
                            pageLength: 25,
                            columnDefs: [
                                { orderable: false, targets: 'no-sort' }
                            ]
                        });
                    } else {
                        $('#tableBody').html('<tr><td colspan="5" class="text-center alert alert-danger">Error loading data</td></tr>');
                    }
                },
                error: function() {
                    $('#tableBody').html('<tr><td colspan="5" class="text-center alert alert-danger">Error loading data</td></tr>');
                }
            });
        }
    </script>
    @endsection
@endcan

