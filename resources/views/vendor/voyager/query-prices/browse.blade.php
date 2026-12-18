@extends('voyager::master')

@php  $access = new App\QueryPrice(); @endphp
@can('browse',$access)

    @section('page_header')
        <style>
            .iframe-wrapper {
                height: calc(100vh - 50px); /* Adjust based on Voyager header/footer */
                min-height: 500px;
                overflow: hidden;
                max-height: 100%;
            }

            .iframe-wrapper iframe {
                width: 100%;
                height: 100%;
                max-height: 100%;
                border: none;
            }
        </style>

{{--        <div class="row" style="padding-bottom: 0px">--}}
{{--            <div class="col-md-7" style="margin-bottom: 0px">--}}

{{--                <p class="page-title">--}}
{{--                    <i class="voyager-news"></i>--}}
{{--                    Query Prices--}}
{{--                </p>--}}
{{--                <a href="{{url("admin/query-prices/create")}}" class="btn btn-success">--}}
{{--                    <span>+ Add New</span>--}}
{{--                </a>--}}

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
        <div class="container-fluid iframe-wrapper">
            <iframe src="https://quote-systems.vercel.app/quotes?token={{$token}}"
                    allow="clipboard-write; clipboard-read"
            ></iframe>
        </div>
    @endsection


@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan
@section('javascript')

@stop
