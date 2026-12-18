@extends('voyager::master')
@php  $bfcash=App\Audit::first(); @endphp
@can('browse',$bfcash)
    {{--@section('page_title', __('voyager::generic.viewing').' '.$dataType->display_name_plural)--}}

@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-6" style="margin-bottom: 0px">
                <p class="page-title">
                    <i class="voyager-activity"></i>
                    Activity Log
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
    <style>
        .dataTables_wrapper .dataTables_filter input{
        }
    </style>
@stop

@section('content')
    <div class="page-content browse container-fluid">
        {{--@include('voyager::alerts')--}}
        <div class="row" >
            <div class="col-md-12">
{{--@dd($users)--}}
                <div class="panel panel-bordered">
                    <div class="panel-body">
                        <form action="{{url(('admin/audits'))}}" method="post">
                            @csrf
                            <div class="row">
                                <div class="col-md-4">
                                    <label class="label-control">Select User</label>
                                    <select class="form-control select2" name="user_id">
                                        <option value="">Select User</option>
                                        @if(@$users)
                                            @foreach($users as $user)
                                                <option value="{{$user->id}}" @if(@$data['user_id'] == $user->id) selected @endif>{{$user->name}}</option>
                                            @endforeach
                                        @endif
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="label-control">Select Model</label>
                                    <select class="form-control select2" name="auditable_type">
                                        <option value="">Select Model</option>
                                        @if(@$allModels)
                                            @foreach($allModels as $model)
                                                <option value="{{$model}}" @if(@$data['auditable_type'] == $model) selected @endif>{{$model}}</option>
                                            @endforeach
                                        @endif
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="label-control">Record ID</label>
                                    <input type="number" name="record_id" class="form-control" value="{{@$data['record_id']}}">
                                </div>
                                <div class="col-md-4">
                                    <label class="label-control">Select Start Date <span class="text-danger">*</span></label>
                                    <input type="date" name="start_date" class="form-control" required value="{{@$data['start_date']}}">
                                </div>
                                <div class="col-md-4">
                                    <label class="label-control">Select End Date <span class="text-danger">*</span></label>
                                    <input type="date" name="end_date" class="form-control" required value="{{@$data['end_date']}}">
                                </div>
                                <div class="col-md-1">
                                    <button type="submit" name="btnFilter" class="btn btn-success" style="margin-top: 26px;">Filter</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

            </div>
        </div>

        @if(@$data > 0)
            <div class="row">
                <div class="col-md-12">

                    <div class="panel panel-bordered">
                        <div class="panel-body">

                            <div class="table-responsive">
                                <table id="example" class="table table-hover"  >
                                    <thead>
                                    <tr>

                                        <th>
                                            User
                                        </th>

                                        <th>
                                            Event
                                        </th>
                                        <th>
                                            Auditable Type
                                        </th>
                                        <th>
                                            Record Id
                                        </th>
                                        <th style="width: 300px">
                                            Changes
                                        </th>

                                        <th style="width: 100px;">
                                            Date & Time
                                        </th>

                                    </tr>
                                    </thead>
                                    <tbody>
                                    @if(count( $audits )>0)
                                        @foreach($audits as $audit)

                                            <tr id="myTable">

                                                <td>
                                                    {{(@$audit->user_name->name)}}
                                                </td>

                                                <td>
                                                    {{$audit->event}}
                                                </td>
                                                <td>
                                                    {{$audit->auditable_type}}
                                                </td>
                                                <td>
                                                    {{$audit->auditable_id}}
                                                </td>
                                                <td>

                                                    <p style="color: red; font-weight: bold" >

                                                        <a href="javascript:void(0)" style="color: red;text-decoration: none" data-trigger="focus" data-toggle="popover" data-placement="bottom" data-content="{{@$audit->old_values}}" style="text-decoration: none">
                                                            {{\Illuminate\Support\Str::limit($audit->old_values,30)}}
                                                        </a>
                                                    </p>

                                                    <p style="color: green; font-weight: bold">

                                                        <a href="javascript:void(0)" style="color: green;text-decoration: none" data-trigger="focus" data-toggle="popover" data-placement="bottom" data-content="{{@$audit->new_values}}" style="text-decoration: none">
                                                            {{\Illuminate\Support\Str::limit($audit->new_values,30)}}
                                                        </a>
                                                    </p>

                                                </td>

                                                <td>
                                                    {{date('d-M-Y h:i a',strtotime($audit->created_at))}}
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
        @endif

    </div>

@stop


@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan

@section('javascript')
    <script>
        $(document).ready(function(){
            $('[data-toggle="popover"]').popover();
            trigger: 'focus'
        });
    </script>
    <script>
        // $("#s1").html(Number(price1).toLocaleString('en'));
    </script>
    <script>
        $('#edit').on('show.bs.modal', function (event) {
            // console.log('model opened');
            var button = $(event.relatedTarget) // Button that triggered the modal
            var oldvalue = button.data('oldvalue') // Extract info from data-* attributes
            var newvalue = button.data('newvalue') // Extract info from data-* attributes

            console.log(newvalue)

            var modal = $(this)
            // modal.find('.modal-title').text('Are you sure you want to Complete this  Job')
            modal.find('.modal-body').text(oldvalue ,newvalue)
            modal.find('.modal-body').text(newvalue)
            // modal.find('.modal-body #bfe_id').val(bfe_id)
        });
    </script>
    <script>
        // $(document).ready(function(){
        //     $("#myInput").on("keyup", function() {
        //         var value = $(this).val().toLowerCase();
        //         $("#myTable tr").filter(function() {
        //             $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
        //         });
        //     });
        // });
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
                // "order": [[ 1, "desc" ]],
                "pageLength": 100
                // "order": [[ 1, "asc" ]]
            } );
        } );
    </script>




@stop
