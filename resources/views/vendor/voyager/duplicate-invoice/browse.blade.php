@extends('voyager::master')

@php  $queryaccount=new App\DuplicateInvoice(); @endphp
@can('browse',$queryaccount)

    @section('page_header')
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-7" style="margin-bottom: 0px">

                <p class="page-title">
                    <i class="voyager-news"></i>
                    Duplicate Invoices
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
    @section('content')

        <div class="container-fluid">

            <div class="page-content browse container-fluid">
                <div class="row">
                    <div class="col-md-12">

                        <div class="panel panel-bordered">
                            <div class="panel-body">

                                <div class="tab-content">
                                    <div id="pending" class="tab-pane fade in active">
                                        <div class="table-responsive">
                                            <table id="example" class="table table-hover tablemain">
                                                <thead>
                                                <tr>
                                                    <th style="width: 85px;">Invoice No</th>
                                                    <th style="width: 85px;">Query Ref</th>
                                                    <th>Name</th>
                                                    <th>Company Name</th>
                                                    <th>Invoice Price/Invoice</th>
                                                    <th>Amount Paid</th>
                                                    <th>Sale Representative</th>
                                                    <th>Order Date</th>
                                                    @if(@$completedata==1)
                                                        <th>Total Complete Details</th>
                                                    @else
                                                        <th>Status</th>
                                                        <th>Work Order Status</th>
                                                    @endif
                                                    <th>Payment Status</th>
                                                </tr>
                                                </thead>
                                                <tbody>
                                                @if(count($invoiceList)>0)
                                                    @foreach($invoiceList as $key => $invoices)
                                                        <tr><td colspan="12"><h3 style="font-weight: bold;color: black">Duplicate No {{(int)$key + 1}}</h3></td></tr>
                                                        @foreach($invoices as $invoice)
                                                            @include('vendor.voyager.duplicate-invoice.table-body')
                                                        @endforeach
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
                                var cleanedValue = inputValue.replace(/[^0-9.]/g, '');
                                if (/^\d*\.?\d*$/.test(cleanedValue)) {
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
                                            window.location.href = "https://erp.print247.us/admin/us-estimate-invoice";
                                        },
                                        error: function (xhr, status, error) {
                                            // Handle error response
                                            window.location.href = "https://erp.print247.us/admin/us-estimate-invoice";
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
