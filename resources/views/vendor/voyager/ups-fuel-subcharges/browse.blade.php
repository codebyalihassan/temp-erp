@extends('voyager::master')
@php  $customerset=new App\UpsFuelSubcharge(); @endphp
@can('browse',$customerset)
    @section('page_header')
        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-6" style="margin-bottom: 0px">
                    <p class="page-title">
                        <i class="voyager-people"></i>
                        Ups Fuel Subcharge
                    </p>
                        <a href="{{url('admin/ups-fuel-subcharges/create')}}" class="btn btn-success btn-add-new">
                            <i class="voyager-plus"></i> <span>{{ __('voyager::generic.add_new') }}</span>
                        </a>
                </div>
                <div class="col-md-6" style="margin-bottom: 0px">
                    @if ($message = Session::get('info'))
                        <div class="alert alert-success alert-block" style="opacity: 0.7">
                            <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">
                                ×
                            </button>
                            <strong>{{ $message }}</strong>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @stop

    @section('content')
        <div class="page-content browse container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <div class="panel panel-bordered">
                        <div class="panel-body">
                            <div class="table-responsive">
                                <table id="example" class="table table-hover">
                                    <thead>
                                    <tr>
                                        <th>Rate (%)</th>
                                        <th>From</th>
                                        <th>To</th>
                                        <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @if(count($subCharges)>0)
                                        @foreach($subCharges as $subCharge)
                                            <tr id="myTable">
                                                <td>{{$subCharge->rate}}</td>
                                                <td>{{$subCharge->from}}</td>
                                                <td>{{$subCharge->to}}</td>
                                                <td class="no-sort no-click text-right" id="bread-actions">
                                                    <div class="btn-toolbar">
                                                        {{--
                                                        <a href='{{url("admin/ups-fuel-subcharges/{$subCharge->id}/edit")}}'
                                                           class="btn btn-primary pull-right des"
                                                           style="text-decoration: none; font-size: 12px;padding: 5px 7px">
                                                            <i class="voyager-edit"></i> <span>Edit</span>
                                                        </a>
                                                        --}}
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
@section('javascript')
    <script>
        $(document).ready(function () {
            $('#example').DataTable({
                "order": false,
                // "order": [[ 1, "desc" ]],
                "pageLength": 25
                // "order": [[ 1, "asc" ]]
            });
        });
    </script>

@stop
