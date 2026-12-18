<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Approvals">
    <meta name="theme-color" content="#1f1f1f">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="manifest" href="{{ url('/pending-approvals-mobile/manifest.webmanifest') }}?v=2">
    <link rel="icon" type="image/png" href="{{ url('/pending-approvals-mobile/icon/192') }}?v=2">
    <link rel="apple-touch-icon" href="{{ url('/pending-approvals-mobile/icon/192') }}?v=2">
    <title>Approvals</title>
    <style>
        :root {
            --bg: #f6f6f4;
            --card: #fff;
            --ink: #232323;
            --muted: #6b6b6b;
            --line: #e8e8e4;
            --navy: #2b2b2b;
            --accent: #00a3e0;
            --pink: #e6007e;
            --yellow: #ffc20e;
            --brand-bar: linear-gradient(90deg, #00a3e0 0%, #e6007e 55%, #ffc20e 100%);
            --safe-top: env(safe-area-inset-top, 0px);
            --safe-bottom: env(safe-area-inset-bottom, 0px);
        }
        * { box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        html, body { margin: 0; padding: 0; background: radial-gradient(900px 360px at 100% -10%, rgba(255, 194, 14, 0.16) 0%, transparent 60%), var(--bg); overscroll-behavior: none; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            color: var(--ink);
            min-height: 100vh;
            min-height: 100dvh;
        }
        .login-screen {
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 18px calc(24px + var(--safe-bottom));
            background: radial-gradient(700px 320px at 50% -10%, rgba(230, 0, 126, 0.35) 0%, transparent 60%), linear-gradient(180deg, #2e2e2e 0%, #1a1a1a 46%, #f6f6f4 46%);
        }
        .login-card {
            width: 100%;
            max-width: 420px;
            background: #fff;
            border-radius: 24px;
            padding: 28px 22px 22px;
            box-shadow: 0 20px 50px rgba(17, 17, 17, 0.22);
            text-align: center;
        }
        .login-card h1 { margin: 8px 0 6px; font-size: 24px; }
        .login-card p { margin: 0 0 18px; color: var(--muted); font-size: 14px; line-height: 1.45; }
        .login-logo {
            display: block;
            height: 54px;
            width: auto;
            max-width: 210px;
            margin: 0 auto 12px;
            object-fit: contain;
        }
        .app-logo {
            box-sizing: content-box;
            height: 26px;
            width: 96px;
            flex: 0 0 96px;
            object-fit: contain;
            object-position: center;
            padding: 5px 9px;
            border-radius: 12px;
            background: #fff;
            overflow: hidden;
        }
        .zoho-btn, .action-btn, .ghost-btn {
            border: none;
            border-radius: 12px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
        }
        .zoho-btn {
            display: block;
            background: linear-gradient(180deg, #fb7185, #e11d48);
            color: #fff;
            padding: 14px 16px;
            font-size: 15px;
            border-radius: 14px;
            box-shadow: 0 10px 22px rgba(225, 29, 72, 0.28);
        }
        .install-login {
            display: block;
            width: 100%;
            margin-top: 10px;
            background: #111;
            color: #fff;
            padding: 14px 16px;
            font-size: 15px;
            border-radius: 14px;
        }
        .install-login[hidden], .login-install-note[hidden] { display: none; }
        .login-install-note {
            margin: 10px 0 0;
            color: var(--muted);
            font-size: 13px;
            line-height: 1.4;
        }
        .login-error {
            background: #fee2e2;
            color: #991b1b;
            border-radius: 12px;
            padding: 10px 12px;
            margin-bottom: 14px;
            font-size: 13px;
            text-align: left;
        }
        .app-header, .app-bar {
            position: sticky;
            top: 0;
            z-index: 20;
            background: var(--brand-bar) left bottom / 100% 4px no-repeat, linear-gradient(180deg, #333 0%, #1a1a1a 100%);
            color: #fff;
            padding: calc(8px + var(--safe-top)) 12px 16px 12px;
            box-shadow: 0 10px 24px rgba(17, 17, 17, 0.22);
            border-radius: 0 0 22px 22px;
        }
        .app-bar {
            display: flex;
            align-items: center;
            gap: 10px;
            min-height: 58px;
        }
        .app-bar__title { min-width: 0; flex: 1; }
        .app-bar__title strong { display: block; font-size: 17px; line-height: 1.2; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .app-bar__title small { display: block; opacity: 0.72; font-size: 12px; margin-top: 1px; }
        .detail-bar {
            flex-direction: column;
            align-items: stretch;
            gap: 8px;
            padding: calc(10px + var(--safe-top)) 14px 14px;
        }
        .detail-bar__top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .detail-bar .ghost-btn { flex: 0 0 auto; }
        .detail-bar .app-logo { width: 110px; height: 30px; flex: 0 0 110px; }
        .detail-bar .app-bar__title strong { white-space: normal; font-size: 18px; line-height: 1.25; }
        .icon-btn, .ghost-btn {
            background: rgba(255, 255, 255, 0.14);
            color: #fff;
            border: none;
            width: 42px;
            height: 42px;
            border-radius: 14px;
            display: inline-flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 5px;
            padding: 0;
            cursor: pointer;
        }
        .icon-btn span {
            display: block;
            width: 18px;
            height: 2px;
            background: #fff;
            border-radius: 2px;
        }
        .ghost-btn { width: auto; padding: 0 12px; font-size: 14px; font-weight: 700; }
        .drawer { position: fixed; inset: 0; z-index: 40; }
        .drawer[hidden] { display: none; }
        .drawer__backdrop { position: absolute; inset: 0; background: rgba(15, 23, 42, 0.48); }
        .drawer__panel {
            position: absolute;
            top: 0; bottom: 0; left: 0;
            width: min(84vw, 320px);
            background: linear-gradient(180deg, #fff6d6 0px, #ffffff 150px);
            color: var(--ink);
            display: flex;
            flex-direction: column;
            padding: calc(22px + var(--safe-top)) 14px calc(16px + var(--safe-bottom));
            box-shadow: 12px 0 32px rgba(17, 17, 17, 0.2);
            border-radius: 0 26px 26px 0;
            animation: drawerIn 0.22s ease;
        }
        @keyframes drawerIn { from { transform: translateX(-16px); opacity: 0.6; } to { transform: none; opacity: 1; } }
        .drawer__user { display: flex; gap: 12px; align-items: center; margin-bottom: 18px; }
        .avatar {
            width: 48px; height: 48px; border-radius: 16px;
            background: linear-gradient(135deg, #e6007e, #ffc20e);
            color: #fff;
            display: flex; align-items: center; justify-content: center;
            font-weight: 800; flex-shrink: 0;
            box-shadow: 0 8px 16px rgba(17, 17, 17, 0.28);
        }
        .drawer__user strong { display: block; font-size: 15px; }
        .drawer__user small { color: var(--muted); font-size: 12px; word-break: break-all; }
        .drawer__label {
            margin: 4px 4px 8px;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.06em;
            color: var(--muted);
        }
        .drawer__item {
            text-align: left;
            border: none;
            background: transparent;
            border-radius: 12px;
            padding: 13px 12px;
            font-size: 15px;
            font-weight: 700;
            color: var(--ink);
        }
        .drawer__item.active { background: var(--navy); color: #fff; }
        .drawer__grow { flex: 1; }
        .drawer__logout {
            width: 100%;
            border: none;
            background: #fee2e2;
            color: #991b1b;
            border-radius: 12px;
            padding: 13px;
            font-weight: 800;
            font-size: 14px;
        }
        .app-body { max-width: 720px; margin: 0 auto; padding: 14px 14px calc(108px + var(--safe-bottom)); }
        .install-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 14px;
            padding: 10px 12px;
            margin-bottom: 12px;
            font-size: 13px;
        }
        .install-bar button, .install-bar .install-go {
            border: none;
            background: var(--navy);
            color: #fff;
            border-radius: 10px;
            padding: 8px 10px;
            font-weight: 700;
            font-size: 12px;
        }
        .bottom-nav {
            position: fixed;
            left: 14px; right: 14px;
            bottom: calc(10px + var(--safe-bottom));
            z-index: 8;
            display: flex;
            gap: 4px;
            background: rgba(255, 255, 255, 0.94);
            border: 1px solid rgba(255, 255, 255, 0.8);
            border-radius: 22px;
            padding: 6px;
            box-shadow: 0 12px 30px rgba(17, 17, 17, 0.16);
            backdrop-filter: blur(12px);
        }
        .bottom-nav button {
            flex: 1;
            border: none;
            background: transparent;
            color: var(--muted);
            font-size: 11px;
            font-weight: 700;
            padding: 8px 4px 7px;
            border-radius: 16px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 2px;
        }
        .bottom-nav button::before { font-size: 15px; line-height: 1; }
        .bottom-nav button[data-status="0"]::before { content: "◷"; }
        .bottom-nav button[data-status="2"]::before { content: "✓"; }
        .bottom-nav button[data-status="1"]::before { content: "✕"; }
        .bottom-nav button.active { color: #fff; background: var(--navy); }
        .sheet {
            position: fixed;
            inset: 0;
            z-index: 50;
            background: rgba(15, 23, 42, 0.45);
            display: flex;
            align-items: flex-end;
            justify-content: center;
        }
        .sheet[hidden] { display: none; }
        .sheet__card {
            width: 100%;
            max-width: 520px;
            background: #fff;
            border-radius: 18px 18px 0 0;
            padding: 18px 16px calc(16px + var(--safe-bottom));
        }
        .sheet__card h3 { margin: 0 0 8px; font-size: 18px; }
        .sheet__card p { margin: 0 0 14px; color: #334155; }
        .sheet__card textarea {
            width: 100%;
            min-height: 90px;
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 10px;
            font-size: 14px;
            margin-bottom: 12px;
        }
        .sheet__actions { display: flex; gap: 8px; }
        .sheet__actions button { flex: 1; }
        .detail {
            position: fixed;
            inset: 0;
            z-index: 30;
            background: var(--bg);
            display: flex;
            flex-direction: column;
        }
        .detail[hidden] { display: none; }
        .detail__body { flex: 1; min-width: 0; overflow: auto; padding: 16px 14px 18px; }
        .detail-card {
            background: #fff;
            border-radius: 20px;
            padding: 16px;
            box-shadow: 0 8px 22px rgba(17, 17, 17, 0.07);
        }
        .detail-kicker {
            display: inline-block;
            margin-bottom: 8px;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.06em;
            color: #fff;
            background: var(--navy);
            border-radius: 999px;
            padding: 4px 8px;
        }
        .detail-row {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 0;
            border-top: 1px solid var(--line);
        }
        .detail-row span { color: var(--muted); font-size: 12px; flex-shrink: 0; }
        .detail-row strong { font-size: 13px; text-align: right; font-weight: 650; }
        .detail-note { margin: 12px 0 0; font-size: 14px; line-height: 1.45; white-space: pre-wrap; color: #334155; }
        .detail__foot {
            display: flex;
            flex-direction: column;
            gap: 8px;
            padding: 12px 14px calc(12px + var(--safe-bottom));
            background: #fff;
            border-top: 1px solid var(--line);
            box-shadow: 0 -8px 24px rgba(17, 17, 17, 0.06);
        }
        .detail__foot .actions { margin: 0; }
        .qcr-section-title { margin: 16px 0 10px; font-size: 15px; font-weight: 700; color: #2c3e50; }
        .qcr-card { border: 1px solid #e6ebf1; border-radius: 8px; overflow: hidden; margin-bottom: 14px; background: #fff; }
        .qcr-card-head { display: flex; align-items: center; flex-wrap: wrap; gap: 8px; padding: 12px; background: #f7f9fc; border-bottom: 1px solid #e6ebf1; }
        .qcr-project-no { display: inline-flex; align-items: center; padding: 4px 10px; border-radius: 14px; background: #2b2b2b; color: #fff; font-size: 11px; font-weight: 700; letter-spacing: .03em; text-transform: uppercase; }
        .qcr-job { font-size: 14px; }
        .qcr-pill { display: inline-block; padding: 3px 8px; border-radius: 12px; background: #eef2f6; color: #44505c; font-size: 11px; font-weight: 600; }
        .qcr-label { display: inline-block; padding: 3px 8px; border-radius: 4px; font-size: 11px; font-weight: 700; color: #fff; }
        .qcr-label.added { background: #1e7e34; }
        .qcr-label.removed { background: #c0392b; }
        .qcr-label.updated { background: #d39e00; color: #212529; }
        .qcr-label.same { background: #777; }
        .qcr-card-body { padding: 12px; }
        .qcr-note { margin: 0; padding: 12px; background: #f7f9fc; border-radius: 6px; color: #6b7785; font-size: 13px; }
        .qcr-block { margin-bottom: 14px; }
        .qcr-block:last-child { margin-bottom: 0; }
        .qcr-block h5 { margin: 0 0 8px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: #6b7785; }
        .qcr-scroll { width: 100%; overflow-x: auto; }
        .qcr-table { width: 100%; border-collapse: collapse; font-size: 12px; }
        .qcr-table th, .qcr-table td { padding: 7px 6px; border: 1px solid #e6ebf1; text-align: left; vertical-align: middle; word-break: break-word; }
        .qcr-table th { background: #f4f6f9; font-size: 10px; text-transform: uppercase; letter-spacing: .03em; color: #5b6775; }
        .qcr-before { background: #fdf2f2; color: #9b2c2c; }
        .qcr-after { background: #edf8f1; color: #1f7a3f; font-weight: 600; }
        .qcr-sku-grid { display: flex; gap: 8px; align-items: stretch; }
        .qcr-sku-grid .qcr-sku-panel { flex: 1 1 0; min-width: 0; margin: 0; }
        .qcr-sku-panel { border: 1px solid #e6ebf1; border-radius: 8px; overflow: hidden; margin-bottom: 10px; }
        .qcr-sku-panel:last-child { margin-bottom: 0; }
        .qcr-sku-panel.is-before { border-color: #f3c6c6; }
        .qcr-sku-panel.is-after { border-color: #b7e0c5; }
        .qcr-sku-caption { display: flex; justify-content: space-between; align-items: center; padding: 8px 12px; font-size: 12px; font-weight: 700; }
        .qcr-sku-panel.is-before .qcr-sku-caption { background: #fdf2f2; color: #9b2c2c; }
        .qcr-sku-panel.is-after .qcr-sku-caption { background: #edf8f1; color: #1f7a3f; }
        .qcr-count { background: #fff; border-radius: 10px; padding: 1px 8px; font-size: 11px; }
        .qcr-sku-panel table { margin: 0; width: 100%; min-width: 0; font-size: 11px; }
        .qcr-sku-panel th, .qcr-sku-panel td { padding: 5px 3px; }
        .qcr-tags { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-bottom: 8px; }
        .qcr-chip { display: inline-block; padding: 5px 10px; border-radius: 16px; font-size: 12px; font-weight: 600; }
        .qcr-chip-removed { background: #fde8e8; color: #9b2c2c; }
        .qcr-chip-added { background: #def7e7; color: #1f7a3f; }
        .qcr-chip-label { font-size: 11px; font-weight: 700; text-transform: uppercase; }
        .tabs, .modules { display: flex; gap: 8px; overflow-x: auto; padding-bottom: 4px; }
        .tabs { margin-bottom: 10px; }
        .modules { margin-bottom: 12px; }
        .chip {
            border: none;
            background: #fff;
            color: #334155;
            border-radius: 999px;
            padding: 8px 12px;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }
        .chip.active { background: var(--navy); color: #fff; box-shadow: 0 6px 14px rgba(17, 17, 17, 0.2); }
        .search {
            width: 100%;
            border: none;
            border-radius: 16px;
            padding: 14px 16px;
            font-size: 14px;
            margin-bottom: 12px;
            outline: none;
            background: #fff;
            box-shadow: 0 6px 18px rgba(17, 17, 17, 0.06);
        }
        .card {
            background: var(--card);
            border-radius: 18px;
            padding: 14px 28px 14px 14px;
            margin-bottom: 10px;
            box-shadow: 0 8px 22px rgba(17, 17, 17, 0.07);
            position: relative;
        }
        .card::after {
            content: "›";
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--pink);
            font-size: 26px;
            line-height: 1;
        }
        .card__top { display: flex; justify-content: space-between; gap: 8px; align-items: flex-start; }
        .badge {
            color: #fff;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            border-radius: 8px;
            padding: 4px 8px;
            flex-shrink: 0;
        }
        .company { margin: 0 0 4px; font-size: 16px; line-height: 1.3; }
        .meta { margin: 0; color: var(--muted); font-size: 12px; line-height: 1.45; }
        .request { margin: 10px 0 0; font-weight: 700; font-size: 14px; }
        .comments { margin: 6px 0 0; font-size: 13px; color: #334155; white-space: pre-wrap; }
        .pill {
            display: inline-block;
            margin-top: 8px;
            font-size: 11px;
            font-weight: 700;
            padding: 4px 8px;
            border-radius: 999px;
            background: #fef3c7;
            color: #92400e;
        }
        .pill.ok { background: #d1fae5; color: #065f46; }
        .pill.no { background: #fee2e2; color: #991b1b; }
        .actions { display: flex; gap: 8px; margin-top: 12px; }
        .action-btn { flex: 1; padding: 11px 10px; font-size: 14px; color: #fff; }
        .action-btn.approve { background: #059669; }
        .action-btn.reject { background: #dc2626; }
        .action-btn.view { background: #334155; display: block; text-align: center; }
        .action-btn:disabled { opacity: 0.55; }
        .empty, .loading { text-align: center; color: var(--muted); padding: 36px 12px; }
        .more {
            width: 100%;
            border: 1px solid var(--line);
            background: #fff;
            border-radius: 12px;
            padding: 12px;
            font-weight: 700;
        }
        .toast {
            position: fixed;
            left: 12px;
            right: 12px;
            bottom: calc(96px + var(--safe-bottom));
            background: #1f1f1f;
            color: #fff;
            border-radius: 12px;
            padding: 12px 14px;
            font-size: 14px;
            display: none;
            z-index: 20;
        }
        .spinner {
            width: 28px; height: 28px; margin: 0 auto 8px;
            border: 3px solid #e5e7eb; border-top-color: var(--accent);
            border-radius: 50%; animation: spin 0.7s linear infinite;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
    </style>
</head>
<body>
@if (!$user)
    <div class="login-screen">
        <div class="login-card">
            <img class="login-logo" src="{{ asset('images/print247_brand_logo.png') }}" alt="Print247">
            <h1>Pending Approvals</h1>
            <p>Sign in with Zoho to review and approve requests from your phone.</p>
            @if (!empty($loginError))
                <div class="login-error">{{ $loginError }}</div>
            @endif
            <a class="zoho-btn" href="{{ url('/pending-approvals-mobile/login/zoho') }}">Login with Zoho</a>
            <button class="install-login" type="button" id="loginInstall" hidden>Install app</button>
            <p class="login-install-note" id="loginInstallNote" hidden></p>
        </div>
    </div>
@else
    @php
        $nameBits = preg_split('/\s+/', trim((string) $user->name)) ?: [];
        $initials = strtoupper(substr($nameBits[0] ?? 'A', 0, 1) . substr($nameBits[1] ?? '', 0, 1));
    @endphp
    <header class="app-bar">
        <button class="icon-btn" id="menuBtn" type="button" aria-label="Open menu">
            <span></span><span></span><span></span>
        </button>
        <img class="app-logo" src="{{ asset('images/print247_brand_logo.png') }}" alt="Print247">
        <div class="app-bar__title">
            <strong>Approvals</strong>
            <small id="headerSubtitle">Pending · last 10 days</small>
        </div>
    </header>
    <div class="drawer" id="drawer" hidden>
        <div class="drawer__backdrop" id="drawerBackdrop"></div>
        <aside class="drawer__panel">
            <div class="drawer__user">
                <div class="avatar">{{ $initials }}</div>
                <div>
                    <strong>{{ $user->name }}</strong>
                    <small>{{ $user->email }}</small>
                </div>
            </div>
            <div class="drawer__label">REQUESTS</div>
            <button class="drawer__item active" type="button" data-status="0">Pending</button>
            <button class="drawer__item" type="button" data-status="2">Approved</button>
            <button class="drawer__item" type="button" data-status="1">Rejected</button>
            <div class="drawer__grow"></div>
            <form method="POST" action="{{ url('/pending-approvals-mobile/logout') }}">
                @csrf
                <button class="drawer__logout" type="submit">Logout</button>
            </form>
        </aside>
    </div>
    <main class="app-body">
        <div class="install-bar" id="installBar" hidden>
            <span id="installText">Add Approvals to your home screen. It opens full screen, like an app.</span>
            <button type="button" id="installBtn">Install</button>
        </div>
        <div class="modules" id="moduleTabs"></div>
        <input class="search" id="searchBox" type="search" placeholder="Search company, ref, request..." enterkeyhint="search">
        <div id="list"></div>
    </main>
    <nav class="bottom-nav" id="statusTabs">
        <button class="active" type="button" data-status="0">Pending</button>
        <button type="button" data-status="2">Approved</button>
        <button type="button" data-status="1">Rejected</button>
    </nav>
    <div class="sheet" id="confirmSheet" hidden>
        <div class="sheet__card">
            <h3 id="confirmTitle">Confirm</h3>
            <p id="confirmText"></p>
            <div class="sheet__actions">
                <button class="action-btn view" type="button" id="confirmNo">Cancel</button>
                <button class="action-btn approve" type="button" id="confirmYes">Confirm</button>
            </div>
        </div>
    </div>
    <div class="sheet" id="commentSheet" hidden>
        <div class="sheet__card">
            <h3>Reprint comments</h3>
            <p>Comments are required before this reprint can be approved.</p>
            <textarea id="commentBox" placeholder="Write your comments"></textarea>
            <div class="sheet__actions">
                <button class="action-btn view" type="button" id="commentNo">Cancel</button>
                <button class="action-btn approve" type="button" id="commentYes">Continue</button>
            </div>
        </div>
    </div>
    <section class="detail" id="detail" hidden>
        <header class="app-bar detail-bar">
            <div class="detail-bar__top">
                <button class="ghost-btn" type="button" id="detailBack">Back</button>
                <img class="app-logo" src="{{ asset('images/print247_brand_logo.png') }}" alt="Print247">
            </div>
            <div class="app-bar__title">
                <strong id="detailBadge">Request</strong>
                <small>Approval detail</small>
            </div>
        </header>
        <div class="detail__body" id="detailBody"></div>
        <div class="detail__foot" id="detailFoot"></div>
    </section>
    <div class="toast" id="toast"></div>
    <script>
        const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        const feedUrl = @json($feedUrl);
        const state = { status: '0', module: 'all', search: '', start: 0, loading: false, hasMore: false, items: {} };
        const listEl = document.getElementById('list');
        let searchTimer = null;

        function toast(message) {
            const el = document.getElementById('toast');
            el.textContent = message;
            el.style.display = 'block';
            clearTimeout(toast._t);
            toast._t = setTimeout(() => { el.style.display = 'none'; }, 2800);
        }

        function escapeHtml(value) {
            return String(value ?? '').replace(/[&<>"']/g, (ch) => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
            }[ch]));
        }

        async function api(url, options) {
            const opts = options || {};
            const headers = Object.assign({
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }, opts.headers || {});
            const response = await fetch(url, {
                method: opts.method || 'GET',
                headers,
                body: opts.body,
                credentials: 'same-origin'
            });
            const text = await response.text();
            let data = {};
            try { data = text ? JSON.parse(text) : {}; } catch (e) {
                data = { status: 'error', message: 'Unexpected server response' };
            }
            if (response.status === 401 || response.status === 419) {
                data.status = 'error';
                data.message = data.message || 'Session expired. Login with Zoho again.';
            }
            return data;
        }

        function appendForm(params, value, prefix) {
            if (value === null || value === undefined) return;
            if (Array.isArray(value)) {
                value.forEach((item, index) => appendForm(params, item, prefix + '[' + index + ']'));
                return;
            }
            if (typeof value === 'object') {
                Object.keys(value).forEach((key) => {
                    const next = prefix ? prefix + '[' + key + ']' : key;
                    appendForm(params, value[key], next);
                });
                return;
            }
            params.append(prefix, value);
        }

        function renderModules(modules, counts) {
            const wrap = document.getElementById('moduleTabs');
            const items = [{ key: 'all', name: 'All', count: counts.all || 0 }].concat(modules || []);
            wrap.innerHTML = items.map((item) => {
                const active = state.module === item.key ? ' active' : '';
                return '<button class="chip' + active + '" type="button" data-module="' + escapeHtml(item.key) + '">'
                    + escapeHtml(item.name) + ' (' + (item.count || 0) + ')</button>';
            }).join('');
        }

        function cardHtml(item) {
            const pillClass = item.status === 2 ? 'ok' : (item.status === 1 ? 'no' : '');
            return '<article class="card" data-open="' + item.id + '">'
                + '<div class="card__top"><div><h2 class="company">' + escapeHtml(item.company) + '</h2>'
                + '<p class="meta">' + escapeHtml(item.ref) + '</p></div>'
                + '<span class="badge" style="background:' + escapeHtml(item.module_color) + '">' + escapeHtml(item.module_name) + '</span></div>'
                + '<p class="request">' + escapeHtml(item.request) + '</p>'
                + '<p class="meta">' + escapeHtml(item.requested_by) + ' · ' + escapeHtml(item.requested_at) + '</p>'
                + '<span class="pill ' + pillClass + '">' + escapeHtml(item.status_label) + '</span>'
                + '</article>';
        }

        async function load(reset) {
            if (state.loading) return;
            state.loading = true;
            if (reset) {
                state.start = 0;
                listEl.innerHTML = '<div class="loading"><div class="spinner"></div>Loading...</div>';
            }
            const params = new URLSearchParams({
                status: state.status,
                module: state.module,
                search: state.search,
                start: String(state.start),
                length: '20'
            });
            try {
                const data = await api(feedUrl + '?' + params.toString());
                if (data.status !== 'success') {
                    listEl.innerHTML = '<div class="empty"><strong>Could not load approvals</strong><p>' + escapeHtml(data.message || 'Try again') + '</p></div>';
                    state.loading = false;
                    return;
                }
                renderModules(data.modules, data.counts || {});
                (data.data || []).forEach((item) => { state.items[item.id] = item; });
                const cards = (data.data || []).map(cardHtml).join('');
                const more = data.has_more ? '<button class="more" id="loadMore" type="button">Load more</button>' : '';
                if (reset) {
                    listEl.innerHTML = cards || '<div class="empty"><strong>Nothing here</strong><p>No approvals in the last 10 days.</p></div>';
                    if (cards) listEl.insertAdjacentHTML('beforeend', more);
                } else {
                    const oldMore = document.getElementById('loadMore');
                    if (oldMore) oldMore.remove();
                    listEl.insertAdjacentHTML('beforeend', cards + more);
                }
                state.hasMore = !!data.has_more;
                state.start += (data.data || []).length;
            } catch (error) {
                listEl.innerHTML = '<div class="empty"><strong>Network error</strong><p>Check your connection and try again.</p></div>';
            }
            state.loading = false;
        }

        async function approve(id, button) {
            const status = await api('/admin/pending-approvals/' + id + '/check/approval-status');
            if (status.status !== 'success') {
                throw new Error(status.message || 'This request is not pending');
            }
            const row = status.data || {};
            let payload = {};
            try {
                if (row.request_payload && typeof row.request_payload === 'string') {
                    payload = JSON.parse(row.request_payload || '{}') || {};
                } else if (row.request_payload && typeof row.request_payload === 'object') {
                    payload = row.request_payload;
                }
            } catch (e) {
                payload = {};
            }
            if ((row.status_name || '') === 'Reprint Approval') {
                const comments = await askComments();
                if (comments === null) return;
                if (!String(comments).trim()) throw new Error('Comments are required for reprint approval');
                payload.comments = String(comments).trim();
                payload.pending_approval_id = payload.pending_approval_id || id;
            }
            if (!row.request_url) throw new Error('Approval link is missing');
            const method = String(row.request_method || 'POST').toUpperCase();
            const form = new URLSearchParams();
            appendForm(form, payload, '');
            form.append('_token', csrf);
            let target = row.request_url;
            const options = { method: method };
            if (method === 'GET') {
                const joiner = target.indexOf('?') === -1 ? '?' : '&';
                target += joiner + form.toString();
            } else {
                options.headers = { 'Content-Type': 'application/x-www-form-urlencoded' };
                options.body = form;
            }
            const approval = await api(target, options);
            if (approval.key === 'new_layer') {
                return approval.new_message || approval.message || 'Sent to the next approver';
            }
            if (approval.status !== 'success') {
                throw new Error(approval.message || 'Approval failed');
            }
            const done = await api('/admin/pending-approvals/' + id + '/approved', { method: 'POST', body: new URLSearchParams({ _token: csrf }) });
            if (done.status !== 'success') throw new Error(done.message || 'Could not mark approved');
            return done.message || 'Approved';
        }

        async function reject(id) {
            const status = await api('/admin/pending-approvals/' + id + '/check/approval-status?type=reject');
            if (status.status !== 'success') throw new Error(status.message || 'This request is not pending');
            const done = await api('/admin/pending-approvals/' + id + '/rejected', { method: 'POST', body: new URLSearchParams({ _token: csrf }) });
            if (done.status !== 'success') throw new Error(done.message || 'Could not reject');
            return done.message || 'Rejected';
        }

        const statusLabels = { '0': 'Pending', '1': 'Rejected', '2': 'Approved' };
        const drawer = document.getElementById('drawer');
        function closeDrawer() { drawer.hidden = true; }
        document.getElementById('menuBtn').addEventListener('click', () => { drawer.hidden = false; });
        document.getElementById('drawerBackdrop').addEventListener('click', closeDrawer);

        function selectStatus(status) {
            state.status = status;
            document.querySelectorAll('[data-status]').forEach((chip) => {
                chip.classList.toggle('active', chip.getAttribute('data-status') === status);
            });
            document.getElementById('headerSubtitle').textContent = (statusLabels[status] || 'Approvals') + ' · last 10 days';
            closeDrawer();
            load(true);
        }

        document.addEventListener('click', (event) => {
            const button = event.target.closest('#statusTabs [data-status], .drawer__item[data-status]');
            if (!button) return;
            selectStatus(button.getAttribute('data-status'));
        });

        document.getElementById('moduleTabs').addEventListener('click', (event) => {
            const button = event.target.closest('[data-module]');
            if (!button) return;
            state.module = button.getAttribute('data-module');
            load(true);
        });

        document.getElementById('searchBox').addEventListener('input', (event) => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => {
                state.search = event.target.value.trim();
                load(true);
            }, 350);
        });

        function askConfirm(title, text, yesLabel) {
            const sheet = document.getElementById('confirmSheet');
            document.getElementById('confirmTitle').textContent = title;
            document.getElementById('confirmText').textContent = text;
            document.getElementById('confirmYes').textContent = yesLabel;
            sheet.hidden = false;
            return new Promise((resolve) => {
                const yes = document.getElementById('confirmYes');
                const no = document.getElementById('confirmNo');
                function done(value) {
                    sheet.hidden = true;
                    yes.onclick = null;
                    no.onclick = null;
                    resolve(value);
                }
                yes.onclick = () => done(true);
                no.onclick = () => done(false);
            });
        }

        function askComments() {
            const sheet = document.getElementById('commentSheet');
            const box = document.getElementById('commentBox');
            box.value = '';
            sheet.hidden = false;
            return new Promise((resolve) => {
                const yes = document.getElementById('commentYes');
                const no = document.getElementById('commentNo');
                function done(value) {
                    sheet.hidden = true;
                    yes.onclick = null;
                    no.onclick = null;
                    resolve(value);
                }
                yes.onclick = () => done(box.value);
                no.onclick = () => done(null);
            });
        }

        function closeDetail() {
            document.getElementById('detail').hidden = true;
        }

        function lineChanged(line) {
            if (typeof line.has_changes === 'boolean') return line.has_changes;
            return (line.rows || []).length || !!line.sku_changed || (line.finish_added || []).length || (line.finish_removed || []).length || line.kind === 'added' || line.kind === 'removed';
        }

        function kindBadge(line) {
            if (line.kind === 'added') return '<span class="qcr-label added">New line</span>';
            if (line.kind === 'removed') return '<span class="qcr-label removed">Removed line</span>';
            if (lineChanged(line)) return '<span class="qcr-label updated">Updated</span>';
            return '<span class="qcr-label same">No change</span>';
        }

        function summaryTable(line) {
            const rows = line.rows || [];
            if (!rows.length) return '';
            const added = line.kind === 'added';
            const head = added
                ? '<th>Field</th><th>Requested value</th>'
                : '<th>Field</th><th>Before</th><th>After</th>';
            const body = rows.map(function (row) {
                if (added) {
                    return '<tr><td>' + escapeHtml(row.label) + '</td><td class="qcr-after">' + escapeHtml(row.after || '—') + '</td></tr>';
                }
                return '<tr><td>' + escapeHtml(row.label) + '</td>'
                    + '<td class="qcr-before">' + escapeHtml(row.before || '—') + '</td>'
                    + '<td class="qcr-after">' + escapeHtml(row.after || '—') + '</td></tr>';
            }).join('');
            return '<div class="qcr-block"><h5>Summary</h5><div class="qcr-scroll"><table class="qcr-table"><thead><tr>'
                + head + '</tr></thead><tbody>' + body + '</tbody></table></div></div>';
        }

        function skuPanel(caption, rows, side) {
            const list = rows || [];
            const body = list.length ? list.map(function (sku) {
                return '<tr class="qcr-' + side + '"><td>' + escapeHtml(sku.sku) + '</td>'
                    + '<td>' + escapeHtml(sku.name) + '</td>'
                    + '<td>' + escapeHtml(sku.t1) + '</td>'
                    + '<td>' + escapeHtml(sku.t2) + '</td>'
                    + '<td>' + escapeHtml(sku.t3) + '</td></tr>';
            }).join('') : '<tr><td colspan="5">—</td></tr>';
            return '<div class="qcr-sku-panel is-' + side + '"><div class="qcr-sku-caption"><span>' + caption
                + '</span><span class="qcr-count">' + list.length + ' SKU</span></div>'
                + '<div class="qcr-scroll"><table class="qcr-table"><thead><tr><th>#</th><th>SKU</th><th>T1</th><th>T2</th><th>T3</th></tr></thead><tbody>'
                + body + '</tbody></table></div></div>';
        }

        function skuBlock(line) {
            const show = line.sku_changed || (line.kind === 'added' && (line.sku_after || []).length);
            if (!show) return '';
            let panels = '';
            if (line.kind !== 'added') panels += skuPanel('Before', line.sku_before, 'before');
            panels += skuPanel(line.kind === 'added' ? 'Requested' : 'After', line.sku_after, 'after');
            return '<div class="qcr-block"><h5>SKUs &amp; quantities</h5><div class="qcr-sku-grid">' + panels + '</div></div>';
        }

        function finishBlock(line) {
            const removed = line.finish_removed || [];
            const added = line.finish_added || [];
            if (!removed.length && !added.length) return '';
            let html = '<div class="qcr-block"><h5>Finishing</h5>';
            if (removed.length) {
                html += '<div class="qcr-tags"><span class="qcr-chip-label" style="color:#9b2c2c;">Removed</span>'
                    + removed.map(function (name) { return '<span class="qcr-chip qcr-chip-removed">' + escapeHtml(name) + '</span>'; }).join('')
                    + '</div>';
            }
            if (added.length) {
                html += '<div class="qcr-tags"><span class="qcr-chip-label" style="color:#1f7a3f;">Added</span>'
                    + added.map(function (name) { return '<span class="qcr-chip qcr-chip-added">' + escapeHtml(name) + '</span>'; }).join('')
                    + '</div>';
            }
            return html + '</div>';
        }

        function lineCard(line) {
            const count = line.project_count || 1;
            const project = line.project_no
                ? ('Project ' + line.project_no + (count > 1 ? ' / ' + count : ''))
                : (line.title || 'Changes');
            const job = line.project_no ? '<strong class="qcr-job">' + escapeHtml(line.title || 'Project') + '</strong>' : '';
            const linePill = line.detail_id ? '<span class="qcr-pill">Line ' + escapeHtml(line.detail_id) + '</span>' : '';
            let body = '';
            if (line.kind === 'removed') {
                body = '<p class="qcr-note">This project line was removed in the request.</p>';
            } else if (!lineChanged(line)) {
                body = '<p class="qcr-note">No fields were changed on this project.</p>';
            } else {
                body = summaryTable(line) + skuBlock(line) + finishBlock(line);
            }
            return '<div class="qcr-card"><div class="qcr-card-head">'
                + '<span class="qcr-project-no">' + escapeHtml(project) + '</span>'
                + kindBadge(line)
                + job
                + linePill
                + '</div><div class="qcr-card-body">' + body + '</div></div>';
        }

        function changesHtml(lines, item) {
            if (!Array.isArray(lines) || !lines.length) {
                if (item && /change request|adjustment/i.test(item.request || '')) {
                    return '<h4 class="qcr-section-title">What changed</h4>'
                        + '<p class="qcr-note">No field differences were found for this request. Pull down on the list to refresh, then open it again.</p>';
                }
                return '';
            }
            return '<h4 class="qcr-section-title">What changed</h4>' + lines.map(lineCard).join('');
        }

        function detailRow(label, value) {
            if (!value) return '';
            return '<div class="detail-row"><span>' + escapeHtml(label) + '</span><strong>' + escapeHtml(value) + '</strong></div>';
        }

        function openDetail(item) {
            const pillClass = item.status === 2 ? 'ok' : (item.status === 1 ? 'no' : '');
            document.getElementById('detailBadge').textContent = item.request || item.module_name || 'Request';
            document.getElementById('detailBody').innerHTML = '<article class="detail-card">'
                + '<span class="detail-kicker">' + escapeHtml(item.module_name || '') + '</span>'
                + '<h2 class="company">' + escapeHtml(item.company) + '</h2>'
                + '<p class="request">' + escapeHtml(item.request) + '</p>'
                + detailRow('Reference', item.ref)
                + detailRow('Requested by', item.requested_by)
                + detailRow('When', item.requested_at)
                + (item.comments ? '<p class="detail-note">' + escapeHtml(item.comments) + '</p>' : '')
                + changesHtml(item.changes, item)
                + '<span class="pill ' + pillClass + '">' + escapeHtml(item.status_label) + '</span>'
                + '</article>';
            let foot = '';
            if (item.status === 0 && (item.can_approve || item.can_reject)) {
                foot += '<div class="actions">';
                if (item.can_reject) foot += '<button class="action-btn reject" type="button" data-act="reject" data-id="' + item.id + '">Reject</button>';
                if (item.can_approve) foot += '<button class="action-btn approve" type="button" data-act="approve" data-id="' + item.id + '">Approve</button>';
                foot += '</div>';
            }
            document.getElementById('detailFoot').innerHTML = foot;
            document.getElementById('detail').hidden = false;
            history.pushState({ detail: item.id }, '', window.location.href);
        }

        document.getElementById('detailBack').addEventListener('click', () => {
            if (history.state && history.state.detail) history.back();
            else closeDetail();
        });
        window.addEventListener('popstate', closeDetail);

        async function runAction(button) {
            const id = button.getAttribute('data-id');
            const act = button.getAttribute('data-act');
            const ok = await askConfirm(
                act === 'reject' ? 'Reject request?' : 'Approve request?',
                act === 'reject' ? 'This request will be rejected.' : 'This request will be approved.',
                act === 'reject' ? 'Reject' : 'Approve'
            );
            if (!ok) return;
            button.disabled = true;
            try {
                const message = act === 'reject' ? await reject(id) : await approve(id, button);
                if (message) toast(message);
                closeDetail();
                load(true);
            } catch (error) {
                toast(error.message || 'Something went wrong');
                button.disabled = false;
            }
        }

        listEl.addEventListener('click', (event) => {
            const more = event.target.closest('#loadMore');
            if (more) {
                load(false);
                return;
            }
            const button = event.target.closest('[data-act]');
            if (button) {
                event.stopPropagation();
                runAction(button);
                return;
            }
            const card = event.target.closest('[data-open]');
            if (!card) return;
            const item = state.items[card.getAttribute('data-open')];
            if (item) openDetail(item);
        });
        document.getElementById('detailFoot').addEventListener('click', (event) => {
            const button = event.target.closest('[data-act]');
            if (button) runAction(button);
        });

        let pullStart = 0;
        document.querySelector('.app-body').addEventListener('touchstart', (event) => {
            if (window.scrollY <= 0) pullStart = event.touches[0].clientY;
        }, { passive: true });
        document.querySelector('.app-body').addEventListener('touchend', (event) => {
            if (window.scrollY <= 0 && event.changedTouches[0].clientY - pullStart > 80) load(true);
        }, { passive: true });

        load(true);
    </script>
@endif
<script>
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register(@json(url('/approvals-sw.js'))).catch(function () {});
    }
    (function () {
        const bar = document.getElementById('installBar');
        const barBtn = document.getElementById('installBtn');
        const barText = document.getElementById('installText');
        const loginBtn = document.getElementById('loginInstall');
        const loginNote = document.getElementById('loginInstallNote');
        const standalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
        if (standalone) return;
        let deferredPrompt = null;
        const ios = /iphone|ipad|ipod/i.test(navigator.userAgent);
        function showInstall() {
            if (bar) bar.hidden = false;
            if (loginBtn) loginBtn.hidden = false;
        }
        window.addEventListener('beforeinstallprompt', function (event) {
            event.preventDefault();
            deferredPrompt = event;
            showInstall();
        });
        if (ios) {
            const message = 'On iPhone: tap Share, then Add to Home Screen.';
            if (barText) barText.textContent = message;
            if (barBtn) barBtn.hidden = true;
            if (bar) bar.hidden = false;
            if (loginBtn) loginBtn.hidden = true;
            if (loginNote) {
                loginNote.textContent = message;
                loginNote.hidden = false;
            }
        } else {
            showInstall();
        }
        async function runInstall() {
            if (!deferredPrompt) {
                const message = 'Open the browser menu and tap Install app.';
                if (loginNote) {
                    loginNote.textContent = message;
                    loginNote.hidden = false;
                }
                if (barText) barText.textContent = message;
                return;
            }
            deferredPrompt.prompt();
            await deferredPrompt.userChoice;
            deferredPrompt = null;
            if (bar) bar.hidden = true;
            if (loginBtn) loginBtn.hidden = true;
        }
        if (barBtn) barBtn.addEventListener('click', runInstall);
        if (loginBtn) loginBtn.addEventListener('click', runInstall);
    })();
</script>
</body>
</html>
