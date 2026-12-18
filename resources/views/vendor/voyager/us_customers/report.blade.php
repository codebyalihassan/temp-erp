@extends('voyager::master')
@section('css')
    <style>
        .active-btn {
            color: white !important;
            background-color: rgba(10, 88, 202, 0.81) !important;
            border-radius: 10px;
            transition: transform 0.3s ease-in-out;

        }

        .active-btn.invoice-filter-btn:hover {
            transform: scale(0.9);
            background-color: rgba(10, 88, 202, 0.81) !important;
            color: white !important;
        }

        .d-none {
            display: none;
        }

        th, td {
            color: black;
            font-weight: 500;
        }
        tr
        {
            color: black;
            font-weight: 600;
        }
        th{

            color: black !important;
            font-weight: 600 !important;
        }

        .orders-list {
            font-weight: 600;
            cursor: pointer;
        }



    </style>
@endsection

@php  $customerset=App\Models\UsCustomer::first(); @endphp
@can('browse',$customerset)
    {{--TODO : show customer products with each custome--}}
    @section('page_header')
        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-6" style="margin-bottom: 0px">
                    <p class="page-title">
                        <i class="voyager-people"></i>
                        Customers Report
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
        {!! showColorWingTag(@$customer->company_id) !!}
    @stop

    @section('content')
        <div class="page-content browse container-fluid">
            <div class="row">
                <div class="col-md-7">
                    <div class="panel panel-default">
                        <div class="panel-heading" style="display: flex; justify-content: space-between;height: 50px">
                            <h5 class="panel-title">{{@$customer->company_name}}'s Quries,Estimation and Invoices</h5>
                            <select class="dropdown mutlilinechartfilter"
                                    style=" background-color: #f0f0f0;   border: none; color: black;font-weight: 600;">Select
                                Filter
                                <option value="this_month">This Month</option>
                                <option value="last_6_months" selected>Last 6 Months</option>
                                <option value="this_year">This Year</option>
                                <option value="last_year">Last Year</option>
                            </select>

                        </div>
                        <div class="panel-body">
                            <canvas id="multilineChart" width="300" height="100"></canvas>
                        </div>
                    </div>
                </div>

                <div class="col-md-5">
                    <div class="panel panel-default">
                        <div class="panel-heading" style="display: flex; justify-content: space-between;height: 50px">
                            <h5 class="panel-title">{{@$customer->company_name}}'s OverAll Information</h5>
                        </div>
                        <div class="panel-body" style="padding: 0px;">
                            <table class="table table-bordered table-responsive customer-info-table">
                                <thead>
                                <th>Customer Name</th>
                                <th>Total Business</th>
                                <th>Paid</th>
                                <th>Pending Dues</th>
                                <th>Last Order</th>
                                <th>Average Response</th>
                                </thead>
                                <tbody>
                                {{--                                <td>{{@$customer->name}} ({{@$customer->company_name}})</td>--}}
                                {{--                                <td>{{Illuminate\Support\Number::currency(@$customer->total_business)}}</td>--}}
                                {{--                                <td>{{Illuminate\Support\Number::currency(@$customer->total_paid_business)}}</td>--}}
                                {{--                                <td>{{Illuminate\Support\Number::currency(@$customer->total_business-@$customer->total_paid_business)}}</td>--}}
                                {{--                                <td>{{@$customer->last_order}}</td>--}}
                                {{--                                <td><b>Not Calculated Yet</b></td>--}}

                                <td>{{@$customer->name}} ({{@$customer->company_name}})</td>
                                <td>{{Illuminate\Support\Number::currency(@$customer->invoices_new->sum('total'))}}</td>
                                <td>{{Illuminate\Support\Number::currency(@$customer->totalPaidAmount())}}</td>
                                <td>{{Illuminate\Support\Number::currency(@$customer->invoices_new->sum('total')-@$customer->totalPaidAmount())}}</td>
                                <td>{!! @count($customer->customer_order_latest)==0?'No Order Yet':$customer->customer_order_latest[0]->created_at.' <br> ('.$now->diffInWeeks($customer->customer_order_latest[0]->created_at).') weeks ago' !!}</td>
                                <td><b>Not Calculated Yet</b></td>

                                </tbody>
                            </table>
                        </div>
                    </div>

                </div>
            </div>

            <div class="row">

                <div class="col-md-7">
                    <div class="panel panel-default">
                        <div class="panel-heading" style="display: flex; justify-content: space-between">
                            <h5 class="panel-title">{{@$customer->company_name}}'s Invoice Report</h5>
                            <div class="btn-group" role="group">
                                <button type="button" style="border-radius: 10px; box-shadow: 2px 3px 0px #0767f3;" data-action="UnPaid"
                                        class="btn btn-default  invoice-filter-btn " id="thisYear">UnPaid
                                </button>
                                <button type="button" style="border-radius: 10px; box-shadow: 2px 3px 0px #0767f3;" data-action="Paid"
                                        class="btn btn-default invoice-filter-btn" id="thisMonth">Paid
                                </button>
                                <button type="button" style="border-radius: 10px; box-shadow: 2px 3px 0px #0767f3;" data-action="Partially Paid"
                                        class="btn btn-default invoice-filter-btn" id="lastSixMonths">Partial
                                </button>
                                <button type="button" style="border-radius: 10px; box-shadow: 2px 3px 0px #0767f3;" data-action="All"
                                        class="btn btn-default invoice-filter-btn active-btn" id="lastYear">All
                                </button>
                            </div>
                        </div>
                        <div class="panel-body" style="padding: 0px;">
                            <table class="table table-bordered table-responsive invoice-info-table">
                                <thead>
                                <tr>
                                    <th>Sale Rep.</th>
                                    <th>Total</th>
                                    <th>Paid</th>
                                    <th>Pending Dues</th>
                                    <th>Payment Status</th>
                                    <th>Status</th>
                                    <th>Orders (Click Order For Detail)</th>
                                    <th>Last Payment</th>
                                </tr>
                                </thead>
                                <tbody>

                                @foreach($invoices as $invoice)

                                    {{--                                    <tr>--}}
                                    {{--                                        <td>{{@$invoice->sale_person}} ({{$invoice->id}})</td>--}}
                                    {{--                                        <td>{{Illuminate\Support\Number::currency(@$invoice->total)}}</td>--}}
                                    {{--                                        <td>{{@$invoice->payment_detail==null?'No Payment History' :$invoice->payment_detail}}</td>--}}
                                    {{--                                        <td>{{@$invoice->total-@$invoice->total_received_payment}}</td>--}}
                                    {{--                                        <td class="status-column">{{@$invoice->total_received_payment==null?'Not Paid':$invoice->total_received_payment==$invoice->total?'Paid':'Partially Paid'}}</td>--}}
                                    {{--                                        <td>{!! @$invoice->status !!}</td>--}}
                                    {{--                                        <td>{!! @$invoice->invoice_detail_ids??"No Orders Yet"!!}</td>--}}
                                    {{--                                        --}}{{--                                        <td><span class="orders-list" >2052</span></td>--}}
                                    {{--                                        <td>{{@$invoice->max_created_at??"No Payment History"}}</td>--}}
                                    {{--                                    </tr>--}}


                                    <tr>
                                        <td>{{@$invoice->sale_person}} ({{$invoice->id}})</td>
                                        <td>{{Illuminate\Support\Number::currency(@$invoice->total)}}</td>
                                        <td>
                                        @if(isset($invoice->customer_payment_status_detail))
                                            @foreach($invoice->customer_payment_status_detail as $paid_invoice)
                                                {{Illuminate\Support\Number::currency($paid_invoice->amount)}},
                                            @endforeach
                                        @endif
                                        </td>

                                        <td>{{Illuminate\Support\Number::currency(@$invoice->total-@$invoice->customer_payment_status_detail->sum('amount'))}}</td>
                                        <td class="status-column">{{@$invoice->customer_payment_status_detail->sum('amount')==null?'Not Paid':$invoice->customer_payment_status_detail->sum('amount')==$invoice->total?'Paid':'Partially Paid'}}</td>
                                        <td>{!! @$invoice->status==2?"<span style=\"font-weight: 600; color: darkgreen;\">Approved</span>":"<span style=\"font-weight: 600; color: red;\">Canceled</span>" !!}</td>

                                        <td>{!! @$invoice->ordersIds==null?"No Orders Yet": @$invoice->ordersIds[0]->orders!!}</td>
                                        <td>{!! @$invoice->customer_payment_status_detail[0]==null?"No Payment History":$invoice->customer_payment_status_detail[0]->created_at.'<br> ('.$now->diffInWeeks($invoice->customer_payment_status_detail[0]->created_at).') weeks ago'!!}   </td>
                                    </tr>

                                @endforeach
                                </tbody>
                            </table>


                        </div>
                    </div>
                </div>
                <div class="col-md-5">
                    <div class="panel panel-default">
                        <div class="panel-heading" style="display: flex; justify-content: space-between">
                            <h5 class="panel-title">{{@$customer->company_name}}'s Chats</h5>
                            <div class="btn-group" role="group">
                                @foreach($sale_rep_names as $id=> $rep)
                                    <a type="button"  style="border-radius: 10px;  box-shadow: 2px 3px 0px #0767f3;" data-action="{{$id}}"
                                            class="btn btn-default load-sale-rep-chat"  >{{$rep}}
                                    </a>
                                @endforeach


                            </div>
                        </div>
                        <div class="panel-body" style="padding: 0px;">

                        </div>
                    </div>

                </div>
            </div>

        </div>
        <div class="modal fade" id="dynamicmyModal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
            <div class="modal-dialog modal-md" role="document">
                <div class="modal-content">
                    <div class="modal-header" style="color: white; background-color: gray;">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span
                                aria-hidden="true">&times;</span></button>
                        <h4 class="modal-title" id="dynamicmodalTitle"></h4>
                    </div>
                    <div class="modal-body" id="dynamicmodalBody">

                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="dynamicmyModal2" tabindex="-1" role="dialog" aria-labelledby="myModalLabel2">
            <div class="modal-dialog modal-lg"  role="document">
                <div class="modal-content" style="margin: -20px">
                    <div class="modal-header" style="color: white; background-color: #6e8f8f;">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span
                                aria-hidden="true">&times;</span></button>
                        <h4 class="modal-title" id="dynamicmodalTitle2"></h4>
                    </div>
                    <div class="modal-body" id="dynamicmodalBody2">

                    </div>
                </div>
            </div>
        </div>

        <input type="hidden" id="customer_id" value="{{$customer->id}}">
        <input type="hidden" id="customer_phone" value="{{$customer_phone_no}}">
    @endsection

@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan

@section('javascript')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/2.9.4/Chart.js"></script>
    <script>

        var myChart;
        var ajaxTimeout;


        $(document).ready(function () {
            $('[data-toggle="tooltip"]').tooltip();
            var multi_line_filter = $('.mutlilinechartfilter').find(":selected").val();
            getMultiLineChartData(multi_line_filter);
        });

        $(document).on('change', '.mutlilinechartfilter', function () {
            let filter = $(this).find(':selected').val();

            getMultiLineChartData(filter);
        })

        $(document).on('click', '.orders-list', function () {
            var order_id = $(this).text();
            var span = $(this);
            getOrderInformation(span, order_id);

        })

        $(document).on('click', '.load-sale-rep-chat', function () {

            var user_id=$(this).attr('data-action');
            var customer=$('#customer_phone').val();
            var url = "/admin/get/"+user_id+"/"+customer+"/chat";


            $.ajax({
                type: 'GET',
                url: url,
                data: '',
                success: function (response) {
                    console.log(response)

                },
                error: function (error) {

                    console.error('Error:', error);
                }
            });



        })

        $(document).on('click', '.tracking-info', function () {

            var us_shipment_tracking=$(this).attr('data-browse');
            console.log(us_shipment_tracking)
            $("#dynamicmodalTitle2").text('Shipment Detail');


            $.ajax({
                type: 'GET',
                url: '/admin/get/shipmet/'+us_shipment_tracking+'/detail',
                data: '',
                success: function (response) {
                    console.log(response)
                    $("#dynamicmyModal2").modal('show')
                    $("#dynamicmodalBody2").html('');
                    $("#dynamicmodalBody2").html(response);

                },
                error: function (error) {

                    console.error('Error:', error);
                }
            });



        })


        function getOrderInformation(span, order_id) {
            $("#dynamicmodalTitle").text('Order #'+order_id+' Detail');
            $("#dynamicmodalBody").html('<header>Order Detail Loading</header>');
            $("#dynamicmyModal").modal('show')
            $.ajax({
                url: '/admin/getorder/' + order_id + '/detail',
                method: 'GET',
                data: '', // Change the datatype accordingly
                success: function (res) {
                    $("#dynamicmodalBody").html('');
                    $("#dynamicmodalBody").html(res);

                },
                error: function (error) {
                    // Handle the error response here
                    console.error('Error:', error);
                    $("#dynamicmodalBody").html('Error occurred. Check the console for details.');
                }
            });

        }


        $(document).on('click', '.invoice-filter-btn', function () {
            $(this).closest('div.panel-default').find('tr').removeClass('d-none');
            let clicked_filter = $(this).attr('data-action');

            $('.invoice-filter-btn').removeClass('active-btn')
            $(this).addClass('active-btn');
            if (clicked_filter !== "All") {
                console.log('sf')
                $(this).closest('div.panel-default').find('td.status-column').filter(function () {
                    if ($(this).text().trim() !== clicked_filter) {
                        $(this).closest('tr').addClass('d-none');
                    }
                });
            }


        })




        function getMultiLineChartData(filter) {

            let customer_id = $('#customer_id').val();
            var url = "/admin/get/multilinechart/customer/" + customer_id + "/data/" + filter;


            $.ajax({
                type: 'GET',
                url: url,
                data: '',
                success: function (response) {
                    console.log(response)
                    drawMultiLineChart(response);
                },
                error: function (error) {

                    console.error('Error:', error);
                }
            });
        }

        function drawMultiLineChart(response) {

            if (myChart) {

                myChart.destroy();
            }

            let label = $.map(response.date, function (element, index) {
                return index
            });
            let quries = $.map(response.quries, function (element, index) {
                return element
            });
            let estimate = $.map(response.estimate, function (element, index) {
                return element
            });
            let invoice = $.map(response.invoice, function (element, index) {
                return element
            });

            const data = {
                labels: label,
                datasets: [
                    {
                        label: "QURIES",
                        borderColor: "green",
                        data: quries,
                        fill: false,
                    },
                    {
                        label: "ESTMATE INVOICES",
                        borderColor: "black",
                        data: estimate,
                        fill: false,
                    },
                    {
                        label: "INVOICES",
                        borderColor: "red",
                        data: invoice,
                        fill: false,
                    },
                ],
            };

            // Chart configuration
            const config = {
                type: 'line',
                data: data,
                options: {
                    responsive: true,
                    // maintainAspectRatio: false,
                    scales: {
                        x: {
                            type: 'category',
                        },
                        y: {
                            beginAtZero: true,
                        },
                    },
                },
            };

            // Create the chart
            const ctx = document.getElementById('multilineChart').getContext('2d');
            myChart = new Chart(ctx, config);
        }


    </script>
@endsection
