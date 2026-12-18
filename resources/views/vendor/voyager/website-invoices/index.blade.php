@extends('voyager::master')

@php  $queryaccount=new App\WebsiteInvoice(); @endphp
@can('browse',$queryaccount)

    @section('page_header')
        <style>
            @media print {
                @page {
                    margin: 0;
                    size: auto;
                }
                #page-header{
                    display: none;
                }
                #status-message{
                    display: none;
                }
                #example_wrapper .row:first-child, #example_wrapper .row:last-child{
                    display: none;
                }
                .sorting::after {
                    display: none !important;
                }
                #example{
                    border-collapse: collapse;
                }

                #example td, #example th{
                    border: 1px solid black;
                    padding: 8px;
                }
                .app-footer{
                    display: none;
                }
            }

        </style>
        <div class="row" style="padding-bottom: 0; display: flex;justify-content: center;align-items: center">
            <div id="page-header" class="col-md-3" style="margin-bottom: 0px">

                <p class="page-title">
                    <i class="voyager-news"></i>
                    Website Invoice
                </p>

                <button id="printBtn" class="btn btn-success btn-add-new">
                    <i class="voyager-news"></i> <span>Print</span>
                </button>
            </div>
            <div class="col-md-4" style="text-align: center">
                <h3 style="font-weight: bold">Total:
                    $<span
                        id="total-paid">{{number_format($invoices->sum("customer_payment_status_detail_sum_amount"))}}</span>
                </h3>
            </div>
            <div id="status-message" class="col-md-5" style="margin-bottom: 0px">
                @if ($message = Session::get('info'))
                    <div class="alert alert-success alert-block" style="opacity: 0.7">
                        <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×
                        </button>
                        <strong>{{ $message }}</strong>
                    </div>
                @endif
            </div>
        </div>
    @endsection
    @section('content')
        <div class="container-fluid">
            <div id="data-table" class="page-content browse container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="panel panel-bordered">
                            <div class="panel-body">
                                <div class="table-responsive">
                                    <table id="example" class="table table-hover tablemain">
                                        <thead>
                                        <tr>
                                            <th>Invoice</th>
                                            <th>Query</th>
                                            <th>Company</th>
                                            <th>Sale Rep</th>
                                            <th>Total</th>
                                            <th>Paid</th>
                                            <th>Order Date</th>
                                            <th>Work Order</th>
                                            <th>Payment</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        @foreach($invoices as $invoice)
                                            <tr>
                                                <td style="font-weight: bold">{{@$invoice->inv_ref}}</td>
                                                <td style="font-weight: bold">
                                                    {{$invoice->po_num=="manual" ? "Manual Invoice" : @$invoice->querymain->order_ref}}
                                                </td>
                                                <td>{{@$invoice->customer->company_name}}</td>
                                                <td>{{@$invoice->sale_person}}</td>
                                                <td>{{$invoice->customer->currency->symbol}} {{number_format(@$invoice->total,2)}}</td>
                                                <td>{{$invoice->customer->currency->symbol}} <span
                                                        class="paid">{{number_format(@$invoice->customer_payment_status_detail->sum('amount'),2)}}</span>
                                                </td>
                                                <td><span
                                                        class="font-weight-bold">{{date('m-d-Y', strtotime(@$invoice->date))}}</span>
                                                </td>
                                                <td style="text-align: center">
                                                    {{$invoice->po_num!=="manual" ? $invoice->work_order : ""}}
                                                </td>
                                                    <?php
                                                    $color = $result = "";
                                                    if ($invoice->customer_payment_status_detail->count()) {
                                                        $payment_statuses_All = $invoice->customer_payment_status_detail;
                                                        $firstPayment = $payment_statuses_All[0];
                                                        if (in_array($firstPayment->payment_status, [1, 2])) {
                                                            $result = 'Fully';
                                                            $color = '#115400';
                                                            if ($firstPayment->payment_status == 1 && $invoice->total != $payment_statuses_All->sum('amount')) {
                                                                $result = 'Partially';
                                                                $color = '#ffac00';
                                                            }
                                                        }
                                                    }
                                                    $result1 = '<span style="background-color: ' . $color . '; color: white; padding: 4px 8px; border-radius: 4px;">' . $result . '</span>';
                                                    ?>
                                                <td>{!!  $result1 !!}</td>
                                            </tr>
                                        @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endsection
@endcan
@section('javascript')
    <script>
        $(document).ready(function () {
            $('#example').DataTable({
                "order": false,
                "pageLength": 25
            });
        });
        const totalPaid = document.getElementById("total-paid")
        const printBtn = document.getElementById("printBtn")

        document.addEventListener("keydown", function (event) {
            const searchInput = document.querySelector("input[type='search']")
            if (event.target === searchInput) {
                let totalPaidAmount = 0;
                setTimeout(() => {
                    const paidAmount = document.querySelectorAll(".paid")
                    paidAmount.forEach(paidElement => {
                        let amount = paidElement.textContent.replace(",", "");
                        amount = parseInt(amount.trim());
                        if (!isNaN(amount)) {
                            totalPaidAmount += amount;
                        }
                    });
                    let formatter = new Intl.NumberFormat();
                    totalPaid.textContent = formatter.format(totalPaidAmount)
                }, 100);
            }
        })
        printBtn.addEventListener("click", function () {
            window.print();
        })

    </script>

@stop
