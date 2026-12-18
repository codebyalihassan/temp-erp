@extends('voyager::master')



@section('content')
    <div class="container-fluid tracking-dashboard-wrap">
        @if(empty($iframeUrl))
            <div class="alert alert-warning">
                Set <code>TRACKING_APP_TOKEN</code> in your environment (and optionally <code>TRACKING_APP_URL</code>), then reload this page.
            </div>
        @else
            <style>
                
                /* Prevent double scrollbars on this specific page */
                body.tracking-dashboard-body {
                    overflow: hidden !important;
                }
                body.tracking-dashboard-body .app-container,
                body.tracking-dashboard-body .content-container,
                body.tracking-dashboard-body .page-content,
                body.tracking-dashboard-body .container-fluid {
                    overflow: hidden !important;
                }

                .tracking-dashboard-wrap {
                    width: 100%;
                    max-width: 100%;
                    padding-left: 0;
                    padding-right: 0;
                    margin-left: 0;
                    margin-right: 0;
                    box-sizing: border-box;
                }
                .tracking-iframe-wrap {
                    width: 100%;
                    max-width: 100%;
                    height: calc(100vh - 120px);
                    min-height: 500px;
                    overflow: hidden;
                    box-sizing: border-box;
                }
                .tracking-iframe-wrap iframe {
                    width: 100%;
                    max-width: 100%;
                    height: 100%;
                    border: none;
                    display: block;
                }
                /* Applied after iframe load (see script below) */
                body.tracking-dashboard-body.tracking-iframe-loaded .mx-auto {
                    min-width: 100% !important;
                }
            </style>
            <div class="tracking-iframe-wrap">
                <iframe id="tracking-app-iframe" src="{{ $iframeUrl }}" title="Tracking" allow="clipboard-write; clipboard-read"></iframe>
            </div>
        @endif
    </div>
@endsection

@section('javascript')
    @parent
    <script>
        document.body.classList.add('tracking-dashboard-body');
        (function () {
            var iframe = document.getElementById('tracking-app-iframe');
            if (!iframe) {
                return;
            }
            iframe.addEventListener('load', function () {
                document.body.classList.add('tracking-iframe-loaded');
            });
        })();
    </script>
@stop
