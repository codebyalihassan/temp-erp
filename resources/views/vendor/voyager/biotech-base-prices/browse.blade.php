@extends('voyager::master')
@php  $base=App\BiotechBasePrice::first(); @endphp
@can('browse',$base)
    {{--@section('page_title', __('voyager::generic.viewing').' '.$dataType->display_name_plural)--}}

@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-2"></div>
            <div class="col-md-4" style="margin-bottom: 0px">
                <p class="page-title">
                    <i class='glyphicon glyphicon-euro'></i>
                    Base Prices
                </p>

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
            <div class="col-md-2"></div>
            <div class="col-md-8">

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
                                    <th >Name</th>
                                    <th >Price</th>
                                    <th >Unit</th>
                                    @if(Auth::user()->hasRole('admin'))
                                    <th class="text-center">Actions</th>
                                    @endif
                                </tr>
                                </thead>
                                <tbody>
                                @if(count( $baseprices )>0)
                                    @foreach($baseprices as $baseprice)

                                        <tr id="myTable">


                                            <td>
                                               <span class="font-weight-bold"> {{strtoupper($baseprice->base_price_name)}}</span>
                                            </td>

                                            <td>
                                                {{$baseprice->price}}
                                            </td>
                                            <td>
                                             <span class="font-weight-bold">   {{strtoupper($baseprice->unit)}}</span>
                                            </td>
                                            @if(Auth::user()->hasRole('admin'))
                                            <td>
                                                <button type="button" class="btn btn-warning pull-right" data-toggle="modal"  style="text-decoration: none; font-size: 12px;padding: 5px 7px"
                                                        data-product="{{strtoupper($baseprice->base_price_name)}}" data-unit="{{strtoupper($baseprice->unit)}}" data-catid="{{$baseprice->id}}" data-price="{{$baseprice->price}}" data-target="#edit">
                                                    Update Price
                                                </button>
                                            </td>
                                            @endif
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
    <div class="modal fade" id="edit" style="display: none;">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">×</span></button>
                    <h4 class="modal-title alert alert-warning" style="margin-bottom: 0px">Update Price</h4>
                </div>
                <div class="modal-body">
                    <form action="{{url('admin/biotech-base-prices/update')}}" method="post">
                        {{csrf_field()}}
                        {{method_field('patch')}}
                        <input type="hidden" name="category_id" id="catid" value="">
                        <div class="form-group">
                            <h5 for="recipient-name" class="col-form-label" id="">Update Price:</h5>
                            <div class="row">
                                <div class="col-md-6" style="margin: 0;padding-right: 0;">
                                    <input type="text" class="form-control" readonly name="" id="product" style="border: 0px">
                                </div>
                                <div class="col-md-3">
                                    <input type="number" step="any" class="form-control" name="price" id="price">
                                </div>
                                <div class="col-md-3" style="margin: 0;padding-left: 0;">
                                    <input type="text" class="form-control" readonly name="" id="unit" style="border: 0px">
                                </div>
                            </div>


                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-primary">Save changes</button>
                        </div>
                    </form>
                </div>

            </div>
            <!-- /.modal-content -->
        </div>
        <!-- /.modal-dialog -->
    </div>

@stop


@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan

@section('javascript')

    <script>
        // $("#s1").html(Number(price1).toLocaleString('en'));
    </script>
    <script>
        $('#edit').on('show.bs.modal', function (event) {
            // console.log('model opened');
            var button = $(event.relatedTarget) // Button that triggered the modal
            var product = button.data('product') // Extract info from data-* attributes
            var price = button.data('price') // Extract info from data-* attributes
            var unit = button.data('unit') // Extract info from data-* attributes
            var catid = button.data('catid') // Extract info from data-* attributes

            console.log(product)

            var modal = $(this)
            modal.find('.modal-title').text('Are you sure you want to update the Price of ' + product +' ')
            modal.find('.modal-body #product').val(product)
            modal.find('.modal-body #price').val(price)
            modal.find('.modal-body #unit').val(unit)
            modal.find('.modal-body #catid').val(catid)
        });
    </script>

    <script type="text/javascript" href="https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#example').DataTable( {
                "order": false,
                // "order": [[ 1, "desc" ]],
                "pageLength": 100
                // "order": [[ 1, "asc" ]]
            } );
        } );
    </script>




@stop
