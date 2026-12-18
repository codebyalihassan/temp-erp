@extends('voyager::master')

@php  $queryaccount=new App\QueryAccount(); @endphp
@can('browse',$queryaccount)
    <style>
        .loader {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #3498db;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 2s linear infinite;
            position: absolute;
            top: 70%;
            left: 50%;
            margin: -20px 0 0 -20px;
            display: none;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

    </style>
    <head>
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
    @section('page_header')
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-7" style="margin-bottom: 0px">

                <p class="page-title">
                    <i class="voyager-news"></i>
                    Query Report
                </p>

            </div>
            <div class="col-md-5" style="margin-bottom: 0px">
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
    {{--@can('browse')--}}
    @section('content')
        <div class="container-fluid">

            <div class="page-content browse container-fluid">
                {{--@include('voyager::alerts')--}}
                <div class="row">
                    <form action="{{ url()->current() }}" method="GET">
                        <div class="col-md-2">
                            <label>From Date</label>
                            <input type="date" min="2024-08-01" class="form-control from_date" name="from_date" value="{{ @$from_date }}">
                        </div>
                        <div class="col-md-2">
                            <label>End Date</label>
                            <input type="date" class="form-control end_date" name="to_date" value="{{ @$to_date }}">
                        </div>
                        <div class="col-md-2">
                            <label>Sale Representative</label>
                            <select class="form-control select2 salerep" name="salerep">
                                <option value="all">All</option>
                                @foreach($salerepall as $dt)
                                    <option value="{{ $dt->id }}" {{ request('salerep') == $dt->id ? 'selected' : '' }}>
                                        {{ $dt->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-1">
                            <button type="submit" class="btn btn-info filter" style="margin-top: 30px">Filter</button>
                        </div>
                    </form>


                    <div class="col-md-12" style="background: lightgrey;padding: 14px;color: darkblue;border-radius: 15px;">
                        <div class="row">
                            <div class="col-md-9">
                                <h2>Summary</h2>

                            </div>
                        </div>

                        <div class="panel panel-bordered">
                            <div class="panel-body">


                                <div class="table-responsive " >
                                    <table id="example" class="table table-hover ">
                                        <thead>
                                       <tr>
                                           <th>Name</th>
                                           <th>Customer</th>
                                           <th>Quote</th>
                                           <th>Tag</th>
                                       </tr>

                                        </thead>
                                        <tbody >
                                        @foreach($dataall as $key11=>$singlerecord)
                                            <tr>
                                                <td><p class="scroll-to" data-target="targeta-{{$key11}}" id="target-{{$key11}}" >{{$singlerecord['name']}}</p></td>
                                                <td>
                                                    <table style="width: 100%">
                                                        <tr>
                                                            <th style="padding: 4px">Total</th>
                                                            <th style="padding: 4px">{{$singlerecord['total_customer']}}</th>
                                                        </tr>
                                                        <tr>
                                                            <th style="padding: 4px">New</th>
                                                            <th style="padding: 4px">{{$singlerecord['customer_this_range']}}</th>
                                                        </tr>
                                                        <tr>
                                                            <th style="padding: 4px;color:red">Dead Customer</th>
                                                            <th style="padding: 4px;color:red">{{$singlerecord['dead_customer']}}</th>
                                                        </tr>
                                                        <tr>
                                                            <th style="padding: 4px;color:green">Active Customer</th>
                                                            <th style="padding: 4px;color:green">{{$singlerecord['active_customer']}}</th>
                                                        </tr>
                                                        <tr>
                                                            <th style="padding: 4px;color:green">Success Customer</th>
                                                            <th style="padding: 4px;color:green">{{@$singlerecord['success_customer']}}</th>
                                                        </tr>
                                                        <tr>
                                                            <th style="padding: 4px">New Bussiness Client</th>
                                                            <th style="padding: 4px">{{$singlerecord['new_business_customer']}}</th>
                                                        </tr>
                                                        <tr>
                                                            <th style="padding: 4px">New Bussiness Total</th>
                                                            <th style="padding: 4px">{{$singlerecord['new_business_amount']}}</th>
                                                        </tr>
                                                    </table>
                                                </td>
                                                <td>
                                                    <table style="width: 100%">
                                                        <tr>
                                                            <th style="padding: 4px">Total</th>
                                                            <th style="padding: 4px">{{$singlerecord['total_quote']}}</th>
                                                        </tr>
                                                        <tr>
                                                            <th style="padding: 4px">Success</th>
                                                            <th style="padding: 4px">{{$singlerecord['estimate']}}</th>
                                                        </tr>
                                                        <tr>
                                                            <th style="padding: 4px">Un Success</th>
                                                            <th style="padding: 4px">{{$singlerecord['quote']}}</th>
                                                        </tr>
                                                        <tr>
                                                            <th style="padding: 4px">Ratio</th>
                                                            <th style="padding: 4px">{{$singlerecord['percentage']}}</th>
                                                        </tr>
                                                        <tr>
                                                            <th style="padding: 4px">Reorder</th>
                                                            <th style="padding: 4px">{{$singlerecord['reorder']}}</th>
                                                        </tr>
                                                        <tr>
                                                            <th style="padding: 4px">Invoice Payment Link</th>
                                                            <th style="padding: 4px">{{$singlerecord['invoice_paid_count']}}</th>
                                                        </tr>
                                                        <tr>
                                                            <th style="padding: 4px">Invoice Total</th>
                                                            <th style="padding: 4px">{{$singlerecord['invoice_paid_total']}}</th>
                                                        </tr>
                                                    </table>
                                                </td>
                                                <td>
                                                    <table style="width: 100%">
                                                        @php
                                                        $totalcount=0;
                                                        @endphp

                                                        @foreach($singlerecord['tag'] as $key=>$singletag)
                                                            @if($singletag>0)
                                                                @php
                                                                    $totalcount=$totalcount+$singletag;
                                                                @endphp
                                                        <tr>
                                                            <th style="padding: 4px">{{$key}}</th>
                                                            <th style="padding: 4px">{{$singletag}}</th>
                                                        </tr>
                                                            @endif
                                                        @endforeach
                                                        @php
                                                            $totalcount=$totalcount+$singlerecord['estimate'];
                                                        @endphp
                                                            <tr>
                                                                <th style="padding: 4px">Estimate</th>
                                                                <th style="padding: 4px">{{$singlerecord['estimate']}}</th>
                                                            </tr>
                                                        <tr>
                                                                <th style="padding: 4px;color: red">Pending</th>
                                                                <th style="padding: 4px;color: red">{{$singlerecord['total_quote']-$totalcount}}</th>
                                                        </tr>
                                                    </table>
                                                </td>
                                            </tr>

                                        @endforeach

                                        </tbody>
                                    </table>
                                </div>


                            </div>
                        </div>
                    </div>

                @if(count($dataall)>0)
                        @foreach($dataall as $key11=>$query_rep)
                    <div class="col-md-12 " style="background: lightgrey;padding: 14px;color: darkblue;border-radius: 15px;" >
                        <div style="page-break-after: always;"></div>
                        <div class="row">
                            <div class="col-md-9">
                                <h2 class="target-class" id="targeta-{{$key11}}" data-target="target-{{$key11}}">{{$query_rep['name']}}</h2>

                            </div>
                                <div class="col-md-3">
                                    <label style="font-weight: 700">Total Quote:</label> <span id="total-invoice">{{$query_rep['total_quote']}}</span><br>




                                    <label style="font-weight: 700">Successful Quote: </label> <span id="successful-invoice">{{$query_rep['estimate']}}</span><br>
                                    <label style="font-weight: 700">Unsuccessful Quote: </label> <span id="unsuccessful-invoice">{{$query_rep['quote']}}</span><br>
                                    <label style="font-weight: 700">Ratio:</label> <span id="invoice-ratio">{{round($query_rep['percentage'],2)}} %</span><br>
                            </div>
                        </div>

                        <div class="panel panel-bordered" >
                            <div class="panel-body">


                                <div class="table-responsive appendbody" >
                                    <table id="example" class="table table-hover ">
                                        <thead>
                                        @include('vendor.voyager.query-report-all.tableheader')

                                        </thead>
{{--
                                        @dd($query_rep['query']);
--}}
                                        <tbody >
                                        @foreach($query_rep['query'] as $customer_order)

                                                @include('vendor.voyager.query-report-all.table')
                                        @endforeach

                                        </tbody>
                                    </table>
                                </div>


                            </div>
                        </div>
                    </div>
                        @endforeach
                    @endif
                </div>




                <div class="modal fade" id="closeform" style="display: none;">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <button type="button" class="close" data-dismiss="modal"
                                        aria-label="Close">
                                    <span aria-hidden="true"></span></button>
                                <h4 class="modal-title alert alert-warning"
                                    style="text-align: center;margin-bottom: 0px">

                                    <strong style="font-weight: bold">Note!</strong> Are you sure you
                                    want
                                    to Send This Bill For Approval.

                                </h4>
                            </div>
                            <div class="modal-body">
                                <div class="row">
                                    <div class="col-md-12" style="margin-bottom: 4px"><h4
                                            class="text-center">SEND Invoice</h4></div>
                                </div>
                                <form action="{{url('admin/us-estimate-invoice/send')}}" method="post"
                                      enctype="multipart/form-data">
                                    {{csrf_field()}}
                                    {{method_field('post')}}
                                    <input type="hidden" id="bill_id" name="invoice_id" value="">
                                    <div class="row">
                                        <div class="col-md-12">
                                            <label class="font-weight-bold">Customer Emial
                                                Address</label>
                                            <input type="email" class="form-control" required
                                                   id="customer_email" autocomplete="off" name="email">
                                        </div>

                                        <div class="col-md-12">
                                            <label class="font-weight-bold">Cc</label>
                                            <input type="email" class="form-control"
                                                   value="sales@print247.us" required autocomplete="off"
                                                   name="email_cc">
                                        </div>

                                        <div class="col-md-12">
                                            <label class="font-weight-bold">Bcc</label>
                                            <input type="email" class="form-control" required
                                                   value="ceo@biotechprint.com" autocomplete="off"
                                                   name="email_bcc">
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-default pull-left"
                                                data-dismiss="modal">Close
                                        </button>
                                        <input type="submit" id="save" name="close" value="Send Email"
                                               class="btn btn-primary">
                                    </div>
                                </form>
                            </div>

                        </div>
                        <!-- /.modal-content -->
                    </div>
                    <!-- /.modal-dialog -->
                </div>

                <div class="modal fade" id="del" style="display: none;">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <button type="button" class="close" data-dismiss="modal"
                                        aria-label="Close">
                                    <span aria-hidden="true"></span></button>
                                <h4 class="modal-title alert alert-danger"
                                    style="text-align: center;margin-bottom: 0px">

                                    <strong style="font-weight: bold">Note!</strong> Are you sure you
                                    want
                                    to Send This Bill For Approval.

                                </h4>
                            </div>
                            <div class="modal-body">
                                <form action="{{url('admin/query-account/destroy')}}"
                                      method="post"
                                      enctype="multipart/form-data">
                                    {{csrf_field()}}
                                    {{method_field('delete')}}
                                    <input type="hidden" id="order_id" name="invoice_id" value="">
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-default pull-left"
                                                data-dismiss="modal">Close
                                        </button>
                                        <input type="submit" id="save" name="close"
                                               value="yes Delete it."
                                               class="btn btn-danger">
                                    </div>
                                </form>
                            </div>

                        </div>
                        <!-- /.modal-content -->
                    </div>
                    <!-- /.modal-dialog -->
                </div>


                <div class="modal fade" id="approve_by_customer" style="display: none;">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <button type="button" class="close" data-dismiss="modal"
                                        aria-label="Close">
                                    <span aria-hidden="true"></span></button>
                                <h4 class="modal-title alert alert-warning"
                                    style="text-align: center;margin-bottom: 0px">

                                    <strong style="font-weight: bold">Note!</strong> Are you sure you
                                    want
                                    to Send This Bill For Approval.

                                </h4>
                            </div>
                            <div class="modal-body">
                                <form action="{{url('admin/us-estimate-invoice/approve_by_customer')}}"
                                      method="post" enctype="multipart/form-data">
                                    {{csrf_field()}}
                                    {{method_field('post')}}
                                    <input type="hidden" id="invoice_id" name="invoice_id" value="">

                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-default pull-left"
                                                data-dismiss="modal">Close
                                        </button>
                                        <input type="submit" id="save" name="close" value="Yes I'm Sure"
                                               class="btn btn-primary">
                                    </div>
                                </form>
                            </div>

                        </div>
                        <!-- /.modal-content -->
                    </div>
                    <!-- /.modal-dialog -->
                </div>

                <div class="modal fade payment_status_modal" style="display: none;">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h4 class="modal-title">View Payment</h4>
                                <button type="button" class="close" data-dismiss="modal"
                                        aria-label="Close">
                                    <span aria-hidden="true">&times;</span></button>
                            </div>

                            <div class="modal-body payment_status_modal_body">

                            </div>

                        </div>
                        <!-- /.modal-content -->
                    </div>
                    <!-- /.modal-dialog -->
                </div>




                <div id="myModal" class="modal fade" role="dialog">
                    <div class="modal-dialog">
                        <!-- Modal content-->
                        <div class="modal-content">
                            <div class="modal-header">
                                <button type="button" class="close" data-dismiss="modal">&times;</button>
                                <h4 class="modal-title">Modal Header</h4>
                            </div>
                            <div class="modal-body tableappend">
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                            </div>
                        </div>
                    </div>
                </div>
                <div id="myModal2" class="modal fade" role="dialog">
                    <div class="modal-dialog">
                        <!-- Modal content-->
                        <div class="modal-content">
                            <div class="modal-header">
                                <button type="button" class="close" data-dismiss="modal">&times;</button>
                                <h4 class="modal-title">View Image</h4>
                            </div>
                            <div class="modal-body ">
                                <img style="width: 550px" id="tagimg" src="https://erp.print247.us/storage/users/October2024/Ui20UJHIvGGZSkq0T6YH.jpg">
                              <p id="tagcomment" style="font-weight:600;color: red"></p>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                            </div>
                        </div>
                    </div>
                </div>




                @endsection
                {{--@else--}}
                {{--    @include('vendor.voyager.errors.authenticate_error')--}}

                {{--@endcan--}}

                @endcan
                @section('javascript')



                    <script>


                    </script>


                    <script>
                        var invoice_table;
                    </script>






                    <script>

                        $(document).on('submit', '#post_payment_status', function (e) {
                            e.preventDefault();
                            let invoice_id = $('#invoice_modal_id').val();
                            console.log(invoice_id)
                            let url = '/admin/us_estimated_invoice/change/payment_status/' + invoice_id;

                            var formData = $(this).serialize();
                            $.ajax({
                                url: url,
                                method: "POST",
                                data: formData,
                                success: function (response) {
                                    // Handle success response
                                    // You can display a success message or perform any other actions
                                    $(".payment_status_modal").modal('hide');
                                    history.back();
                                    location.reload();


                                },
                                error: function (xhr) {
                                    alert("Error: " + xhr.status + " " + xhr.statusText);
                                }
                            });
                        });

                    </script>

                    <script>

                        $(document).on('click', '.change_payment_status_btn', function (e) {

                            $(".payment_status_modal").modal('show');
                            let invoice_id = $(this).attr('data-action');


                            let url = '/admin/us_estimated_invoice/change/payment_status/' + invoice_id;

                            $.ajax({
                                url: url,
                                method: "GET",
                                success: function (response) {
                                    console.log(response)
                                    $(".payment_status_modal_body").html(response);
                                    $(".payment_status_modal").modal('show');
                                },
                                error: function (xhr) {
                                    alert("Error: " + xhr.status + " " + xhr.statusText);
                                }
                            });
                        });
                        $(document).on('keyup', '.amount-number', function (e) {
                                console.log('change')
                                var inputValue = $(this).val();

                                // Remove any non-numeric characters except decimal point
                                var cleanedValue = inputValue.replace(/[^0-9.]/g, '');

                                // Check if the cleaned value is a valid decimal number
                                if (/^\d*\.?\d*$/.test(cleanedValue)) {
                                    // Update the input field value with the cleaned value
                                    $(this).val(cleanedValue);
                                } else {
                                    // If input is not a valid decimal number, reset the input field
                                    $(this).val('');
                                }

                            }
                        );

                        $(document).on('click', '#check_payment_invoice_btn', function (e) {
                            let invoice_id = $(this).attr('data-action');


                            let url = '/admin/us_estimated_invoice/check/invoice/' + invoice_id;

                            $.ajax({
                                url: url,
                                method: "GET",
                                success: function (response) {
                                    $(".payment_status_modal_body").html(response);
                                    $(".payment_status_modal").modal('show');
                                },
                                error: function (xhr) {
                                    alert("Error: " + xhr.status + " " + xhr.statusText);
                                }
                            });
                        });

                    </script>


                    <script>
                        $(document).on('change', '.changestatus', function () {
                            var selection = $(this).find('option:selected');

                            // var pasting = selection.data('pasting');
                            var resourceId = selection.data('id');
                            var newStatus = $(this).val();
                            if (newStatus == "") {
                                alert("Please Select Status");
                            } else {
                                if (confirm("Are you sure you want to proceed?")) {
                                    // User clicked "OK"
                                    // Perform the desired action

                                    $.ajax({
                                        url: '/admin/us-estimate-invoice/' + resourceId + '/status',
                                        type: 'post',
                                        data: {
                                            status: newStatus,
                                        },
                                        success: function (response) {
                                            // Handle success response
                                            window.location.href = "/admin/us-estimate-invoice";
                                        },
                                        error: function (xhr, status, error) {
                                            // Handle error response
                                            window.location.href = "/admin/us-estimate-invoice";
                                        }
                                    });
                                } else {
                                    $(this).val("");
                                    // User clicked "Cancel"
                                    // Perform any necessary cleanup or handle the cancellation
                                    console.log("Cancel clicked");
                                }
                            }


                        });
                        $('#closeform').on('show.bs.modal', function (event) {
                            // console.log('model opened');
                            var button = $(event.relatedTarget);// Button that triggered the modal
                            var id = button.data('id'); // Extract info from data-* attributes
                            var ref_no = button.data('ref_no'); // Extract info from data-* attributes
                            var email = button.data('email'); // Extract info from data-* attributes
                            var customer_email = button.data('customer_email'); // Extract info from data-* attributes


                            var modal = $(this);
                            modal.find('.modal-title').text('Are you sure you want to Send This  ' + ref_no + ' For Approval');
                            modal.find('.modal-body #bill_id').val(id);
                            modal.find('.modal-body #email').val(email);
                            modal.find('.modal-body #customer_email').val(customer_email);
                        });
                        $('#del').on('show.bs.modal', function (event) {
                            // console.log('model opened');
                            var button = $(event.relatedTarget);// Button that triggered the modal
                            var id = button.data('id'); // Extract info from data-* attributes
                            var ref_no = button.data('ref_no'); // Extract info from data-* attributes


                            var modal = $(this);
                            modal.find('.modal-title').text('Are you sure you want to Cancel This  Order ' + ref_no + '');
                            modal.find('.modal-body #order_id').val(id);
                            // modal.find('.modal-body #email').val(email);
                            // modal.find('.modal-body #customer_email').val(customer_email);
                        });

                        $('#proforma_invoice').on('show.bs.modal', function (event) {
                            // console.log('model opened');
                            var button = $(event.relatedTarget);// Button that triggered the modal
                            var id = button.data('id'); // Extract info from data-* attributes
                            var ref_no = button.data('ref_no'); // Extract info from data-* attributes
                            var email = button.data('email'); // Extract info from data-* attributes
                            var customer_email = button.data('customer_email'); // Extract info from data-* attributes


                            var modal = $(this);
                            modal.find('.modal-title').text('Are you sure you want to Send This  ' + ref_no + ' For Approval');
                            modal.find('.modal-body #bill_id').val(id);
                            modal.find('.modal-body #email').val(email);
                            modal.find('.modal-body #customer_email').val(customer_email);
                        });
                        $('#approve_by_customer').on('show.bs.modal', function (event) {
                            // console.log('model opened');
                            var button = $(event.relatedTarget);// Button that triggered the modal
                            var invoice_id = button.data('invoice_id'); // Extract info from data-* attributes
                            var ref_no = button.data('ref_no'); // Extract info from data-* attributes
                            var title = button.data('title'); // Extract info from data-* attributes


                            var modal = $(this);
                            modal.find('.modal-title').text('Are you sure This ' + title + ' ' + ref_no + ' is approved by customer?');
                            modal.find('.modal-body #invoice_id').val(invoice_id);
                        });
                        $(document).ready(function () {
                            $('.deleteCustom').click(function () {
                                var id = $(this).attr('dataid');
                                $('#deleteid').val(id);
                                $('#myModal').modal('show');
                            });
                        })
                    </script>
                    <script type="text/javascript" href="https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js"></script>
                    <script>
                        $(document).ready(function () {
                            // Initialize DataTable
                            invoice_table = $('.tablemain').DataTable({
                                "lengthMenu": [10, 25, 50, 75, 100], // Customize the number of rows per page options
                                "paging": true,                     // Enable pagination
                                "pageLength": 10000,                   // Show 10 rows per page
                                "dom": 'Bfrtip',                    // Add buttons and other options
                                "buttons": ['csv']                  // Include CSV export button
                                // "order": [[ 3, "desc" ]]          // Uncomment and set sorting if needed
                            });
                        });
                    </script>

                    <script>
                        // $(document).ready(function () {
                        //     $("#myInput").on("keyup", function () {
                        //         var value = $(this).val().toLowerCase();
                        //         $("#myTable tr").filter(function () {
                        //             $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
                        //         });
                        //     });
                        // });
                        // jQuery('form').submit(function () {
                        //     $(this).find(':submit').attr('disabled', 'disabled');
                        // });
                    </script>
                    <script>
                        $(document).on('click','.delete-payment',function () {
                            var confirm = window.confirm('Are you sure you want to delete this payment?');
                            if (confirm) {

                                var id = $(this).attr('data-action');
                                var url = '/admin/us_estimated_invoice/detail/delete';
                                let token = "{{csrf_token()}}";
                                var data = {id: id,  _token: token};
                                $.ajax({
                                    url: url,
                                    type: 'POST',
                                    data: data,
                                    success: function (data) {

                                        if (data.status == true) {

                                            toastr.success(data.message);

                                            location.reload();

                                        } else {
                                            toastr.error(data.message);
                                        }
                                    }
                                });
                            }


                        });


                    </script>
<script>
    $(document).ready(function () {
        $('.scroll-to').on('click', function(e) {
            e.preventDefault();

            // Get the value from the data-target attribute
            var targetClass = $(this).data('target');

            // Scroll to the element with the dynamic target ID
            $('html, body').animate({
                scrollTop: $('#' + targetClass).offset().top - 200
            }, 1000); // Scroll duration in milliseconds
        });
    });
</script>
                    <script>
                        // Scroll to the corresponding scroll-to element
                        $('.target-class').on('click', function(e) {
                            e.preventDefault();

                            // Get the target ID from the data attribute of the clicked target-class
                            var targetId = $(this).data('target');

                            // Scroll to the element with that ID
                            $('html, body').animate({
                                scrollTop: $('#' + targetId).offset().top - 200
                            }, 1000); // Scroll duration in milliseconds
                        });
                    </script>
                    <script>
                        // jQuery to pass data to modal
                        $('#myModal').on('show.bs.modal', function (event) {
                            $('.tableappend').empty();
                            var button = $(event.relatedTarget); // Button that triggered the modal
                            var title = button.data('title');    // Extract data-title
                            var message = button.data('message'); // Extract data-message
                            var id = button.data('id'); // Assuming the button/link has a data-id attribute
                            $.ajax({
                                url: '/quickview/'+id,
                                type: 'GET',
                                success: function (response) {
                                    $('.tableappend').html(response); // Load response into modal body
                                },
                                error: function () {
                                    alert('Failed to load content. Please try again.');
                                }
                            });



                            // Update modal content
                            var modal = $(this);
                            modal.find('.modal-title').text(title);
                            modal.find('.modal-body p').text(message);
                        });
                        $('#myModal2').on('show.bs.modal', function (event) {

                            var button = $(event.relatedTarget); // Button that triggered the modal
                            var tagimg = button.data('tagimg');    // Extract data-title
                            var tagcomment = button.data('tagcomment'); // Extract data-message
                            var modal = $(this);
                            modal.find('#tagimg').attr('src', tagimg);
                            modal.find('#tagcomment').text(tagcomment);
                            // modal.find('.modal-body p').text(message);
                        });
                    </script>

    @stop
