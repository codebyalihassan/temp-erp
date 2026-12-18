{{-- Shared LCD marquee helper: when ?marquee=1, auto-advance to next wall screen --}}
@php
    $marqueeEnabled = (int) request()->get('marquee', 0) === 1;
    $marqueeUrls = $marqueeUrls ?? [
        route('facility-wise-orders.lcd', ['marquee' => 1]),
        route('sales-dashboard', ['marquee' => 1]),
        route('shipment-tracking-dashboard', ['marquee' => 1]),
    ];
    $marqueeSeconds = $marqueeSeconds ?? 45;
@endphp
@if($marqueeEnabled)
<script>
(function () {
    const URLS = @json(array_values($marqueeUrls));
    const SECONDS = {{ (int) $marqueeSeconds }};
    if (!URLS.length) return;
    const here = window.location.pathname.replace(/\/$/, '');
    let idx = URLS.findIndex(function (u) {
        try { return new URL(u, window.location.origin).pathname.replace(/\/$/, '') === here; }
        catch (e) { return false; }
    });
    if (idx < 0) idx = 0;
    const next = URLS[(idx + 1) % URLS.length];
    setTimeout(function () { window.location.href = next; }, SECONDS * 1000);
})();
</script>
@endif
