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


            </div>

            <div class="col-md-3" style="margin-bottom: 0px">
                <p class="page-title">
                    <i class=""></i>
                    Total PKR Sale = {{number_format($total_pkr,2)}}
                </p>

            </div>
            <div class="col-md-2" style="margin-bottom: 0px">
                <p class="page-title">
                    <i class=""></i>
                    Dollar Rate = {{$dollar_current_price}}
                </p>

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
                                        Invoice USD
                                    </th>
                                    <th>
                                         USD Rate
                                    </th>
                                    <th>
                                        Invoice PKR
                                    </th>


                                    <th>
                                        Sale Representative
                                    </th>
                                    <th>
                                        Order Date
                                    </th>
{{--                                    <th>--}}
{{--                                        Expected Delivery Date--}}
{{--                                    </th>--}}
                                    <th>
                                        Status
                                    </th>


{{--                                    <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>--}}
                                </tr>
                                </thead>
                                <tbody>
                                {{--                                @dd($invoices);--}}
                                @if(count($invoices)>0)
                                    @foreach($invoices as $invoice)
                                        {{--                                        @dd($quotaion)--}}

                                        <tr id="myTable">
                                            <td>
                                                <a href='{{url("admin/us-customer-invoice/".@$invoice->id).'?pkr=true'}}' target="_blank" style="text-decoration: none;">
                                                <p style="font-weight: bold">{{$invoice->inv_ref}}</p>
                                                </a>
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
                                                <p style="font-weight: bold">{{@$invoice->customer->currency->code}} {{number_format(@$invoice->total,2)}}</p>
                                            </td>
                                            <td>
                                                <p style="font-weight: bold">{{@$invoice->dollar_rate}}</p>
                                            </td>
                                            <td>
                                                @php $total_pkr= $invoice->total * $invoice->dollar_rate @endphp
                                                <p style="font-weight: bold"> PKR. {{number_format(@$total_pkr,2)}}</p>
                                            </td>

                                            <td>
                                                {{@$invoice->sale_person}}
                                            </td>
                                            <td>
                                                <span class="font-weight-bold">{{date('m-d-Y', strtotime(@$invoice->date))}}</span>
                                            </td>
{{--                                            <td>--}}
{{--                                                <span class="font-weight-bold">{{date('m-d-Y', strtotime(@$invoice->expected_delivery_date))}}</span>--}}
{{--                                            </td>--}}
                                            <td>
                                                @if($invoice->status==0)

                                                    <span class="font-weight-bold" style="color:red">Open Invoice</span>
                                                @else
                                                    <span class="font-weight-bold" style="color:green">Closed Invoice</span>

                                                @endif
                                            </td>
                                            {{--                                            <td>--}}
                                            {{--                                                @if($invoice->inv_type == 'commercial')--}}
                                            {{--                                                    <span class="font-weight-bold text-success">{{'Commercial Invoice'}}</span>--}}
                                            {{--                                                @elseif(@$invoice->inv_type == 'estimate')--}}
                                            {{--                                                    <span class="font-weight-bold text-success">{{'Estimate Invoice'}}</span>--}}
                                            {{--                                                @endif--}}
                                            {{--                                            </td>--}}
{{--                                            <a href='{{url("admin/us-customer-invoice/".@$invoice->id)}}' style="text-decoration: none;background: darkgray;color: white; font-size: 12px;padding: 5px 7px">--}}
{{--                                                <i class="voyager-eye"></i> <span>View Invoice</span>--}}
{{--                                            </a>--}}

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
    </script>


@stop
