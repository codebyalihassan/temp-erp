@extends('voyager::master')

@php  $customerset=new App\CustomerProduct(); @endphp
@can('browse',$customerset)
    {{--TODO : show customer products with each custome--}}
@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-6" style="margin-bottom: 0px">
                <p class="page-title">
                    <i class="voyager-people"></i>
                    Customer Product
                </p>

                <a href="{{url('admin/customer-products/create')}}" class="btn btn-success btn-add-new">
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
                                        Customer Name
                                    </th>

                                    <th>
                                        Product Name
                                    </th>
                                    <th>
                                       Image
                                    </th>

                                    <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                                </tr>
                                </thead>
                                <tbody>
                                @if(count($data)>0)
                                    @foreach($data as $dt)
                                        {{--{{dd($user)}}--}}
                                        <tr id="myTable">




                                            <td>
                                                {{@$dt->customer->company_name}}
                                            </td>
                                            <td>
                                                {{$dt->product}}
                                            </td>
  <td>
                                             <img src="{{asset('/storage/'.$dt->image)}}" width="50px">
                                            </td>


                                            <td class="no-sort no-click text-right" id="bread-actions">

                                                <div class="btn-toolbar">
                                                    @if(Auth::user()->hasRole('admin'))
{{--                                                        <button dataid="{{$us_customer->id}}" class="btn btn-danger pull-right customBtn deleteCustom" style="text-decoration: none; font-size: 12px;padding: 5px 7px">--}}
{{--                                                            <i class="voyager-trash"></i> <span>Delete</span>--}}
{{--                                                        </button>--}}
                                                        <div class="modal fade" id="myModal" role="dialog">
                                                            <div class="modal-dialog">

                                                                <!-- Modal content-->
                                                                <div class="modal-content">
                                                                    <div class="modal-header" style="background-color:#FA2A00;color:#fff;">
                                                                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                                                                        <h4 class="modal-title" style="text-align: left"><i class="voyager-trash"></i>&nbsp;Are you sure you want to delete this Event ?</h4>
                                                                    </div>
                                                                    <div class="modal-footer">

                                                                        <form action="{{url('admin/us-customers/destroy')}}" method="post">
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
                                                    @endif
{{--                                                    <a href='{{url("admin/us-customers/{$us_customer->id}")}}' class="btn btn-warning pull-right des" style="text-decoration: none; font-size: 12px;padding: 5px 7px">--}}
{{--                                                        <i class="voyager-eye"></i> <span>View</span>--}}
{{--                                                    </a>--}}
                                                    <a href='{{url("admin/customer-products/{$dt->id}/edit")}}' class="btn btn-primary pull-right des" style="text-decoration: none; font-size: 12px;padding: 5px 7px">
                                                        <i class="voyager-edit"></i> <span>Edit</span>
                                                    </a>
{{--                                                    <a href='{{url("admin/us-customers/{$us_customer->id}/edit")}}' class="btn btn-success pull-right des" style="text-decoration: none; font-size: 12px;padding: 5px 7px">--}}
{{--                                                        <i class="voyager-plus"></i><span>Add Ship To</span>--}}
{{--                                                    </a>--}}

{{--                                                        @if(auth()->user()->role->name=='admin')--}}

{{--                                                                <a href=""   data-toggle="modal"--}}
{{--                                                                   data-target="#delcustomer{{@$us_customer->id}}" class="btn btn-danger pull-right des" style="text-decoration: none; font-size: 12px;padding: 5px 7px">--}}
{{--                                                                    <i class="voyager-trash"></i>  <span>Delete</span>--}}
{{--                                                                </a>--}}


{{--                                                        @endif--}}
{{--                                                        <div class="modal fade" id="delcustomer{{@$us_customer->id}}" style="display: none;">--}}
{{--                                                            <div class="modal-dialog">--}}
{{--                                                                <div class="modal-content">--}}
{{--                                                                    <div class="modal-header">--}}
{{--                                                                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">--}}
{{--                                                                            <span aria-hidden="true"></span></button>--}}
{{--                                                                        <h4 class="modal-title alert alert-danger" style="text-align: center;margin-bottom: 0px">--}}

{{--                                                                            <strong style="font-weight: bold">Note!</strong>  Are you sure you want to Delete this?--}}

{{--                                                                        </h4>--}}
{{--                                                                    </div>--}}
{{--                                                                    <div class="modal-body">--}}
{{--                                                                        <form action="{{url('admin/us-customers/'.@$us_customer->id)}}" method="post" >--}}
{{--                                                                            @csrf--}}
{{--                                                                            @method('delete')--}}




{{--                                                                            <div class="modal-footer">--}}
{{--                                                                                <button type="button"  class="btn btn-default pull-left" data-dismiss="modal">Close</button>--}}
{{--                                                                                <input type="submit" id="save" name="close" value="Yes Delete it." class="btn btn-danger pull-right">--}}
{{--                                                                            </div>--}}
{{--                                                                        </form>--}}
{{--                                                                    </div>--}}

{{--                                                                </div>--}}
{{--                                                                <!-- /.modal-content -->--}}
{{--                                                            </div>--}}
{{--                                                            <!-- /.modal-dialog -->--}}
{{--                                                        </div>--}}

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
                "order": [[ 1, "desc" ]],
                "pageLength": 25
                // "order": [[ 1, "asc" ]]
            } );
        } );
    </script>



@stop
