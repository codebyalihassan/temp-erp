@extends('voyager::master')

@php  @$jobcardss=App\Models\UsCustomerQuotation::first(); @endphp
@can('browse',@$jobcardss)

@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-7" style="margin-bottom: 0px">

                <p class="page-title">
                    <i class="voyager-news"></i>
                    USA Customer Quotation
                </p>
@php
$access=\App\AdminSetting::where('name','Quotation Create Button')->where('status',0)->count();
@endphp
                @if($access>0)
                <a href="{{url('admin/us-customer-quotations/create')}}" class="btn btn-success btn-add-new">
                    <i class="voyager-plus"></i> <span>Create US Customer Quotation</span>
                </a>
                @endif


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
        <style>
            .bold{
                font-weight: bold;
            }
        </style>
        <div class="row" >
            <div class="col-md-12">

                <div class="panel panel-bordered">
                    <div class="panel-body">


                        <div class="table-responsive">
                            <table id="example" class="table table-hover"  >
                                <thead>
                                <tr>


                                    <th style="width: 85px;">
                                         Quotation No
                                    </th>
                                    <th>
                                        Name
                                    </th>
                                    <th>
                                        Company Name
                                    </th>

                                    <th>
                                        Quotation Price/Invoice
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

{{--                                    <th>--}}
{{--                                        Type--}}
{{--                                    </th>--}}

                                    <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                                </tr>
                                </thead>
                                <tbody>
                                @if(count($quotaions)>0)
                                    @foreach($quotaions as $quotaion)
                                        <tr id="myTable">
                                            <td>
                                                <p style="font-weight: bold">{{$quotaion->quot_ref}}</p>
                                            </td>
                                            <td>
                                                @foreach($quotaion->quotation_detail as $key=>$detail)
                                                    @if($key < 2)
                                                        {{($detail->heading)}}
                                                    @endif
                                                @endforeach
                                                @if(count($quotaion->quotation_detail) > 1)
                                                    etc...
                                                @endif

                                            </td>
                                            <td>

                                                {{@$quotaion->customer->company_name}}
                                            </td>
                                            <td>
                                                {{@$quotaion->customer->currency->code}}. {{number_format(@$quotaion->total,2)}}
                                            </td>

                                            <td>
                                                {{@$quotaion->sale_person}}
                                            </td>
                                            <td>
                                                <span class="font-weight-bold">{{date('m-d-Y', strtotime(@$quotaion->date))}}</span>
                                            </td>
                                            <td>
                                                <span class="font-weight-bold">{{date('m-d-Y', strtotime(@$quotaion->expected_delivery_date))}}</span>
                                            </td>
                                            <td>
                                                @if($quotaion->status_migrate == 0)
                                                <span class="bold text-warning">Pending</span>
                                                @elseif($quotaion->status_migrate == 1)
                                                    <span class="bold text-success">Posted</span>
                                                @elseif($quotaion->status_migrate == 2)
                                                    <span class="bold text-danger">Canceled</span>
                                                @endif
                                            </td>
{{--                                            <td>--}}
{{--                                                @if($quotaion->inv_type == 'commercial')--}}
{{--                                                    <span class="font-weight-bold text-success">{{'Commercial Invoice'}}</span>--}}
{{--                                                @elseif(@$quotaion->inv_type == 'estimate')--}}
{{--                                                    <span class="font-weight-bold text-success">{{'Estimate Invoice'}}</span>--}}
{{--                                                @endif--}}
{{--                                            </td>--}}

                                            <td class="no-sort no-click text-right" id="bread-actions">
                                                <div class="dropdown">
                                                    <button class="btn btn-primary dropdown-toggle" type="button" data-toggle="dropdown">Actions
                                                        <span class="caret"></span></button>
                                                    <ul class="dropdown-menu">

                                                        <li>
                                                                <a href='{{url("admin/us-customer-quotations/".@$quotaion->id)}}' style="text-decoration: none;background: darkgray;color: white; font-size: 12px;padding: 5px 7px">
                                                                    <i class="voyager-eye"></i> <span>View Quoation</span>
                                                                </a>
                                                        </li>
                                                        @if($quotaion->status_migrate != 2)

                                                        @if($quotaion->status_migrate == 0)
                                                        <li>
                                                            <a href='{{url("admin/us-customer-invoice/migrate/".@$quotaion->id)}}' style="text-decoration: none;background: darkgray;color: white; font-size: 12px;padding: 5px 7px">
                                                                    <i class="voyager-eye"></i> <span>Migrate</span>
                                                            </a>
                                                        </li>
                                                        @endif
                                                        <li>
                                                                <a href='{{url("admin/us-customer-quotations/".@$quotaion->id.'/edit')}}' style="text-decoration: none;background: #97d72f;color: white; font-size: 12px;padding: 5px 7px">
                                                                    <i class="voyager-eye"></i> <span>Edit Quoation</span>
                                                                </a>
                                                        </li>

                                                        <li>
                                                                <a href='{{url("admin/us-customer-quotations/{$quotaion->id}/download_pdf")}}' style="text-decoration: none;padding: 5px 2px 5px 3px;    color: white;background: #f96868;font-size: 12px;">
                                                                    <i class="voyager-eye"></i> <span>Download Pdf</span>
                                                                </a>
                                                        </li>
                                                        <li>
                                                                <a href=""  style="text-decoration: none;padding: 5px 2px 5px 3px;    color: white;background: #2c2df9;font-size: 12px;" data-email="{{@$quotaion->sale_represent->email}}" data-customer_email="{{@$quotaion->customer->email}}" data-id="{{@$quotaion->id}}" data-ref_no="{{'CQ-'}}{{sprintf('%04d',$quotaion->quotation_ref_no)}}" id="saveandclose" data-toggle="modal"
                                                                   data-target="#closeform" >
                                                                    <i class="voyager-eye"></i>  <span>Send Email</span>
                                                                </a>
                                                        </li>
{{--                                                        @if(auth()->user()->role->name=='admin')--}}
{{--                                                            <li>--}}
{{--                                                                <a href="" style="text-decoration: none;padding: 5px 2px 5px 3px;    color: white;background: #ff0404;font-size: 12px;"  data-toggle="modal"--}}
{{--                                                                   data-target="#delquote{{@$quotaion->id}}" >--}}
{{--                                                                    <i class="voyager-trash"></i>  <span>Delete</span>--}}
{{--                                                                </a>--}}
{{--                                                            </li>--}}

{{--                                                        @endif--}}
                                                            @if($quotaion->status_migrate == 0)
                                                                <li>
                                                                    {{--                                                            <a href='{{url("admin/us-customer-quotations/cancel/".@$quotaion->id)}}' style="text-decoration: none;background: darkgray;color: white; font-size: 12px;padding: 5px 7px">--}}
                                                                    {{--                                                                <i class="voyager-cancel"></i> <span>Cancel Quoation</span>--}}
                                                                    {{--                                                            </a>--}}
                                                                    <a href="" style="text-decoration: none;padding: 5px 2px 5px 3px;    color: white;background: #ff0404;font-size: 12px;"  data-toggle="modal"
                                                                       data-target="#cancelquote{{@$quotaion->id}}" >
                                                                        <i ></i>  <span>Cancel</span>
                                                                    </a>
                                                                </li>
                                                            @endif
                                                        @endif

                                                    </ul>
                                                    <div class="modal fade" id="delquote{{@$quotaion->id}}" style="display: none;">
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
                                                                    <form action="{{url('admin/us-customer-quotations/'.$quotaion->id)}}" method="post" >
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

                                                    <div class="modal fade" id="cancelquote{{@$quotaion->id}}" style="display: none;">
                                                        <div class="modal-dialog">
                                                            <div class="modal-content">
                                                                <div class="modal-header">
                                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                                        <span aria-hidden="true"></span></button>
                                                                    <h4 class="modal-title alert alert-danger" style="text-align: center;margin-bottom: 0px">

                                                                        <strong style="font-weight: bold">Note!</strong>  Are you sure you want to Cancel this?

                                                                    </h4>
                                                                </div>
                                                                <div class="modal-body">
                                                                    <form action="{{url("admin/us-customer-quotations/cancel/".@$quotaion->id)}}" method="post" >
                                                                        @csrf

                                                                        <div class="modal-footer">
                                                                            <button type="button"  class="btn btn-default pull-left" data-dismiss="modal">Close</button>
                                                                            <input type="submit" id="save" name="close" value="Yes Cancel it." class="btn btn-danger">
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
                                            <div class="col-md-12" style="margin-bottom: 4px"><h4 class="text-center">SEND QUOTATION</h4></div>
                                        </div>
                                        <form action="{{url('admin/us-customer-quotations/send')}}" method="post" enctype="multipart/form-data">
                                            {{csrf_field()}}
                                            {{method_field('post')}}
                                            <input type="hidden" id="bill_id" name="quotation_id" value="">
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
                                        <form action="{{url('admin/us-customer-quotations/destroy')}}" method="post" enctype="multipart/form-data">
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
                                        <form action="{{url('admin/us-customer-quotations/approve_by_customer')}}" method="post" enctype="multipart/form-data">
                                            {{csrf_field()}}
                                            {{method_field('post')}}
                                            <input type="hidden" id="quotation_id" name="quotation_id" value="">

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
            var quotation_id = button.data('quotation_id'); // Extract info from data-* attributes
            var ref_no = button.data('ref_no'); // Extract info from data-* attributes
            var title = button.data('title'); // Extract info from data-* attributes


            var modal = $(this);
            modal.find('.modal-title').text('Are you sure This '+title +' ' + ref_no +' is approved by customer?');
            modal.find('.modal-body #quotation_id').val(quotation_id);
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
