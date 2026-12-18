<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Organogram</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --bg: #eef1f6;
            --card: #ffffff;
            --text: #111827;
            --muted: #6b7280;
            --line: #e8eaef;
            --accent: #5b4cdb;
            --accent-soft: #eceafc;
            --shadow: 0 4px 16px rgba(17, 24, 39, 0.06);
            --radius: 16px;
            --header-h: auto;
            --safe-top: env(safe-area-inset-top, 0px);
        }
        * { box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        html, body {
            margin: 0;
            padding: 0;
            background: var(--bg);
            color: var(--text);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            overflow-x: hidden;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
        }
        body { padding-bottom: 28px; padding-top: 0; }
        .et-header {
            position: sticky;
            top: 0;
            z-index: 20;
            background: #fff;
            border-bottom: 1px solid var(--line);
            padding: 2px 8px 6px;
            box-shadow: 0 1px 8px rgba(0,0,0,0.04);
        }
        .et-title-row, .et-title { display: none; }
        .et-search-row {
            display: flex;
            align-items: center;
            flex-wrap: nowrap;
            gap: 6px;
            margin-bottom: 4px;
        }
        .et-search-wrap { position: relative; flex: 1 1 auto; min-width: 0; margin-bottom: 0; }
        .et-views {
            display: flex;
            flex: 0 0 auto;
            border: 1px solid var(--line);
            border-radius: 10px;
            overflow: hidden;
            background: var(--bg);
        }
        .et-views button {
            width: 36px;
            height: 36px;
            border: 0;
            background: transparent;
            color: var(--muted);
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .et-views button.on {
            background: var(--accent);
            color: #fff;
        }
        .et-exp {
            display: flex;
            flex: 0 0 auto;
            gap: 4px;
        }
        .et-exp button {
            height: 36px;
            padding: 0 10px;
            border: 1px solid var(--line);
            border-radius: 10px;
            background: #fff;
            color: var(--text);
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
            cursor: pointer;
        }
        .et-refresh {
            width: 40px;
            height: 40px;
            flex: 0 0 40px;
            border: 1px solid var(--line);
            background: #fff;
            border-radius: 12px;
            color: var(--accent);
            font-size: 16px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .et-search, .et-filter {
            width: 100%;
            min-height: 40px;
            border: 1px solid var(--line);
            border-radius: 12px;
            background: var(--bg);
            font-size: 14px;
            padding: 8px 12px 8px 36px;
            color: var(--text);
            outline: none;
            appearance: none;
        }
        .et-filter {
            flex: 0 1 38%;
            min-width: 108px;
            max-width: 160px;
            width: auto;
            padding: 8px 26px 8px 10px;
            font-size: 13px;
            background: var(--bg) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath fill='%236b7280' d='M1 1l5 5 5-5'/%3E%3C/svg%3E") no-repeat right 10px center;
        }
        .et-search-wrap i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--muted);
            font-size: 14px;
        }
        .et-meta {
            margin-top: 4px;
            font-size: 12px;
            color: var(--muted);
        }
        .et-body { max-width: 100%; margin: 0 auto; padding: 4px 8px 88px; }
        html.tree-view, html.tree-view body {
            overflow: hidden;
            height: 100%;
        }
        .et-body.is-tree {
            height: calc(100dvh - 72px);
            max-height: calc(100dvh - 72px);
            min-height: 0;
            overflow: auto;
            padding: 12px 10px 80px;
            display: block;
            background: #e8edf5;
            cursor: grab;
            user-select: none;
            -webkit-user-select: none;
            touch-action: none;
        }
        .et-body.is-tree.panning { cursor: grabbing; }
        .og-wrap { overflow: visible; padding-bottom: 24px; }
        .og-card { cursor: pointer; user-select: none; }
        .og {
            display: flex;
            flex-direction: column;
            align-items: center;
            width: max-content;
            min-width: 100%;
            margin: 0 auto;
        }
        .og-kids-stack {
            display: flex;
            flex-direction: column;
            align-items: center;
            position: relative;
            padding-top: 16px;
        }
        .og-kids-stack::before {
            content: '';
            position: absolute;
            top: 0;
            left: 50%;
            width: 2px;
            height: 16px;
            margin-left: -1px;
            background: #94a3b8;
        }
        .og-kids-stack > .og-kids::before { display: none; }
        .og-kids-stack > .og-kids { padding-top: 16px; }
        .og-kids-stack > .og-kids:first-child { padding-top: 0; }
        .og-kids {
            display: flex;
            justify-content: center;
            align-items: flex-start;
            position: relative;
            padding-top: 16px;
        }
        .og-kids::before {
            content: '';
            position: absolute;
            top: 0;
            left: 50%;
            width: 2px;
            height: 16px;
            margin-left: -1px;
            background: #94a3b8;
        }
        .og-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            position: relative;
            padding: 16px 6px 0;
        }
        .og-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: #94a3b8;
        }
        .og-item::after {
            content: '';
            position: absolute;
            top: 0;
            left: 50%;
            width: 2px;
            height: 16px;
            margin-left: -1px;
            background: #94a3b8;
        }
        .og-item:first-child::before { left: 50%; }
        .og-item:last-child::before { right: 50%; }
        .og-item:only-child::before { display: none; }
        .og-card {
            width: max-content;
            min-width: 108px;
            text-align: center;
            position: relative;
            z-index: 2;
            padding-top: 4px;
        }
        .og-photo {
            width: 36px;
            height: 36px;
            margin: 0 auto -12px;
            border-radius: 50%;
            overflow: hidden;
            background: #fff;
            border: 3px solid var(--c, #0ea5e9);
            box-shadow: 0 1px 4px rgba(0,0,0,.12);
            position: relative;
            z-index: 2;
        }
        .og-photo .et-avatar,
        .og-photo .et-avatar img {
            width: 100% !important;
            height: 100% !important;
            flex: none !important;
            box-shadow: none !important;
            border-radius: 50%;
            object-fit: cover;
        }
        .og-head {
            background: var(--c, #0ea5e9);
            color: #fff;
            font-weight: 800;
            font-size: 9px;
            line-height: 1.15;
            padding: 14px 16px 4px 6px;
            border-radius: 7px 7px 0 0;
            white-space: nowrap;
            word-break: normal;
        }
        .og-body {
            background: #fff;
            color: #4b5563;
            font-size: 8px;
            font-weight: 600;
            line-height: 1.2;
            padding: 4px 6px 6px;
            border-radius: 0 0 7px 7px;
            min-height: 0;
            box-shadow: 0 4px 10px rgba(15,23,42,.08);
            white-space: nowrap;
            word-break: normal;
        }
        .og-amt {
            display: block;
            margin-top: 3px;
            font-size: 8px;
            font-weight: 800;
            color: #0f766e;
            white-space: nowrap;
        }
        .og-amt-team { color: #1d4ed8; }
        .og-people {
            display: block;
            margin-top: 3px;
            font-size: 8px;
            font-weight: 800;
            color: #5b4cdb;
            white-space: nowrap;
        }
        .og-plus {
            position: absolute;
            right: -2px;
            top: 22px;
            width: 16px;
            height: 16px;
            border: 0;
            border-radius: 50%;
            background: #111827;
            color: #fff;
            font-size: 12px;
            line-height: 16px;
            padding: 0;
            cursor: pointer;
            z-index: 5;
        }
        .og-plus.open { background: var(--accent); }
        .st { max-width: 1100px; margin: 0 auto; }
        .st-ceo {
            display: flex;
            align-items: center;
            gap: 12px;
            width: max-content;
            max-width: 100%;
            margin: 0 auto;
            background: #111827;
            color: #fff;
            border-radius: 16px;
            padding: 10px 16px 10px 10px;
            box-shadow: 0 8px 20px rgba(17,24,39,.18);
        }
        .st-ceo img {
            width: 52px; height: 52px; border-radius: 50%; background: #fff; object-fit: cover;
        }
        .st-ceo strong { display: block; font-size: 16px; }
        .st-ceo small { display: block; opacity: .8; font-size: 11px; letter-spacing: .06em; text-transform: uppercase; }
        .st-trunk {
            width: 2px; height: 22px; background: #a78bfa; margin: 0 auto;
        }
        .st-mgrs {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            align-items: flex-start;
            gap: 14px;
        }
        .st-col {
            width: 300px;
            display: flex;
            flex-direction: column;
            align-items: stretch;
        }
        .st-card {
            display: flex;
            align-items: center;
            gap: 12px;
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            padding: 12px 40px 12px 14px;
            min-height: 88px;
            box-shadow: 0 4px 12px rgba(17,24,39,.06);
            position: relative;
        }
        .st-card .et-avatar {
            width: 56px; height: 56px; flex: 0 0 56px;
            box-shadow: 0 0 0 2px #fff, 0 0 0 3px #ddd6fe;
        }
        .st-card .et-name {
            font-size: 15px;
            font-weight: 700;
            white-space: normal;
            overflow: visible;
            text-overflow: unset;
        }
        .st-card .et-desig {
            font-size: 12px;
            white-space: normal;
            overflow: visible;
            text-overflow: unset;
        }
        .st-plus {
            position: absolute;
            right: 8px; bottom: 8px;
            width: 26px; height: 26px;
            border: 0; border-radius: 50%;
            background: #111827; color: #fff;
            font-size: 16px; line-height: 26px; padding: 0; cursor: pointer;
        }
        .st-plus.open { background: var(--accent); }
        .st-stem {
            width: 2px; height: 12px; background: #c4b5fd; margin: 0 auto;
        }
        .st-team {
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin-top: 2px;
            padding: 8px 0 0 10px;
            border-left: 2px solid #c4b5fd;
            margin-left: 16px;
        }
        .st-team .st-card { min-height: 76px; box-shadow: none; }
        .st-sub {
            display: flex;
            flex-direction: column;
            gap: 6px;
            margin: 2px 0 6px 12px;
            padding-left: 10px;
            border-left: 2px solid #ddd6fe;
        }
        .st-sublab {
            font-size: 10px;
            font-weight: 800;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: .04em;
            padding: 2px 0;
        }
        .ot-fit {
            width: 100%;
            overflow: hidden;
            display: flex;
            justify-content: center;
            align-items: flex-start;
        }
        .ot { display: inline-block; transform-origin: top center; }
        .et-company {
            background: var(--card);
            border-radius: 14px;
            border: 1px solid #d1d5db;
            box-shadow: var(--shadow);
            margin-bottom: 12px;
            overflow: hidden;
        }
        .et-company-card {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px 12px;
        }
        .et-company-logo {
            width: 52px;
            height: 52px;
            border-radius: 50%;
            object-fit: cover;
            background: #fff;
            border: 1px solid var(--line);
            padding: 0;
            flex: 0 0 52px;
        }
        .et-company-name {
            font-size: 16px;
            font-weight: 700;
            letter-spacing: -0.02em;
        }
        .et-company-sub {
            font-size: 12px;
            color: var(--muted);
            margin-top: 2px;
        }
        .et-company-branch {
            margin: 0 8px 8px 8px;
            padding-left: 0;
            border-left: 0;
        }
        .et-dept {
            background: var(--card);
            border-radius: 14px;
            box-shadow: 0 1px 3px rgba(17, 24, 39, 0.06);
            border: 1px solid #d1d5db;
            margin-bottom: 8px;
            overflow: hidden;
        }
        .et-dept:first-child { margin-top: 0; }
        .et-dept-head {
            width: 100%;
            display: flex;
            align-items: center;
            gap: 12px;
            min-height: 72px;
            padding: 10px 12px 10px 12px;
            border: 0;
            background: #fff;
            text-align: left;
            cursor: pointer;
        }
        .et-dept-head .et-avatar {
            width: 52px;
            height: 52px;
            flex: 0 0 52px;
            box-shadow: 0 0 0 2px #fff, 0 0 0 3px #ddd6fe;
        }
        .et-dept-titlewrap {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 8px;
            min-width: 0;
            flex: 1;
        }
        .et-dept-name {
            font-size: 15px;
            font-weight: 700;
            color: #111827;
            line-height: 1.25;
            letter-spacing: -0.01em;
        }
        .et-budget {
            font-size: 12px;
            font-weight: 600;
            color: #0f766e;
            background: #e8f8f2;
            border: 1px solid #c6efe0;
            border-radius: 999px;
            padding: 4px 10px;
            white-space: nowrap;
            line-height: 1.2;
        }
        .et-dept-head .chev {
            flex: 0 0 auto;
            color: #9ca3af;
            font-size: 13px;
            transition: transform .2s ease;
        }
        .et-dept.open .et-dept-head .chev { transform: rotate(180deg); }
        .et-count {
            min-width: 28px;
            height: 28px;
            padding: 0 7px;
            background: #eceafc;
            color: #5b4cdb;
            font-size: 12px;
            font-weight: 700;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 auto;
        }
        .et-dept-body {
            display: none;
            padding: 0 8px 10px;
            border-top: 1px solid var(--line);
        }
        .et-dept.open .et-dept-body { display: block; }
        .et-node { position: relative; margin-top: 6px; }
        .et-node:first-child { margin-top: 4px; }
        .et-node-row {
            display: flex;
            align-items: stretch;
            gap: 0;
        }
        .et-gutter {
            width: 14px;
            flex: 0 0 14px;
            position: relative;
        }
        .et-node.level-0 > .et-node-row > .et-gutter,
        .et-node.level-1 > .et-node-row > .et-gutter { display: none; }
        .et-gutter::before {
            content: "";
            position: absolute;
            left: 6px;
            top: -4px;
            bottom: 50%;
            width: 2px;
            background: #d7dbe3;
        }
        .et-gutter::after {
            content: "";
            position: absolute;
            left: 6px;
            top: 50%;
            width: 8px;
            height: 2px;
            background: #d7dbe3;
        }
        .et-kids .et-node:last-child > .et-node-row > .et-gutter::before {
            bottom: 50%;
        }
        .et-card {
            flex: 1;
            min-width: 0;
            display: flex;
            align-items: center;
            gap: 10px;
            background: #fff;
            border: 1px solid #d1d5db;
            border-radius: 12px;
            padding: 8px 10px;
            min-height: 54px;
        }
        .et-card.match { border-color: var(--accent); box-shadow: 0 0 0 2px rgba(91,76,219,.15); }
        .et-card-lead { border: 1px solid #fcd34d; border-left: 3px solid #f59e0b; background: #fffbeb; }
        .et-card-head { border: 1px solid #c4b5fd; border-left: 3px solid #6366f1; background: #f5f3ff; }
        .et-avatar {
            width: 52px;
            height: 52px;
            border-radius: 50%;
            object-fit: cover;
            background: var(--accent-soft);
            color: var(--accent);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 14px;
            flex: 0 0 52px;
            overflow: hidden;
        }
        .et-avatar img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .et-avatar.et-avatar-fallback {
            background: var(--accent-soft) url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'><circle cx='32' cy='24' r='12' fill='%235b4cdb'/><ellipse cx='32' cy='56' rx='20' ry='16' fill='%235b4cdb'/></svg>") center 8px / 70% no-repeat;
        }
        .et-avatar.et-avatar-fallback img { display: none; }
        .et-info { flex: 1; min-width: 0; }
        .et-name {
            font-size: 14px;
            font-weight: 650;
            line-height: 1.3;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .et-desig, .et-id {
            font-size: 12px;
            line-height: 1.3;
            color: var(--muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .et-card .et-id { display: block; }
        .et-side {
            display: flex;
            flex-direction: row;
            align-items: center;
            justify-content: flex-end;
            flex-wrap: nowrap;
            gap: 6px;
            flex: 0 0 auto;
            max-width: 44%;
        }
        .et-perf-wrap {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            line-height: 1.2;
            gap: 2px;
        }
        .et-reports {
            font-size: 11px;
            color: var(--muted);
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 999px;
            padding: 2px 7px;
            white-space: nowrap;
        }
        .et-perf {
            font-size: 11px;
            font-weight: 700;
            border-radius: 999px;
            padding: 2px 7px;
            white-space: nowrap;
        }
        .et-perf-pts {
            font-size: 10px;
            color: var(--muted);
            white-space: nowrap;
        }
        .et-perf.good { color: #047857; background: #d1fae5; }
        .et-perf.ok { color: #1d4ed8; background: #dbeafe; }
        .et-perf.mid { color: #b45309; background: #fef3c7; }
        .et-perf.bad { color: #b91c1c; background: #fee2e2; }
        .et-perf-bar {
            height: 8px;
            background: #e5e7eb;
            border-radius: 999px;
            overflow: hidden;
            margin-top: 8px;
        }
        .et-perf-bar > span { display: block; height: 100%; border-radius: 999px; }
        .et-expand {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            border: 1px solid var(--line);
            background: #fff;
            color: var(--accent);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            flex: 0 0 30px;
        }
        .et-expand i { transition: transform .2s ease; }
        .et-node.open > .et-node-row .et-expand i { transform: rotate(90deg); }
        .et-kids { display: none; padding-left: 4px; }
        .et-node.open > .et-kids { display: block; }
        .et-branch {
            margin-left: 0;
            padding-left: 0;
            border-left: 0;
        }
        .et-subhead {
            margin: 8px 0 2px 0;
            font-size: 10px;
            font-weight: 700;
            color: #6b7280;
            letter-spacing: .04em;
            text-transform: uppercase;
        }
        .et-state {
            text-align: center;
            padding: 48px 16px;
            color: var(--muted);
        }
        .et-state i { font-size: 28px; margin-bottom: 10px; color: var(--accent); }
        .et-skel {
            height: 72px;
            background: linear-gradient(90deg, #eceff3 25%, #f7f8fa 50%, #eceff3 75%);
            background-size: 200% 100%;
            animation: shine 1.2s infinite;
            border-radius: 14px;
            margin-bottom: 10px;
        }
        @keyframes shine { 0% { background-position: 200% 0; } 100% { background-position: -200% 0; } }
        .et-sheet-backdrop {
            position: fixed;
            inset: 0;
            background: transparent;
            z-index: 40;
            display: none;
            pointer-events: none;
        }
        .et-sheet {
            position: fixed;
            left: 0; right: 0; bottom: 0;
            background: #fff;
            border-radius: 18px 18px 0 0;
            z-index: 41;
            padding: 16px 16px calc(20px + env(safe-area-inset-bottom, 0px));
            transform: translateY(110%);
            transition: transform .22s ease;
            max-height: 78vh;
            overflow: auto;
            pointer-events: auto;
        }
        .et-sheet.open { transform: translateY(0); }
        .et-sheet-handle {
            width: 40px; height: 4px; border-radius: 4px; background: #d1d5db; margin: 0 auto 12px;
        }
        @media (min-width: 768px) {
            html.has-sheet .et-header,
            html.has-sheet .et-body {
                width: 80%;
                max-width: 80%;
                margin-left: 0;
                margin-right: 0;
                box-sizing: border-box;
            }
            html.has-sheet .et-body.is-tree {
                height: calc(100dvh - 72px);
                max-height: calc(100dvh - 72px);
            }
            .et-sheet {
                left: auto;
                right: 0;
                top: 0;
                bottom: 0;
                width: 20%;
                min-width: 0;
                max-width: none;
                max-height: none;
                height: 100%;
                border-radius: 0;
                border-left: 1px solid var(--line);
                transform: translateX(110%);
                box-shadow: none;
                padding: 14px 12px 20px;
            }
            .et-sheet.open { transform: translateX(0); }
            .et-sheet-handle { display: none; }
            .et-sheet-facts { grid-template-columns: 1fr; }
            .et-sheet-name { font-size: 15px; }
            .et-fact { padding: 8px 10px; }
        }
        .et-sheet-head { display: flex; gap: 12px; align-items: center; }
        .et-sheet-head .et-avatar { width: 56px; height: 56px; flex-basis: 56px; font-size: 18px; }
        .et-sheet-head-text { min-width: 0; flex: 1; }
        .et-sheet-name { font-size: 18px; font-weight: 700; letter-spacing: -0.02em; }
        .et-sheet-facts {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin-top: 16px;
        }
        .et-fact {
            background: #f6f7fb;
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 10px 12px;
        }
        .et-fact span {
            display: block;
            font-size: 10px;
            font-weight: 700;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: .04em;
            margin-bottom: 4px;
        }
        .et-fact strong {
            display: block;
            font-size: 14px;
            font-weight: 700;
            color: var(--text);
            line-height: 1.3;
        }
        .et-perf-card {
            margin-top: 14px;
            background: linear-gradient(180deg, #f8f7ff 0%, #fff 70%);
            border: 1px solid #e4e0fb;
            border-radius: 16px;
            padding: 14px;
        }
        .et-perf-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .et-perf-score {
            font-size: 22px;
            font-weight: 800;
            letter-spacing: -0.03em;
            line-height: 1;
        }
        .et-perf-label { font-size: 12px; color: var(--muted); margin-top: 4px; }
        .et-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
            margin-top: 12px;
        }
        @media (min-width: 768px) {
            .et-stats { grid-template-columns: repeat(5, 1fr); }
        }
        .et-stat {
            text-align: center;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 8px 4px;
        }
        .et-stat b { display: block; font-size: 16px; }
        .et-stat span { font-size: 10px; color: var(--muted); font-weight: 700; text-transform: uppercase; }
        .et-stat.present b { color: #047857; }
        .et-stat.leave b { color: #1d4ed8; }
        .et-stat.half b { color: #6d28d9; }
        .et-stat.late b { color: #b45309; }
        .et-stat.absent b { color: #b91c1c; }
        .et-perf-toggle {
            width: 100%;
            margin-top: 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            border: 1px solid var(--line);
            background: #fff;
            border-radius: 12px;
            padding: 10px 12px;
            font-size: 13px;
            font-weight: 700;
            color: var(--text);
            cursor: pointer;
        }
        .et-perf-toggle i { color: var(--muted); transition: transform .2s ease; }
        .et-perf-details.open .et-perf-toggle i { transform: rotate(180deg); }
        .et-perf-body { display: none; padding-top: 10px; }
        .et-perf-details.open .et-perf-body { display: block; }
        .et-basis { width: 100%; border-collapse: collapse; font-size: 12px; }
        .et-basis th, .et-basis td { text-align: left; padding: 8px 6px; border-bottom: 1px solid var(--line); }
        .et-basis th { font-size: 10px; color: var(--muted); text-transform: uppercase; letter-spacing: .04em; }
        .et-basis td:nth-child(2), .et-basis td:nth-child(3), .et-basis td:nth-child(4),
        .et-basis th:nth-child(2), .et-basis th:nth-child(3), .et-basis th:nth-child(4) { text-align: right; }
        .et-basis tr.zero td { color: #9ca3af; }
        .et-date-list {
            display: flex; flex-wrap: wrap; gap: 4px; margin-top: 6px;
        }
        .et-date-chip {
            display: inline-block; font-size: 10px; font-weight: 700; color: #b91c1c;
            background: #fee2e2; border-radius: 999px; padding: 2px 7px; white-space: nowrap;
        }
        .et-absent-dates { margin-top: 10px; }
        .et-absent-dates .et-perf-label { margin-bottom: 6px; }
        .hidden { display: none !important; }

        .hidden { display: none !important; }

        .ot-tree, .ot-branch {
            display: flex;
            justify-content: center;
            padding-top: 16px;
            position: relative;
            list-style: none;
            margin: 0;
            padding-left: 0;
        }
        .ot-tree li, .ot-branch li { list-style: none; }
        .ot-tree { padding-top: 0; }
        .ot-branch.ot-collapsed { display: none !important; }
        .ot-tree > li > .ot-branch.ot-leaves {
            display: flex;
            flex-wrap: nowrap !important;
            justify-content: center;
            align-items: flex-start !important;
            gap: 0;
            max-width: none;
            padding: 36px 12px 16px;
        }
        .ot-leaves > li {
            padding: 36px 6px 0;
            flex: 0 0 auto;
            align-items: center;
            width: auto;
        }
        .ot-leaves > li {
            padding: 36px 8px 0;
            flex: 0 0 auto;
            align-items: center;
            width: auto;
        }
        .ot-tree li {
            display: flex;
            flex-direction: column;
            align-items: center;
            position: relative;
            padding: 0 5px;
        }
        .ot-branch::before {
            content: "";
            position: absolute;
            top: 0;
            left: 50%;
            border-left: 2px solid #c5c9d4;
            height: 16px;
        }
        .ot-tree > li > .ot-branch::before { height: 20px; }
        .ot-branch > li::before,
        .ot-branch > li::after {
            content: "";
            position: absolute;
            top: 0;
            right: 50%;
            border-top: 2px solid #c5c9d4;
            width: 50%;
            height: 16px;
        }
        .ot-branch > li::after {
            right: auto;
            left: 50%;
            border-left: 2px solid #c5c9d4;
        }
        .ot-branch > li:only-child::before,
        .ot-branch > li:only-child::after {
            display: none;
        }
        .ot-branch > li:first-child::before,
        .ot-branch > li:last-child::after {
            border: 0 none;
        }
        .ot-branch > li:last-child::before {
            border-right: 2px solid #c5c9d4;
            border-radius: 0 6px 0 0;
        }
        .ot-branch > li:first-child::after {
            border-radius: 6px 0 0 0;
        }
        .ot-branch.ot-v {
            display: flex !important;
            flex-direction: column;
            justify-content: flex-start;
            align-items: stretch;
            padding: 6px 0 0 14px;
            margin: 0;
            width: 100%;
            box-sizing: border-box;
        }
        .ot-branch.ot-collapsed,
        .ot-branch.ot-v.ot-collapsed,
        .ot-branch.ot-leaves.ot-collapsed {
            display: none !important;
        }
        .ot-branch.ot-v::before { display: none; }
        .ot-branch.ot-v > li {
            display: flex !important;
            flex-direction: column;
            align-items: stretch !important;
            width: 100%;
            padding: 4px 0 4px 16px;
            box-sizing: border-box;
        }
        .ot-branch.ot-v > li::before,
        .ot-branch.ot-v > li::after,
        .ot-branch.ot-v > li:first-child::before,
        .ot-branch.ot-v > li:first-child::after,
        .ot-branch.ot-v > li:last-child::before,
        .ot-branch.ot-v > li:last-child::after,
        .ot-branch.ot-v > li:only-child::before,
        .ot-branch.ot-v > li:only-child::after {
            display: block !important;
            border: 0 none !important;
            border-radius: 0 !important;
            background: #c5c9d4;
        }
        .ot-branch.ot-v > li::before,
        .ot-branch.ot-v > li:first-child::before,
        .ot-branch.ot-v > li:last-child::before,
        .ot-branch.ot-v > li:only-child::before {
            left: 0;
            right: auto;
            top: 0;
            bottom: 0;
            width: 2px;
            height: auto !important;
        }
        .ot-branch.ot-v > li::after,
        .ot-branch.ot-v > li:first-child::after,
        .ot-branch.ot-v > li:last-child::after,
        .ot-branch.ot-v > li:only-child::after {
            left: 0;
            right: auto;
            top: 28px;
            width: 12px;
            height: 2px !important;
            border-left: 0 !important;
        }
        .ot-branch.ot-v > li:last-child::before {
            bottom: auto;
            height: 28px !important;
        }
        .ot-v .tv-row {
            width: 100%;
            align-items: center;
        }
        .ot-v .tv-box {
            width: 100%;
            min-width: 0;
            max-width: none;
            height: auto;
            min-height: 64px;
            max-height: none;
            box-sizing: border-box;
        }
        .ot-v .et-name {
            white-space: normal;
        }
        .tv-company {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: linear-gradient(145deg, #1f2937 0%, #111827 70%);
            color: #fff;
            border-radius: 16px;
            padding: 10px 16px 10px 10px;
            position: relative;
            z-index: 1;
            box-shadow: 0 10px 24px rgba(17,24,39,.22);
        }
        .tv-company img {
            width: 40px; height: 40px; border-radius: 50%; background: #fff; object-fit: cover;
            box-shadow: 0 0 0 3px rgba(255,255,255,.25);
        }
        .tv-company strong { font-size: 14px; display: block; line-height: 1.2; letter-spacing: -0.02em; }
        .tv-company small {
            display: inline-block; font-size: 10px; opacity: .9; font-weight: 700;
            letter-spacing: .08em; text-transform: uppercase;
            background: rgba(255,255,255,.12);
            border-radius: 999px;
            padding: 2px 8px;
            margin-top: 3px;
        }
        .tv-row {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
            position: relative;
            z-index: 1;
        }
        .tv-box {
            display: flex;
            align-items: center;
            gap: 8px;
            width: 168px;
            min-width: 168px;
            max-width: 168px;
            height: 70px;
            min-height: 70px;
            max-height: 70px;
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            padding: 8px 10px;
            box-shadow: 0 8px 20px rgba(17,24,39,.06);
            overflow: hidden;
            box-sizing: border-box;
        }
        .tv-box.dept {
            background: linear-gradient(180deg, #ffffff 0%, #f5f3ff 100%);
            border-color: #ddd6fe;
            min-width: 168px;
        }
        .tv-box.head { background: #f5f3ff; border-color: #c4b5fd; }
        .tv-box.lead {
            background: linear-gradient(180deg, #fff 0%, #fffbeb 100%);
            border-color: #fde68a;
        }
        .tv-box .et-avatar {
            width: 46px; height: 46px; flex-basis: 46px; flex: 0 0 46px; font-size: 12px;
            box-shadow: 0 0 0 2px #fff, 0 0 0 3px #ddd6fe;
        }
        .tv-box .et-name { font-size: 12px; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .tv-box .et-desig { font-size: 10px; color: #6b7280; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .tv-box .et-id { display: none; }
        .tv-box .et-side { display: none; }
        .tv-tog {
            width: 26px; height: 18px; flex: 0 0 18px;
            border: 0; border-radius: 999px; background: #eceafc;
            color: var(--accent);
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 10px;
        }
        .tv-tog.open { background: var(--accent); color: #fff; }
        .tv-tog.open i { transform: rotate(180deg); }
        .tv-tog i { transition: transform .15s ease; }
        .tv-count {
            font-size: 10px; font-weight: 800; color: #fff;
            background: var(--accent);
            border-radius: 999px; padding: 2px 7px;
            min-width: 22px; text-align: center;
        }
        .ot-leaves > li::before,
        .ot-leaves > li::after,
        .ot-leaves > li:first-child::before,
        .ot-leaves > li:first-child::after,
        .ot-leaves > li:last-child::before,
        .ot-leaves > li:last-child::after,
        .ot-leaves > li:only-child::before,
        .ot-leaves > li:only-child::after {
            content: "";
            position: absolute;
            top: 0;
            display: block !important;
            background: none !important;
            width: 50% !important;
            height: 36px !important;
            border: 0 none !important;
            transform: none;
        }
        .ot-leaves > li::before,
        .ot-leaves > li:first-child::before,
        .ot-leaves > li:last-child::before,
        .ot-leaves > li:only-child::before {
            right: 50%;
            left: auto;
            border-top: 2px solid #a78bfa !important;
        }
        .ot-leaves > li::after,
        .ot-leaves > li:first-child::after,
        .ot-leaves > li:last-child::after,
        .ot-leaves > li:only-child::after {
            right: auto;
            left: 50%;
            border-top: 2px solid #a78bfa !important;
            border-left: 2px solid #a78bfa !important;
        }
        .ot-leaves > li:first-child::before,
        .ot-leaves > li:only-child::before {
            border-top: 0 none !important;
        }
        .ot-leaves > li:last-child::after,
        .ot-leaves > li:only-child::after {
            border-top: 0 none !important;
        }
        .ot-leaves > li:only-child::after {
            border-left: 2px solid #a78bfa !important;
        }
        .ot-leaves::before {
            top: 0;
            height: 36px;
            border-left: 2px solid #a78bfa;
        }

        @media (max-width: 480px) {
            .et-header { padding: 2px 6px 4px; }
            .et-filter { max-width: 104px; min-width: 88px; font-size: 12px; padding: 6px 22px 6px 8px; }
            .et-search { font-size: 13px; min-height: 38px; }
            .et-refresh { width: 36px; height: 36px; flex-basis: 36px; }
            .et-views button { width: 32px; height: 36px; }
            .et-meta { font-size: 11px; }
        }
    </style>
</head>
<body>
    <header class="et-header">
        <div class="et-search-row">
            <div class="et-search-wrap">
                <i class="fas fa-search"></i>
                <input class="et-search" id="etSearch" type="search" placeholder="Search…" inputmode="search" autocomplete="off">
            </div>
            <select class="et-filter" id="etDept" aria-label="Department">
                <option value="">All Depts</option>
            </select>
            <div class="et-exp" id="etExpand">
                <button type="button" id="etExpandAll">Expand</button>
                <button type="button" id="etCollapseAll">Collapse</button>
            </div>
            <div class="et-views" id="etViews">
                <button type="button" data-view="list" aria-label="List view"><i class="fas fa-list"></i></button>
                <button type="button" data-view="tree" class="on" aria-label="Tree view"><i class="fas fa-sitemap"></i></button>
            </div>
            <button type="button" class="et-refresh" id="etRefresh" aria-label="Refresh">
                <i class="fas fa-rotate-right"></i>
            </button>
        </div>
        <div class="et-meta" id="etMeta"></div>
    </header>

    <main class="et-body" id="etBody">
        <div class="et-skel"></div>
        <div class="et-skel"></div>
        <div class="et-skel"></div>
    </main>

    <div class="et-sheet-backdrop" id="etBackdrop"></div>
    <aside class="et-sheet" id="etSheet" role="dialog" aria-modal="true">
        <div class="et-sheet-handle"></div>
        <div id="etSheetContent"></div>
    </aside>

    <script>
        (function () {
            var DATA_URL = @json($dataUrl);
            var COMPANY_LOGO = @json($companyLogo ?? config('organogram.base_url') . '/images/ceo-shoaib-elahi.png');
            var COMPANY_NAME = 'Shoaib Elahi';
            var COMPANY_TITLE = 'CEO';
            var treeData = null;
            var expandedDepts = {};
            var expandedEmps = {};
            var expandedCompany = true;
            var searchTimer = null;
            var viewMode = 'tree';

            var bodyEl = document.getElementById('etBody');
            var deptEl = document.getElementById('etDept');
            var searchEl = document.getElementById('etSearch');
            var metaEl = document.getElementById('etMeta');
            var sheet = document.getElementById('etSheet');
            var backdrop = document.getElementById('etBackdrop');

            function initials(name) {
                return String(name || '')
                    .split(/\s+/).filter(Boolean).slice(0, 2)
                    .map(function (p) { return p.charAt(0).toUpperCase(); })
                    .join('') || '?';
            }

            function perfClass(score) {
                if (score >= 90) return 'good';
                if (score >= 75) return 'ok';
                if (score >= 60) return 'mid';
                return 'bad';
            }
            function perfBadge(emp) {
                if (!emp || !emp.performance || emp.performance.score == null) return '';
                var s = Number(emp.performance.score);
                var pts = '';
                if (emp.performance.points != null && emp.performance.points_max != null) {
                    pts = '<span class="et-perf-pts">' + emp.performance.points + '/' + emp.performance.points_max + ' pts</span>';
                }
                return '<span class="et-perf-wrap"><span class="et-perf ' + perfClass(s) + '">' + Math.round(s) + '%</span>' + pts + '</span>';
            }

            function avatarHtml(emp) {
                if (emp && emp.avatar) {
                    return '<span class="et-avatar"><img src="' + escapeAttr(emp.avatar) + '" alt="" onerror="this.onerror=null;this.removeAttribute(\'src\');this.parentNode.classList.add(\'et-avatar-fallback\')"></span>';
                }
                return '<span class="et-avatar et-avatar-fallback"></span>';
            }

            function escapeHtml(s) {
                return String(s == null ? '' : s)
                    .replace(/&/g, '&amp;').replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
            }
            function escapeAttr(s) { return escapeHtml(s); }

            function fmtDate(s) {
                if (!s) return '—';
                var d = new Date(s + 'T00:00:00');
                if (isNaN(d.getTime())) return String(s);
                var months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
                return d.getDate() + ' ' + months[d.getMonth()] + ' ' + d.getFullYear();
            }
            function formatMoney(n) {
                var num = Number(n);
                if (isNaN(num)) return '—';
                return 'Rs ' + num.toLocaleString('en-PK', { maximumFractionDigits: 0 });
            }

            function displayDeptName(name) {
                var s = String(name == null ? '' : name).trim();
                s = s.replace(/^\s*biztekapps\b[\s\-–—:]*/i, '').trim();
                return s || String(name || '');
            }

            function budgetBadge(d) {
                var spent = d.spent == null ? 0 : d.spent;
                return '<span class="et-budget">Spend ' + escapeHtml(formatMoney(spent)) + '</span>';
            }

            function haystack(emp, deptName) {
                return [
                    emp.name, emp.emp_id, emp.employe_id, emp.designation, deptName, String(emp.id)
                ].join(' ').toLowerCase();
            }

            function collectMatches(nodes, q, deptName, path, out) {
                (nodes || []).forEach(function (n) {
                    var next = path.concat([n.id]);
                    if (!q || haystack(n, deptName).indexOf(q) !== -1) {
                        out.push({ emp: n, path: next, deptName: deptName });
                    }
                    collectMatches(n.children || [], q, deptName, next, out);
                });
            }

            function nodeMatches(node, q, deptName) {
                if (!q) return true;
                if (haystack(node, deptName).indexOf(q) !== -1) return true;
                return (node.children || []).some(function (c) { return nodeMatches(c, q, deptName); });
            }

            function renderNode(emp, deptName, q, level) {
                var kids = (emp.children || []).filter(function (c) {
                    return !q || nodeMatches(c, q, deptName);
                });
                var hasKids = kids.length > 0;
                var open = !!expandedEmps[emp.id] || (q && nodeMatches(emp, q, deptName) && haystack(emp, deptName).indexOf(q) === -1);
                if (q && haystack(emp, deptName).indexOf(q) !== -1) {
                    open = open || hasKids;
                }
                var match = q && haystack(emp, deptName).indexOf(q) !== -1;
                var html = '<div class="et-node level-' + level + (open ? ' open' : '') + '" data-emp="' + emp.id + '">';
                html += '<div class="et-node-row">';
                html += '<div class="et-gutter"></div>';
                html += '<div class="et-card' + (match ? ' match' : '') + '" data-open="' + emp.id + '">';
                html += avatarHtml(emp);
                html += '<div class="et-info">';
                html += '<div class="et-name">' + escapeHtml(emp.name) + '</div>';
                html += '<div class="et-desig">' + escapeHtml(emp.designation || '') + '</div>';
                if (emp.emp_id) html += '<div class="et-id">' + escapeHtml(emp.emp_id) + '</div>';
                html += '</div><div class="et-side">';
                html += perfBadge(emp);
                if (emp.reports_count > 0) {
                    html += '<span class="et-reports">' + emp.reports_count + ' report' + (emp.reports_count === 1 ? '' : 's') + '</span>';
                }
                if (hasKids) {
                    html += '<button type="button" class="et-expand" data-toggle="' + emp.id + '" aria-label="Expand"><i class="fas fa-chevron-right"></i></button>';
                }
                html += '</div></div></div>';
                if (hasKids) {
                    html += '<div class="et-kids">';
                    kids.forEach(function (c) { html += renderNode(c, deptName, q, level + 1); });
                    html += '</div>';
                }
                html += '</div>';
                return html;
            }

            /* ---- Helper: render a single employee card as an et-node ---- */
            function empCard(emp, level, isLead, hasChildren, isOpen, q, deptName) {
                var match = q && haystack(emp, deptName).indexOf(q) !== -1;
                var h = '<div class="et-node level-' + level + (isOpen ? ' open' : '') + '" data-emp="' + emp.id + '">';
                h += '<div class="et-node-row">';
                h += '<div class="et-gutter"></div>';
                h += '<div class="et-card' + (match ? ' match' : '') + (isLead ? ' et-card-lead' : '') + '" data-open="' + emp.id + '">';
                h += avatarHtml(emp);
                h += '<div class="et-info">';
                h += '<div class="et-name">' + escapeHtml(emp.name);
                if (isLead) h += ' <span style="color:#f59e0b;font-size:10px;font-weight:700;">★ Lead</span>';
                h += '</div>';
                h += '<div class="et-desig">' + escapeHtml(emp.designation || '') + '</div>';
                if (emp.emp_id) h += '<div class="et-id">' + escapeHtml(emp.emp_id) + '</div>';
                h += '</div><div class="et-side">';
                h += perfBadge(emp);
                if (emp.reports_count > 0) {
                    h += '<span class="et-reports">' + emp.reports_count + ' report' + (emp.reports_count === 1 ? '' : 's') + '</span>';
                }
                if (hasChildren) {
                    h += '<button type="button" class="et-expand" data-toggle="' + emp.id + '" aria-label="Expand"><i class="fas fa-chevron-right"></i></button>';
                }
                h += '</div></div></div>';
                return h;
            }

            function empMatches(emp, q, deptName) {
                return !q || haystack(emp, deptName).indexOf(q) !== -1;
            }

            function renderSubDepartment(sub, d, q) {
                var tlEmp = sub.team_lead
                    ? (sub.employees || []).find(function (e) { return e.id === sub.team_lead.id; })
                    : null;
                var members = (sub.employees || []).filter(function (e) { return !tlEmp || e.id !== tlEmp.id; });
                var matchedMembers = members.filter(function (e) { return empMatches(e, q, d.name); });
                var leadMatches = tlEmp && empMatches(tlEmp, q, d.name);
                var subNameHit = q && String(sub.name || '').toLowerCase().indexOf(q) !== -1;
                if (q && !leadMatches && matchedMembers.length === 0 && !subNameHit) return '';

                var subKey = 'sub-' + d.id + '-' + sub.id;
                var hasKids = members.length > 0;
                var subOpen = !!expandedEmps[subKey] || !!q;
                var html = '<div class="et-subhead">' + escapeHtml(sub.name) + '</div>';

                if (tlEmp) {
                    html += '<div class="et-node level-1' + (subOpen ? ' open' : '') + '" data-emp="' + subKey + '">';
                    html += '<div class="et-node-row">';
                    html += '<div class="et-gutter"></div>';
                    html += '<div class="et-card et-card-lead" data-open="' + tlEmp.id + '">';
                    html += avatarHtml(tlEmp);
                    html += '<div class="et-info">';
                    html += '<div class="et-name">' + escapeHtml(tlEmp.name) + ' <span style="color:#f59e0b;font-size:10px;font-weight:700;">★ Lead</span></div>';
                    html += '<div class="et-desig">' + escapeHtml(tlEmp.designation || '') + '</div>';
                    if (tlEmp.emp_id) html += '<div class="et-id">' + escapeHtml(tlEmp.emp_id) + '</div>';
                    html += '</div><div class="et-side">';
                    html += perfBadge(tlEmp);
                    if (hasKids) {
                        html += '<span class="et-reports">' + members.length + ' employee' + (members.length === 1 ? '' : 's') + '</span>';
                        html += '<button type="button" class="et-expand" data-toggle="' + subKey + '" aria-label="Expand"><i class="fas fa-chevron-right"></i></button>';
                    }
                    html += '</div></div></div>';
                    if (hasKids) {
                        html += '<div class="et-kids">';
                        (q ? matchedMembers : members).forEach(function (emp) {
                            html += empCard(emp, 2, false, false, false, q, d.name) + '</div>';
                        });
                        html += '</div>';
                    }
                    html += '</div>';
                } else {
                    (q ? matchedMembers : members).forEach(function (emp) {
                        html += empCard(emp, 1, false, false, false, q, d.name) + '</div>';
                    });
                }
                return html;
            }

            function tvEmpBox(emp, kind, tagHtml) {
                var h = '<div class="tv-box' + (kind ? ' ' + kind : '') + '" data-open="' + emp.id + '">';
                h += avatarHtml(emp);
                h += '<div class="et-info"><div class="et-name">' + escapeHtml(emp.name) + (tagHtml || '') + '</div>';
                h += '<div class="et-desig">' + escapeHtml(emp.designation || '') + '</div></div>';
                h += '<div class="et-side">' + perfBadge(emp) + '</div></div>';
                return h;
            }

            function tvLi(inner, childHtml, open, vertical) {
                var cls = 'ot-branch' + (vertical ? ' ot-v' : '') + (open ? '' : ' ot-collapsed');
                return '<li>' + inner + (childHtml ? '<ul class="' + cls + '">' + childHtml + '</ul>' : '') + '</li>';
            }

            function tvToggle(key, hasKids, open) {
                if (!hasKids) return '';
                return '<button type="button" class="tv-tog' + (open ? ' open' : '') + '" data-tv-toggle="' + key + '" aria-label="Expand"><i class="fas fa-chevron-down"></i></button>';
            }

            function tvHierarchyNodes(nodes, deptName, q) {
                var html = '';
                (nodes || []).forEach(function (n) {
                    if (q && !nodeMatches(n, q, deptName)) return;
                    var kids = (n.children || []).filter(function (c) { return !q || nodeMatches(c, q, deptName); });
                    var key = 'n-' + n.id;
                    var open = !!expandedEmps[key] || !!q;
                    var row = '<div class="tv-row">' + tvEmpBox(n, '', '') + tvToggle(key, kids.length > 0, open) + '</div>';
                    html += tvLi(row, (open && kids.length) ? tvHierarchyNodes(kids, deptName, q) : '', open, true);
                });
                return html;
            }

            function collectDeptTeam(d, q) {
                var people = [];
                var seen = {};
                function add(emp) {
                    if (!emp || seen[emp.id]) return;
                    if (d.manager && String(emp.id) === String(d.manager.id)) return;
                    if (q && !empMatches(emp, q, d.name)) return;
                    seen[emp.id] = true;
                    people.push(emp);
                }
                (d.direct_employees || []).forEach(add);
                (d.sub_departments || []).forEach(function (sub) {
                    (sub.employees || []).forEach(add);
                });
                function walk(nodes) {
                    (nodes || []).forEach(function (n) {
                        add(n);
                        walk(n.children);
                    });
                }
                if (!people.length) walk(d.employees || []);
                return people;
            }

            function sumSalaries(list) {
                var t = 0;
                (list || []).forEach(function (emp) {
                    var n = Number(emp && emp.salary);
                    if (!isNaN(n)) t += n;
                });
                return t;
            }

            function peopleLabel(n) {
                var c = Number(n) || 0;
                if (c <= 0) return '';
                return c + ' employee' + (c === 1 ? '' : 's');
            }

            function ogCard(emp, name, title, color, plusKey, plusOpen, hasPlus, amount, teamAmount, peopleCount) {
                var h = '<div class="og-card" style="--c:' + (color || '#0ea5e9') + '"' + (emp && emp.id ? ' data-open="' + emp.id + '"' : '') + '>';
                h += '<div class="og-photo">' + avatarHtml(emp || { name: name, avatar: null }) + '</div>';
                h += '<div class="og-head">' + escapeHtml(name) + '</div>';
                h += '<div class="og-body">' + escapeHtml(title || '');
                var peopleTxt = peopleLabel(peopleCount);
                if (peopleTxt) {
                    h += '<span class="og-people">' + escapeHtml(peopleTxt) + '</span>';
                }
                if (amount != null && amount !== '') {
                    h += '<span class="og-amt">' + (teamAmount != null && teamAmount !== '' ? 'Self ' : '') + escapeHtml(formatMoney(amount)) + '</span>';
                }
                if (teamAmount != null && teamAmount !== '') {
                    h += '<span class="og-amt og-amt-team">Team ' + escapeHtml(formatMoney(teamAmount)) + '</span>';
                }
                h += '</div>';
                if (hasPlus) {
                    h += '<button type="button" class="og-plus' + (plusOpen ? ' open' : '') + '" data-tv-toggle="' + plusKey + '">' + (plusOpen ? '−' : '+') + '</button>';
                }
                h += '</div>';
                return h;
            }

            function ogItem(cardHtml, kidsHtml) {
                return '<div class="og-item">' + cardHtml + (kidsHtml || '') + '</div>';
            }

            function ogKidsWrap(items) {
                if (!items || !items.length) return '';
                var rows = '';
                var i;
                for (i = 0; i < items.length; i += 4) {
                    rows += '<div class="og-kids">' + items.slice(i, i + 4).join('') + '</div>';
                }
                if (items.length <= 4) return rows;
                return '<div class="og-kids-stack">' + rows + '</div>';
            }

            function stCard(emp, name, sub, openAttr) {
                return ogCard(emp, name, sub, '#6366f1', null, false, false);
            }

            function renderOrgTree() {
                var q = (searchEl.value || '').trim().toLowerCase();
                var deptFilter = deptEl.value;
                var mgrHtml = '';
                var di = 0;
                var companySpent = 0;
                (treeData.departments || []).forEach(function (d) {
                    if (deptFilter && String(d.id) !== String(deptFilter)) return;
                    var deptHit = !q || String(d.name || '').toLowerCase().indexOf(q) !== -1;
                    if (d.manager && empMatches(d.manager, q, d.name)) deptHit = true;
                    var team = collectDeptTeam(d, q);
                    var hasSubs = d.sub_departments && d.sub_departments.length > 0;
                    var hasDirect = d.direct_employees && d.direct_employees.length > 0;
                    if (team.length || hasSubs || hasDirect) deptHit = true;
                    if (q && !deptHit) return;
                    companySpent += Number(d.spent) || 0;
                    var color = mapDeptColor(di++);
                    var open = expandedDepts[d.id] === true;
                    var headName = (d.manager && d.manager.name) ? d.manager.name : displayDeptName(d.name);
                    var managerTeamCount = collectDeptTeam(d, '').length;
                    var hasKids = hasSubs || hasDirect || team.length > 0;
                    var kidsHtml = '';
                    if (open) {
                        var usedOrg = false;
                        var kidItems = [];
                        (d.direct_employees || []).forEach(function (emp) {
                            if (q && !empMatches(emp, q, d.name)) return;
                            usedOrg = true;
                            kidItems.push(ogItem(ogCard(emp, emp.name, emp.designation || '', color, null, false, false, emp.salary), ''));
                        });
                        (d.sub_departments || []).forEach(function (sub) {
                            var tlEmp = sub.team_lead
                                ? (sub.employees || []).find(function (e) { return e.id === sub.team_lead.id; })
                                : null;
                            var allMembers = (sub.employees || []).filter(function (e) {
                                return !tlEmp || String(e.id) !== String(tlEmp.id);
                            });
                            var members = allMembers;
                            if (q) {
                                members = allMembers.filter(function (e) { return empMatches(e, q, d.name); });
                                if (tlEmp && !empMatches(tlEmp, q, d.name) && !members.length && String(sub.name || '').toLowerCase().indexOf(q) === -1) return;
                            }
                            usedOrg = true;
                            var sKey = 'sub-' + d.id + '-' + sub.id;
                            var sOpen = !!expandedEmps[sKey];
                            var subName = displayDeptName(sub.name);
                            var memberItems = [];
                            if (sOpen && members.length) {
                                members.forEach(function (emp) {
                                    memberItems.push(ogItem(ogCard(emp, emp.name, emp.designation || '', color, null, false, false, emp.salary), ''));
                                });
                            }
                            var teamSal = allMembers.length ? sumSalaries(allMembers) : null;
                            var leadHasKids = allMembers.length > 0;
                            var leadCard = tlEmp
                                ? ogCard(tlEmp, tlEmp.name, tlEmp.designation || subName, color, leadHasKids ? sKey : null, sOpen, leadHasKids, tlEmp.salary, teamSal, allMembers.length)
                                : ogCard(null, subName, 'Team', color, leadHasKids ? sKey : null, sOpen, leadHasKids, null, teamSal, allMembers.length);
                            kidItems.push(ogItem(leadCard, ogKidsWrap(memberItems)));
                        });
                        if (!usedOrg) {
                            team.forEach(function (emp) {
                                kidItems.push(ogItem(ogCard(emp, emp.name, emp.designation || '', color, null, false, false, emp.salary), ''));
                            });
                        }
                        kidsHtml = ogKidsWrap(kidItems);
                    }
                    mgrHtml += ogItem(
                        ogCard(d.manager, headName, displayDeptName(d.name), color, hasKids ? 'd-' + d.id : null, open, hasKids, d.spent, null, managerTeamCount),
                        kidsHtml
                    );
                });

                var html = '<div class="og-wrap"><div class="og">';
                html += ogCard({ name: COMPANY_NAME, avatar: COMPANY_LOGO }, COMPANY_NAME, COMPANY_TITLE, '#0ea5e9', null, false, false, companySpent || null, null, treeData.total_employees);
                html += mgrHtml ? '<div class="og-kids">' + mgrHtml + '</div>' : '<div class="et-state"><p>No employees match your search.</p></div>';
                html += '</div></div>';
                bodyEl.innerHTML = html;
                var pr = treeData.performance_range;
                var extra = pr && pr.from && pr.to ? ' · Performance last 3 months' : '';
                metaEl.textContent = (treeData.total_employees || 0) + ' employees · ' + (treeData.department_list || []).length + ' departments' + extra;
            }

            function mapDeptColor(i) {
                var c = ['#16a34a', '#ea580c', '#7c3aed', '#dc2626', '#0284c7', '#db2777', '#0f766e', '#ca8a04'];
                return c[i % c.length];
            }


            function render() {
                if (!treeData) return;
                if (viewMode === 'map') viewMode = 'tree';
                bodyEl.style.height = '';
                document.documentElement.classList.toggle('tree-view', viewMode === 'tree');
                bodyEl.className = 'et-body' + (viewMode === 'tree' ? ' is-tree' : '');
                if (viewMode === 'tree') {
                    renderOrgTree();
                    return;
                }
                var q = (searchEl.value || '').trim().toLowerCase();
                var deptFilter = deptEl.value;
                var depts = treeData.departments || [];
                var html = '';
                var visible = 0;

                depts.forEach(function (d) {
                    if (deptFilter && String(d.id) !== String(deptFilter)) return;

                    var hasSubs = d.sub_departments && d.sub_departments.length > 0;
                    var directEmps = d.direct_employees || [];
                    var useOrgLayout = !!(d.manager || hasSubs || directEmps.length);
                    var hasAnyMatch = false;
                    var bodyHtml = '';

                    if (useOrgLayout) {
                        var matchedDirect = directEmps.filter(function (emp) { return empMatches(emp, q, d.name); });
                        if (!q || matchedDirect.length > 0) {
                            if (matchedDirect.length > 0) hasAnyMatch = true;
                            (q ? matchedDirect : directEmps).forEach(function (emp) {
                                bodyHtml += empCard(emp, 1, false, false, false, q, d.name) + '</div>';
                            });
                        }

                        if (hasSubs) {
                            d.sub_departments.forEach(function (sub) {
                                var block = renderSubDepartment(sub, d, q);
                                if (block) {
                                    hasAnyMatch = true;
                                    bodyHtml += block;
                                }
                            });
                        }

                        if (d.manager && empMatches(d.manager, q, d.name)) {
                            hasAnyMatch = true;
                        }
                    } else {
                        var shown = (d.employees || []).filter(function (n) { return nodeMatches(n, q, d.name); });
                        if (q && shown.length === 0) return;
                        hasAnyMatch = true;
                        shown.forEach(function (n) { bodyHtml += renderNode(n, d.name, q, 0); });
                    }

                    if (q && !hasAnyMatch) return;

                    visible++;
                    var forceOpen = !!q || !!expandedDepts[d.id] || !!deptFilter;
                    if (!q && expandedDepts[d.id] === undefined && visible === 1 && !deptFilter) {
                        forceOpen = false;
                    }

                    html += '<section class="et-dept' + (forceOpen ? ' open' : '') + '" data-dept="' + d.id + '">';
                    html += '<button type="button" class="et-dept-head" data-dept-toggle="' + d.id + '">';
                    html += avatarHtml(d.manager || { name: displayDeptName(d.name), avatar: null });
                    html += '<span class="et-dept-titlewrap"><span class="et-dept-name">' + escapeHtml((d.manager && d.manager.name) ? d.manager.name : displayDeptName(d.name)) + '</span>';
                    if (d.manager && d.manager.name) html += '<span class="et-desig">(' + escapeHtml(displayDeptName(d.name)) + ')</span>';
                    html += budgetBadge(d) + '</span>';
                    html += '<span class="et-count">' + d.count + '</span>';
                    html += '<i class="fas fa-chevron-down chev"></i></button>';
                    html += '<div class="et-dept-body">';

                    if (useOrgLayout && d.manager) {
                        html += '<div class="et-node level-0" data-emp="' + d.manager.id + '">';
                        html += '<div class="et-node-row"><div class="et-gutter"></div>';
                        html += '<div class="et-card et-card-head" data-open="' + d.manager.id + '">';
                        html += avatarHtml(d.manager);
                        html += '<div class="et-info">';
                        html += '<div class="et-name">' + escapeHtml(d.manager.name) + ' <span style="color:#6366f1;font-size:10px;font-weight:700;">◆ Head</span></div>';
                        if (d.manager.designation) html += '<div class="et-desig">' + escapeHtml(d.manager.designation) + '</div>';
                        if (d.manager.emp_id) html += '<div class="et-id">' + escapeHtml(d.manager.emp_id) + '</div>';
                        html += '</div><div class="et-side">' + perfBadge(d.manager);
                        var mgrTeam = collectDeptTeam(d, '').length;
                        if (mgrTeam > 0) {
                            html += '<span class="et-reports">' + mgrTeam + ' employee' + (mgrTeam === 1 ? '' : 's') + '</span>';
                        }
                        html += '</div></div></div></div>';
                        html += '<div class="et-branch">';
                        html += bodyHtml || '<div class="et-state"><p>No other employees in this department.</p></div>';
                        html += '</div>';
                    } else {
                        html += bodyHtml || '<div class="et-state"><p>No employees in this department.</p></div>';
                    }

                    html += '</div></section>';
                });

                if (!html) {
                    html = '<div class="et-state"><i class="fas fa-user-slash"></i><p>No employees match your search.</p></div>';
                    bodyEl.innerHTML = html;
                } else {
                    var company = '<div class="et-company">';
                    company += '<div class="et-company-card">';
                    company += '<img class="et-company-logo" src="' + escapeAttr(COMPANY_LOGO) + '" alt="' + escapeAttr(COMPANY_NAME) + '">';
                    company += '<div><div class="et-company-name">' + escapeHtml(COMPANY_NAME) + '</div>';
                    company += '<div class="et-company-sub">' + escapeHtml(COMPANY_TITLE) + '</div></div></div>';
                    company += '<div class="et-company-branch">' + html + '</div></div>';
                    bodyEl.innerHTML = company;
                }
                var pr = treeData.performance_range;
                var extra = pr && pr.from && pr.to ? ' · Performance last 3 months' : '';
                metaEl.textContent = (treeData.total_employees || 0) + ' employees · ' + (treeData.department_list || []).length + ' departments' + extra;
            }

            function fillDeptFilter() {
                var current = deptEl.value;
                var opts = '<option value="">All Depts</option>';
                (treeData.department_list || []).forEach(function (d) {
                    opts += '<option value="' + d.id + '"' + (String(current) === String(d.id) ? ' selected' : '') + '>' + escapeHtml(displayDeptName(d.name)) + '</option>';
                });
                deptEl.innerHTML = opts;
            }

            function showState(icon, title, sub) {
                bodyEl.innerHTML = '<div class="et-state"><i class="fas ' + icon + '"></i><p><strong>' + escapeHtml(title) + '</strong></p><p>' + escapeHtml(sub || '') + '</p></div>';
            }

            function load() {
                bodyEl.innerHTML = '<div class="et-skel"></div><div class="et-skel"></div><div class="et-skel"></div>';
                fetch(DATA_URL, {
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                })
                    .then(function (r) {
                        return r.text().then(function (text) {
                            var json = null;
                            try { json = JSON.parse(text); } catch (e) {
                                throw new Error('Data is not JSON');
                            }
                            if (!r.ok || !json || !json.success) {
                                throw new Error((json && json.message) || ('HTTP ' + r.status));
                            }
                            return json;
                        });
                    })
                    .then(function (json) {
                        treeData = json.data;
                        if (!treeData || !treeData.departments || !treeData.departments.length) {
                            showState('fa-sitemap', 'No employees found', 'There are no active employees to display.');
                            fillDeptFilter();
                            return;
                        }
                        fillDeptFilter();
                        render();
                    })
                    .catch(function (err) {
                        showState('fa-triangle-exclamation', 'Could not load Employee Tree', (err && err.message) ? String(err.message) : 'Tap refresh.');
                    });
            }

            function findEmployee(id, nodes) {
                nodes = nodes || [];
                for (var i = 0; i < nodes.length; i++) {
                    if (String(nodes[i].id) === String(id)) return nodes[i];
                    var found = findEmployee(id, nodes[i].children || []);
                    if (found) return found;
                }
                return null;
            }

            function findAnywhere(id) {
                var depts = (treeData && treeData.departments) || [];
                for (var i = 0; i < depts.length; i++) {
                    var d = depts[i];
                    if (d.manager && String(d.manager.id) === String(id)) {
                        return Object.assign({ department: d.name }, d.manager);
                    }
                    var found = findEmployee(id, d.direct_employees || []);
                    if (found) return Object.assign({ department: d.name }, found);
                    (d.sub_departments || []).forEach(function (sub) {
                        if (found) return;
                        found = findEmployee(id, sub.employees || []);
                    });
                    if (found) return Object.assign({ department: d.name }, found);
                    found = findEmployee(id, d.employees || []);
                    if (found) return Object.assign({ department: d.name }, found);
                }
                return null;
            }

            var openSheetEmpId = null;

            var sheetJustOpened = false;

            function openSheet(emp) {
                if (!emp) return;
                sheetJustOpened = true;
                setTimeout(function () { sheetJustOpened = false; }, 80);
                var tenureText = emp.tenure
                    ? escapeHtml(emp.tenure) + (emp.joining_date ? ' <span style="font-weight:500;color:var(--muted)">(since ' + escapeHtml(emp.joining_date) + ')</span>' : '')
                    : '—';
                var salaryText = emp.salary == null ? '—' : escapeHtml(formatMoney(emp.salary));
                var p = emp.performance || {};
                var score = p.score == null ? null : Number(p.score);
                var barColor = score == null ? '#9ca3af' : (score >= 90 ? '#10b981' : score >= 75 ? '#3b82f6' : score >= 60 ? '#f59e0b' : '#ef4444');
                var html = '<div class="et-sheet-head">' + avatarHtml(emp) + '<div class="et-sheet-head-text">';
                html += '<div class="et-sheet-name">' + escapeHtml(emp.name) + '</div>';
                html += '<div class="et-desig">' + escapeHtml(emp.designation || 'No designation') + '</div>';
                html += '</div></div>';
                html += '<div class="et-sheet-facts">';
                html += '<div class="et-fact"><span>Designation</span><strong>' + escapeHtml(emp.designation || '—') + '</strong></div>';
                html += '<div class="et-fact"><span>Time in company</span><strong>' + tenureText + '</strong></div>';
                html += '<div class="et-fact"><span>Salary</span><strong>' + salaryText + '</strong></div>';
                html += '<div class="et-fact"><span>Employee ID</span><strong>' + escapeHtml(emp.emp_id || '—') + '</strong></div>';
                html += '<div class="et-fact"><span>Department</span><strong>' + escapeHtml(displayDeptName(emp.department || '—')) + '</strong></div>';
                html += '<div class="et-fact"><span>Direct reports</span><strong>' + escapeHtml(String(emp.reports_count || 0)) + '</strong></div>';
                html += '</div>';
                html += '<div class="et-perf-card">';
                if (score == null) {
                    html += '<div class="et-perf-label">No performance data</div>';
                } else {
                    html += '<div class="et-perf-top"><div>';
                    html += '<div class="et-perf-score" style="color:' + barColor + '">' + escapeHtml(String(score)) + '%</div>';
                    html += '<div class="et-perf-label">' + escapeHtml(p.label || '') + ' · ' + escapeHtml(String(p.points)) + '/' + escapeHtml(String(p.points_max)) + ' pts</div>';
                    html += '</div><span class="et-perf ' + perfClass(score) + '">' + Math.round(score) + '%</span></div>';
                    html += '<div class="et-perf-bar"><span style="width:' + Math.max(0, Math.min(100, score)) + '%;background:' + barColor + '"></span></div>';
                    html += '<div class="et-perf-label" style="margin-top:8px">' + escapeHtml(p.period_label || 'Last 3 months') + ' · ' + escapeHtml(fmtDate(p.from)) + ' – ' + escapeHtml(fmtDate(p.to)) + '</div>';
                    html += '<div class="et-stats">';
                    html += '<div class="et-stat present"><b>' + escapeHtml(String(p.present || 0)) + '</b><span>Present</span></div>';
                    html += '<div class="et-stat half"><b>' + escapeHtml(String(p.half_day || 0)) + '</b><span>Half-day</span></div>';
                    html += '<div class="et-stat late"><b>' + escapeHtml(String(p.late_days || 0)) + '</b><span>Late</span></div>';
                    html += '<div class="et-stat leave"><b>' + escapeHtml(String(p.leave || 0)) + '</b><span>Leave</span></div>';
                    html += '<div class="et-stat absent"><b>' + escapeHtml(String(p.absent || 0)) + '</b><span>Absent</span></div>';
                    html += '</div>';
                    if (p.late_minutes) {
                        html += '<div class="et-perf-label" style="margin-top:8px">Late minutes: ' + escapeHtml(String(p.late_minutes)) + ' (15 min grace). 16–59 min = 85%, 60+ min = 50%.</div>';
                    }
                    if ((p.absent_dates || []).length) {
                        html += '<div class="et-absent-dates"><div class="et-perf-label">Absent dates (no punch, no leave)</div>';
                        html += '<div class="et-date-list">';
                        p.absent_dates.forEach(function (ds) {
                            html += '<span class="et-date-chip">' + escapeHtml(fmtDate(ds)) + '</span>';
                        });
                        html += '</div></div>';
                    }
                    html += '<div class="et-perf-details" id="etPerfDetails">';
                    html += '<button type="button" class="et-perf-toggle" id="etPerfToggle">Point breakdown <i class="fas fa-chevron-down"></i></button>';
                    html += '<div class="et-perf-body">';
                    html += '<div class="et-perf-label" style="margin-bottom:8px">' + escapeHtml(p.formula || '') + '</div>';
                    html += '<table class="et-basis"><thead><tr><th>Basis</th><th>Pts/day</th><th>Days</th><th>Points</th></tr></thead><tbody>';
                    (p.basis || []).forEach(function (row) {
                        html += '<tr' + (!row.days ? ' class="zero"' : '') + '><td>' + escapeHtml(row.label);
                        if (row.key === 'absent' && (row.dates || []).length) {
                            html += '<div class="et-date-list">';
                            row.dates.forEach(function (ds) {
                                html += '<span class="et-date-chip">' + escapeHtml(fmtDate(ds)) + '</span>';
                            });
                            html += '</div>';
                        }
                        html += '</td>';
                        html += '<td>' + escapeHtml(String(row.per_day)) + '</td>';
                        html += '<td>' + escapeHtml(String(row.days)) + '</td>';
                        html += '<td>' + escapeHtml(String(row.points)) + '</td></tr>';
                    });
                    html += '</tbody></table></div></div>';
                }
                html += '</div>';
                document.getElementById('etSheetContent').innerHTML = html;
                backdrop.style.display = 'block';
                document.documentElement.classList.add('has-sheet');
                openSheetEmpId = emp.id;
                if (!sheet.classList.contains('open')) {
                    requestAnimationFrame(function () { sheet.classList.add('open'); });
                } else {
                    sheet.classList.add('open');
                }
            }

            function closeSheet() {
                sheet.classList.remove('open');
                backdrop.style.display = 'none';
                document.documentElement.classList.remove('has-sheet');
                openSheetEmpId = null;
            }

            sheet.addEventListener('click', function (e) {
                if (e.target.closest('#etPerfToggle')) {
                    var wrap = document.getElementById('etPerfDetails');
                    if (wrap) wrap.classList.toggle('open');
                }
            });

            bodyEl.addEventListener('click', function (e) {
                var tvTog = e.target.closest('[data-tv-toggle]');
                if (tvTog) {
                    e.preventDefault();
                    e.stopPropagation();
                    var key = tvTog.getAttribute('data-tv-toggle');
                    if (key === 'company') {
                        expandedCompany = !expandedCompany;
                    } else if (key.indexOf('d-') === 0) {
                        var did = key.slice(2);
                        expandedDepts[did] = !expandedDepts[did];
                    } else {
                        expandedEmps[key] = !expandedEmps[key];
                    }
                    render();
                    return;
                }
                var deptBtn = e.target.closest('[data-dept-toggle]');
                if (deptBtn) {
                    var wrap = deptBtn.closest('.et-dept');
                    wrap.classList.toggle('open');
                    expandedDepts[wrap.getAttribute('data-dept')] = wrap.classList.contains('open');
                    return;
                }
                var tog = e.target.closest('[data-toggle]');
                if (tog) {
                    e.stopPropagation();
                    var node = tog.closest('.et-node');
                    node.classList.toggle('open');
                    expandedEmps[node.getAttribute('data-emp')] = node.classList.contains('open');
                    return;
                }
                var card = e.target.closest('[data-open]');
                if (card) {
                    e.stopPropagation();
                    var emp = findAnywhere(card.getAttribute('data-open'));
                    if (emp) openSheet(emp);
                }
            });

            var treePan = { on: false, x: 0, y: 0, sl: 0, st: 0, moved: false };
            bodyEl.addEventListener('pointerdown', function (e) {
                if (!bodyEl.classList.contains('is-tree')) return;
                if (e.button && e.button !== 0) return;
                if (e.target.closest('.og-plus') || e.target.closest('[data-tv-toggle]')) return;
                treePan.on = true;
                treePan.moved = false;
                treePan.x = e.clientX;
                treePan.y = e.clientY;
                treePan.sl = bodyEl.scrollLeft;
                treePan.st = bodyEl.scrollTop;
            });
            window.addEventListener('pointermove', function (e) {
                if (!treePan.on) return;
                var dx = e.clientX - treePan.x;
                var dy = e.clientY - treePan.y;
                if (!treePan.moved && Math.abs(dx) < 12 && Math.abs(dy) < 12) return;
                treePan.moved = true;
                e.preventDefault();
                bodyEl.classList.add('panning');
                bodyEl.scrollLeft = treePan.sl - dx;
                bodyEl.scrollTop = treePan.st - dy;
            }, { passive: false });
            function endTreePan() {
                treePan.on = false;
                bodyEl.classList.remove('panning');
            }
            window.addEventListener('pointerup', endTreePan);
            window.addEventListener('pointercancel', endTreePan);

            searchEl.addEventListener('input', function () {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(function () {
                    var q = (searchEl.value || '').trim().toLowerCase();
                    if (q) {
                        (treeData.departments || []).forEach(function (d) {
                            var hits = [];
                            collectMatches(d.employees || [], q, d.name, [], hits);
                            hits.forEach(function (hit) {
                                expandedDepts[d.id] = true;
                                hit.path.forEach(function (id) { expandedEmps[id] = true; });
                            });
                        });
                    }
                    render();
                }, 180);
            });

            function setAllExpanded(open) {
                expandedDepts = {};
                expandedEmps = {};
                expandedCompany = !!open;
                if (open && treeData) {
                    (treeData.departments || []).forEach(function (d) {
                        expandedDepts[d.id] = true;
                        (d.sub_departments || []).forEach(function (sub) {
                            expandedEmps['sub-' + d.id + '-' + sub.id] = true;
                        });
                        function walk(nodes) {
                            (nodes || []).forEach(function (n) {
                                if (n && n.id != null) {
                                    expandedEmps[n.id] = true;
                                    expandedEmps['n-' + n.id] = true;
                                }
                                walk(n && n.children);
                            });
                        }
                        walk(d.employees);
                        walk(d.direct_employees);
                        (d.sub_departments || []).forEach(function (sub) { walk(sub.employees); });
                    });
                }
                render();
            }

            deptEl.addEventListener('change', render);
            document.getElementById('etViews').addEventListener('click', function (e) {
                var btn = e.target.closest('[data-view]');
                if (!btn) return;
                var next = btn.getAttribute('data-view');
                viewMode = (next === 'list' || next === 'tree') ? next : 'tree';
                document.querySelectorAll('#etViews [data-view]').forEach(function (b) {
                    b.classList.toggle('on', b.getAttribute('data-view') === viewMode);
                });
                render();
            });
            document.getElementById('etExpandAll').addEventListener('click', function () { setAllExpanded(true); });
            document.getElementById('etCollapseAll').addEventListener('click', function () { setAllExpanded(false); });
            document.getElementById('etRefresh').addEventListener('click', load);
            document.addEventListener('click', function (e) {
                if (!sheet.classList.contains('open')) return;
                if (sheetJustOpened) return;
                if (e.target.closest('#etSheet')) return;
                if (e.target.closest('[data-open]')) return;
                if (e.target.closest('[data-tv-toggle]')) return;
                if (e.target.closest('.et-header')) return;
                closeSheet();
            });
            load();
        })();
    </script>
</body>
</html>
