@extends('voyager::master')

@php  $queryaccount=new App\QueryAccount(); @endphp
@can('browse',$queryaccount)

    @section('page_header')
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-7" style="margin-bottom: 0px">

                <p class="page-title">
                    <i class="voyager-news"></i>
                    Query Accounts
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
                    <div class="col-md-12">

                        <div class="panel panel-bordered">
                            <div class="panel-body">


                                <div class="table-responsive">
                                    <table id="example" class="table table-hover">
                                        <thead>
                                        <tr>


                                            <th style="width: 85px;">
                                                Invoice No
                                            </th>
                                            <th style="width: 85px;">
                                                Query Ref
                                            </th>
                                            <th>
                                                Name
                                            </th>
                                            <th>
                                                Company Name
                                            </th>

                                            <th>
                                                Invoice Price/Invoice
                                            </th>
                                            <th>
                                                Amount Paid
                                            </th>


                                            <th>
                                                Sale Representative
                                            </th>
                                            <th>
                                                Order Date
                                            </th>
                                            <th>
                                                Status
                                            </th>
                                            <th>
                                                Time
                                            </th>
                                            <th>
                                                Payment Status
                                            </th>

                                            {{--                                    <th>--}}
                                            {{--                                        Status--}}
                                            {{--                                    </th>--}}


                                            <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        {{--                                @dd($invoices);--}}
                                        @if(count($invoices)>0)
                                            @foreach($invoices as $invoice)
                                                {{--                                        @dd($quotaion)--}}

                                                <tr id="myTable">
                                                    <td>
                                                        <p style="font-weight: bold">{{@$invoice->inv_ref}}</p>
                                                    </td>
                                                    <td>
                                                        <p style="font-weight: bold">{{@$invoice->querymain->order_ref}}</p>
                                                    </td>
                                                    <td>
                                                        @foreach($invoice->estimate_detail as $key=>$detail)
                                                            @if($key < 2)
                                                                {{(@$detail->heading)}}
                                                            @endif
                                                        @endforeach
                                                        @if(count($invoice->estimate_detail) > 1)
                                                            etc...
                                                        @endif

                                                    </td>
                                                    <td>

                                                        {{@$invoice->customer->company_name}}
                                                    </td>
                                                    <td>
                                                        {{$invoice->customer->currency->code}} {{number_format(@$invoice->total,2)}}
                                                    </td>
                                                    <td>



                                                        {{$invoice->customer->currency->code}} {{number_format(@$invoice->customer_payment_status_detail->sum('amount'),2)}}
                                                    </td>

                                                    <td>
                                                        {{@$invoice->sale_person}}
                                                    </td>
                                                    <td>
                                                    <span
                                                        class="font-weight-bold">{{date('m-d-Y', strtotime(@$invoice->date))}}</span>
                                                    </td>
                                                    <td>
                                                        {{--@dd($invoice);--}}
                                                        @if($invoice->status==0)

                                                            <select class="form-control changestatus"
                                                                    name="changestatus"
                                                                    style="width: 200px; color: #000; background-color: #f8f9fa; border-color: #ced4da;">
                                                                <option value="">Please Select</option>


                                                                <option data-id="{{$invoice->id}}" value="1"
                                                                        style="color: #000; background-color: #fff;">
                                                                    Cancel
                                                                </option>
                                                                <option data-id="{{$invoice->id}}" value="2"
                                                                        style="color: #000; background-color: #fff;">
                                                                    Approve
                                                                </option>

                                                            </select>
                                                        @else
                                                            <div>
                                                                @if($invoice->status == 1)
                                                                    <span class="font-weight-bold"
                                                                          style="color: #dc3545;"><strong
                                                                            style="font-weight: bolder"><center>{{ 'Cancelled' }}</center></strong></span>
                                                                @elseif($invoice->status == 2)
                                                                    <span class="font-weight-bold"
                                                                          style="color: #17a2b8;"><strong
                                                                            style="font-weight: bolder"><center>{{ 'Approved' }}</center></strong></span>
                                                                @endif
                                                            </div>

                                                        @endif


                                                    </td>
                                                    <td>
                                                                                                                                                                    {{@$invoice->time_calculate}}
                                                    </td>
                                                    @php
                                                        if(isset($invoice->customer_payment_status_detail[0])){


                                                            if($invoice->customer_payment_status_detail[0]->payment_status==0){
                                                                $result='<span style="background-color: #ff002f; color: white; padding: 4px 8px; border-radius: 4px;">Not Paid</span>';
                                                            }
                                                            if($invoice->customer_payment_status_detail[0]->payment_status==1){
                                                                if($invoice->total==0) {
                                                                    $result='<span style="background-color: #115400; color: white; padding: 4px 8px; border-radius: 4px;">Fully Paid</span>';
                                                                }else{
                                                                    $result='<span style="background-color: #ffc00; color: white; padding: 4px 8px; border-radius: 4px;">Partially Paid</span>';
                                                                }
                                                            }
                                                            if($invoice->customer_payment_status_detail[0]->payment_status==2){
                                                                $result='<span style="background-color: #115400; color: white; padding: 4px 8px; border-radius: 4px;">Fully Paid</span>';
                                                            }
                                                        }else{
                                                            $result='<span style="background-color: #ff002f; color: white; padding: 4px 8px; border-radius: 4px;">Not Paid</span>';
                                                        }
                                                    @endphp
                                                    <td>
                                                        {!!  $result !!}

                                                    </td>

                                                    {{--                    <td>
                                                                            @if($invoice->status==0)

                                                                            <span class="font-weight-bold" style="color:red">Open Invoice</span>
                                                                            @else
                                                                                <span class="font-weight-bold" style="color:green">Closed Invoice</span>

                                                                            @endif
                                                                        </td>--}}
                                                    {{--                                            <td>--}}
                                                    {{--                                                @if($invoice->inv_type == 'commercial')--}}
                                                    {{--                                                    <span class="font-weight-bold text-success">{{'Commercial Invoice'}}</span>--}}
                                                    {{--                                                @elseif(@$invoice->inv_type == 'estimate')--}}
                                                    {{--                                                    <span class="font-weight-bold text-success">{{'Estimate Invoice'}}</span>--}}
                                                    {{--                                                @endif--}}
                                                    {{--                                            </td>--}}

                                                    <td class="no-sort no-click text-right" id="bread-actions">
                                                        @if($invoice->status!=1)

                                                            <div class="dropdown">
                                                                <button class="btn btn-primary dropdown-toggle"
                                                                        type="button" data-toggle="dropdown">Actions
                                                                    <span class="caret"></span></button>
                                                                <ul class="dropdown-menu">
                                                                    {{--                                                        @if( Auth::user()->hasRole('us_estimate_invoice_view'))--}}

                                                                    <li>

                                                                        <a href='{{url("admin/view_order/".$invoice->id)}}' style="text-decoration: none;background: orangered;color:white; font-size: 12px;padding: 5px 7px">
                                                                            <i class="voyager-eye"></i> <span>View Order</span>
                                                                        </a>

                                                                    </li>

                                                                    <li>


                                                                        <button href='' id="change_payment_status_btn"
                                                                                data-action="{{$invoice->id}}"
                                                                                style="text-decoration: none;background: orangered;color:white; font-size: 12px;padding: 5px 7px">
                                                                            <span>Change Payment Status</span>
                                                                        </button>

                                                                    </li>
                                                                    {{--                                                                @if($invoice->json!=null)--}}
                                                                    {{--                                                                    <li>--}}


                                                                    {{--                                                                        <a href='{{url("admin/view_order/".$invoice->id)}}'--}}
                                                                    {{--                                                                           style="text-decoration: none;background: orangered;color:white; font-size: 12px;padding: 5px 7px">--}}
                                                                    {{--                                                                            <i class="voyager-eye"></i>--}}
                                                                    {{--                                                                            <span>View Order</span>--}}
                                                                    {{--                                                                        </a>--}}

                                                                    {{--                                                                    </li>--}}
                                                                    {{--                                                                   --}}
                                                                    {{--                                                                    <li>--}}

                                                                    {{--                                                                        <a href='{{url("admin/create_work_order/".$invoice->id)}}'--}}
                                                                    {{--                                                                           style="text-decoration: none;background: orangered;color:white; font-size: 12px;padding: 5px 7px">--}}
                                                                    {{--                                                                            <i class="voyager-eye"></i> <span>Create Work Order</span>--}}
                                                                    {{--                                                                        </a>--}}

                                                                    {{--                                                                    </li>--}}
                                                                    {{--                                                                @endif--}}
                                                                    {{--                                                                <li>--}}


                                                                    {{--                                                                    <a href='{{url("admin/estimatepaymentlink/".@$invoice->id)}}'--}}
                                                                    {{--                                                                       style="text-decoration: none;background: darkgray;color: white; font-size: 12px;padding: 5px 7px">--}}
                                                                    {{--                                                                        <i class="voyager-eye"></i>--}}
                                                                    {{--                                                                        <span>Payment link</span>--}}
                                                                    {{--                                                                    </a>--}}
                                                                    {{--                                                                </li>--}}
                                                                    {{--                                                                <li>--}}
                                                                    {{--                                                                    <a href='{{url("admin/us-estimate-invoice/".@$invoice->id)}}'--}}
                                                                    {{--                                                                       style="text-decoration: none;background: darkgray;color: white; font-size: 12px;padding: 5px 7px">--}}
                                                                    {{--                                                                        <i class="voyager-eye"></i>--}}
                                                                    {{--                                                                        <span>View Invoice</span>--}}
                                                                    {{--                                                                    </a>--}}
                                                                    {{--                                                                </li>--}}
                                                                    {{--                                                        @endif--}}

                                                                    {{--                                                        @if( Auth::user()->hasRole('us_estimate_invoice_download_pdf'))--}}
                                                                    {{--                                                                <li>--}}
                                                                    {{--                                                                    <a href='{{url("admin/us-estimate-invoice/{$invoice->id}/download_pdf")}}'--}}
                                                                    {{--                                                                       style="text-decoration: none;padding: 5px 2px 5px 3px;    color: white;background: #f96868;font-size: 12px;">--}}
                                                                    {{--                                                                        <i class="voyager-eye"></i>--}}
                                                                    {{--                                                                        <span>Download Pdf</span>--}}
                                                                    {{--                                                                    </a>--}}
                                                                    {{--                                                                </li>--}}
                                                                    {{--                                                        @endif--}}
                                                                    {{--                                                        @if( Auth::user()->hasRole('us_estimate_invoice_email'))--}}

                                                                    {{--                                                            <li>--}}
                                                                    {{--                                                                <a href=""  style="text-decoration: none;padding: 5px 2px 5px 3px;    color: white;background: #2c2df9;font-size: 12px;" data-email="{{@$invoice->sale_represent->email}}" data-customer_email="{{@$invoice->customer->email}}" data-id="{{@$invoice->id}}" data-ref_no="{{'CQ-'}}{{sprintf('%04d',$invoice->invoice_ref_no)}}" id="saveandclose" data-toggle="modal"--}}
                                                                    {{--                                                                   data-target="#closeform" >--}}
                                                                    {{--                                                                    <i class="voyager-eye"></i>  <span>Send Email</span>--}}
                                                                    {{--                                                                </a>--}}
                                                                    {{--                                                            </li>--}}
                                                                    {{--                                                        @endif--}}
                                                                </ul>
                                                            </div>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        @endif
                                        </tbody>
                                    </table>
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
                                                <form action="{{url('admin/us-estimate-invoice/destroy')}}"
                                                      method="post"
                                                      enctype="multipart/form-data">
                                                    {{csrf_field()}}
                                                    {{method_field('delete')}}
                                                    <input type="hidden" id="order_id" name="order_taking_id" value="">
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

                                <div class="modal fade" id="payment_status_modal" style="display: none;">
                                    <div class="modal-dialog">
                                        <div class="modal-content">

                                            <div class="modal-body" id="payment_status_modal_body">

                                            </div>

                                        </div>
                                        <!-- /.modal-content -->
                                    </div>
                                    <!-- /.modal-dialog -->
                                </div>

                            </div>
                        </div>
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
    {{-- var invoice_table; --}}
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
                    $("#payment_status_modal").modal('hide');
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

        $(document).on('click', '#change_payment_status_btn', function (e) {
            let invoice_id = $(this).attr('data-action');


            let url = '/admin/us_estimated_invoice/change/payment_status/' + invoice_id;
            $.ajax({
                url: url,
                method: "GET",
                success: function (response) {
                    $("#payment_status_modal_body").html(response);
                    $("#payment_status_modal").modal('show');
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
            modal.find('.modal-title').text('Are you sure you want to Delete This  Order ' + ref_no + '');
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
            invoice_table = $('#example').DataTable({
                "order": false,
                "pageLength": 25
//                "order": [[ 3, "desc" ]]
            });
        });
    </script>
    <script>
        $(document).ready(function () {
            $("#myInput").on("keyup", function () {
                var value = $(this).val().toLowerCase();
                $("#myTable tr").filter(function () {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
                });
            });
        });
        jQuery('form').submit(function () {
            $(this).find(':submit').attr('disabled', 'disabled');
        });
    </script>

@stop
