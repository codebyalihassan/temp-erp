<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Print247 · Location Check</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@600;700;800&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --ink: #07131f;
            --ink-soft: #122536;
            --foam: #e8f4f2;
            --mint: #3dfff0;
            --signal: #ff6b4a;
            --ok: #2ee59d;
            --warn: #ffc857;
            --bad: #ff5d6c;
            --line: rgba(232, 244, 242, 0.14);
            --text: #e8f4f2;
            --muted: rgba(232, 244, 242, 0.68);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        html, body {
            min-height: 100%;
            background: var(--ink);
            color: var(--text);
            font-family: 'Manrope', sans-serif;
        }

        body {
            min-height: 100vh;
            overflow-x: hidden;
            position: relative;
        }

        .atmosphere {
            position: fixed;
            inset: 0;
            z-index: 0;
            background:
                radial-gradient(ellipse 80% 55% at 12% 18%, rgba(61, 255, 240, 0.16), transparent 55%),
                radial-gradient(ellipse 70% 50% at 88% 12%, rgba(255, 107, 74, 0.18), transparent 50%),
                radial-gradient(ellipse 60% 45% at 70% 88%, rgba(46, 229, 157, 0.1), transparent 55%),
                linear-gradient(165deg, #07131f 0%, #0c1c2c 48%, #102636 100%);
        }

        .grid-glow {
            position: fixed;
            inset: 0;
            z-index: 0;
            background-image:
                linear-gradient(rgba(232, 244, 242, 0.035) 1px, transparent 1px),
                linear-gradient(90deg, rgba(232, 244, 242, 0.035) 1px, transparent 1px);
            background-size: 48px 48px;
            mask-image: radial-gradient(ellipse 70% 60% at 50% 40%, #000 20%, transparent 75%);
            animation: gridDrift 28s linear infinite;
            pointer-events: none;
        }

        @keyframes gridDrift {
            from { transform: translateY(0); }
            to { transform: translateY(48px); }
        }

        .pulse-ring {
            position: fixed;
            width: min(70vw, 520px);
            height: min(70vw, 520px);
            border-radius: 50%;
            border: 1px solid rgba(61, 255, 240, 0.18);
            left: 50%;
            top: 42%;
            transform: translate(-50%, -50%);
            z-index: 0;
            pointer-events: none;
            animation: ringPulse 4.5s ease-in-out infinite;
        }

        .pulse-ring:nth-child(2) {
            width: min(48vw, 340px);
            height: min(48vw, 340px);
            border-color: rgba(255, 107, 74, 0.2);
            animation-delay: 1.2s;
        }

        @keyframes ringPulse {
            0%, 100% { opacity: 0.35; transform: translate(-50%, -50%) scale(0.96); }
            50% { opacity: 0.85; transform: translate(-50%, -50%) scale(1.04); }
        }

        .page {
            position: relative;
            z-index: 1;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            padding: clamp(1.25rem, 4vw, 2.5rem);
        }

        .brand {
            font-family: 'Syne', sans-serif;
            font-weight: 800;
            font-size: clamp(2.4rem, 8vw, 4.8rem);
            letter-spacing: -0.04em;
            line-height: 0.95;
            background: linear-gradient(120deg, #fff 10%, var(--mint) 55%, #9cf5ff 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            animation: brandIn 0.9s cubic-bezier(0.16, 1, 0.3, 1) both;
        }

        .brand span {
            display: block;
            font-size: 0.28em;
            letter-spacing: 0.28em;
            text-transform: uppercase;
            color: var(--muted);
            -webkit-text-fill-color: var(--muted);
            margin-top: 0.55rem;
            font-weight: 600;
            font-family: 'Manrope', sans-serif;
        }

        @keyframes brandIn {
            from { opacity: 0; transform: translateY(18px); filter: blur(6px); }
            to { opacity: 1; transform: translateY(0); filter: blur(0); }
        }

        .hero {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            max-width: 720px;
            width: 100%;
            margin: 0 auto;
            gap: 1.15rem;
            padding: 2rem 0 1.5rem;
        }

        h1 {
            font-family: 'Syne', sans-serif;
            font-weight: 700;
            font-size: clamp(1.55rem, 4.5vw, 2.35rem);
            letter-spacing: -0.03em;
            line-height: 1.15;
            animation: brandIn 0.9s cubic-bezier(0.16, 1, 0.3, 1) 0.12s both;
        }

        .lede {
            color: var(--muted);
            font-size: clamp(1rem, 2.4vw, 1.15rem);
            line-height: 1.55;
            max-width: 34rem;
            animation: brandIn 0.9s cubic-bezier(0.16, 1, 0.3, 1) 0.2s both;
        }

        .cta-row {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
            align-items: center;
            margin-top: 0.5rem;
            animation: brandIn 0.9s cubic-bezier(0.16, 1, 0.3, 1) 0.28s both;
        }

        .btn {
            appearance: none;
            border: none;
            cursor: pointer;
            font-family: 'Manrope', sans-serif;
            font-weight: 700;
            font-size: 0.95rem;
            padding: 0.9rem 1.35rem;
            border-radius: 999px;
            transition: transform 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--mint), #7dffe0);
            color: #042018;
            box-shadow: 0 10px 30px rgba(61, 255, 240, 0.25);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 14px 36px rgba(61, 255, 240, 0.35);
        }

        .btn-primary:disabled {
            opacity: 0.65;
            cursor: wait;
            transform: none;
        }

        .btn-ghost {
            background: transparent;
            color: var(--foam);
            border: 1px solid var(--line);
        }

        .btn-ghost:hover {
            border-color: rgba(232, 244, 242, 0.35);
            transform: translateY(-1px);
        }

        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            font-size: 0.82rem;
            font-weight: 600;
            color: var(--muted);
            padding: 0.45rem 0.8rem;
            border-radius: 999px;
            border: 1px solid var(--line);
            background: rgba(7, 19, 31, 0.35);
            backdrop-filter: blur(8px);
        }

        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--warn);
            box-shadow: 0 0 0 0 rgba(255, 200, 87, 0.5);
            animation: dotPulse 1.6s ease-out infinite;
        }

        .status-dot.ok { background: var(--ok); box-shadow: 0 0 0 0 rgba(46, 229, 157, 0.45); }
        .status-dot.bad { background: var(--bad); animation: none; }
        .status-dot.idle { animation: none; opacity: 0.8; }

        @keyframes dotPulse {
            0% { box-shadow: 0 0 0 0 rgba(255, 200, 87, 0.55); }
            70% { box-shadow: 0 0 0 10px rgba(255, 200, 87, 0); }
            100% { box-shadow: 0 0 0 0 rgba(255, 200, 87, 0); }
        }

        .result {
            margin-top: 1.25rem;
            border-top: 1px solid var(--line);
            padding-top: 1.25rem;
            display: none;
            animation: brandIn 0.55s cubic-bezier(0.16, 1, 0.3, 1) both;
        }

        .result.show { display: block; }

        .result-title {
            font-family: 'Syne', sans-serif;
            font-size: 1.15rem;
            font-weight: 700;
            margin-bottom: 0.85rem;
        }

        .metrics {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.75rem 1.25rem;
        }

        @media (max-width: 560px) {
            .metrics { grid-template-columns: 1fr; }
        }

        .metric label {
            display: block;
            font-size: 0.72rem;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--muted);
            margin-bottom: 0.2rem;
        }

        .metric strong {
            font-size: 1rem;
            font-weight: 700;
            word-break: break-all;
        }

        .hint {
            margin-top: 1rem;
            color: var(--muted);
            font-size: 0.9rem;
            line-height: 1.5;
        }

        .map-link {
            color: var(--mint);
            text-decoration: none;
            font-weight: 600;
        }

        .map-link:hover { text-decoration: underline; }

        footer {
            margin-top: auto;
            padding-top: 1.5rem;
            color: rgba(232, 244, 242, 0.45);
            font-size: 0.8rem;
        }
    </style>
</head>
<body>
    <div class="atmosphere" aria-hidden="true"></div>
    <div class="grid-glow" aria-hidden="true"></div>
    <div class="pulse-ring" aria-hidden="true"></div>
    <div class="pulse-ring" aria-hidden="true"></div>

    <div class="page">
        <div class="brand">
            Print247
            <span>ERP location diagnostic</span>
        </div>

        <main class="hero">
            <h1>Check your device location</h1>
            <p class="lede">
                Confirm this browser can share GPS with Print247 ERP before you sign in.
                No login required — results stay on this device.
            </p>

            <div class="cta-row">
                <button type="button" class="btn btn-primary" id="checkBtn">Test location access</button>
                <button type="button" class="btn btn-ghost" id="retryBtn" hidden>Try again</button>
                <div class="status-pill" id="statusPill">
                    <span class="status-dot idle" id="statusDot"></span>
                    <span id="statusText">Ready to check</span>
                </div>
            </div>

            <section class="result" id="resultPanel" aria-live="polite">
                <div class="result-title" id="resultTitle">—</div>
                <div class="metrics">
                    <div class="metric">
                        <label>Permission</label>
                        <strong id="permValue">—</strong>
                    </div>
                    <div class="metric">
                        <label>Accuracy</label>
                        <strong id="accValue">—</strong>
                    </div>
                    <div class="metric">
                        <label>Latitude</label>
                        <strong id="latValue">—</strong>
                    </div>
                    <div class="metric">
                        <label>Longitude</label>
                        <strong id="lngValue">—</strong>
                    </div>
                </div>
                <p class="hint" id="hintText"></p>
                <p class="hint" id="mapWrap" hidden>
                    <a class="map-link" id="mapLink" href="#" target="_blank" rel="noopener">Open on Google Maps</a>
                </p>
            </section>
        </main>

        <footer>erp.print247.us/check-location · public diagnostic · not an admin page</footer>
    </div>

    <script>
        (function () {
            var checkBtn = document.getElementById('checkBtn');
            var retryBtn = document.getElementById('retryBtn');
            var statusDot = document.getElementById('statusDot');
            var statusText = document.getElementById('statusText');
            var resultPanel = document.getElementById('resultPanel');
            var resultTitle = document.getElementById('resultTitle');
            var permValue = document.getElementById('permValue');
            var accValue = document.getElementById('accValue');
            var latValue = document.getElementById('latValue');
            var lngValue = document.getElementById('lngValue');
            var hintText = document.getElementById('hintText');
            var mapWrap = document.getElementById('mapWrap');
            var mapLink = document.getElementById('mapLink');

            function setStatus(kind, text) {
                statusDot.className = 'status-dot ' + (kind || 'idle');
                statusText.textContent = text;
            }

            function showResult(title, hint, data) {
                resultPanel.classList.add('show');
                resultTitle.textContent = title;
                hintText.textContent = hint || '';
                permValue.textContent = data.permission || '—';
                accValue.textContent = data.accuracy || '—';
                latValue.textContent = data.lat || '—';
                lngValue.textContent = data.lng || '—';

                if (data.lat && data.lng) {
                    mapWrap.hidden = false;
                    mapLink.href = 'https://www.google.com/maps?q=' + encodeURIComponent(data.lat + ',' + data.lng);
                } else {
                    mapWrap.hidden = true;
                }
            }

            function errorMessage(error) {
                if (!error) return 'Unknown location error.';
                if (error.code === 1) return 'Permission denied. Allow location for this site in browser settings, then try again.';
                if (error.code === 2) return 'Position unavailable. Try near a window or disable VPN/precision blockers.';
                if (error.code === 3) return 'Timed out waiting for GPS. Try again outdoors or wait a few seconds.';
                return error.message || 'Location request failed.';
            }

            function readPermission(cb) {
                if (!navigator.permissions || !navigator.permissions.query) {
                    cb('unknown');
                    return;
                }
                navigator.permissions.query({ name: 'geolocation' }).then(function (status) {
                    cb(status.state || 'unknown');
                }).catch(function () {
                    cb('unknown');
                });
            }

            function runCheck() {
                if (!navigator.geolocation) {
                    setStatus('bad', 'Not supported');
                    showResult(
                        'Geolocation not supported',
                        'This browser cannot provide device location for ERP login.',
                        { permission: 'unsupported' }
                    );
                    retryBtn.hidden = false;
                    return;
                }

                checkBtn.disabled = true;
                checkBtn.textContent = 'Checking…';
                retryBtn.hidden = true;
                setStatus('', 'Requesting location…');

                readPermission(function (permissionState) {
                    navigator.geolocation.getCurrentPosition(
                        function (position) {
                            var lat = Number(position.coords.latitude).toFixed(8);
                            var lng = Number(position.coords.longitude).toFixed(8);
                            var acc = position.coords.accuracy != null
                                ? Math.round(position.coords.accuracy) + ' m'
                                : '—';

                            checkBtn.disabled = false;
                            checkBtn.textContent = 'Test location access';
                            retryBtn.hidden = false;
                            setStatus('ok', 'Location OK for ERP');
                            showResult(
                                'Location access is working',
                                'This device can share GPS with Print247 ERP. You should be able to stay logged in when location is required.',
                                {
                                    permission: permissionState,
                                    accuracy: acc,
                                    lat: lat,
                                    lng: lng
                                }
                            );
                        },
                        function (error) {
                            checkBtn.disabled = false;
                            checkBtn.textContent = 'Test location access';
                            retryBtn.hidden = false;
                            setStatus('bad', error && error.code === 1 ? 'Permission blocked' : 'Location failed');
                            showResult(
                                'Location check failed',
                                errorMessage(error),
                                {
                                    permission: permissionState,
                                    accuracy: '—',
                                    lat: '—',
                                    lng: '—'
                                }
                            );
                        },
                        {
                            enableHighAccuracy: true,
                            maximumAge: 30000,
                            timeout: 20000
                        }
                    );
                });
            }

            checkBtn.addEventListener('click', runCheck);
            retryBtn.addEventListener('click', runCheck);

            // Prefill permission label quietly.
            readPermission(function (state) {
                if (state === 'granted') setStatus('ok', 'Permission already allowed');
                else if (state === 'denied') setStatus('bad', 'Permission currently blocked');
                else setStatus('idle', 'Ready to check');
            });
        })();
    </script>
</body>
</html>
