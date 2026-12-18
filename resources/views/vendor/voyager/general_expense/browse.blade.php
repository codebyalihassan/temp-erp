@extends('voyager::master')

@php  @$lfExp=App\Models\GeneralExpense::first();
      if ($lfExp == null){
          $lfExp = App\Models\ExpenseHead::first();;
      }
@endphp
@can('browse',@$lfExp)

@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-7" style="margin-bottom: 0px">

                <p class="page-title">
                    <i class="fa-solid fa-user"></i>
                    General Expenses
                </p>

                <a href="{{url('admin/general-expenses/create')}}" class="btn btn-success btn-add-new">
                    <i class="voyager-plus"></i> <span>Create General Expenses</span>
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
                                        Voucher Nos
                                    </th>
                                    <th>
                                        Date
                                    </th>
                                    <th>
                                        Narrations
                                    </th>
                                    <th>
                                        Total Expense
                                    </th>
      <th>
                                        Total Expense
                                    </th>

                                    <th>
                                        Remarks
                                    </th>


                                    <th>
                                        Status
                                    </th>


                                    <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                                </tr>
                                </thead>
                                <tbody>
{{--                                @dd($lfes)--}}
                                @if(count($lfes)>0)
                                    @foreach($lfes as $key =>$lfe)

                                        <tr id="myTable">


                                            <td>

                                                <h4>GE-{{sprintf('%03d',$lfe->id)}}</h4>
                                            </td>
                                            <td>
                                                {{--                                        {{dd(date('h:i'))}}--}}
                                                {{--{{date('d-M-Y'),strtotime($lfe->created_at)}}--}}
                                                {{($lfe->created_at->format('d-M-Y'))}}
                                            </td>
                                            <td>
                                                <div class="dropdown">
                                                    {{'Expenses Against'}}  GE-{{sprintf('%03d',$lfe->id)}} {{'Dated:'}}{{($lfe->created_at->format('d-M-Y'))}}


{{--                                                    <div class="dropdown-contentss">--}}


{{--                                                        @foreach($lfe->expense_detail as $key =>$day)--}}

{{--                                                            <a class="show hide" >{{ " ".($key+1).":  ".$day->narration." :- ".$day->amount}}</a>--}}
{{--                                                        @endforeach--}}
{{--                                                    </div>--}}
                                                </div>
                                            </td>
                                            <td>
                                                <p style="font-weight: bold">Rs. {{number_format("$lfe->expence",2)}}</p>
                                            </td>
                                            <td>
                                                <p style="font-weight: bold">{{$lfe->expence}}</p>
                                            </td>
                                            <td>
                                                <a href="javascript:void(0)" data-trigger="remark" class="remark" data-placement="bottom" data-toggle="popover" title="{{'Remarks' }}" data-content=" {{@$lfe->remarks}}" > {{str_limit(@$lfe->remarks,30)}}</a>
                                            </td>

                                            <td>
                                                @if($lfe->status == 2)
                                                    <p style="font-weight: bold; color: green " >{{"Approved"}}</p>

                                                @endif

                                            </td>


                                            <td class="no-sort no-click text-right" id="bread-actions">

                                                <div class="btn-toolbar">
                                                    {{--<button --}}{{--dataid="{{$user->id}}"--}}{{-- class="btn btn-danger pull-right customBtn deleteCustom" style="text-decoration: none; font-size: 12px;padding: 5px 7px">--}}
                                                    {{--<i class="voyager-trash"></i> <span>Delete</span>--}}
                                                    {{--</button>--}}
                                                    <div class="modal fade" id="myModal" role="dialog">
                                                        <div class="modal-dialog">

                                                            <!-- Modal content-->
                                                            <div class="modal-content">
                                                                <div class="modal-header" style="background-color:#FA2A00;color:#fff;">
                                                                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                                                                    <h4 class="modal-title" style="text-align: left"><i class="voyager-trash"></i>&nbsp;Are you sure you want to delete this Event ?</h4>
                                                                </div>
                                                                <div class="modal-footer">

                                                                    <form action="{{url('admin/customers/destroy')}}" method="post">
                                                                        {{csrf_field()}}
                                                                        {{method_field('DELETE')}}
                                                                        <input type="hidden" name="deleteid" id="deleteid">
                                                                        <button type="submit" class="btn btn-default pull-right" style="background-color:#FA2A00 ; color:#fff; border-color:#FA2A00;">Yes, Delete it!</button>
                                                                        <button type="button" class="btn btn-default pull-right" data-dismiss="modal" >Close</button>

                                                                    </form>
                                                                </div>
                                                            </div>

                                                        </div>
                                                    </div>
                                                    <a  href='{{url("admin/general-expenses/{$lfe->id}")}}' class ="btn btn-warning pull-right des" style="text-decoration: none; font-size: 12px;padding: 5px 7px" >
                                                        <i class="voyager-eye"></i> <span>View</span>
                                                    </a>
                                                    @if($lfe->status == 3 || $lfe->status == 5 && Auth::user()->hasRole('liberty branch manager') || Auth::user()->hasRole('admin'))
                                                        <a href='{{url("admin/general-expenses/{$lfe->id}/edit")}}' class="btn btn-primary pull-right des" style="text-decoration: none; font-size: 12px;padding: 5px 7px">
                                                            <i class="voyager-edit"></i><span>Edit</span>
                                                        </a>
                                                    @endif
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
                                        <form action="{{url('admin/general-expenses/send')}}" method="post" enctype="multipart/form-data">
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
                                        <form action="{{url('admin/general-expenses/destroy')}}" method="post" enctype="multipart/form-data">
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
                                        <form action="{{url('admin/general-expenses/approve_by_customer')}}" method="post" enctype="multipart/form-data">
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
