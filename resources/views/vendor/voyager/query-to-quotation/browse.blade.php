@extends('voyager::master')

@php  @$jobcardss=App\Models\UsCustomerQuotation::first(); @endphp
@can('browse',@$jobcardss)

@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-7" style="margin-bottom: 0px">

                <p class="page-title">
                    <i class="voyager-news"></i>
                  Estimate Browsw
                </p>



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
                                         Query No
                                    </th>
                                    <th>
                                        Name
                                    </th>
                                    <th>
                                        Company Name
                                    </th>




                                    <th>
                                        Sale Representative
                                    </th>
                                    <th>
                                        Order Date
                                    </th>



                                    <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                                </tr>
                                </thead>
                                <tbody>
                                @if(count($quotaions)>0)
                                    @foreach($quotaions as $customer_order)
                                        @if(count($customer_order->invoices)>0)
                                        <tr id="myTable">
                                            <td>
{{--                                                <p style="font-weight: bold">{{$quotaion[0]->us_query_id}}</p>--}}
                                                <p style="font-weight: bold;width: 122px">{{sprintf('%04d',@$customer_order->ref_order_id)}}{{'-'}}{{date('Y-m', strtotime(@$customer_order->job_date))}}</p>

                                            </td>

                                            <td>
                                                <div class="row">

                                                <div class="col-md-12">
                                                    <p type="submit" class="voyager-double-down show">
                                                        @php
                                                            $string="";
                                                                  foreach($customer_order->order_Detail as $key=>$order_detail){
                                                                if($key < 2){
                                                                    $string=$string." ".$order_detail->job_name;
                                                                }
                                                         }
                                                            if(count($customer_order->order_Detail) > 1){
                                                                    $string=$string." etc..";
                                                           }
                                                             $maxLength = 40; // Maximum number of characters to display

                                                            $truncatedString = substr($string, 0, $maxLength);
                                                        @endphp
                                                        {{$truncatedString}}  <span style="color: red;font-weight: bolder">
                                                           ( {{count($customer_order->invoices)}} )
                                                        </span>
                                                    </p>
                                                </div>
                                                </div>
                                                <div class="row">

                                                <div class="col-md-12">
{{--                                                    @dd($quotaion,'as');--}}

                                                    <ul class="list-group"
                            style="margin-top: -10px;display: none;
                        " >
{{--                                                        @dd($customer_order->invoices)--}}
                            @foreach($customer_order->invoices as $key=>$data)
                              <li style="font-weight: bold"> {{$data->quot_ref}} <a target="_blank" href="{{url('admin/us-estimate-invoice/'.$data->id)}}">
                                @foreach($data->estimate_detail as $key=>$detail)
                                    @if($key < 2)
{{--                                        @dd('as')--}}
                                        {{($detail->heading)}}
                                    @endif
                                @endforeach
                                @if(count($data->estimate_detail) > 1)
                                    etc...
                                @endif
                                </a></li>@endforeach
                        </ul>
                                                </div>                                            </td>
                                            <td>   {{@$customer_order->customer->company_name}}</td>



                                            <td>
                        {{@$customer_order->sale_represent->name}}
                    </td>
                    <td>
                        <span class="font-weight-bold">{{date('m-d-Y', strtotime(@$customer_order->job_date))}}</span>
                    </td>



                    <td class="no-sort no-click text-right" id="bread-actions">
{{--                        <div class="dropdown">--}}
{{--                            <button class="btn btn-primary dropdown-toggle" type="button" data-toggle="dropdown">Actions--}}
{{--                                <span class="caret"></span></button>--}}
{{--                            <ul class="dropdown-menu">--}}




{{--                                <li>--}}
{{--                                    <a href='{{url("admin/query-to-quotation/".@$quotaion[0]->id)}}' style="text-decoration: none;background: darkgray;color: white; font-size: 12px;padding: 5px 7px">--}}
{{--                                        <i class="voyager-basket"></i> <span>Delete</span>--}}
{{--                                    </a>--}}
{{--                                </li>--}}
{{--                                                        @if(Auth::user()->hasRole('admin'))--}}
{{--                                                        <li>--}}
{{--                                                            <a href='{{url("admin/us-customer-invoice/migrate/".@$quotaion->id)}}' style="text-decoration: none;background: darkgray;color: white; font-size: 12px;padding: 5px 7px">--}}
{{--                                                                    <i class="voyager-eye"></i> <span>Migrate</span>--}}
{{--                                                            </a>--}}
{{--                                                        </li>--}}
{{--                                                        @endif--}}

{{--                                                    </ul>--}}
{{--                                                </div>--}}
                                            </td>
{{--                                                <td class="no-sort no-click text-right" id="bread-actions">--}}
{{--                                                    <div class="dropdown">--}}
{{--                                                        <button class="btn btn-primary dropdown-toggle" type="button" data-toggle="dropdown">Actions--}}
{{--                                                            <span class="caret"></span></button>--}}
{{--                                                    </div>--}}
{{--                                                </td>--}}
                                        </tr>
                                        @endif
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
        $('.show').click(function () {


            $(this).closest('td').find('.list-group').slideToggle(700);
        })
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
