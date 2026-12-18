@extends('voyager::master')
@if(Auth::user()->hasPermission('browse_reports'))
    @section('page_header')


    @stop

    @section('content')

        <style>
            .reports-container {
                position: relative;
                width: 100%;
                height: 100vh;
                min-height: 500px;
            }

            .reports-loader {
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: #f9fafb;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                z-index: 10;
            }

            .reports-loader.hidden {
                display: none;
            }

            .loader-spinner {
                width: 50px;
                height: 50px;
                border: 4px solid #e5e7eb;
                border-top: 4px solid #3b82f6;
                border-radius: 50%;
                animation: spin 1s linear infinite;
                margin-bottom: 1rem;
            }

            @keyframes spin {
                0% { transform: rotate(0deg); }
                100% { transform: rotate(360deg); }
            }

            .loader-text {
                color: #6b7280;
                font-size: 1rem;
                font-weight: 500;
            }

            .reports-iframe {
                display: none;
                height: 100%;
                border: none;
                width: 100%;
            }

            .reports-iframe.loaded {
                display: block;
            }
        </style>

        <div class="reports-container">
            <div class="reports-loader" id="reports-loader">
                <div class="loader-spinner"></div>
                <div class="loader-text">Loading Reports...</div>
            </div>

            <iframe
                class="reports-iframe"
                id="reports-iframe"
                width="100%"
                height="100%">
            </iframe>
        </div>
    @stop

@else
    @include('vendor.voyager.errors.authenticate_error')

@endif

@section('javascript')
<script>
    (function() {
        // Wait for document to be fully loaded before loading iframe
        function initReportsIframe() {
            const loader = document.getElementById('reports-loader');
            const iframe = document.getElementById('reports-iframe');

            if (!loader || !iframe) {
                return;
            }

            // Set iframe source only after document is ready
            const iframeUrl = 'https://dashboard-print247.vercel.app/{{@$code}}';

            // Wait for iframe to load
            iframe.onload = function() {
                // Hide loader and show iframe
                setTimeout(function() {
                    loader.classList.add('hidden');
                    iframe.classList.add('loaded');
                }, 300); // Small delay for smooth transition
            };

            // Set src to start loading iframe
            iframe.src = iframeUrl;
        }

        // Wait for document to be fully loaded
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function() {
                // Additional small delay to ensure everything is ready
                setTimeout(initReportsIframe, 100);
            });
        } else {
            // DOM is already ready, but wait a bit for other resources
            setTimeout(initReportsIframe, 100);
        }
    })();
</script>
@stop
