@extends('voyager::master')
@php  $customerset= new App\TwilioContact(); @endphp
@can('browse',$customerset)
    @section('page_header')
        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-6" style="margin-bottom: 0px">
                    <p class="page-title">
                        <i class="voyager-people"></i>
                        Twilio Contacts
                    </p>
                    <a href="{{url('admin/twilio-contacts/create')}}" class="btn btn-success btn-add-new">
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
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Number</th>
                                        <th>Sale Representative</th>
                                        <th>Whatsapp</th>
                                        <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @if(count($contacts)>0)
                                        @foreach($contacts as $data)
                                                <?php $conv = $data->conversation != null ? true : false; $wp_conv = $data->wp_conversation != null ? true : false; ?>
                                            <tr id="myTable">
                                                <td>{{$data->id}}</td>
                                                <td>{{@$data->name}}</td>
                                                <td>{{$data->number}}</td>
                                                <td>{{@$data->user->name}}</td>
                                                <td>{{$data->is_whatsapp ? 'Whatsapp' : ''}}</td>
                                                <td class="no-sort no-click text-right" id="bread-actions">
                                                    <div class="btn-toolbar">
                                                        <a href='{{url("admin/twilio-contacts/".$data->id."/edit")}}'
                                                           class="btn btn-primary pull-right des"
                                                           style="text-decoration: none; font-size: 12px;padding: 5px 7px">
                                                            <i class="voyager-edit"></i> <span>Edit</span>
                                                        </a>
                                                        @if($data->customer_id == null)
                                                            <a href="{{url("admin/us-customers/create?sale_id=".$data->user_id."&name=".$data->name."&number=".$data->number)}}"
                                                               class="btn btn-warning pull-right des"
                                                               style="text-decoration: none; font-size: 12px;padding: 5px 7px">
                                                                <i class="voyager-edit"></i>
                                                                <span>Create Customer</span>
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
@section('javascript')
    <script type="text/javascript"
            href="https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js"></script>
    <script>
        $(document).ready(function () {
            $('#example').DataTable({
                "order": [[0, "desc"]],
                "pageLength": 25
            });
        });
    </script>

@stop
