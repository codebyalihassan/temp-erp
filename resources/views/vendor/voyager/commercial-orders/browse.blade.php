@extends('voyager::master')

@php  $queryaccount=new App\CommercialOrder(); @endphp
@can('browse',$queryaccount)
    @section('page_header')
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-7" style="margin-bottom: 0px">

                <p class="page-title">
                    <i class="voyager-news"></i>
                    Commercial Order
                </p>
                <a href="{{url('admin/commercial-orders/create')}}" class="btn btn-success btn-add-new">
                    <i class="voyager-plus"></i> <span>Create Commercial Order</span>
                </a>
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
                                <ul class="nav nav-tabs" id="myTab"
                                    style="display: flex; justify-content: center; background-color: #f1f1f1; padding: 10px;">
                                    <li class="active" style="margin-right: 10px;">
                                        <a data-toggle="tab" href="#created"
                                           style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">
                                            Created<span
                                                style="background-color: #ccc; color: #fff; padding: 2px 5px; margin-left: 5px;"> ({{$created->count()}})</span>
                                        </a>
                                    </li>
                                    <li style="margin-right: 10px;">
                                        <a data-toggle="tab" href="#pending_sup"
                                           style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">
                                            Pending Ceo<span
                                                style="background-color: #ccc; color: #fff; padding: 2px 5px; margin-left: 5px;"> ({{$pending_sup->count()}})</span>
                                        </a>
                                    </li>
                                    <li style="margin-right: 10px;">
                                        <a data-toggle="tab" href="#quote_created"
                                           style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">
                                            Quote Created<span
                                                style="background-color: #ccc; color: #fff; padding: 2px 5px; margin-left: 5px;"> ({{$quote_created->count()}})</span>
                                        </a>
                                    </li>
                                    <li style="margin-right: 10px;">
                                        <a data-toggle="tab" href="#estimate"
                                           style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">
                                            Estimate Created<span
                                                style="background-color: #ccc; color: #fff; padding: 2px 5px; margin-left: 5px;"> ({{$estimate->count()}})</span>
                                        </a>
                                    </li>
                                    <li style="margin-right: 10px;">
                                        <a data-toggle="tab" href="#all"
                                           style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">
                                            All<span
                                                style="background-color: #ccc; color: #fff; padding: 2px 5px; margin-left: 5px;"> ({{$all->count()}})</span>
                                        </a>
                                    </li>
                                    <li style="margin-right: 10px;">
                                        <a data-toggle="tab" href="#cancel"
                                           style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">
                                            Cancel<span
                                                style="background-color: #ccc; color: #fff; padding: 2px 5px; margin-left: 5px;"> ({{$cancel->count()}})</span>
                                        </a>
                                    </li>
                                </ul>
                                <div class="tab-content">
                                    <div id="created" class="tab-pane fade in active">
                                        <div class="table-responsive">
                                            <table class="table table-hover tablemain">
                                                <thead>
                                                @include("vendor.voyager.commercial-orders.table-header")
                                                </thead>
                                                <tbody>
                                                @foreach($created as $key => $item)
                                                    @include("vendor.voyager.commercial-orders.table-body")
                                                @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                    <div id="pending_sup" class="tab-pane fade in">
                                        <div class="table-responsive">
                                            <table class="table table-hover tablemain">
                                                <thead>
                                                @include("vendor.voyager.commercial-orders.table-header")
                                                </thead>
                                                <tbody>
                                                @foreach($pending_sup as $item)
                                                    @include("vendor.voyager.commercial-orders.table-body")
                                                @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>

                                    <div id="quote_created" class="tab-pane fade in">
                                        <div class="table-responsive">
                                            <table class="table table-hover tablemain">
                                                <thead>
                                                @include("vendor.voyager.commercial-orders.table-header")
                                                </thead>
                                                <tbody>
                                                @foreach($quote_created as $item)
                                                    @include("vendor.voyager.commercial-orders.table-body")
                                                @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                    <div id="estimate" class="tab-pane fade in">
                                        <div class="table-responsive">
                                            <table class="table table-hover tablemain">
                                                <thead>
                                                @include("vendor.voyager.commercial-orders.table-header")
                                                </thead>
                                                <tbody>
                                                @foreach($estimate as $item)
                                                    @include("vendor.voyager.commercial-orders.table-body")
                                                @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                    <div id="all" class="tab-pane fade in">
                                        <div class="table-responsive">
                                            <table class="table table-hover tablemain">
                                                <thead>
                                                @include("vendor.voyager.commercial-orders.table-header")
                                                </thead>
                                                <tbody>
                                                @foreach($all as $item)
                                                    @include("vendor.voyager.commercial-orders.table-body")
                                                @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                    <div id="cancel" class="tab-pane fade in">
                                        <div class="table-responsive">
                                            <table class="table table-hover tablemain">
                                                <thead>
                                                @include("vendor.voyager.commercial-orders.table-header")
                                                </thead>
                                                <tbody>
                                                @foreach($cancel as $item)
                                                    @include("vendor.voyager.commercial-orders.table-body")
                                                @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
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
//                "order": [[ 3, "desc" ]]
            });
        });
    </script>
@stop
