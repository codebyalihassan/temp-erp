
<head>
    <title>Your Page Title</title>
    <!-- Include DataTables CSS and JavaScript from CDN -->
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.11.5/css/jquery.dataTables.min.css">
    <script type="text/javascript" charset="utf8" src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>

    <!-- Include DataTables Buttons CSS and JavaScript from CDN -->
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/buttons/2.3.5/css/buttons.dataTables.min.css">
    <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/buttons/2.3.5/js/dataTables.buttons.min.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/buttons/2.3.5/js/buttons.html5.min.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/buttons/2.3.5/js/buttons.print.min.js"></script>

    <!-- Your Custom CSS -->
    <link rel="stylesheet" type="text/css" href="custom-styles.css">
</head>
<table id="example" class="table table-hover tablemain">
    <thead>
    @include('vendor.voyager.invoice_report.tableheader')

    </thead>
    <tbody >
    {{--                                        @dd($invoices)--}}
    @if(count($invoices)>0)
        @foreach($invoices as $invoice)
            {{--@dd($invoice)--}}
            @include('vendor.voyager.invoice_report.table')
        @endforeach
    @endif
    </tbody>
</table>
<script>
    invoice_table = $('.tablemain').DataTable({
        "lengthMenu": [10, 25, 50, 75, 100], // Customize the number of rows per page options
        "paging": true, // Remove pagination
        "pageLength": 10,      // Show 10 rows per page
        "dom": 'Bfrtip',
        "buttons": [
            'csv'
        ]


//                "order": [[ 3, "desc" ]]
    });
</script>
