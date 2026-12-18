{{--
    Daily holy-book full-page iframe (Pakistan Standard Time window).

    Technique: ONE server decision at page render (Asia/Karachi + users.holy_screen=1).
    Browser uses a single setTimeout to absolute end (19:32). NO polling, NO
    recurring /status requests. Refresh mid-window re-evaluates once on that page load.
--}}
@php
    $holyWindow = \App\Services\HolyWindowGate::state(request());
    $holyWindowJs = [
        'show_now' => !empty($holyWindow['show_now']),
        'url' => $holyWindow['url'] ?? null,
        'server_unix' => (int) ($holyWindow['server_unix'] ?? 0),
        'start_unix' => (int) ($holyWindow['start_unix'] ?? 0),
        'ends_unix' => (int) ($holyWindow['ends_unix'] ?? 0),
    ];
@endphp

@once
@if (!empty($holyWindow['embed']) && !empty($holyWindow['url']))
<style>
    #holy-window-overlay {
        display: none;
        position: fixed;
        inset: 0;
        width: 100vw;
        height: 100vh;
        z-index: 400000;
        background: #0b1220;
    }
    #holy-window-overlay.is-open {
        display: block;
    }
    #holy-window-frame {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        border: 0;
        background: #fff;
        pointer-events: none;
    }
    body.holy-window-open {
        overflow: hidden !important;
    }
</style>

<div id="holy-window-overlay" aria-hidden="true">
    <iframe id="holy-window-frame" title="Holy reading" referrerpolicy="no-referrer-when-downgrade"></iframe>
</div>

<script>
(function () {
    if (window.__holyWindowBound) {
        return;
    }
    window.__holyWindowBound = true;

    // Snapshot from SERVER at page render — never re-fetched on a timer.
    var cfg = @json($holyWindowJs);

    var overlay = document.getElementById('holy-window-overlay');
    var frame = document.getElementById('holy-window-frame');
    var skewMs = (cfg.server_unix * 1000) - Date.now();
    var openTimer = null;
    var closeTimer = null;

    function nowApproxMs() {
        // Align loosely to server clock for timers only.
        // Gate itself was already decided by the server at render time.
        return Date.now() + skewMs;
    }

    function msUntilUnix(unix) {
        return Math.max(0, (unix * 1000) - nowApproxMs());
    }

    function openOverlay() {
        if (!overlay || !frame || !cfg.url) return;
        if (frame.getAttribute('src') !== cfg.url) {
            frame.setAttribute('src', cfg.url);
        }
        overlay.classList.add('is-open');
        overlay.setAttribute('aria-hidden', 'false');
        document.body.classList.add('holy-window-open');
    }

    function closeOverlay() {
        if (!overlay || !frame) return;
        overlay.classList.remove('is-open');
        overlay.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('holy-window-open');
        frame.removeAttribute('src');
    }

    function armAbsoluteClose() {
        if (closeTimer) {
            clearTimeout(closeTimer);
        }
        // Closes at absolute PKT end (e.g. 19:32), even if opened mid-window.
        closeTimer = setTimeout(closeOverlay, msUntilUnix(cfg.ends_unix) + 200);
    }

    function start() {
        var untilEnd = msUntilUnix(cfg.ends_unix);
        if (untilEnd <= 0) {
            return; // window already over for this page snapshot
        }

        if (cfg.show_now) {
            openOverlay();
            armAbsoluteClose();
            return;
        }

        // Page loaded before 19:25 PKT: one delayed open, then absolute close at 19:32.
        var untilStart = msUntilUnix(cfg.start_unix);
        if (untilStart <= 0) {
            openOverlay();
            armAbsoluteClose();
            return;
        }

        openTimer = setTimeout(function () {
            openOverlay();
            armAbsoluteClose();
        }, untilStart);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
</script>
@endif
@endonce
