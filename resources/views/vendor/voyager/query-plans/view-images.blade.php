@extends('voyager::master')

@php  @$access=new App\QueryPlan(); @endphp
@can('browse',@$access)
    @section('css')
        <style>
            .single-image {
                width: 500px;
                margin: 20px 0;
            }

            .single-image img {
                width: 100%;
            }
        </style>
    @endsection
    @section('page_header')
        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-7" style="margin-bottom: 0px">
                    <p class="page-title">
                        <i class="voyager-news"></i>
                        Order Form / {{@$order->order_ref}}
                    </p>
                    <button class="btn btn-warning" title="Print" onclick="window.print()">Print</button>
                </div>
                <div class="col-md-5" style="margin-bottom: 0px">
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
            <div class="panel panel-bordered">
                <div class="panel-body">
                    <h3 style="font-weight: bold">{{$project->plan_method}}</h3>
                    <div class="images">
                        @foreach($project->layouts as $layout)
                            <div style="display: flex;justify-content: center;align-items: center; width: 1000px; margin: 20px auto">
                                <div style="width: 30%;">

                                    <p><span style="font-weight: bold;font-size: 16px;">Perforation Length:</span>
                                        {{$layout->PerforationLength}}</p>
                                    <p><span style="font-weight: bold;font-size: 16px;">Cutting Length:</span>
                                        {{$layout->CuttingLength}}</p>
                                    <p><span style="font-weight: bold;font-size: 16px;">Creasing Length:</span>
                                        {{$layout->CreasingLength}}</p>
                                    <p><span style="font-weight: bold;font-size: 16px;">Total:</span>
                                        {{round($layout->CreasingLength + $layout->PerforationLength + $layout->CuttingLength,3)}}</p>
                                    <form action="{{url("admin/portal-complete-orders/download-cf2-image")}}" method="post">
                                        @csrf
                                        <input type="hidden" name="url" value="{{$layout->image}}">
                                        <button class="btn btn-primary">Download CF2</button>
                                    </form>
                                </div>
                                <div style="width: 70%;">
                                    <div class="single-image">
                                        <img src="{{$layout->image}}" alt="">
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

    @stop

@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan

@section('javascript')
@stop
