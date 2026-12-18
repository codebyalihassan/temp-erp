@extends('voyager::master')

@section('page_title', 'Shipping Tracking')

@section('page_header')
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-12">
                <h1 class="page-title">
                    <i class="voyager-ship"></i>
                   Us Shipping Tracking Report
                </h1>
            </div>
        </div>
    </div>

@stop

@section('content')
    <div class="page-content browse container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="panel panel-bordered">
                    <div class="panel-body">
                        <div class="table-responsive" style="overflow-x: auto;">
                            <table class="table table-bordered table-hover" id="shipping-tracking-table" style="font-size: 12px;">
                                <thead>
                                    <tr style="background-color: #f0f0f0; font-weight: bold;">
                                        <th>Order #</th>
                                        <th>PL #</th>
                                        <th>Sales Person</th>
                                        <th>Picked Date</th>
                                        <th>Ship From</th>
                                        <th>Ship To</th>
                                        <th>Job Name</th>
                                        <th>Tracking No</th>
                                        <th>CTN Qty</th>
                                        <th>Service</th>
                                        <th>Status</th>
                                        <th>Delivered Date</th>
                                        <th>Status Remarks</th>
                                        <th>Total Quantity</th>
                                        <th>Shipped Qty</th>
                                        <th>All Items Ship</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($shippingData as $index => $row)

                                            <tr>
                                            <td>{{ $row['order_ref'] ?? '-' }}</td>
                                            <td>{{ $row['packing_ref'] ?? '-' }}</td>
                                            <td>{{ $row['sales_person'] ?? '-' }}</td>
                                            <td>{{ $row['picked_date'] ?? '-' }}</td>
                                            <td>{{ $row['ship_from'] ?? 'China' }}</td>
                                            <td>{{ $row['ship_to'] ?? '-' }}</td>
                                            <td>{{ $row['job_name'] ?? '-' }}</td>
                                            <td>
                                                @if(!empty($row['tracking_number']))
                                                    <a href="{{ url('admin/us-shipment-tracking/' . $row['tracking_number']) }}" target="_blank" style="color: #3e8a0d;">
                                                        {{ $row['tracking_number'] }}
                                                    </a>
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            <td>{{ $row['ctn_qty'] ?? '-' }}</td>
                                            <td>{{ $row['service'] ?? '-' }}</td>
                                            <td style="background-color: {{ $row['status_color'] ?? '#fff3cd' }};">
                                                {!! $row['status'] ?? '-' !!}
                                            </td>
                                            <td>{{ $row['delivered_date'] ?? '-' }}</td>
                                            <td>{{ $row['status_remarks'] ?? '-' }}</td>
                                            <td>{{ $row['total_quantity'] ?? '-' }}</td>
                                            <td>{{ $row['shipped_qty'] ?? '-' }}</td>
                                            <td>{{ $row['all_items_ship'] ?? '-' }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="16" class="text-center">No shipping data found</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        #shipping-tracking-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        #shipping-tracking-table th,
        #shipping-tracking-table td {
            padding: 8px;
            text-align: left;
            border: 1px solid #ddd;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            height: 35px;
            box-sizing: border-box;
            vertical-align: middle;
        }
        #shipping-tracking-table th {
            position: sticky;
            top: 0;
            background-color: #f0f0f0;
            z-index: 10;
            height: 35px;
            padding: 8px;
        }
        #shipping-tracking-table td {
            height: 35px;
            padding: 8px;
        }
        #shipping-tracking-table tbody tr:hover {
            background-color: #f5f5f5;
        }
        /* Ensure same width for th and td in each column */
        #shipping-tracking-table thead th:nth-child(1),
        #shipping-tracking-table tbody td:nth-child(1) {
            width: 100px;
        }
        #shipping-tracking-table thead th:nth-child(2),
        #shipping-tracking-table tbody td:nth-child(2) {
            width: 100px;
        }
        #shipping-tracking-table thead th:nth-child(3),
        #shipping-tracking-table tbody td:nth-child(3) {
            width: 120px;
        }
        #shipping-tracking-table thead th:nth-child(4),
        #shipping-tracking-table tbody td:nth-child(4) {
            width: 110px;
        }
        #shipping-tracking-table thead th:nth-child(5),
        #shipping-tracking-table tbody td:nth-child(5) {
            width: 100px;
        }
        #shipping-tracking-table thead th:nth-child(6),
        #shipping-tracking-table tbody td:nth-child(6) {
            width: 150px;
        }
        #shipping-tracking-table thead th:nth-child(7),
        #shipping-tracking-table tbody td:nth-child(7) {
            width: 100px;
        }
        #shipping-tracking-table thead th:nth-child(8),
        #shipping-tracking-table tbody td:nth-child(8) {
            width: 150px;
        }
        #shipping-tracking-table thead th:nth-child(9),
        #shipping-tracking-table tbody td:nth-child(9) {
            width: 80px;
        }
        #shipping-tracking-table thead th:nth-child(10),
        #shipping-tracking-table tbody td:nth-child(10) {
            width: 150px;
        }
        #shipping-tracking-table thead th:nth-child(11),
        #shipping-tracking-table tbody td:nth-child(11) {
            width: 200px;
            min-width: 200px;
            max-width: 200px;
            white-space: normal;
            word-wrap: break-word;
        }
        #shipping-tracking-table thead th:nth-child(12),
        #shipping-tracking-table tbody td:nth-child(12) {
            width: 110px;
        }
        #shipping-tracking-table thead th:nth-child(13),
        #shipping-tracking-table tbody td:nth-child(13) {
            width: 120px;
        }
        #shipping-tracking-table thead th:nth-child(14),
        #shipping-tracking-table tbody td:nth-child(14) {
            width: 100px;
        }
        #shipping-tracking-table thead th:nth-child(15),
        #shipping-tracking-table tbody td:nth-child(15) {
            width: 100px;
        }
        #shipping-tracking-table thead th:nth-child(16),
        #shipping-tracking-table tbody td:nth-child(16) {
            width: 100px;
        }
        /* DataTables scroll wrapper alignment */
        .dataTables_wrapper {
            position: relative;
        }
        .dataTables_scrollHead {
            overflow: hidden !important;
        }
        .dataTables_scrollHead table {
            margin-bottom: 0 !important;
        }
        .dataTables_scrollBody {
            overflow-x: auto !important;
            overflow-y: auto !important;
        }
        .dataTables_scrollHead thead th,
        .dataTables_scrollBody thead th {
            border-bottom: 1px solid #ddd;
        }
        /* Ensure header and body columns align */
        .dataTables_scrollHead table,
        .dataTables_scrollBody table {
            width: 100% !important;
            table-layout: fixed !important;
        }
        .dataTables_scrollHead thead th,
        .dataTables_scrollBody tbody td {
            box-sizing: border-box;
        }
    </style>
@stop

@section('javascript')
    <script>
        $(document).ready(function() {
            // Initialize DataTables
            $('#shipping-tracking-table').DataTable({
                "scrollX": true,
                "scrollY": "",
                "scrollCollapse": true,
                "paging": true,
                "pageLength": 1000,
                "lengthMenu": [[1000, 2000, 5000, 10000, -1], [1000, 2000, 5000, 10000, "All"]],
                "order": [[3, "desc"]], // Sort by Picked Date descending
                "columnDefs": [
                    {
                        "targets": [0], // Order #
                        "width": "100px",
                        "orderable": true
                    },
                    {
                        "targets": [1], // PL #
                        "width": "100px",
                        "orderable": true
                    },
                    {
                        "targets": [2], // Sales Person
                        "width": "120px",
                        "orderable": true
                    },
                    {
                        "targets": [3], // Picked Date
                        "width": "110px",
                        "orderable": true
                    },
                    {
                        "targets": [4], // Ship From
                        "width": "100px",
                        "orderable": true
                    },
                    {
                        "targets": [5], // Ship To
                        "width": "150px",
                        "orderable": true
                    },
                    {
                        "targets": [6], // Job Name
                        "width": "100px",
                        "orderable": true
                    },
                    {
                        "targets": [7], // Tracking No
                        "width": "150px",
                        "orderable": true
                    },
                    {
                        "targets": [8], // CTN Qty
                        "width": "80px",
                        "orderable": true
                    },
                    {
                        "targets": [9], // Service
                        "width": "150px",
                        "orderable": true
                    },
                    {
                        "targets": [10], // Status
                        "width": "200px",
                        "orderable": true
                    },
                    {
                        "targets": [11], // Delivered Date
                        "width": "110px",
                        "orderable": true
                    },
                    {
                        "targets": [12], // Status Remarks
                        "width": "120px",
                        "orderable": true
                    },
                    {
                        "targets": [13], // Total Quantity
                        "width": "100px",
                        "orderable": true
                    },
                    {
                        "targets": [14], // Shipped Qty
                        "width": "100px",
                        "orderable": true
                    },
                    {
                        "targets": [15], // All Items Ship
                        "width": "100px",
                        "orderable": true
                    }
                ],
                "language": {
                    "processing": "Processing...",
                    "search": "Search:",
                    "lengthMenu": "Show _MENU_ entries",
                    "info": "Showing _START_ to _END_ of _TOTAL_ entries",
                    "infoEmpty": "Showing 0 to 0 of 0 entries",
                    "infoFiltered": "(filtered from _MAX_ total entries)",
                    "zeroRecords": "No matching records found",
                    "emptyTable": "No shipping data available"
                },
                "dom": '<"row"<"col-sm-6"l><"col-sm-6"f>>rt<"row"<"col-sm-6"i><"col-sm-6"p>>',
                "autoWidth": false,
                "fixedColumns": false,
                "drawCallback": function(settings) {
                    var api = this.api();
                    var table = api.table().node();

                    // Force recalculation of column widths
                    api.columns().every(function(index) {
                        var column = this;
                        var header = $(column.header());
                        var headerWidth = header[0].offsetWidth;

                        // Set header width with important
                        header.css({
                            'width': headerWidth + 'px',
                            'min-width': headerWidth + 'px',
                            'max-width': headerWidth + 'px',
                            'box-sizing': 'border-box'
                        });

                        // Set all body cell widths in this column
                        var cells = column.nodes();
                        $(cells).each(function() {
                            $(this).css({
                                'width': headerWidth + 'px',
                                'min-width': headerWidth + 'px',
                                'max-width': headerWidth + 'px',
                                'box-sizing': 'border-box'
                            });
                        });
                    });

                    // Fix DataTables scroll wrapper alignment
                    var scrollHead = $('.dataTables_scrollHead');
                    var scrollBody = $('.dataTables_scrollBody');

                    if (scrollHead.length > 0 && scrollBody.length > 0) {
                        // Remove previous scroll handlers to avoid duplicates
                        scrollBody.off('scroll.align');

                        // Sync scroll positions
                        scrollBody.on('scroll.align', function() {
                            scrollHead.scrollLeft($(this).scrollLeft());
                        });

                        // Ensure all column widths match exactly
                        scrollHead.find('thead th').each(function(index) {
                            var $header = $(this);
                            var headWidth = $header[0].offsetWidth;

                            // Update all body cells in this column
                            scrollBody.find('tbody tr').each(function() {
                                var $cell = $(this).find('td').eq(index);
                                if ($cell.length > 0) {
                                    $cell.css({
                                        'width': headWidth + 'px',
                                        'min-width': headWidth + 'px',
                                        'max-width': headWidth + 'px',
                                        'box-sizing': 'border-box'
                                    });
                                }
                            });
                        });
                    }
                },
                "initComplete": function(settings, json) {
                    // Fix alignment on initialization
                    var api = this.api();
                    var fixAlignment = function() {
                        // Force column width recalculation
                        api.columns().every(function(index) {
                            var column = this;
                            var header = $(column.header());
                            var headerWidth = header[0].offsetWidth || header.outerWidth();

                            header.css({
                                'width': headerWidth + 'px',
                                'min-width': headerWidth + 'px',
                                'max-width': headerWidth + 'px',
                                'box-sizing': 'border-box'
                            });

                            var cells = column.nodes();
                            $(cells).each(function() {
                                $(this).css({
                                    'width': headerWidth + 'px',
                                    'min-width': headerWidth + 'px',
                                    'max-width': headerWidth + 'px',
                                    'box-sizing': 'border-box'
                                });
                            });
                        });

                        // Fix scroll wrapper alignment
                        var scrollHead = $('.dataTables_scrollHead');
                        var scrollBody = $('.dataTables_scrollBody');

                        if (scrollHead.length > 0 && scrollBody.length > 0) {
                            scrollHead.find('thead th').each(function(index) {
                                var $header = $(this);
                                var headWidth = $header[0].offsetWidth || $header.outerWidth();

                                scrollBody.find('tbody tr').each(function() {
                                    var $cell = $(this).find('td').eq(index);
                                    if ($cell.length > 0) {
                                        $cell.css({
                                            'width': headWidth + 'px',
                                            'min-width': headWidth + 'px',
                                            'max-width': headWidth + 'px',
                                            'box-sizing': 'border-box'
                                        });
                                    }
                                });
                            });
                        }
                    };

                    // Run immediately and after a short delay
                    fixAlignment();
                    setTimeout(fixAlignment, 100);
                    setTimeout(fixAlignment, 300);
                }
            });
        });
    </script>
@stop

