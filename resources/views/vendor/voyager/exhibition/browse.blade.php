@extends('voyager::master')
@php  $landing=new App\Exhibition(); @endphp
@can('browse',$landing)
@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-6" style="margin-bottom: 0px">
                <p class="page-title">
                    <i class="voyager-people"></i>Exhibitions
                </p>

                <a href="{{url('admin/exhibitions/create')}}" class="btn btn-success btn-add-new">
                    <i class="voyager-plus"></i> <span>{{ __('voyager::generic.add_new') }}</span>
                </a>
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
@stop

@section('content')
    <div class="page-content browse container-fluid">
        <div class="row" >
            <div class="col-md-12">

                <div class="panel panel-bordered">
                    <div class="panel-body">
                            <ul class="nav nav-tabs" id="myTab">
                                {{--                            @foreach($stores as $store)--}}

                                <li class="active"><a data-toggle="tab" href="#pak">Active</a></li>
                                <li class=""><a data-toggle="tab" href="#china">Past</a></li>
                                <li class=""><a data-toggle="tab" href="#america">UpComming</a></li>
                            </ul>
                            <div class="tab-content">
                                <div id="pak" class="tab-pane fade in active">

                                    @if(count($data1)>0)
                                        @foreach($data1 as $row)
                                            @include('vendor.voyager.exhibition.main')
                                        @endforeach
                                    @endif
                                </div>
                                <div id="china" class="tab-pane fade ">
                                        @if(count($data2)>0)
                                            @foreach($data2 as $row)
                                            @include('vendor.voyager.exhibition.main')
                                            @endforeach
                                        @endif
                                </div>
                                <div id="america" class="tab-pane fade ">
                                        @if(count($data3)>0)
                                            @foreach($data3 as $row)
                                            @include('vendor.voyager.exhibition.main')
                                            @endforeach
                                        @endif

                                </div>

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
    <script type="text/javascript" href="https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#example').DataTable( {
                // "order": false
                "order": [[ 1, "desc" ]],
                "pageLength": 25
                // "order": [[ 1, "asc" ]]
            } );
        } );        $(document).ready(function() {
            $('#example2').DataTable( {
                // "order": false
                "order": [[ 1, "desc" ]],
                "pageLength": 25
                // "order": [[ 1, "asc" ]]
            } );
        } );        $(document).ready(function() {
            $('#example3').DataTable( {
                // "order": false
                "order": [[ 1, "desc" ]],
                "pageLength": 25
                // "order": [[ 1, "asc" ]]
            } );
        } );
    </script>



@stop
