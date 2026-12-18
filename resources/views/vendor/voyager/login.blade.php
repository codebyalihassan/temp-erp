<!DOCTYPE html>
<html lang="{{ config('app.locale') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="none">
    <title>Login - Print247.us</title>
    <link href="https://fonts.googleapis.com/css2?family=Pacifico&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #f7f2ea;
            --ink: #121212;
            --muted: #8a8a8a;
            --card: #ffffff;
            --cyan: #00e5ff;
            --magenta: #ff2d9b;
            --yellow: #ffe600;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        html, body {
            min-height: 100%;
            font-family: 'Poppins', sans-serif;
            color: var(--ink);
            background: var(--bg);
        }

        body {
            background-image: radial-gradient(rgba(0,0,0,0.075) 1px, transparent 1px);
            background-size: 14px 14px;
            overflow-x: hidden;
        }

        .page {
            position: relative;
            min-height: 100vh;
            padding: 28px 40px 20px;
            display: flex;
            flex-direction: column;
        }

        .corner {
            position: absolute;
            width: min(280px, 32vw);
            height: auto;
            z-index: 0;
            pointer-events: none;
        }
        .corner-tl { top: 0; left: 0; }
        .corner-br { right: 0; bottom: 0; transform: scaleX(-1) rotate(180deg); }

        .header {
            position: relative;
            z-index: 2;
            display: flex;
            justify-content: flex-end;
            align-items: flex-start;
            margin-bottom: 6px;
        }

        .slogan { text-align: right; padding-top: 4px; }

        .slogan .top {
            font-size: clamp(16px, 2vw, 22px);
            font-weight: 800;
            letter-spacing: 0.5px;
            line-height: 1.1;
        }

        .slogan .script {
            font-family: 'Pacifico', cursive;
            color: #f2c200;
            font-size: clamp(26px, 3vw, 36px);
            line-height: 1.1;
            display: block;
            margin-top: 2px;
        }

        .main {
            position: relative;
            z-index: 2;
            flex: 1;
            display: grid;
            grid-template-columns: 0.9fr 1.5fr 0.9fr;
            gap: 14px;
            align-items: center;
            padding: 10px 0 20px;
        }

        .modules {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 14px;
        }

        .modules-cluster {
            position: relative;
            width: min(280px, 100%);
            height: 240px;
        }

        .mod {
            position: absolute;
            width: 80px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .mod .bubble {
            width: 78px;
            height: 78px;
            border-radius: 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 10px 22px rgba(0,0,0,0.12);
            border: 3px solid #fff;
            transition: transform .2s ease;
        }

        .mod:hover .bubble { transform: translateY(-3px) scale(1.04); }

        .mod .bubble svg {
            width: 36px;
            height: 36px;
        }

        .mod.rfq { top: 0; left: 50%; transform: translateX(-50%); }
        .mod.invoice { top: 68px; left: 0; }
        .mod.design { top: 68px; right: 0; }
        .mod.logistics { bottom: 8px; left: 36px; }
        .mod.tracking { bottom: 8px; right: 36px; }

        .mod.rfq .bubble { background: linear-gradient(145deg, #00e5ff, #00b4d8); }
        .mod.invoice .bubble { background: linear-gradient(145deg, #ff2d9b, #c9184a); }
        .mod.design .bubble { background: linear-gradient(145deg, #ffe600, #f4a261); }
        .mod.logistics .bubble { background: linear-gradient(145deg, #7b2cbf, #3a86ff); }
        .mod.tracking .bubble { background: linear-gradient(145deg, #80ed99, #38b000); }

        .modules-cluster::before {
            content: '';
            position: absolute;
            inset: 40px 36px 40px;
            border-radius: 50%;
            border: 2px dashed rgba(0,0,0,0.08);
            z-index: 0;
        }

        .mod { z-index: 1; }

        /* Logo with modules in empty center */
        .brand-panel {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 100%;
        }

        .brand-hero {
            position: relative;
            width: 100%;
            max-width: 620px;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            padding: 20px 12px 12px;
        }

        .brand-glow {
            position: absolute;
            inset: 10% 8% 18%;
            border-radius: 50%;
            background:
                radial-gradient(circle at 30% 40%, rgba(0,229,255,0.18), transparent 45%),
                radial-gradient(circle at 75% 35%, rgba(255,45,155,0.16), transparent 42%),
                radial-gradient(circle at 50% 75%, rgba(255,230,0,0.16), transparent 48%);
            filter: blur(6px);
            z-index: 0;
            pointer-events: none;
            animation: glowPulse 4.5s ease-in-out infinite;
        }

        @keyframes glowPulse {
            0%, 100% { transform: scale(1); opacity: .85; }
            50% { transform: scale(1.06); opacity: 1; }
        }

        .brand-float {
            position: absolute;
            width: 18px;
            height: 18px;
            border-radius: 4px;
            transform: rotate(45deg);
            z-index: 1;
            opacity: .9;
            animation: floaty 3.8s ease-in-out infinite;
        }

        .brand-float.f1 { top: 18px; left: 18px; background: var(--cyan); animation-delay: 0s; }
        .brand-float.f2 { top: 28px; right: 22px; background: var(--magenta); animation-delay: .4s; width: 14px; height: 14px; }
        .brand-float.f3 { bottom: 64px; left: 10px; background: var(--yellow); animation-delay: .8s; width: 15px; height: 15px; }
        .brand-float.f4 { bottom: 78px; right: 14px; background: #7b2cbf; animation-delay: 1.1s; width: 12px; height: 12px; }
        .brand-float.f5 { top: 52%; left: 2px; background: #38b000; animation-delay: .6s; width: 11px; height: 11px; }

        @keyframes floaty {
            0%, 100% { transform: rotate(45deg) translateY(0); }
            50% { transform: rotate(45deg) translateY(-8px); }
        }

        .logo-shell {
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: 540px;
            background: transparent;
        }

        .logo-shell > img {
            display: block;
            width: 100%;
            height: auto;
            object-fit: contain;
            filter: drop-shadow(0 12px 22px rgba(0,0,0,0.1));
        }

        .brand-tags {
            position: relative;
            z-index: 2;
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 12px 22px;
            margin-top: 20px;
        }

        .brand-tags span {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 16px;
            font-weight: 700;
            letter-spacing: 0.2px;
        }

        .brand-tags .dot {
            width: 11px;
            height: 11px;
            border-radius: 2px;
            transform: rotate(45deg);
            flex: 0 0 auto;
        }

        .brand-tags .t1 { color: #00b4d8; }
        .brand-tags .t1 .dot { background: linear-gradient(135deg, #00e5ff, #0077b6); }
        .brand-tags .t2 { color: #ff2d9b; }
        .brand-tags .t2 .dot { background: linear-gradient(135deg, #ff2d9b, #c9184a); }
        .brand-tags .t3 { color: #d4a017; }
        .brand-tags .t3 .dot { background: linear-gradient(135deg, #ffe600, #f4a261); }

        .brand-sub {
            position: relative;
            z-index: 2;
            margin-top: 16px;
            font-size: 16px;
            font-weight: 600;
            color: #666;
            max-width: 460px;
            line-height: 1.45;
        }

        .login-card {
            width: 100%;
            max-width: 340px;
            margin-left: auto;
            background: var(--card);
            border-radius: 16px;
            padding: 28px 26px 24px;
            box-shadow: 0 12px 32px rgba(0,0,0,0.08);
        }

        .login-card h1 {
            text-align: center;
            font-size: 28px;
            font-weight: 800;
            margin-bottom: 22px;
        }

        .field {
            position: relative;
            margin-bottom: 14px;
        }

        .field .icon {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            width: 16px;
            height: 16px;
            pointer-events: none;
        }

        .field input {
            width: 100%;
            height: 46px;
            border: 0;
            outline: 0;
            border-radius: 999px;
            background: #151515;
            color: #fff;
            font-size: 14px;
            padding: 0 18px 0 44px;
            font-family: inherit;
        }

        .field input::placeholder {
            color: rgba(255,255,255,0.55);
            font-style: italic;
        }

        .row-opts {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin: 6px 2px 18px;
        }

        .remember {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            color: var(--muted);
            cursor: pointer;
            user-select: none;
        }

        .remember input {
            width: 14px;
            height: 14px;
            accent-color: #111;
        }

        .forgot {
            font-size: 12px;
            color: #8b8b8b;
            text-decoration: none;
            white-space: nowrap;
        }
        .forgot:hover { color: #111; }

        .btn-login,
        .btn-zoho {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 44px;
            border-radius: 999px;
            border: 0;
            background: #151515;
            color: #fff;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.7px;
            text-transform: uppercase;
            text-decoration: none;
            cursor: pointer;
            font-family: inherit;
            transition: opacity .2s ease;
        }
        .btn-login:hover,
        .btn-zoho:hover { opacity: .88; }
        .btn-zoho { margin-top: 10px; }

        .alert-errors {
            margin-top: 14px;
            background: #ffe8e8;
            color: #b00020;
            border-radius: 10px;
            padding: 10px 12px;
            font-size: 12px;
        }
        .alert-errors ul { margin: 0; padding-left: 16px; }
        .hidden { display: none !important; }

        .footer {
            position: relative;
            z-index: 2;
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 18px 28px;
            padding: 8px 10px 6px;
            font-size: 12px;
            font-weight: 600;
            color: #222;
        }

        .footer a {
            color: inherit;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 7px;
        }

        .footer svg {
            width: 14px;
            height: 14px;
            flex: 0 0 auto;
        }

        @media (max-width: 1100px) {
            .main { grid-template-columns: 1fr 1fr; }
            .brand-panel { grid-column: 1 / -1; order: -1; }
            .login-card { margin: 0 auto; }
        }

        @media (max-width: 768px) {
            .page { padding: 18px 16px 14px; }
            .header { justify-content: flex-start; }
            .slogan { text-align: left; }
            .main { grid-template-columns: 1fr; gap: 24px; }
            .modules { order: 2; align-items: center; }
            .modules-cluster { height: 260px; }
            .brand-panel { order: 0; }
            .login-card { order: 1; max-width: 100%; }
            .footer { gap: 10px 16px; font-size: 11px; }
            .corner { width: 160px; }
        }
    </style>
</head>
<body>
<div class="page">
    <svg class="corner corner-tl" viewBox="0 0 260 220" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <polygon points="0,0 110,0 70,55" fill="#ff6b8a"/>
        <polygon points="110,0 170,0 120,48" fill="#ff9f43"/>
        <polygon points="170,0 230,0 190,60" fill="#7d5fff"/>
        <polygon points="0,0 55,70 0,120" fill="#ff4d6d"/>
        <polygon points="55,70 120,48 90,110" fill="#ffd60a"/>
        <polygon points="120,48 190,60 150,120" fill="#ff7aa2"/>
        <polygon points="0,120 55,70 40,160" fill="#9b5de5"/>
        <polygon points="55,70 90,110 30,180" fill="#f15bb5"/>
        <polygon points="90,110 150,120 110,180" fill="#00bbf9"/>
        <polygon points="150,120 190,60 210,140" fill="#fee440"/>
        <polygon points="30,180 90,110 70,220" fill="#f72585"/>
        <polygon points="90,110 110,180 60,220" fill="#7209b7"/>
        <polygon points="110,180 150,120 170,210" fill="#4cc9f0"/>
        <polygon points="150,120 210,140 180,210" fill="#80ed99"/>
        <polygon points="190,60 230,0 250,90" fill="#fb5607"/>
        <polygon points="210,140 190,60 250,90" fill="#ffbe0b"/>
    </svg>

    <svg class="corner corner-br" viewBox="0 0 260 220" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <polygon points="0,0 110,0 70,55" fill="#ff6b8a"/>
        <polygon points="110,0 170,0 120,48" fill="#ff9f43"/>
        <polygon points="170,0 230,0 190,60" fill="#7d5fff"/>
        <polygon points="0,0 55,70 0,120" fill="#ff4d6d"/>
        <polygon points="55,70 120,48 90,110" fill="#ffd60a"/>
        <polygon points="120,48 190,60 150,120" fill="#ff7aa2"/>
        <polygon points="0,120 55,70 40,160" fill="#9b5de5"/>
        <polygon points="55,70 90,110 30,180" fill="#f15bb5"/>
        <polygon points="90,110 150,120 110,180" fill="#00bbf9"/>
        <polygon points="150,120 190,60 210,140" fill="#fee440"/>
        <polygon points="30,180 90,110 70,220" fill="#f72585"/>
        <polygon points="90,110 110,180 60,220" fill="#7209b7"/>
        <polygon points="110,180 150,120 170,210" fill="#4cc9f0"/>
        <polygon points="150,120 210,140 180,210" fill="#80ed99"/>
        <polygon points="190,60 230,0 250,90" fill="#fb5607"/>
        <polygon points="210,140 190,60 250,90" fill="#ffbe0b"/>
    </svg>

    <header class="header">
        <div class="slogan">
            <div class="top">BREATHING LIFE INTO</div>
            <span class="script">Your Packaging</span>
        </div>
    </header>

    <main class="main">
        <section class="modules" aria-label="Modules">
            <div class="modules-cluster">
                <div class="mod rfq">
                    <div class="bubble" title="RFQ">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M7 3h7l5 5v13a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1z" stroke="#fff" stroke-width="1.8"/>
                            <path d="M14 3v5h5" stroke="#fff" stroke-width="1.8"/>
                            <path d="M9 13h6M9 16h4" stroke="#fff" stroke-width="1.8" stroke-linecap="round"/>
                            <circle cx="10.2" cy="10" r="1.2" fill="#fff"/>
                        </svg>
                    </div>
                </div>

                <div class="mod invoice">
                    <div class="bubble" title="Invoice">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M6 3h12v18l-2-1.4L14 21l-2-1.4L10 21l-2-1.4L6 21V3z" stroke="#fff" stroke-width="1.8" stroke-linejoin="round"/>
                            <path d="M9 8h6M9 12h6M9 16h3" stroke="#fff" stroke-width="1.8" stroke-linecap="round"/>
                        </svg>
                    </div>
                </div>

                <div class="mod design">
                    <div class="bubble" title="Design">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M4 18l8-14 8 14H4z" stroke="#1a1a1a" stroke-width="1.8" stroke-linejoin="round"/>
                            <path d="M9.5 14h5" stroke="#1a1a1a" stroke-width="1.8" stroke-linecap="round"/>
                            <circle cx="17.5" cy="6.5" r="2.2" fill="#1a1a1a"/>
                        </svg>
                    </div>
                </div>

                <div class="mod logistics">
                    <div class="bubble" title="Logistics">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M3 8h11v9H3V8z" stroke="#fff" stroke-width="1.8"/>
                            <path d="M14 11h4l3 3v3h-7v-6z" stroke="#fff" stroke-width="1.8" stroke-linejoin="round"/>
                            <circle cx="7" cy="18.5" r="1.8" stroke="#fff" stroke-width="1.6"/>
                            <circle cx="17" cy="18.5" r="1.8" stroke="#fff" stroke-width="1.6"/>
                        </svg>
                    </div>
                </div>

                <div class="mod tracking">
                    <div class="bubble" title="Tracking">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle cx="12" cy="12" r="3" stroke="#fff" stroke-width="1.8"/>
                            <circle cx="12" cy="12" r="7" stroke="#fff" stroke-width="1.8" opacity=".85"/>
                            <path d="M12 2v2.5M12 19.5V22M2 12h2.5M19.5 12H22" stroke="#fff" stroke-width="1.8" stroke-linecap="round"/>
                        </svg>
                    </div>
                </div>
            </div>
        </section>

        <section class="brand-panel">
            <div class="brand-hero">
                <div class="brand-glow" aria-hidden="true"></div>
                <span class="brand-float f1" aria-hidden="true"></span>
                <span class="brand-float f2" aria-hidden="true"></span>
                <span class="brand-float f3" aria-hidden="true"></span>
                <span class="brand-float f4" aria-hidden="true"></span>
                <span class="brand-float f5" aria-hidden="true"></span>

                <div class="logo-shell">
                    <img src="{{ asset('images/print247_brand_logo.png') }}" alt="Print247.us">
                </div>

                <div class="brand-tags">
                    <span class="t1"><i class="dot"></i>Best Printing</span>
                    <span class="t2"><i class="dot"></i>Less Price</span>
                    <span class="t3"><i class="dot"></i>Quick Delivery</span>
                </div>

                <p class="brand-sub">Best packaging solutions — quality, speed &amp; value in one place.</p>
            </div>
        </section>

        <section class="login-card">
            <h1>Login</h1>

            <form action="{{ route('voyager.login') }}" method="POST" id="loginForm">
                {{ csrf_field() }}

                <div class="field" id="emailGroup">
                    <svg class="icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M12 12a4.5 4.5 0 1 0-4.5-4.5A4.5 4.5 0 0 0 12 12Zm0 2.25c-4 0-7.5 2-7.5 4.5V20h15v-1.25c0-2.5-3.5-4.5-7.5-4.5Z" fill="#fff"/>
                    </svg>
                    <input type="text" name="email" id="email" value="{{ old('email') }}" placeholder="Username" required autocomplete="username">
                </div>

                <div class="field" id="passwordGroup">
                    <svg class="icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M17 10h-1V8a4 4 0 0 0-8 0v2H7a2 2 0 0 0-2 2v7a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-7a2 2 0 0 0-2-2Zm-7-2a2 2 0 0 1 4 0v2h-4V8Zm3 9.5a1.5 1.5 0 1 1 1.5-1.5 1.5 1.5 0 0 1-1.5 1.5Z" fill="#fff"/>
                    </svg>
                    <input type="password" name="password" id="password" placeholder="Password" required autocomplete="current-password">
                </div>

                <div class="row-opts">
                    <label class="remember" for="remember">
                        <input type="checkbox" name="remember" id="remember" value="1" checked>
                        Remember me
                    </label>
                    <a class="forgot" href="#">Forgot your password?</a>
                </div>

                <input type="hidden" id="latitude" name="latitude" value="">
                <input type="hidden" id="longitude" name="longitude" value="">

                <button type="submit" class="btn-login">
                    <span class="signingin hidden">Logging in...</span>
                    <span class="signin">LOGIN</span>
                </button>

                <a href="{{ url('auth/zoho') }}" class="btn-zoho">LOGIN WITH ZOHO</a>

                @include('auth.partials.device-info')
            </form>

            @if(!$errors->isEmpty())
                <div class="alert-errors">
                    <ul>
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>
    </main>

    <footer class="footer">
        <a href="tel:+18328073429">
            <svg viewBox="0 0 24 24" fill="currentColor"><path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1 11.4 11.4 0 0 0 .57 3.6 1 1 0 0 1-.25 1z"/></svg>
            +1 (832) 807-3429
        </a>
        <a href="mailto:Support@print247.us">
            <svg viewBox="0 0 24 24" fill="currentColor"><path d="M20 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 4-8 5L4 8V6l8 5 8-5z"/></svg>
            Support@print247.us
        </a>
        <a href="https://www.print247.us" target="_blank" rel="noopener">
            <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 1 0 10 10A10 10 0 0 0 12 2zm7.9 9h-3.2a15.5 15.5 0 0 0-1.4-5 8 8 0 0 1 4.6 5zM12 4c.9 1.2 1.9 3.3 2.3 7H9.7C10.1 7.3 11.1 5.2 12 4zM4.1 13h3.2a15.5 15.5 0 0 0 1.4 5 8 8 0 0 1-4.6-5zm3.2-2H4.1a8 8 0 0 1 4.6-5 15.5 15.5 0 0 0-1.4 5zM12 20c-.9-1.2-1.9-3.3-2.3-7h4.6c-.4 3.7-1.4 5.8-2.3 7zm5.3-2a15.5 15.5 0 0 0 1.4-5h3.2a8 8 0 0 1-4.6 5z"/></svg>
            WWW.PRINT247.US
        </a>
        <a href="https://maps.google.com/?q=1631+Cottonwood+School+Rd+Rosenberg+TX+77471+USA" target="_blank" rel="noopener">
            <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a7 7 0 0 0-7 7c0 5.25 7 13 7 13s7-7.75 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 14.5 9 2.5 2.5 0 0 1 12 11.5z"/></svg>
            1631 Cottonwood School Rd Rosenberg, TX 77471, USA
        </a>
    </footer>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Location is checked AFTER successful login (admin layout), not before submit.
        // Prefetch coords only so they can be stored when available.
        var latInput = document.getElementById('latitude');
        var lngInput = document.getElementById('longitude');
        var accInput = document.getElementById('location_accuracy');
        var btn = document.querySelector('button[type="submit"]');
        var form = document.getElementById('loginForm');
        var email = document.getElementById('email');
        var zohoBtn = document.querySelector('.btn-zoho');

        if (!accInput && form) {
            accInput = document.createElement('input');
            accInput.type = 'hidden';
            accInput.name = 'location_accuracy';
            accInput.id = 'location_accuracy';
            form.appendChild(accInput);
        }

        function showLoginError(msg) {
            var box = document.querySelector('.alert-errors');
            if (!box) {
                box = document.createElement('div');
                box.className = 'alert-errors';
                var card = document.querySelector('.login-card');
                if (card) card.appendChild(box);
            }
            box.innerHTML = '<ul><li>' + (msg || 'Login failed. Please try again.') + '</li></ul>';
        }

        function setCoords(position) {
            if (!position || !position.coords) return;
            if (latInput) latInput.value = Number(position.coords.latitude).toFixed(8);
            if (lngInput) lngInput.value = Number(position.coords.longitude).toFixed(8);
            if (accInput) accInput.value = position.coords.accuracy != null
                ? Number(position.coords.accuracy).toFixed(2)
                : '';
        }

        // Optional prefetch — never blocks login submit.
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                function (position) { setCoords(position); },
                function () {},
                { enableHighAccuracy: true, maximumAge: 30000, timeout: 5000 }
            );
        }

        function goZohoLogin() {
            var prepareUrl = @json(url('auth/zoho/prepare'));
            var csrfToken = @json(csrf_token());
            var body = new FormData();
            body.append('_token', csrfToken);
            body.append('latitude', latInput ? latInput.value : '');
            body.append('longitude', lngInput ? lngInput.value : '');
            body.append('location_accuracy', accInput ? accInput.value : '');
            if (typeof window.getErpDevicePayload === 'function') {
                body.append('device_payload', JSON.stringify(window.getErpDevicePayload() || {}));
            }

            fetch(prepareUrl, {
                method: 'POST',
                body: body,
                credentials: 'same-origin',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            }).then(function (response) {
                return response.json().catch(function () { return {}; }).then(function (data) {
                    if (response.ok && data && data.redirect) {
                        window.location.href = data.redirect;
                        return;
                    }
                    showLoginError((data && data.message) ? data.message : 'Zoho login failed. Please try again.');
                });
            }).catch(function () {
                showLoginError('Zoho login failed. Please try again.');
            });
        }

        if (btn) {
            btn.addEventListener('click', function (ev) {
                if (form && form.checkValidity()) {
                    btn.querySelector('.signing').classList.remove('hidden');
                    btn.querySelector('.signin').classList.add('hidden');
                } else {
                    ev.preventDefault();
                }
            });
        }

        if (zohoBtn) {
            zohoBtn.addEventListener('click', function (event) {
                event.preventDefault();
                event.stopImmediatePropagation();
                goZohoLogin();
            }, true);
        }

        if (email) email.focus();
    });
</script>
</body>
</html>
