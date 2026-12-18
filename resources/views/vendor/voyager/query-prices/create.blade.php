@extends('voyager::master')

@php $access = new App\QueryPrice(); @endphp

@can('add', $access)

    @section('content')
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

        <div class="container-fluid iframe-wrapper">
            <iframe src="https://quote-systems.vercel.app/?token={{$token}}"></iframe>
        </div>
    @endsection
@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan

@section('javascript')
@stop
