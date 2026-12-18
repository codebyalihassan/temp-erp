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
                                    @foreach($tab as $key=>$singleoption)
                                        <li class="@if($key==0) active @endif" style="margin-right: 10px;">
                                            <a data-toggle="tab" href="#{{$key}}" style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">
                                                {{$singleoption['name']}}
                                                <span style="background-color: #ccc; color: #fff; padding: 2px 5px; margin-left: 5px;"> ({{count(@$singleoption['data'])}})</span></a>
                                        </li>
                                    @endforeach
                                </ul>

                                <div class="tab-content">
                                    @foreach($tab as $key=>$singleoption)
                                        @php
                                        $pending=$singleoption['data'];
                                        @endphp
                                    <div id="{{$key}}" class="tab-pane fade in @if($key==0) active @endif">
                                        <div class="table-responsive">
                                            @include($singleoption['file']);
                                        </div>
                                    </div>
                                    @endforeach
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
                    <script>
                        $(document).on("click", ".approve-artwork", function (e) {
                            const serial = $(this).attr("data-serial")
                            $("#approveArtworkForm").attr("action", `/admin/artwork-approvals/${serial}`)
                        })
                        $(document).on("click", ".change-designer", function (e) {
                            const serial = $(this).attr("data-serial")
                            const designer = $(this).attr("data-designer")
                            const designerSelect = document.getElementById("designer")
                            if (parseInt(designer)) {
                                // $(designerSelect).select2('destroy');
                                designerSelect.options.forEach((option) => {
                                    option.removeAttribute("selected")
                                    if (option.value === designer) {
                                        option.selected = true
                                        return true
                                    }
                                })
                                // $(designerSelect).select2();
                            }
                            $("#changeDesignerForm").attr("action", `/admin/artwork-approvals/${serial}/change-designer`)
                        })
                    </script>

    @stop
