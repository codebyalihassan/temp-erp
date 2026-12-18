@extends('voyager::master')

@php  $queryaccount=new App\PendingForApproval(); @endphp
@can('browse',$queryaccount)

    @section('page_header')
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-7" style="margin-bottom: 0px">

                <p class="page-title">
                    <i class="voyager-news"></i>
                    Pending for Approval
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
                                <ul class="nav nav-tabs" id="myTab"
                                    style="display: flex; justify-content: center; background-color: #f1f1f1; padding: 10px;">
                                    <li class="active" style="margin-right: 10px;"><a data-toggle="tab" href="#pending"
                                                                                      style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">Pending
                                            Order Invoices<span
                                                style="background-color: #ccc; color: #fff; padding: 2px 5px; margin-left: 5px;"> ({{count(@$pending)}})</span></a>
                                    </li>


                                </ul>

                                <div class="tab-content">
                                    <div id="pending" class="tab-pane fade in active">

                                        <div class="table-responsive">
                                            <table id="example" class="table table-hover tablemain">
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
                                                        State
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

                                                    @if(@$completedata==1)
                                                        <th>
                                                            Total Complete Details
                                                        </th>

                                                    @else
                                                        <th>
                                                            Status
                                                        </th>
                                                        <th>
                                                            Work Order Status
                                                        </th>
                                                    @endif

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
                                                @if(count($pending)>0)
                                                    @foreach($pending as $invoice)
                                                        {{--                                        @dd($quotaion)--}}

                                                        <tr id="myTable">
                                                            <td>
                                                                <p style="font-weight: bold">{{@$invoice->inv_ref}}</p>
                                                            </td>
                                                            <td>
                                                                @if($invoice->po_num=="manual")
                                                                    <p style="font-weight: bold">Manual Invoice</p>


                                                                @else

                                                                    <p style="font-weight: bold">{{@$invoice->querymain->order_ref}}</p>
                                                                @endif
                                                            </td>
                                                            <td>
                                                                <p @if(@$invoice->complete_job!=1 && @$completedata==1)  style="color:red;font-weight: bolder" @endif >
                                                                    @foreach($invoice->estimate_detail as $key=>$detail)
                                                                        @if($key < 2)
                                                                            {{(@$detail->heading)}}
                                                                        @endif
                                                                    @endforeach
                                                                    @if(count($invoice->estimate_detail) > 1)
                                                                        etc...
                                                                    @endif
                                                                </p>

                                                            </td>

                                                            <td>

                                                                {{@$invoice->customer->company_name}}
                                                            </td>

                                                            <td>

                                                                {{@$invoice->customer_ship_to->state}}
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

                                                            @if(@$completedata==1)
                                                                <td>
                                                                    {{--            {{$invoice->work_order}}--}}
                                                                    {{$invoice->total_complete}}

                                                                </td>
                                                            @else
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
                                                                                        style="font-weight: bolder">{{ 'Approved' }}  </center></strong></span>
                                                                                @if(count($invoice->changing_required)>0)<strong class="font-weight-bold" style="color: red">Changing Required </strong> @endif
                                                                            @endif
                                                                        </div>

                                                                    @endif


                                                                </td>
                                                                {{--    @dd($invoice->work_order)--}}
                                                                <td>
                                                                    @if($invoice->po_num=="manual")

                                                                    @else
                                                                        {{$invoice->work_order}}
                                                                    @endif
                                                                </td>
                                                            @endif

                                                            @php
                                                                $equal = false;
                                                                $a = explode('/', $invoice->work_order);
                                                                if((int)$a[0] - (int)$a[1] == 0){
                                                                    $equal = true;
                                                                }
                                                                $result = 'Not Paid';
                                                                $color = '#ff002f';
                                                                if(isset($invoice->customer_payment_status_detail[0])){
                                                                    $payment_status = $invoice->customer_payment_status_detail;
                                                                    if(in_array($payment_status[0]->payment_status,[1,2])){
                                                                        $result = 'Fully Paid';
                                                                        $color = '#115400';
                                                                        if($payment_status[0]->payment_status == 1 && $invoice->total != $payment_status->sum('amount')){
                                                                            $result='Partially Paid';
                                                                            $color = '#ffac00';
                                                                        }
                                                                    }
                                                                }
                                                                $result1='<span style="background-color: '.$color.'; color: white; padding: 4px 8px; border-radius: 4px;">'.$result.'</span>';
                                                            @endphp
                                                            <td>
                                                                {!!  $result1 !!}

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
                                                                                    @if(Auth::user()->hasRole('admin')  || Auth::user()->hasRole('supervisor'))

                                                                                        <li>

                                                                                            <a href='{{url("admin/pending-for-approval/".$invoice->id."/edit")}}'
                                                                                               style="text-decoration: none;background: orangered;color:white; font-size: 12px;padding: 5px 7px">
                                                                                                <i class="voyager-eye"></i>
                                                                                                <span>Edit Order</span>
                                                                                            </a>

                                                                                        </li>
                                                                                    @endif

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
                    <script type="text/javascript"
                            href="https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js"></script>
                    <script>
                        $(document).ready(function () {
                            invoice_table = $('.tablemain').DataTable({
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
                    <script>
                        $(document).on('click', '.delete-payment', function () {
                            var confirm = window.confirm('Are you sure you want to delete this payment?');
                            if (confirm) {

                                var id = $(this).attr('data-action');
                                var url = '/admin/us_estimated_invoice/detail/delete';
                                let token = "{{csrf_token()}}";
                                var data = {id: id, _token: token};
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

    @stop
