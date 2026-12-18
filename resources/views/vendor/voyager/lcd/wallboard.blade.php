<!DOCTYPE html>
<html lang="en" class="h-full overflow-hidden">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print247 LCD Wallboard</title>
    <style>
        html, body { margin: 0; padding: 0; width: 100%; height: 100%; overflow: hidden; background: #020617; }
        .frame-wrap { position: absolute; inset: 0; opacity: 0; pointer-events: none; transition: opacity .6s ease; }
        .frame-wrap.active { opacity: 1; pointer-events: auto; z-index: 2; }
        iframe { border: 0; width: 100%; height: 100%; display: block; background: #020617; }
        .hud {
            position: fixed; left: 12px; bottom: 12px; z-index: 20;
            display: flex; gap: 8px; align-items: center;
            background: rgba(15, 23, 42, .82); color: #e2e8f0;
            border: 1px solid rgba(148, 163, 184, .35); border-radius: 999px;
            padding: 6px 12px; font: 600 11px/1.2 Segoe UI, sans-serif;
            backdrop-filter: blur(6px);
        }
        .dot { width: 8px; height: 8px; border-radius: 50%; background: #22c55e; box-shadow: 0 0 0 3px rgba(34,197,94,.25); }
        .pill {
            border-radius: 999px; padding: 4px 8px; border: 1px solid transparent; cursor: pointer;
            background: transparent; color: #94a3b8; font: 700 10px/1 Segoe UI, sans-serif; text-transform: uppercase;
        }
        .pill.on { background: #4f46e5; color: #fff; border-color: #6366f1; }
    </style>
</head>
<body>
@foreach($screens as $i => $screen)
    <div class="frame-wrap {{ $i === $startIndex ? 'active' : '' }}" data-index="{{ $i }}">
        <iframe src="{{ $screen['url'] }}" title="{{ $screen['label'] }} LCD" loading="{{ $i === $startIndex ? 'eager' : 'lazy' }}" allowfullscreen></iframe>
    </div>
@endforeach

<div class="hud" id="hud">
    <span class="dot"></span>
    <span id="hud-label">{{ $screens[$startIndex]['label'] ?? 'LCD' }}</span>
    <span id="hud-timer">{{ $rotateSeconds }}s</span>
    @foreach($screens as $i => $screen)
        <button type="button" class="pill {{ $i === $startIndex ? 'on' : '' }}" data-jump="{{ $i }}">{{ $screen['label'] }}</button>
    @endforeach
</div>

<script>
    (function () {
        const ROTATE_MS = {{ (int) $rotateSeconds }} * 1000;
        const wraps = Array.from(document.querySelectorAll('.frame-wrap'));
        const pills = Array.from(document.querySelectorAll('[data-jump]'));
        const labelEl = document.getElementById('hud-label');
        const timerEl = document.getElementById('hud-timer');
        const labels = @json(collect($screens)->pluck('label')->values());
        let index = {{ (int) $startIndex }};
        let remaining = Math.floor(ROTATE_MS / 1000);
        let timer = null;
        let tick = null;

        function show(i) {
            index = (i + wraps.length) % wraps.length;
            wraps.forEach((el, n) => el.classList.toggle('active', n === index));
            pills.forEach((el, n) => el.classList.toggle('on', n === index));
            if (labelEl) labelEl.textContent = labels[index] || 'LCD';
            remaining = Math.floor(ROTATE_MS / 1000);
            if (timerEl) timerEl.textContent = remaining + 's';
            const frame = wraps[index].querySelector('iframe');
            if (frame && !frame.getAttribute('data-loaded')) {
                frame.setAttribute('data-loaded', '1');
            }
        }

        function next() {
            show(index + 1);
        }

        function restart() {
            if (timer) clearInterval(timer);
            if (tick) clearInterval(tick);
            timer = setInterval(next, ROTATE_MS);
            tick = setInterval(function () {
                remaining = Math.max(0, remaining - 1);
                if (timerEl) timerEl.textContent = remaining + 's';
            }, 1000);
        }

        pills.forEach(function (btn) {
            btn.addEventListener('click', function () {
                show(parseInt(btn.getAttribute('data-jump'), 10) || 0);
                restart();
            });
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowRight') { next(); restart(); }
            if (e.key === 'ArrowLeft') { show(index - 1); restart(); }
            if (e.key === 'f' || e.key === 'F') {
                if (!document.fullscreenElement) document.documentElement.requestFullscreen().catch(function () {});
                else document.exitFullscreen().catch(function () {});
            }
        });

        show(index);
        restart();
    })();
</script>
</body>
</html>
