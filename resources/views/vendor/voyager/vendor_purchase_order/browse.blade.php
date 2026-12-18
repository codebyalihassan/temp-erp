@extends('voyager::master')

@php  $role_check=App\VendorPo::first(); @endphp
@if($role_check==null)
    @php  $role_check=App\Vendor::first(); @endphp
@endif
@can('browse',$role_check)

    @section('page_header')
        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-8" style="margin-bottom: 0px">
                    <p class="page-title">
                        <i class="voyager-double-left"></i>
                        Vendor Purchase Order
                    </p>

                    <a href="{{url('admin/vendor-pos/create')}}" class="btn btn-success btn-add-new">
                        <i class="voyager-plus"></i> <span>Add Purchase Order</span>
                    </a>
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

        </div>
    @stop

    @section('content')
        <div class="page-content browse container-fluid">
            {{--@include('voyager::alerts')--}}
            <div class="row" >
                <div class="col-md-1"></div>
                <div class="col-md-10">

                    <div class="panel panel-bordered">
                        <div class="panel-body">

                            <style>
                                .dataTables_wrapper .dataTables_filter input{


                                }
                            </style>
                                    <div class="table-responsive">
                                        <table id="example" class="table table-hover example"  >
                                            <thead>
                                            <tr>

                                                <th>
                                                    Date
                                                </th>

                                                <th>
                                                    PO#
                                                </th>

                                                <th>
                                                    Product Name
                                                </th>
                                                <th>
                                                    Vendor Name
                                                </th>
                                                <th>
                                                    Amount
                                                </th>
                                                <th>
                                                    Status
                                                </th>
                                                <th>
                                                   Change Status
                                                </th>
                                                <th>
                                                    Change Tags
                                                </th>
                                                <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            @if(count($vendorpo)>0)
                                                @foreach($vendorpo as $item)

                                                    <tr id="myTable">
                                                        <td>
                                                            {{date('d-m-y',strtotime(@$item->date))}}
                                                        </td>
                                                        <td>
                                                            {{$item->po_ref}}
                                                        </td>
                                                        <td>
                                                         @foreach($item->details as $key=>$dt)
                                                             @if($key==0)
                                                                 {{$dt->product->name}}
                                                             @else
                                                                @endif
                                                         @endforeach

                                                        </td>
                                                        <td>
                                                            {{@$item->vendor_name->vendor_company}}

                                                        </td>
                                                        <td>
                                                            @php
                                                                $sum=0;
                                                            @endphp
                                                            @foreach($item->details as $key=>$order_detail)
                                                                @php
                                                                    $sum=$sum+$order_detail->line_total;
                                                                @endphp

                                                            @endforeach
                                                            {{@$sum}}
                                                        </td>
                                                        <td>
                                                           @php
                                                           $status=\App\VendorStatus::find($item->status);
                                                           $tagsselect=json_decode($item->tags) ?? [];
                                                           @endphp
                                                            <span style="font-weight: bolder;color: {{@$status->color}}">{{@$status->name}}</span>
                                                        </td>
                                                        <td>
                                                            <select name="changestatus" data-id="{{$item->id}}" class="form-control changestatus">
                                                                <option value="">Please Select</option>
                                                                @foreach($vendorstatus as $singlestatus)
                                                                    <option value="{{$singlestatus->id}}">{{$singlestatus->name}}</option>
                                                                @endforeach
                                                            </select>
                                                        </td>
                                                        <td>
                                                            <select name="changetags" data-id="2" class="form-control changetags select2" multiple="">
                                                                <option value="">Please Select</option>
                                                                @foreach($vendortags as $singletags)
                                                                    <option @if(in_array($singletags->name, $tagsselect)) selected @endif value="{{$singletags->name}}">{{$singletags->name}}</option>
                                                                @endforeach
                                                            </select>
                                                        </td>





                                                        <td class="no-sort no-click text-right" id="bread-actions">

                                                            <div class="btn-toolbar">

                                                                <a href='{{url("admin/vendor-pos/{$item->id}")}}' class="btn btn-warning pull-right des" style="text-decoration: none; font-size: 12px;padding: 5px 7px">
                                                                    <i class="voyager-eye"></i> <span>View</span>
                                                                </a>
                                                                @if(Auth::user()->hasRole('admin') || ($item->status==0))
                                                                    <a href='{{url("admin/vendor-pos/{$item->id}/edit")}}' class="btn btn-primary pull-right des" style="text-decoration: none; font-size: 12px;padding: 5px 7px">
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

        $(document).ready(function () {
            $('.changestatus').on('change', function () {
                alert('as');
                // Get the selected value
                var statusValue = $(this).val();
                var statusText = $(".changestatus option:selected").text();
                var itemId = $(this).data('id');

                if (statusValue) {
                    // Update the status display


                    // AJAX request to update the status in the database (optional)
                    $.ajax({
                        url: '/admin/po-update-status', // Replace with your URL
                        type: 'POST',
                        data: {
                            id: itemId,
                            status: statusValue,
                            _token: '{{ csrf_token() }}' // For Laravel CSRF token
                        },
                        success: function (response) {
                            alert('Status updated successfully!');
                            window.location.href = 'https://erp.print247.us/admin/vendor-pos';
                        },
                        error: function () {
                            alert('Failed to update status.');
                        }
                    });
                } else {
                    $('#status-display').text('Current Status: None');
                }
            });
            let debounceTimer;

            $('.changetags').on('change', function () {
                clearTimeout(debounceTimer); // Prevent multiple quick requests

                let $this = $(this);
                debounceTimer = setTimeout(function () {
                    let itemId = $this.data('id'); // Get the data-id attribute
                    let tags = $this.val(); // Get selected tags (as an array)

                    if (!tags || tags.length === 0) {
                        console.error('No tags selected for item ID:', itemId);
                        return; // Exit if no tags selected
                    }

                    // Prepare the data for AJAX
                    let selectedTags = { id: itemId, tags: tags };
                    console.log('Selected tags:', selectedTags);

                    // Send data to the backend
                    $.ajax({
                        url: '/admin/po-update-tags', // Update this with your endpoint
                        type: 'POST',
                        data: {
                            status: selectedTags,
                            _token: '{{ csrf_token() }}', // CSRF token
                        },
                        success: function (response) {
                            console.log('Tags updated successfully:', response);
                        },
                        error: function (xhr, status, error) {
                            console.error('Failed to update tags:', error);
                        }
                    });
                }, 300); // Adjust debounce delay as needed
            });


        });

    </script>

    </script>
    <script>
        $(document).ready(function(){
            $('[data-toggle="popover"]').popover();
        });
    </script>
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
            $('.example').DataTable( {
                // "order": false
                "order": [[ 1, "desc" ]],
                "pageLength": 50
                // "order": [[ 1, "asc" ]]
            } );
        } );
    </script>


@stop
