/**
 * Global API Loader - Automatically shows loader for all API calls
 * This script intercepts both jQuery AJAX and native fetch API calls
 */

(function() {
    'use strict';

    // Track active API calls
    let activeApiCalls = 0;

    /**
     * Show loader
     */
    function showLoader() {
        if (typeof showCustomLoaderMaster === 'function') {
            showCustomLoaderMaster();
        } else {
            // Fallback if function doesn't exist
            const loaderCustomMaster = document.getElementById("loaderCustomMaster");
            const loaderCustomMasterFullDiv = document.getElementById("loaderCustomMasterFullDiv");
            if (loaderCustomMaster) {
                loaderCustomMaster.style.display = "flex";
                loaderCustomMaster.classList.add("is-visible");
            }
            if (loaderCustomMasterFullDiv) {
                loaderCustomMasterFullDiv.style.display = "block";
                loaderCustomMasterFullDiv.classList.add("is-visible");
            }
        }
    }

    /**
     * Hide loader
     */
    function hideLoader() {
        if (typeof hideCustomLoaderMaster === 'function') {
            hideCustomLoaderMaster();
        } else {
            // Fallback if function doesn't exist
            const loaderCustomMaster = document.getElementById("loaderCustomMaster");
            const loaderCustomMasterFullDiv = document.getElementById("loaderCustomMasterFullDiv");
            if (loaderCustomMaster) {
                loaderCustomMaster.classList.remove("is-visible");
                loaderCustomMaster.style.display = "none";
            }
            if (loaderCustomMasterFullDiv) {
                loaderCustomMasterFullDiv.classList.remove("is-visible");
                loaderCustomMasterFullDiv.style.display = "none";
            }
        }
    }

    /**
     * Increment active API calls and show loader
     */
    function startApiCall() {
        activeApiCalls++;
        if (activeApiCalls === 1) {
            showLoader();
        }
    }

    /**
     * Decrement active API calls and hide loader when all calls complete
     */
    function endApiCall() {
        activeApiCalls--;
        if (activeApiCalls <= 0) {
            activeApiCalls = 0;
            hideLoader();
        }
    }

    // Wait for DOM to be ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    function init() {
        // Wait for jQuery if not available yet
        if (typeof jQuery === 'undefined') {
            // Try again after a short delay
            setTimeout(init, 100);
            return;
        }

        // Intercept jQuery AJAX calls using ajaxStart/ajaxStop
        // This automatically handles all jQuery AJAX calls including $.get, $.post, $.ajax, etc.
        $(document).ajaxStart(function() {
            startApiCall();
        });

        $(document).ajaxStop(function() {
            endApiCall();
        });

        $(document).ajaxError(function() {
            endApiCall();
        });

        // Intercept native fetch API calls
        if (typeof window.fetch !== 'undefined') {
            const originalFetch = window.fetch;
            window.fetch = function() {
                const args = arguments;
                const url = args[0];
                
                // Skip loader for specific URLs if needed (e.g., images, static files)
                if (url && (
                    url.includes('.jpg') || 
                    url.includes('.png') || 
                    url.includes('.gif') || 
                    url.includes('.css') || 
                    url.includes('.js') ||
                    url.includes('firebase') ||
                    url.includes('googleapis')
                )) {
                    return originalFetch.apply(this, args);
                }

                startApiCall();
                
                return originalFetch.apply(this, args)
                    .then(function(response) {
                        endApiCall();
                        return response;
                    })
                    .catch(function(error) {
                        endApiCall();
                        throw error;
                    });
            };
        }

        // Intercept XMLHttpRequest (for libraries that use it directly)
        if (typeof XMLHttpRequest !== 'undefined') {
            const originalOpen = XMLHttpRequest.prototype.open;
            const originalSend = XMLHttpRequest.prototype.send;

            XMLHttpRequest.prototype.open = function() {
                this._url = arguments[1];
                return originalOpen.apply(this, arguments);
            };

            XMLHttpRequest.prototype.send = function() {
                const url = this._url || '';
                
                // Skip loader for specific URLs
                if (url && (
                    url.includes('.jpg') || 
                    url.includes('.png') || 
                    url.includes('.gif') || 
                    url.includes('.css') || 
                    url.includes('.js') ||
                    url.includes('firebase') ||
                    url.includes('googleapis')
                )) {
                    return originalSend.apply(this, arguments);
                }

                startApiCall();

                this.addEventListener('loadend', function() {
                    endApiCall();
                }, { once: true });

                this.addEventListener('error', function() {
                    endApiCall();
                }, { once: true });

                return originalSend.apply(this, arguments);
            };
        }
    }

    // Expose utility functions globally for manual control if needed
    window.ApiLoader = {
        show: showLoader,
        hide: hideLoader,
        start: startApiCall,
        end: endApiCall
    };

})();

