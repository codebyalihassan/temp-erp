@extends('voyager::master')

@php  @$jobcardss=App\Models\UsCustomerInvoice::first();
 if ($jobcardss == null){
          $jobcardss = App\Models\ExpenseHead::first();
      }
 @endphp
@can('browse',@$jobcardss)

@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-7" style="margin-bottom: 0px">

                <p class="page-title">
                    <i class="voyager-news"></i>
                    USA Customer Invoice
                </p>

                <a href="{{url('admin/us-customer-invoice/create')}}" class="btn btn-success btn-add-new">
                    <i class="voyager-plus"></i> <span>Create US Customer Invoice</span>
                </a>

                <a href="{{url('admin/us-customer-invoice/export/csv')}}" class="btn btn-success btn-add-new">
                    <i class="voyager-plus"></i> <span>Export Csv</span>
                </a>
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


    </div>
@stop

@section('content')
    <div class="page-content browse container-fluid">
        {{--@include('voyager::alerts')--}}
        <div class="row" >
            <div class="col-md-12">

                <div class="panel panel-bordered">
                    <div class="panel-body">


                        <div class="table-responsive">
                            <table id="example" class="table table-hover"  >
                                <thead>
                                <tr>


                                    <th style="width: 85px;">
                                         Invoice No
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
                                        Sale Representative
                                    </th>
                                    <th>
                                        Order Date
                                    </th>
                                    <th>
                                        Expected Delivery Date
                                    </th>
                                    <th>
                                        Status
                                    </th>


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
                                                <p style="font-weight: bold">{{$invoice->inv_ref}}</p>
                                            </td>
                                            <td>
                                                @foreach($invoice->invoice_detail as $key=>$detail)
                                                    @if($key < 2)
                                                        {{($detail->heading)}}
                                                    @endif
                                                @endforeach
                                                @if(count($invoice->invoice_detail) > 1)
                                                    etc...
                                                @endif

                                            </td>
                                            <td>

                                                {{@$invoice->customer->company_name}}
                                            </td>
                                            <td>
                                                {{@$invoice->customer->currency->code}} {{number_format(@$invoice->total,2)}}
                                            </td>

                                            <td>
                                                {{@$invoice->sale_person}}
                                            </td>
                                            <td>
                                                <span class="font-weight-bold">{{date('m-d-Y', strtotime(@$invoice->date))}}</span>
                                            </td>
                                            <td>
                                                <span class="font-weight-bold">{{date('m-d-Y', strtotime(@$invoice->expected_delivery_date))}}</span>
                                            </td>
                                            <td>
                                                @if($invoice->status==0)

                                                <span class="font-weight-bold" style="color:red">UnPaid</span>
                                                @else
                                                    <span class="font-weight-bold" style="color:green">Paid</span>

                                                @endif
                                            </td>
{{--                                            <td>--}}
{{--                                                @if($invoice->inv_type == 'commercial')--}}
{{--                                                    <span class="font-weight-bold text-success">{{'Commercial Invoice'}}</span>--}}
{{--                                                @elseif(@$invoice->inv_type == 'estimate')--}}
{{--                                                    <span class="font-weight-bold text-success">{{'Estimate Invoice'}}</span>--}}
{{--                                                @endif--}}
{{--                                            </td>--}}

                                            <td class="no-sort no-click text-right" id="bread-actions">
                                                <div class="dropdown">
                                                    <button class="btn btn-primary dropdown-toggle" type="button" data-toggle="dropdown">Actions
                                                        <span class="caret"></span></button>
                                                    <ul class="dropdown-menu">


                                                        <li>


                                                            <a href='{{url("admin/paymentlink/".@$invoice->id)}}' style="text-decoration: none;background: darkgray;color: white; font-size: 12px;padding: 5px 7px">
                                                                <i class="voyager-eye"></i> <span>Payment link</span>
                                                            </a>
                                                        </li>
                                                        <li>
                                                            <a href='{{url("admin/us-customer-invoice/".@$invoice->id)}}' style="text-decoration: none;background: darkgray;color: white; font-size: 12px;padding: 5px 7px">
                                                                <i class="voyager-eye"></i> <span>View Invoice</span>
                                                            </a>
                                                        </li>
                                                        @can('edit',@$jobcardss)
                                                        <li>
                                                                <a href='{{url("admin/us-customer-invoice/".@$invoice->id.'/edit')}}' style="text-decoration: none;background: black;color: white; font-size: 12px;padding: 5px 7px">
                                                                    <i class="voyager-eye"></i> <span>Edit Invoice</span>
                                                                </a>
                                                        </li>
                                                        @endcan
@if($invoice->status==0)
                                                        <li>
{{--                                                            <a href='{{url("admin/us-customer-invoice/close_form/".@$invoice->id.'/')}}' style="text-decoration: none;background: #97d72f;color: white; font-size: 12px;padding: 5px 7px">--}}

{{--                                                                <i class="voyager-eye"></i> <span>Paid Invoice</span>--}}
{{--                                                            </a>--}}
                                                            <a href="" style="text-decoration: none;padding: 5px 2px 5px 3px;    color: white;background: #97d72f;font-size: 12px;"  data-toggle="modal"
                                                               data-target="#paidinvoice{{@$invoice->id}}" >
                                                                <i class="voyager-eye"></i>  <span>Paid Invoice</span>
                                                            </a>
                                                        </li>
                                                        @endif
                                                        <li>
                                                                <a href='{{url("admin/us-customer-invoice/{$invoice->id}/download_pdf")}}' style="text-decoration: none;padding: 5px 2px 5px 3px;    color: white;background: #f96868;font-size: 12px;">
                                                                    <i class="voyager-eye"></i> <span>Download Pdf</span>
                                                                </a>
                                                        </li>
                                                        <li>
                                                                <a href=""  style="text-decoration: none;padding: 5px 2px 5px 3px;    color: white;background: #2c2df9;font-size: 12px;" data-email="{{@$invoice->sale_represent->email}}" data-customer_email="{{@$invoice->customer->email}}" data-id="{{@$invoice->id}}" data-ref_no="{{'CQ-'}}{{sprintf('%04d',$invoice->invoice_ref_no)}}" id="saveandclose" data-toggle="modal"
                                                                   data-target="#closeform" >
                                                                    <i class="voyager-eye"></i>  <span>Send Email</span>
                                                                </a>
                                                        </li>
                                                        @if(auth()->user()->role->name=='admin')
                                                            <li>
                                                                <a href="" style="text-decoration: none;padding: 5px 2px 5px 3px;    color: white;background: #ff0404;font-size: 12px;"  data-toggle="modal"
                                                                   data-target="#delinvoice{{@$invoice->id}}" >
                                                                    <i class="voyager-trash"></i>  <span>Delete</span>
                                                                </a>
                                                            </li>

                                                        @endif

                                                    </ul>
                                                    <div class="modal fade" id="paidinvoice{{@$invoice->id}}" style="display: none;">
                                                        <div class="modal-dialog">
                                                            <div class="modal-content">
                                                                <div class="modal-header">
                                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                                        <span aria-hidden="true"></span></button>
                                                                    <h4 class="modal-title alert alert-success" style="text-align: center;margin-bottom: 0px">

                                                                        <strong style="font-weight: bold">Note!</strong>  Are you sure you want to Paid this?

                                                                    </h4>
                                                                </div>
                                                                <div class="modal-body">
                                                                    <form action="{{url("admin/us-customer-invoice/close_form/$invoice->id/close_form_update")}}" method="post" >
                                                                        @csrf
{{--                                                                        @method('put')--}}
                                                                        <div class="modal-footer">
                                                                            <button type="button"  class="btn btn-default pull-left" data-dismiss="modal">Close</button>
                                                                            <input type="submit" id="save" name="close" value="Yes Paid it." class="btn btn-success">
                                                                        </div>
                                                                    </form>
                                                                </div>

                                                            </div>
                                                            <!-- /.modal-content -->
                                                        </div>
                                                        <!-- /.modal-dialog -->
                                                    </div>
                                                    <div class="modal fade" id="delinvoice{{@$invoice->id}}" style="display: none;">
                                                        <div class="modal-dialog">
                                                            <div class="modal-content">
                                                                <div class="modal-header">
                                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                                        <span aria-hidden="true"></span></button>
                                                                    <h4 class="modal-title alert alert-danger" style="text-align: center;margin-bottom: 0px">

                                                                        <strong style="font-weight: bold">Note!</strong>  Are you sure you want to Delete this?

                                                                    </h4>
                                                                </div>
                                                                <div class="modal-body">
                                                                    <form action="{{url('admin/us-customer-invoice/'.$invoice->id)}}" method="post" >
                                                                        @csrf
                                                                        @method('delete')




                                                                        <div class="modal-footer">
                                                                            <button type="button"  class="btn btn-default pull-left" data-dismiss="modal">Close</button>
                                                                            <input type="submit" id="save" name="close" value="Yes Delete it." class="btn btn-danger">
                                                                        </div>
                                                                    </form>
                                                                </div>

                                                            </div>
                                                            <!-- /.modal-content -->
                                                        </div>
                                                        <!-- /.modal-dialog -->
                                                    </div>
                                                </div>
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
                                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                            <span aria-hidden="true"></span></button>
                                        <h4 class="modal-title alert alert-warning" style="text-align: center;margin-bottom: 0px">

                                            <strong style="font-weight: bold">Note!</strong>  Are you sure you want to Send This Bill For Approval.

                                        </h4>
                                    </div>
                                    <div class="modal-body">
                                        <div class="row">
                                            <div class="col-md-12" style="margin-bottom: 4px"><h4 class="text-center">SEND Invoice</h4></div>
                                        </div>
                                        <form action="{{url('admin/us-customer-invoice/send')}}" method="post" enctype="multipart/form-data">
                                            {{csrf_field()}}
                                            {{method_field('post')}}
                                            <input type="hidden" id="bill_id" name="invoice_id" value="">
                                            <div class="row">
                                                <div class="col-md-12">
                                                    <label class="font-weight-bold">Customer Emial Address</label>
                                                    <input type="email" class="form-control" required id="customer_email" autocomplete="off" name="email">
                                                </div>

                                                <div class="col-md-12">
                                                    <label class="font-weight-bold">Cc</label>
                                                    <input type="email" class="form-control" value="sales@print247.us" required autocomplete="off"  name="email_cc">
                                                </div>

                                                <div class="col-md-12">
                                                    <label class="font-weight-bold">Bcc</label>
                                                    <input type="email" class="form-control" required value="ceo@biotechprint.com" autocomplete="off"  name="email_bcc">
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button"  class="btn btn-default pull-left" data-dismiss="modal">Close</button>
                                                <input type="submit" id="save" name="close" value="Send Email" class="btn btn-primary">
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
                                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                            <span aria-hidden="true"></span></button>
                                        <h4 class="modal-title alert alert-danger" style="text-align: center;margin-bottom: 0px">

                                            <strong style="font-weight: bold">Note!</strong>  Are you sure you want to Send This Bill For Approval.

                                        </h4>
                                    </div>
                                    <div class="modal-body">
                                        <form action="{{url('admin/us-customer-invoice/destroy')}}" method="post" enctype="multipart/form-data">
                                            {{csrf_field()}}
                                            {{method_field('delete')}}
                                            <input type="hidden" id="order_id" name="order_taking_id" value="">
                                            <div class="modal-footer">
                                                <button type="button"  class="btn btn-default pull-left" data-dismiss="modal">Close</button>
                                                <input type="submit" id="save" name="close" value="yes Delete it." class="btn btn-danger">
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
                                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                            <span aria-hidden="true"></span></button>
                                        <h4 class="modal-title alert alert-warning" style="text-align: center;margin-bottom: 0px">

                                            <strong style="font-weight: bold">Note!</strong>  Are you sure you want to Send This Bill For Approval.

                                        </h4>
                                    </div>
                                    <div class="modal-body">
                                        <form action="{{url('admin/us-customer-invoice/approve_by_customer')}}" method="post" enctype="multipart/form-data">
                                            {{csrf_field()}}
                                            {{method_field('post')}}
                                            <input type="hidden" id="invoice_id" name="invoice_id" value="">

                                            <div class="modal-footer">
                                                <button type="button"  class="btn btn-default pull-left" data-dismiss="modal">Close</button>
                                                <input type="submit" id="save" name="close" value="Yes I'm Sure" class="btn btn-primary">
                                            </div>
                                        </form>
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

@stop

@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan

@section('javascript')
    <script>
        $('#closeform').on('show.bs.modal', function (event) {
            // console.log('model opened');
            var button = $(event.relatedTarget);// Button that triggered the modal
            var id = button.data('id'); // Extract info from data-* attributes
            var ref_no = button.data('ref_no'); // Extract info from data-* attributes
            var email = button.data('email'); // Extract info from data-* attributes
            var customer_email = button.data('customer_email'); // Extract info from data-* attributes




            var modal = $(this);
            modal.find('.modal-title').text('Are you sure you want to Send This  ' + ref_no +' For Approval');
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
            modal.find('.modal-title').text('Are you sure you want to Delete This  Order ' + ref_no +'');
            modal.find('.modal-body #order_id').val(id);
            // modal.find('.modal-body #email').val(email);
            // modal.find('.modal-body #customer_email').val(customer_email);
        });
        $('#paid').on('show.bs.modal', function (event) {
            // console.log('model opened');
            var button = $(event.relatedTarget);// Button that triggered the modal
            var id = button.data('id'); // Extract info from data-* attributes
            var ref_no = button.data('ref_no'); // Extract info from data-* attributes

            var modal = $(this);
            modal.find('.modal-title').text('Are you sure you want to Paid This  Invoice');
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
            modal.find('.modal-title').text('Are you sure you want to Send This  ' + ref_no +' For Approval');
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
            modal.find('.modal-title').text('Are you sure This '+title +' ' + ref_no +' is approved by customer?');
            modal.find('.modal-body #invoice_id').val(invoice_id);
        });
        $(document).ready(function() {
            $('.deleteCustom').click(function () {
                var id = $(this).attr('dataid');
                $('#deleteid').val(id);
                $('#myModal').modal('show');
            });})
    </script>
    <script type="text/javascript" href="https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#example').DataTable( {
                "order": false,
                "pageLength": 100
//                "order": [[ 3, "desc" ]]
            } );
        } );
    </script>
    <script>
        $(document).ready(function(){
            $("#myInput").on("keyup", function() {
                var value = $(this).val().toLowerCase();
                $("#myTable tr").filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
                });
            });
        });
        jQuery('form').submit(function(){
            $(this).find(':submit').attr( 'disabled','disabled' );
        });

        function myFunction() {
            // Get the text field
            var copyText = document.getElementById("mycopy");

            // Select the text field
          //  copyText.select();
          // copyText.setSelectionRange(0, 99999); // For mobile devices

            // Copy the text inside the text field
            navigator.clipboard.writeText(copyText.value);

            // Alert the copied text
            //  alert("Copied the text: " + copyText.value);
            toastr.success('Copied to clip board')
        }
    </script>


@stop
