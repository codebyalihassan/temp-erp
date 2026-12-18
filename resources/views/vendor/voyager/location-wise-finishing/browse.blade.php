@extends('voyager::master')

@php  $customerset=App\Models\UsCustomerOrderImg::first();
 if ($customerset == null){
          $customerset = App\Models\ExpenseHead::first();;
      }
@endphp
@can('browse',$customerset)
    {{--TODO : show customer products with each custome--}}
@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-6" style="margin-bottom: 0px">
                <p class="page-title">
                    <i class="voyager-people"></i>
                    Location Wise Finishing
                </p>

                <a href="{{url('admin/locations/create')}}" class="btn btn-success btn-add-new">
                    <i class="voyager-plus"></i> <span>{{ __('voyager::generic.add_new') }}</span>
                </a>
                <a href="{{url('admin/xml-machines/create')}}" class="btn btn-success btn-add-new">
                    <i class="voyager-plus"></i> <span>
                    Add New Machine</span>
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
                                        Name
                                    </th>
                                    <th>
                                        Country
                                    </th>
{{--                                    <th>--}}
{{--                                        FileType--}}
{{--                                    </th>--}}
                                    <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                                </tr>
                                </thead>
                                <tbody>
                                @if(count($location)>0)
                                    @foreach($location as $dt)
                                        {{--{{dd($user)}}--}}
                                        <tr id="myTable">



                                            <td>
                                                {{$dt->name}}
                                            </td>
                                            <td>
                                                {{$dt->country_name->name}}
                                            </td>
{{--                                            <td>--}}
{{--                                                {{'as'}}--}}
{{--                                            </td>--}}
                                            <td class="no-sort no-click text-right" id="bread-actions">

                                                <div class="btn-toolbar">
                                                    <a href='{{url("admin/locations/{$dt->id}/edit")}}' class="btn btn-primary pull-right des" style="text-decoration: none; font-size: 12px;padding: 5px 7px">
                                                        <i class="voyager-edit"></i> <span>Edit</span>
                                                    </a>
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
                "pageLength": 100
                // "order": [[ 1, "asc" ]]
            } );
        } );
    </script>



@stop
