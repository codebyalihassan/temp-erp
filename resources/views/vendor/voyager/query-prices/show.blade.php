@extends('voyager::master')

@php  $access = new App\QueryPrice(); @endphp
@can('read',$access)

    @section('page_header')
{{--        <div class="row" style="padding-bottom: 0px">--}}
{{--            <div class="col-md-7" style="margin-bottom: 0px">--}}

{{--                <p class="page-title">--}}
{{--                    <i class="voyager-news"></i>--}}
{{--                    Query Prices--}}
{{--                </p>--}}

{{--            </div>--}}
{{--            <div class="col-md-5" style="margin-bottom: 0px">--}}
{{--                @if ($message = Session::get('info'))--}}
{{--                    <div class="alert alert-success alert-block" style="opacity: 0.7">--}}
{{--                        <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×--}}
{{--                        </button>--}}
{{--                        <strong>{{ $message }}</strong>--}}
{{--                    </div>--}}
{{--                @endif--}}
{{--            </div>--}}
{{--        </div>--}}
    @endsection
    @section('content')

    @endsection
@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan
@section('javascript')


@stop
