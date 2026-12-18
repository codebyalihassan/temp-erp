@extends('voyager::master')

@php  $queryaccount=new App\PendingForClearance(); @endphp
@can('browse',$queryaccount)

    @section('page_header')
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-7" style="margin-bottom: 0px">

                <p class="page-title">
                    <i class="voyager-news"></i>
                    Pending For Clearance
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
    {{--@can('browse')--}}
    @section('content')

        <div class="container-fluid">

            <div class="page-content browse container-fluid">
                {{--@include('voyager::alerts')--}}
                <div class="row">
                    <div class="col-md-12">

                        <div class="panel panel-bordered">
                            <div class="panel-body">
                                <div class="tab-content">
                                    <div id="pending" class="tab-pane fade in active">

                                        <div class="table-responsive">
                                            <table id="example" class="table table-hover tablemain">
                                                <thead>
                                                @include('vendor.voyager.pending-for-clearance.table-header')
                                                </thead>
                                                <tbody>
                                                @if(count($invoices)>0)
                                                    @foreach($invoices as $invoice)
                                                        @include('vendor.voyager.pending-for-clearance.table')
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
