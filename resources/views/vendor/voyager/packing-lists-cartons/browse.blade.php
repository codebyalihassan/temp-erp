@extends('voyager::master')

@php  $queryaccount=new App\PackingListsCarton(); @endphp
@can('browse',$queryaccount)
    @section('page_header')
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-7" style="margin-bottom: 0px">
                <p class="page-title">
                    <i class="voyager-news"></i>
                    Packing Lists Cartons
                </p>
            </div>
            <div class="col-md-5" style="margin-bottom: 0px">
                @if ($message = Session::get('info'))
                    <div class="alert alert-success alert-block" style="opacity: 0.7">
                        <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×
                        </button>
                        <strong>{{ $message }}</strong>
                    </div>
                @endif
            </div>
        </div>
    @endsection
    @section('content')
        <div class="container-fluid">
            <div class="page-content browse container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="panel panel-bordered">
                            <div class="panel-body">
                                <div class="tab-content">
                                    <div id="pending" class="tab-pane fade in active">
                                        <div class="table-responsive">
                                            <table id="example" class="table table-hover tablemain">
                                                <thead>
                                                <tr>
                                                    <th>Carton No</th>
                                                    <th>Packing List</th>
                                                    <th>Tracking number</th>
                                                    <th>Address</th>
                                                    <th>Weight</th>
                                                    <th>Status</th>
                                                    <th>Scanned At</th>
                                                    <th style="text-align: right">Actions</th>
                                                </tr>
                                                </thead>
                                                <tbody>
                                                @if(count($cartons)>0)
                                                    @foreach($cartons as $carton)
                                                        <tr id="myTable">
                                                            <td>{{@$carton->carton_no}}</td>
                                                            <td>{{@$carton->packing_list->packing_ref}}</td>
                                                            <td>{{@$carton->tracking_id}}</td>
                                                            <td>{{@$carton->address}}</td>
                                                            <td>{{@$carton->weight}}</td>
                                                            <td>{{@$carton->status}}</td>
                                                            <td>{{@$carton->created_at}}</td>
                                                            <td class="bread-actions">
{{--                                                                <a href="javascript:;" title="Delete" class="btn btn-sm btn-danger pull-right delete" data-id="42" id="delete-42">--}}
{{--                                                                    <i class="voyager-trash"></i> <span class="hidden-xs hidden-sm">Delete</span>--}}
{{--                                                                </a>--}}
{{--                                                                <a href="https://erp.print247.us/admin/packing-lists-cartons/42/edit" title="Edit" class="btn btn-sm btn-primary pull-right edit">--}}
{{--                                                                    <i class="voyager-edit"></i> <span class="hidden-xs hidden-sm">Edit</span>--}}
{{--                                                                </a>--}}
                                                                <a href="{{url('admin/packing-lists-cartons/'.$carton->id)}}" title="View" class="btn btn-sm btn-warning pull-right view">
                                                                    <i class="voyager-eye"></i> <span class="hidden-xs hidden-sm">View</span>
                                                                </a>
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
                </div>
                @endsection
                @endcan
                @section('javascript')
                    <script>
                        $(document).ready(function () {
                            $('.tablemain').DataTable({
                                "order": false,
                                "pageLength": 25
                            });
                        });
                    </script>
    @stop
