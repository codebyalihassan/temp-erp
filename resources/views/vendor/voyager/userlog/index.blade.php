@extends('voyager::master')

@php  $user_log=new \App\UserLog()  ; @endphp
@can('browse',$user_log)
    {{--TODO : show customer products with each custome--}}
    @section('page_header')

        <style>
            .log-group {
                background-color: #f0f0f0;
                border: 1px solid #ccc;
                border-radius: 5px;
                margin-bottom: 10px;
                padding: 10px;
            }

            .files-list {
                margin-top: 10px;
            }

            .files-list div {
                font-size: 14px; /* Adjust font size for file names */
            }

            .log-table {
                width: 100%;
                border-collapse: collapse;
            }

            .log-table th, .log-table td {
                border: 1px solid #ddd;
                padding: 8px;
                text-align: left;
            }

            .log-table th {
                background-color: #f2f2f2;
            }


        </style>

        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-12" style="margin-bottom: 0px">
                    <p class="page-title">
                        <i class="voyager-people"></i>
                        User Log Report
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
            <div class="row">
                <div class="col-md-12">

                    <div class="panel panel-bordered">
                        <div class="panel-body">

                            @foreach($log_files as $yearMonth => $files)
                                @php
                                    $yearMonth=str_replace('_','-',$yearMonth);
                                @endphp
                                <div class="log-group">
                                    <a href="#" class="toggle-files"
                                       style="font-size: 18px;">{{ date('F Y', strtotime($yearMonth . '-01')) }}</a>
                                    <div class="files-list" style="display: none;">
                                        @foreach($files as $file)
                                            <div href="" class="file-name" data-action="{{trim($file)}}" style="font-size: 16px;cursor: pointer;">{{ $file }}</div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach

                           <span id="file-table-data">

                           </span>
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
    <script type="text/javascript" href="https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const toggleButtons = document.querySelectorAll('.toggle-files');
            toggleButtons.forEach(button => {
                button.addEventListener('click', function (event) {
                    event.preventDefault();
                    const filesList = this.nextElementSibling;
                    filesList.style.display = filesList.style.display === 'none' ? 'block' : 'none';
                });
            });
        });

        $(document).ready(function () {


            $(document).on('click', '.file-name', function () {
                var file_name = $(this).attr('data-action');
                if ($.fn.DataTable.isDataTable('.log-table')) {

                    $('.log-table').DataTable().destroy();
                }
                $('#file-table-data').empty()

                $.ajax({
                    url: '/admin/'+file_name+'/file_content',
                    type: 'get',
                    success: function (response) {
                        $('#file-table-data').html(response)
                        $('.log-table').DataTable({
                            paginig:false
                        });

                    }
                })

                $('#customerItem').modal('show');
            })

            $('.deleteCustom').click(function () {
                var id = $(this).attr('dataid');
                $('#deleteid').val(id);
                $('#myModal').modal('show');
            });
        })
    </script>


    <script>
        $(document).ready(function () {

        });
    </script>

@endsection
