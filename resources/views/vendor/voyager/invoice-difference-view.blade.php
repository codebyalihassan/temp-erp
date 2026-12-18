@extends('voyager::master')

@section('page_header')
    <div class="row" style="padding-bottom: 0px">
        <div class="col-md-7" style="margin-bottom: 0px">
            <p class="page-title">
                <i class="voyager-news"></i>
                Invoice Total Difference Report
            </p>
        </div>
        <div class="col-md-5" style="margin-bottom: 0px">
            @if ($message = Session::get('info'))
                <div class="alert alert-success alert-block" style="opacity: 0.7">
                    <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×</button>
                    <strong>{{ $message }}</strong>
                </div>
            @endif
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
                            <div class="table-responsive">
                                <table id="invoice-difference-table" class="table table-hover table-striped">
                                    <thead>
                                    <tr>
                                        <th>Invoice ID</th>
                                        <th>Invoice Ref</th>
                                        <th>Customer</th>
                                        <th>Sale Person</th>
                                        <th>Total</th>
                                        <th>Odoo Total</th>
                                        <th>Difference</th>
                                        <th>Date</th>
                                        <th>Status</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @if(count($invoices) > 0)
                                        @foreach($invoices as $invoice)
                                            <tr>
                                                <td>{{ $invoice->id }}</td>
                                                <td>{{ $invoice->inv_ref }}</td>
                                                <td>{{ $invoice->customer->name ?? 'N/A' }}</td>
                                                <td>{{ $invoice->sale_person_name->name ?? 'N/A' }}</td>
                                                <td>${{ number_format($invoice->total, 2) }}</td>
                                                <td>${{ number_format($invoice->odoo_total, 2) }}</td>
                                                <td>
                                                    <span class="label label-{{ abs($invoice->total - $invoice->odoo_total) > 10 ? 'danger' : 'warning' }}">
                                                        ${{ number_format(abs($invoice->total - $invoice->odoo_total), 2) }}
                                                    </span>
                                                </td>
                                                <td>{{ $invoice->date ?? $invoice->created_at->format('Y-m-d') }}</td>
                                                <td>
                                                    @if($invoice->status == 2)
                                                        <span class="label label-success">Confirmed</span>
                                                    @elseif($invoice->status == 1)
                                                        <span class="label label-warning">Draft</span>
                                                    @else
                                                        <span class="label label-default">Other</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    @else
                                        <tr>
                                            <td colspan="9" class="text-center">No invoices with differences found.</td>
                                        </tr>
                                    @endif
                                    </tbody>
                                    <tfoot>
                                    <tr>
                                        <th colspan="4" class="text-right">Total Count:</th>
                                        <th colspan="5">{{ count($invoices) }} invoices</th>
                                    </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('javascript')
    <script>
        $(document).ready(function () {
            $('#invoice-difference-table').DataTable({
                "order": [[0, "desc"]],
                "pageLength": 25,
                "responsive": true,
                "columnDefs": [
                    { "orderable": true, "targets": [0, 4, 5, 6] }
                ]
            });
        });
    </script>
@stop

