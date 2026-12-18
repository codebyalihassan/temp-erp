@extends('voyager::master')
@php  $customerset=new App\HrmLeaveApplication(); @endphp
@can('browse',$customerset)
    @section('page_header')
        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-6" style="margin-bottom: 0px">
                    <p class="page-title">
                        <i class="voyager-people"></i>
                        Hrm Leave Application
                    </p>
                    @if($mainUser->hasRole("admin") || $mainUser->biotech_employee_id)
                        <a href="{{url('admin/hrm-leave-applications/create')}}" class="btn btn-success btn-add-new">
                            <i class="voyager-plus"></i> <span>{{ __('voyager::generic.add_new') }}</span>
                        </a>
                    @endif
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
                                        <th>Employee</th>
                                        <th>From</th>
                                        <th>To</th>
                                        <th>Days</th>
                                        <th>Status</th>
                                        <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @if(count($leaves)>0)
                                        @foreach($leaves as $leave)
                                            <tr id="myTable">
                                                <td>{{$leave->user->name}} || {{$leave->user->real_name}}</td>
                                                <td>{{$leave->from}}</td>
                                                <td>{{$leave->to}}</td>
                                                <td>{{$leave->total_days}}</td>
                                                <td>
                                                    @if($leave->status==0)
                                                        <span style="color: red;font-weight: bolder">Pending Logistic Dept</span>
                                                    @elseif($leave->status==2)
                                                        <span style="color: blue;font-weight: bolder">Pending Manager Dept</span>
                                                    @elseif($leave->status==3)
                                                        <span style="color: red;font-weight: bolder">Rejected</span>
                                                    @elseif($leave->status==4)
                                                        <span style="color: green;font-weight: bolder">Approved</span>
                                                    @endif

                                                </td>
                                                <td class="no-sort no-click text-right" id="bread-actions">


                                                    <div class="btn-toolbar">
                                                        @if(!(int)$leave->status)
                                                        <a href='{{url("admin/hrm-leave-applications/{$leave->id}/edit")}}'
                                                           class="btn btn-primary pull-right des"
                                                           style="text-decoration: none; font-size: 12px;padding: 5px 7px">
                                                            <i class="voyager-edit"></i> <span>Edit</span>
                                                        </a>
                                                        @endif
                                                            <a href='{{url("admin/hrm-leave-applications/{$leave->id}")}}'
                                                               class="btn btn-warning pull-right des"
                                                               style="text-decoration: none; font-size: 12px;padding: 5px 7px">
                                                                <i class="voyager-eye"></i> <span>View</span>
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
