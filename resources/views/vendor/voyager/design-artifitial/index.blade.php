@extends('voyager::master')
@php  $access = new App\DesignArtificial(); @endphp
@can('browse',$access)
@section('content')
    <div class="container-fluid design-artifitial-wrap">
        <style>
            body.design-artifitial-body {
                overflow: hidden !important;
            }
            body.design-artifitial-body .app-container,
            body.design-artifitial-body .content-container,
            body.design-artifitial-body .page-content,
            body.design-artifitial-body .container-fluid {
                overflow: hidden !important;
            }

            .design-artifitial-wrap {
                width: 100%;
                max-width: 100%;
                padding-top: 30px;
                padding-left: 0;
                padding-right: 0;
                margin-left: 0;
                margin-right: 0;
                box-sizing: border-box;
            }

            .design-artifitial-iframe-wrap {
                width: 100%;
                max-width: 100%;
                height: calc(100vh - 120px);
                min-height: 500px;
                overflow: hidden;
                box-sizing: border-box;
            }

            .design-artifitial-iframe-wrap iframe {
                width: 100%;
                max-width: 100%;
                height: 100%;
                border: none;
                display: block;
            }
        </style>
        <div class="design-artifitial-iframe-wrap">
            <iframe
                id="design-artifitial-iframe"
                src="{{ $iframeUrl }}"
                title="Design Artificial"
                allow="clipboard-write; clipboard-read"
            ></iframe>
        </div>
    </div>
@endsection
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan
@section('javascript')
    @parent
    <script>
        document.body.classList.add('design-artifitial-body');
    </script>
@stop
