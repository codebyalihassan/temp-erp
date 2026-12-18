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
                                @if(count($invoices)>0)

                                    @foreach($invoices as $key=> $invoice)

                                    @foreach($invoice as $inv)

                                        <tr id="myTable">
                                            <td>
                                                <p style="font-weight: bold">{{$inv->inv_ref}}</p>
                                            </td>
                                            <td>
                                                @foreach($inv->invoice_detail as $key=>$detail)
                                                    @if($key < 2)
                                                        {{($detail->heading)}}
                                                    @endif
                                                @endforeach
                                                @if(count($inv->invoice_detail) > 1)
                                                    etc...
                                                @endif

                                            </td>
                                            <td>

                                                {{@$inv->customer->company_name}}
                                            </td>
                                            <td>
                                                {{$inv->customer->currency->code}} {{number_format(@$inv->total,2)}}
                                            </td>

                                            <td>
                                                {{@$inv->sale_person}}
                                            </td>
                                            <td>
                                                <span class="font-weight-bold">{{date('m-d-Y', strtotime(@$inv->date))}}</span>
                                            </td>
                                            <td>
                                                <span class="font-weight-bold">{{date('m-d-Y', strtotime(@$inv->expected_delivery_date))}}</span>
                                            </td>
                                            <td>
                                                @if($inv->status==0)

                                                <span class="font-weight-bold" style="color:red">Open Invoice</span>
                                                @else
                                                    <span class="font-weight-bold" style="color:green">Closed Invoice</span>

                                                @endif
                                            </td>

                                            <td class="no-sort no-click text-right" id="bread-actions">
                                                <div class="dropdown">
                                                    <button class="btn btn-primary dropdown-toggle" type="button" data-toggle="dropdown">Actions
                                                        <span class="caret"></span></button>
                                                    <ul class="dropdown-menu">

                                                        <li>
                                                                <a href='{{url("admin/us-customer-invoice/".@$inv->id)}}' style="text-decoration: none;background: darkgray;color: white; font-size: 12px;padding: 5px 7px">
                                                                    <i class="voyager-eye"></i> <span>View Invoice</span>
                                                                </a>
                                                        </li>
                                                        @can('edit',@$jobcardss)
                                                        <li>
                                                                <a href='{{url("admin/us-customer-invoice/".@$inv->id.'/edit')}}' style="text-decoration: none;background: black;color: white; font-size: 12px;padding: 5px 7px">
                                                                    <i class="voyager-eye"></i> <span>Edit Invoice</span>
                                                                </a>
                                                        </li>
                                                        @endcan
                                                        @if($inv->status==0)
                                                        <li>
                                                            <a href='{{url("admin/us-customer-invoice/close_form/".@$inv->id.'/')}}' style="text-decoration: none;background: #97d72f;color: white; font-size: 12px;padding: 5px 7px">

                                                                <i class="voyager-eye"></i> <span>Close Form</span>
                                                            </a>
                                                        </li>
                                                        @endif
                                                        <li>
                                                                <a href='{{url("admin/us-customer-invoice/{$inv->id}/download_pdf")}}' style="text-decoration: none;padding: 5px 2px 5px 3px;    color: white;background: #f96868;font-size: 12px;">
                                                                    <i class="voyager-eye"></i> <span>Download Pdf</span>
                                                                </a>
                                                        </li>
                                                        <li>
                                                                <a href=""  style="text-decoration: none;padding: 5px 2px 5px 3px;    color: white;background: #2c2df9;font-size: 12px;" data-email="{{@$inv->sale_represent->email}}" data-customer_email="{{@$inv->customer->email}}" data-id="{{@$inv->id}}" data-ref_no="{{'CQ-'}}{{sprintf('%04d',$inv->invoice_ref_no)}}" id="saveandclose" data-toggle="modal"
                                                                   data-target="#closeform" >
                                                                    <i class="voyager-eye"></i>  <span>Send Email</span>
                                                                </a>
                                                        </li>
                                                    </ul>
                                                </div>
                                            </td>
                                        </tr>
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
                "pageLength": 25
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
