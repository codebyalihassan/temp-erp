@extends('voyager::master')

@php  $outward=App\Models\UsPackingList::first(); @endphp
@can('browse',$outward)

@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-8" style="margin-bottom: 0px">
                <p class="page-title">
                    <i class="voyager-double-left"></i>
                   Manual Packing List
                </p>

                <a href="{{url('admin/us-packing-lists/create')}}" class="btn btn-success btn-add-new">
                    <i class="voyager-plus"></i> <span>{{ __('voyager::generic.add_new') }}</span>
                </a>
                <button type="button" class="btn btn-danger " data-toggle="modal"
                         data-target="#edit">
                    <i class="fas fa-check-circle"></i><span>Calculator</span>
                </button>


                <div class="modal fade" id="edit" style="display: none;">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                    <span aria-hidden="true">×</span></button>
                                <h4 class="modal-title alert alert-danger" style="margin-bottom: 0px">Update Price</h4>
                            </div>
                            <div class="modal-body">

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label class="font-weight-bold">RUNNING METER PER ROLL:</label>
                                                <input type="number" step="any" class="form-control running_meter_per_roll">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label class="font-weight-bold">NO OF LABEL PER ROLL:</label>
                                                <input type="number" step="any" class="form-control no_of_labels_per_roll" >
                                            </div>
                                        </div>
                                    </div>


                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close</button>

                                    </div>

                            </div>

                        </div>
                        <!-- /.modal-content -->
                    </div>
                    <!-- /.modal-dialog -->
                </div>
            </div>
            <div class="col-md-4" style="margin-bottom: 0px">
                @if ($message = Session::get('info'))
                    <div class="alert alert-success alert-block" style="opacity: 0.7">
                        <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×</button>
                        <strong>{{ $message }}</strong>
                    </div>
                @endif

                @if ($message = Session::get('danger'))
                    <div class="alert alert-danger alert-block" style="opacity: 0.7">
                        <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×</button>
                        <strong>{{ $message }}</strong>
                    </div>
                @endif
            </div>
        </div>


        {{--@include('voyager::partials.bulk-delete')--}}

        {{--<a href="" class="btn btn-primary">--}}
        {{--<i class="voyager-list"></i> <span>{{ __('voyager::bread.order') }}</span>--}}
        {{--</a>--}}

        {{--@include('voyager::multilingual.language-selector')--}}
    </div>
@stop

@section('content')
    <div class="page-content browse container-fluid">
        {{--@include('voyager::alerts')--}}
        <div class="row" >
            <div class="col-md-1 "></div>
            <div class="col-md-10 col-sm-12">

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
                                        Date
                                    </th>

                                    <th>
                                        Packing List#
                                    </th>
                                    <th>
                                        Customer Name
                                    </th>
                                    <th>
                                        Ship To
                                    </th>
                                    <th>
                                       Customer Inv
                                    </th>
                                    <th>
                                       View
                                    </th>
                                    <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                                </tr>
                                </thead>
                                <tbody>
                                @if(count($packing_lists)>0)
                                    @foreach($packing_lists as $item)

                                        <tr id="myTable">




                                            <td>
                                                {{date('d-m-y',strtotime($item->date))}}
                                            </td>

                                            <td>
                                                {{$item->packing_ref}}
                                            </td>
                                            <td>
                                               {{@$item->customer->company_name}}
                                            </td>
                                            <td>
                                               {{@$item->customer_ship_to ? @$item->customer_ship_to->company_name : @$item->customer->company_name}}
                                            </td>
                                            <td>

{{--                                              <select class="select2 inv" >--}}
{{--                                                  <option pack_id="{{$item->id}}" value="0" >Select One</option>--}}

{{--                                              @foreach($item->customer->invoices as $dt)--}}
{{--                                                  <option pack_id="{{$item->id}}" @if($item->inv_no==$dt->id) selected @endif value="{{$dt->id}}">{{$dt->inv_ref}}</option>--}}
{{--                                                  @endforeach--}}
{{--                                              </select>--}}


                                            </td>
                                            <td>
                                                @if(@$item->inv_no!=null && @$item->inv_no!=0)
                                                <a href="{{url("admin/us-customer-invoice/{$item->inv_no}")}}" target="_blank" class="btn btn-warning">View Invoices</a>
                                                @endif
                                            </td>




                                            <td class="no-sort no-click text-right" id="bread-actions">

                                                <div class="btn-toolbar">
                                                    @if(Auth::user()->hasRole('admin'))
{{--                                                        <button dataid="{{$item->id}}"class="btn btn-danger pull-right customBtn deleteCustom" style="text-decoration: none; font-size: 12px;padding: 5px 7px">--}}
{{--                                                            <i class="voyager-trash"></i> <span></span>--}}
{{--                                                        </button>--}}
                                                        <div class="modal fade" id="myModal" role="dialog">
                                                            <div class="modal-dialog">

                                                                <!-- Modal content-->
                                                                <div class="modal-content">
                                                                    <div class="modal-header" style="background-color:#FA2A00;color:#fff;">
                                                                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                                                                        <h4 class="modal-title" style="text-align: left"><i class="voyager-trash"></i>&nbsp;Are you sure you want to delete this Outwards ?</h4>
                                                                    </div>
                                                                    <div class="modal-footer">

                                                                        <form action="{{url('admin/us-packing-lists/destroy')}}" method="post">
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

                                                        <a href='{{url("admin/us-packing-lists/{$item->id}")}}' class="btn btn-warning pull-right des" style="text-decoration: none; font-size: 12px;padding: 5px 7px">
                                                        <i class="voyager-eye"></i>
                                                        </a>

                                                        <a href='{{url("admin/us-packing-lists/{$item->id}/edit")}}' class="btn btn-primary pull-right des" style="text-decoration: none; font-size: 12px;padding: 5px 7px">
                                                            <i class="voyager-edit"></i>
                                                        </a>
                                                        @if(Auth::user()->hasRole('admin'))
                                                        <a href='{{url("admin/us-packing-lists/{$item->id}/print")}}' class="btn btn-success pull-right des" style="text-decoration: none; font-size: 12px;padding: 5px 7px">
                                                            <i class="voyager-paint-bucket"></i>
                                                        </a>
                                                        @endif


                                                        <a href='{{url("admin/us-packing-lists/{$item->id}/new_download_pdf")}}' class="btn btn-warning pull-right des" style="text-decoration: none; font-size: 12px;padding: 5px 7px">
                                                            <i class="fas fa-download"></i><span>Download Pdf</span>
                                                        </a>
                                                        @if($item->shipment_id)
                                                        <a href='{{url("admin/us-shipment-tracking/".@$item->shipment->tracking_number)}}' class="btn btn-warning pull-right des" style="text-decoration: none; font-size: 12px;padding: 5px 7px">
                                                            <i class="voyager-eye"></i><span> View Shipment</span>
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

    {{-- Single delete modal --}}
    {{--<div class="modal modal-danger fade" tabindex="-1" id="delete_modal" role="dialog">--}}
    {{--<div class="modal-dialog">--}}
    {{--<div class="modal-content">--}}
    {{--<div class="modal-header">--}}
    {{--<button type="button" class="close" data-dismiss="modal" aria-label="{{ __('voyager::generic.close') }}"><span aria-hidden="true">&times;</span></button>--}}
    {{--<h4 class="modal-title"><i class="voyager-trash"></i> ?</h4>--}}
    {{--</div>--}}
    {{--<div class="modal-footer">--}}
    {{--<form action="#" id="delete_form" method="POST">--}}
    {{--{{ method_field('DELETE') }}--}}
    {{--{{ csrf_field() }}--}}
    {{--<input type="submit" class="btn btn-danger pull-right delete-confirm" value="">--}}
    {{--</form>--}}
    {{--<button type="button" class="btn btn-default pull-right" data-dismiss="modal"></button>--}}
    {{--</div>--}}
    {{--</div><!-- /.modal-content -->--}}
    {{--</div><!-- /.modal-dialog -->--}}
    {{--</div><!-- /.modal -->--}}
@stop

@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan

@section('javascript')

    <script>

        $(document).ready(function() {
            $('.deleteCustom').click(function () {
                var id = $(this).attr('dataid');
                $('#deleteid').val(id);
                $('#myModal').modal('show');
            });})
    </script>
    <script type="text/javascript" href="https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js"></script>
    {{--<script type="text/javascript" src="{{asset('vendor/tcg/voyager/assets/js/jquery.datatables.min.js')}}"></script>--}}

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
    <script>



        $(".inv").on('change',function () {


            var pack_id= $(this).find(':selected').attr('pack_id')


            var inv_id=$(this).val()
            $.ajax({
                url: './updatepack/'+inv_id+"/"+pack_id,
                method: 'GET',
                dataType: 'JSON',
                success: function (data) {
                    toastr.success('Record updated seucessfully')



                },

            })


        })



        $(document).ready(function() {
            $('.deleteCustom').click(function () {
                var id = $(this).attr('dataid');
                $('#deleteid').val(id);
                $('#myModal').modal('show');
            })
        });

    </script>

@stop
