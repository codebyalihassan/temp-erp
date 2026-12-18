@extends('voyager::master')

@php  $customerset= new \App\Notification(); @endphp
@can('browse',$customerset)
    {{--TODO : show customer products with each custome--}}
    @section('page_header')
        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-6" style="margin-bottom: 0px">
                    <p class="page-title">
                        <i class="voyager-people"></i>
                        Notification
                    </p>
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
            {{--@include('voyager::alerts')--}}
            <div class="row">
                <div class="col-md-12">

                    <div class="panel panel-bordered">
                        <div class="panel-body">

                            <style>
                                .dataTables_wrapper .dataTables_filter input {


                                }
                            </style>

                            <div class="table-responsive">
                                <table id="example" class="table table-hover">
                                    <thead>
                                    <tr>
                                        <th>
                                            ID
                                        </th>
                                        <th>
                                            Title
                                        </th>
                                        <th>
                                            Text
                                        </th>
                                        <th>
                                            Link
                                        </th>
                                        <th class="text-right">
                                            Status
                                        </th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @if(count($notifications)>0)
                                        @foreach($notifications as $data)
                                            <?php
                                                $read_users = json_decode($data->read_users);
                                                $unread_users = json_decode($data->unread_users);
                                                $unread = true;
                                                if($read_users){
                                                    $unread = false;
                                                }
                                                ?>

                                            <tr id="myTable">
                                                <td>
                                                    {{$data->id}}
                                                </td>
                                                <td>
                                                    {{$data->title}}
                                                </td>
                                                <td>
                                                    {{$data->body}}
                                                </td>
                                                <td>
                                                    @if($data->link)
                                                        <a href="{{$data->link}}" class="btn btn-warning">
                                                            <i class="fa-solid fa-external-link"></i>
                                                        </a>
                                                    @endif
                                                </td>
                                                <td class="text-right">
                                                    @if($unread)
                                                        <button data-id="{{$data->id}}" class="btn btn-primary pull-right read-notify" style="text-decoration: none; font-size: 12px;padding: 5px 7px">
                                                            <span>Read</span>
                                                        </button>
                                                    @else
                                                        Read
                                                    @endif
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
                <script type="text/javascript"
                        href="https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js"></script>
                <script>
                    $(document).ready(function () {
                        $('#example').DataTable({
                            "order": [[0, "desc"]],
                            "pageLength": 25
                        });

                        $('body').on('click','.read-notify',function () {
                            let id = $(this).attr('data-id');
                            let url = '/admin/notification/read/'+id;
                            let csrfToken = $('meta[name="csrf-token"]').attr('content');
                            let data = {'_token': csrfToken}
                            let td = $(this).parent();
                            $.ajax({
                                url: url,
                                type: 'POST',
                                data: data,
                                success: function (response) {
                                    if(response.alert === 'success'){
                                        toastr.success(response.message);
                                        td.empty();
                                        td.text('Read');
                                    }else{
                                        toastr.success(response.message)
                                    }
                                },
                                error: function (xhr, status, error) {
                                    console.log(error)
                                }
                            });
                        })

                    });
                </script>

            @stop
