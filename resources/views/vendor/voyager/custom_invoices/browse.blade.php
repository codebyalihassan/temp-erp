@extends('voyager::master')
{{--@dd('as')--}}
@php  $customerset=new  \App\CustomInvoice();
 @endphp
@can('browse',$customerset)
    {{--TODO : show customer products with each custome--}}
@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-6" style="margin-bottom: 0px">
                <p class="page-title">
                    <i class="voyager-people"></i>
                 Custom Invoices
                </p>

                <a href="{{url('admin/custom-invoices/create')}}" class="btn btn-success btn-add-new">
                    <i class="voyager-plus"></i> <span>{{ __('voyager::generic.add_new') }}</span>
                </a>
            </div>
            <div class="col-md-6" style="margin-bottom: 0px">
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
{{--    @dd('as');--}}
    <div class="page-content browse container-fluid">
        {{--@include('voyager::alerts')--}}
        <div class="row" >
            <div class="col-md-12">

                <div class="panel panel-bordered">
                    <div class="panel-body">

                        <style>
                            .dataTables_wrapper .dataTables_filter input{


                            }
                        </style>

                        <div class="table-responsive">
                            <table id="example" class="table table-hover"  >
                                <thead>
                                <tr>



                                    <th>
                                        id
                                    </th>
                                    <th>
                                        Ship to
                                    </th>
                                    <th>
                                     Tracking Number
                                    </th>
                                    <th>
                                     Shipment Number
                                    </th>
                                    <th>
                                        Amount
                                    </th>
                                    <th>
                                        Status
                                    </th>




                                    <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                                </tr>
                                </thead>
                                <tbody>
                                @if(count($invoices)>0)
                                    @foreach($invoices as $invoice)
                                        {{--{{dd($user)}}--}}
                                        <tr id="myTable">
                                            <td>
                                             {{$invoice->id}}
                                            </td>
                                            <td>
                                                {{@$invoice->customer->company_name}}
                                            </td>
                                            <td>
                                                {{$invoice->tracking_number}}
                                            </td>
                                            <td>
                                                {{$invoice->shipment_id}}
                                            </td>
                                            <td>
                                             0
                                            </td>
                                            <td>
                                             @if($invoice->close==1)
                                                 <span style="color: green;font-weight: bolder">Complete</span>
                                                @else
                                                    <span style="color: red;font-weight: bolder">Pending</span>
                                                 @endif

                                            </td>

                                            <td class="no-sort no-click text-right" id="bread-actions">

                                                <div class="btn-toolbar">
                                                        {{--                                                        <button dataid="{{$us_customer->id}}" class="btn btn-danger pull-right customBtn deleteCustom" style="text-decoration: none; font-size: 12px;padding: 5px 7px">--}}
                                                        {{--                                                            <i class="voyager-trash"></i> <span>Delete</span>--}}
                                                        {{--                                                        </button>--}}

                                                    <a href='{{url("admin/custom-invoices/{$invoice->id}")}}' class="btn btn-warning pull-right des" style="text-decoration: none; font-size: 12px;padding: 5px 7px">
                                                        <i class="voyager-eye"></i> <span>View</span>
                                                    </a>
                                                    @if($invoice->close==0)
                                                    <a href='{{url("admin/custom-invoices/{$invoice->id}/edit")}}' class="btn btn-warning pull-right des" style="text-decoration: none; font-size: 12px;padding: 5px 7px">
                                                        <i class="voyager-edit"></i> <span>Close</span>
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

                    </div>
                </div>
            </div>
        </div>
    </div>


@stop

@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan
@if(1)
@section('javascript')
    @else
@section('javascript1')
    @endif
    <script>

        $(document).ready(function() {

            $(document).on('click','.view_item',function (){
                var id = $(this).attr('customer-id');

                $.ajax({
                    url: public_var+'/admin/customer-products/'+id,
                    type: 'get',
                    success: function (response){
                        $('#acc_table tr').remove();
                        var product_count = response.length
                        if (product_count>0){
                            for (var j=0; j<product_count; j++){
                                $('#acc_table').append('<tr><td>' +
                                    response[j].id +
                                    '</td><td>' +
                                    response[j].item_name +
                                    '</td>' +
                                    '<td class="action "> <div> <input type="checkbox" style="float:left;" name="child_item[]" value='+response[j].id +' > <input type="radio" value='+response[j].id +' style="float:right;" name="parent_item"></div>  </td>' +
                                    '</tr>')
                            }
                        }else {
                            $('#acc_table').append('<tr>' +
                                '<td>' +
                                '<h1>No Product Found</h1>' +
                                '</td>' +

                                '</tr>')
                        }

                    }
                })

                $('#customerItem').modal('show');
            })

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
                // "order": false
                "order": [[ 0, "desc" ]],
                "pageLength": 100
                // "order": [[ 1, "asc" ]]
            } );
        } );
    </script>



@stop
