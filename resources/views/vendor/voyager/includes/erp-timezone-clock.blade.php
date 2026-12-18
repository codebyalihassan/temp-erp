@php
    $erpTimezone = auth()->check() && method_exists(auth()->user(), 'displayTimezone')
        ? auth()->user()->displayTimezone()
        : config('app.timezone', 'America/Chicago');
    $erpTzShort = auth()->check() && method_exists(auth()->user(), 'displayTimezoneLabel')
        ? auth()->user()->displayTimezoneLabel()
        : (\App\Models\User::DISPLAY_TIMEZONES[$erpTimezone] ?? 'Texas');
@endphp
<style>
    .erp-timezone-clock {
        list-style: none !important;
        display: flex !important;
        align-items: center;
        margin-right: 8px;
        padding: 0 4px;
    }
    .erp-timezone-clock__inner {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 5px 12px;
        border-radius: 999px;
        background: linear-gradient(135deg, #eef6ff 0%, #e8f0fe 100%);
        border: 1px solid #cfe3f8;
        color: #184a6b;
        line-height: 1.2;
        white-space: nowrap;
        box-shadow: 0 1px 2px rgba(29, 78, 216, 0.08);
        position: relative;
        overflow: hidden;
    }
    .erp-timezone-clock__inner::after {
        content: '';
        position: absolute;
        top: 0;
        left: -40%;
        width: 40%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255,255,255,.55), transparent);
        animation: erpClockShine 4s ease-in-out infinite;
        pointer-events: none;
    }
    @keyframes erpClockShine {
        0%, 70% { transform: translateX(0); opacity: 0; }
        80% { opacity: 1; }
        100% { transform: translateX(320%); opacity: 0; }
    }
    .erp-timezone-clock__label {
        font-size: 10px;
        font-weight: 800;
        letter-spacing: .05em;
        text-transform: uppercase;
        color: #1d4ed8;
        background: #dbeafe;
        padding: 2px 6px;
        border-radius: 999px;
    }
    .erp-timezone-clock__pulse {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #22c55e;
        box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.55);
        animation: erpClockPulse 1s ease-out infinite;
        flex-shrink: 0;
    }
    @keyframes erpClockPulse {
        0% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.55); }
        70% { box-shadow: 0 0 0 6px rgba(34, 197, 94, 0); }
        100% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0); }
    }
    .erp-timezone-clock__time {
        font-size: 12px;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        letter-spacing: .01em;
    }
    .erp-timezone-clock__time.is-tick {
        animation: erpClockTick .28s ease;
    }
    @keyframes erpClockTick {
        0% { transform: translateY(3px); opacity: .45; }
        55% { transform: translateY(-1px); opacity: 1; }
        100% { transform: translateY(0); opacity: 1; }
    }
    @media (max-width: 767px) {
        .erp-timezone-clock__time { font-size: 11px; }
        .erp-timezone-clock__inner { padding: 4px 8px; gap: 6px; }
    }
</style>
<li class="erp-timezone-clock" title="Showing {{ $erpTzShort }} time. Change it from Profile.">
    <div class="erp-timezone-clock__inner">
        <span class="erp-timezone-clock__pulse" aria-hidden="true"></span>
        <span class="erp-timezone-clock__label">{{ $erpTzShort }}</span>
        <span class="erp-timezone-clock__time"
              id="erp-timezone-clock-time"
              data-timezone="{{ $erpTimezone }}">
            {{ now($erpTimezone)->format('M j, g:i:s A') }}
        </span>
    </div>
</li>
<script>
(function () {
    if (window.__erpTimezoneClockStarted) return;
    window.__erpTimezoneClockStarted = true;

    function formatErpClock(date, timeZone) {
        try {
            return new Intl.DateTimeFormat('en-US', {
                timeZone: timeZone || 'America/Chicago',
                month: 'short',
                day: 'numeric',
                hour: 'numeric',
                minute: '2-digit',
                second: '2-digit',
                hour12: true
            }).format(date);
        } catch (e) {
            return date.toLocaleString();
        }
    }

    function tickErpTimezoneClock() {
        var el = document.getElementById('erp-timezone-clock-time');
        if (!el) return;
        var next = formatErpClock(new Date(), el.getAttribute('data-timezone') || 'America/Chicago');
        if (el.textContent !== next) {
            el.textContent = next;
            el.classList.remove('is-tick');
            // Restart CSS animation
            void el.offsetWidth;
            el.classList.add('is-tick');
        }
    }

    function startErpTimezoneClock() {
        tickErpTimezoneClock();
        if (window.__erpTimezoneClockInterval) {
            clearInterval(window.__erpTimezoneClockInterval);
        }
        window.__erpTimezoneClockInterval = setInterval(tickErpTimezoneClock, 250);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', startErpTimezoneClock);
    } else {
        startErpTimezoneClock();
    }
    // Safety: if DOMContentLoaded already passed in some layouts
    setTimeout(startErpTimezoneClock, 0);
})();
</script>