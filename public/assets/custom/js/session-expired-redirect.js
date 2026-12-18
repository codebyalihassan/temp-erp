/**
 * Global AJAX / DataTable session guard.
 * When the auth session is gone (401/419, session_expired JSON, or redirect to login),
 * send the browser to the admin login page.
 */
(function (window, $) {
    'use strict';

    if (!$ || window.__erpSessionExpiredGuard) {
        return;
    }
    window.__erpSessionExpiredGuard = true;

    var LOGIN_URL = '/admin/login';
    var redirecting = false;

    function isSameOriginRequest(settings) {
        var url = (settings && settings.url) || '';
        if (!url) {
            return true;
        }
        if (url.charAt(0) === '/' || url.charAt(0) === '?') {
            return true;
        }
        try {
            return new URL(url, window.location.origin).origin === window.location.origin;
        } catch (e) {
            return false;
        }
    }

    function isAuthFailureStatus(xhr) {
        if (!xhr) {
            return false;
        }
        if (xhr.status === 401 || xhr.status === 419) {
            return true;
        }
        var json = xhr.responseJSON;
        if (json && (json.session_expired === true || json.message === 'Unauthenticated.')) {
            return true;
        }
        // jQuery followed a guest redirect to the login page
        if (xhr.responseURL && /\/admin\/login(?:\?|#|$)/i.test(xhr.responseURL)) {
            return true;
        }
        return false;
    }

    function looksLikeLoginHtml(xhr) {
        if (!xhr || !xhr.responseText) {
            return false;
        }
        var text = xhr.responseText;
        // DataTables expects JSON; login page HTML is a strong session-expired signal
        if (text.charAt(0) === '{' || text.charAt(0) === '[') {
            return false;
        }
        return (
            /name=["']password["']/i.test(text) &&
            (/action=["'][^"']*\/admin\/login/i.test(text) || /id=["']email["']/i.test(text))
        );
    }

    function redirectToLogin() {
        if (redirecting) {
            return;
        }
        if (/\/admin\/login(?:\?|#|$)/i.test(window.location.pathname)) {
            return;
        }
        redirecting = true;
        window.location.href = LOGIN_URL;
    }

    window.erpRedirectIfSessionExpired = function (xhr) {
        if (isAuthFailureStatus(xhr) || looksLikeLoginHtml(xhr)) {
            redirectToLogin();
            return true;
        }
        return false;
    };

    $(document).ajaxComplete(function (event, xhr, settings) {
        if (!isSameOriginRequest(settings)) {
            return;
        }
        if (isAuthFailureStatus(xhr)) {
            redirectToLogin();
        }
    });

    $(document).ajaxError(function (event, xhr, settings) {
        if (!isSameOriginRequest(settings)) {
            return;
        }
        if (isAuthFailureStatus(xhr) || looksLikeLoginHtml(xhr)) {
            redirectToLogin();
        }
    });

    // DataTables: HTML login / bad JSON often surfaces as parsererror without a 401
    if ($.fn && $.fn.dataTable) {
        $.fn.dataTable.ext.errMode = function (settings, techNote, message) {
            var xhr = settings && settings.jqXHR;
            if (window.erpRedirectIfSessionExpired(xhr)) {
                return;
            }
            if (window.console && typeof window.console.error === 'function') {
                window.console.error(message || 'DataTables error');
            }
        };
    }
})(window, window.jQuery);
