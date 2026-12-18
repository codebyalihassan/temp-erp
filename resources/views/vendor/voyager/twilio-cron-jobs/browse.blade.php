@extends('voyager::master')

@php  $customerset= new \App\TwilioCronJob(); @endphp
@can('browse',$customerset)
    {{--TODO : show customer products with each custome--}}
    @section('page_header')
        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-6" style="margin-bottom: 0px">
                    <p class="page-title">
                        <i class="voyager-people"></i>
                        Twilio Backups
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
                                            Year
                                        </th>
                                        <th>
                                            Month
                                        </th>
                                        <th>
                                            Type
                                        </th>
                                        <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @if(count($backups)>0)
                                        @foreach($backups as $data)
                                            <?php $months = [
                                                1 => 'January',
                                                2 => 'February',
                                                3 => 'March',
                                                4 => 'April',
                                                5 => 'May',
                                                6 => 'June',
                                                7 => 'July',
                                                8 => 'August',
                                                9 => 'September',
                                                10 => 'October',
                                                11 => 'November',
                                                12 => 'December',
                                            ];
                                                if($data->key == 'call'){
                                                    $type = 'Calls';
                                                }elseif($data->key == 'whatsapp'){
                                                    $type = 'Whatsapp';
                                                }else{
                                                    $type = 'Messages';
                                                }
                                                ?>

                                            <tr id="myTable">
                                                <td>
                                                    {{$data->id}}
                                                </td>
                                                <td>
                                                    {{$data->year}}
                                                </td>
                                                <td>
                                                    {{$months[$data->month]}}
                                                </td>
                                                <td>
                                                    {{$type}}
                                                </td>
                                                <td class="no-sort no-click text-right" id="bread-actions">

                                                    <div class="btn-toolbar">
                                                        @if(Auth::user()->hasRole('admin'))
                                                            @if($data->status == 0)
                                                            <button data-id="{{$data->id}}"
                                                                    data-title="Are you sure you want to take backup of `{{$months[$data->month]}} {{$data->year}}`"
                                                                    class="btn btn-primary pull-right deleteCustom"
                                                                    style="text-decoration: none; font-size: 12px;padding: 5px 7px">
                                                                <i class="voyager-trash"></i> <span>Take Backup</span>
                                                            </button>
                                                        @else
                                                            Backup Done
                                                        @endif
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

        <div class="modal fade" id="takeBackupModal" role="dialog">
            <div class="modal-dialog">

                <!-- Modal content-->
                <div class="modal-content">
                    <div class="modal-header"
                         style="background-color:#22a7f0;color:#fff;">
                        <button type="button" class="close"
                                data-dismiss="modal">&times;
                        </button>
                        <h4 class="modal-title"
                            style="text-align: left"><i
                                class="voyager-trash"></i>&nbsp;Are
                            you sure you want to delete this Event ?
                        </h4>
                    </div>
                    <div class="modal-footer">

                        <form method="post">
                            @csrf
                            <button type="submit"
                                    class="btn btn-default pull-right"
                                    style="background-color:#22a7f0 ; color:#fff; border-color:#22a7f0;">
                                Yes, Take Backup!
                            </button>
                            <button type="button"
                                    class="btn btn-default pull-right"
                                    data-dismiss="modal">Close
                            </button>

                        </form>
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

                        $('body').on('click','.deleteCustom',function () {
                            let id = $(this).attr('data-id');
                            let title = $(this).attr('data-title');
                            let url = '/admin/twilio-cron-jobs/take-backup/'+id;
                            $('.modal-footer').find('form').attr('action',url);
                            $('.modal-title').text(title)
                            $('#takeBackupModal').modal('show');
                        })

                    });


                </script>

            @stop
