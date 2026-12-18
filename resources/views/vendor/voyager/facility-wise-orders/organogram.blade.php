<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="theme-color" content="#152238">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Orders Facility Wise Reports</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
    <style>
        :root {
            --bg: #f0f2f5;
            --card: #ffffff;
            --text: #1a1a1a;
            --muted: #6b7280;
            --line: #e5e7eb;
            --accent: #0d9488;
            --accent-dark: #0f766e;
            --navy: #152238;
            --green: #0f766e;
            --shadow: 0 2px 8px rgba(15, 23, 42, 0.06);
            --safe-top: env(safe-area-inset-top, 0px);
            --safe-bottom: env(safe-area-inset-bottom, 0px);
        }
        * { box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        html, body {
            margin: 0;
            padding: 0;
            background: var(--bg);
            height: auto;
            min-height: 100%;
            overflow-x: hidden;
            overflow-y: scroll;
            -webkit-overflow-scrolling: touch;
        }
        body {
            color: var(--text);
            font-family: -apple-system, BlinkMacSystemFont, "SF Pro Text", "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            font-size: 14px;
            min-height: 100vh;
            min-height: 100dvh;
            -webkit-font-smoothing: antialiased;
            padding-bottom: calc(8px + var(--safe-bottom));
        }

        .app-wrap {
            max-width: min(1600px, 100%);
            width: 100%;
            margin: 0 auto;
            padding: 0 clamp(10px, 2vw, 24px);
        }

        .or-tools {
            display: flex;
            align-items: center;
            gap: 6px;
            margin: 4px 0 6px;
        }
        .or-select {
            height: 36px;
            flex: 1 1 0;
            min-width: 0;
            border: 1px solid var(--line);
            border-radius: 10px;
            background: #fff;
            color: var(--text);
            font-size: 11px;
            font-weight: 600;
            outline: none;
            appearance: none;
            -webkit-appearance: none;
            padding: 0 22px 0 8px;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6' viewBox='0 0 12 8'%3E%3Cpath fill='%236b7280' d='M1 1l5 5 5-5'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 7px center;
        }
        .or-select:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.15);
        }
        .or-btn {
            height: 36px;
            min-width: 36px;
            border: 1px solid var(--line);
            border-radius: 10px;
            background: #fff;
            color: var(--text);
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            font-weight: 700;
            font-size: 12px;
            padding: 0 10px;
            flex: 0 0 36px;
        }
        .or-btn.primary {
            border-color: var(--accent);
            background: var(--accent);
            color: #fff;
        }

        .or-page-card {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 16px;
            box-shadow: var(--shadow);
            padding: 12px clamp(12px, 2vw, 24px) 20px;
            margin: 10px 0 28px;
            overflow: hidden;
        }
        .or-stage-wrap {
            margin: 0 0 8px;
            background: transparent;
            border: 0;
            box-shadow: none;
            overflow: hidden;
            width: 100%;
            max-width: 100%;
        }
        .or-stage-label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 6px 12px 2px;
            font-size: 10px;
            font-weight: 700;
            color: var(--muted);
            text-transform: none;
            letter-spacing: 0;
        }
        .or-stage-label #orMeta {
            font-weight: 650;
            color: var(--muted);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            min-width: 0;
        }
        .or-stage-label .or-pan-hint {
            display: none;
        }

        /* Mobile: compact horizontal tree — swipe left/right, scrollbar hidden */
        .or-stage {
            height: auto;
            min-height: 0;
            overflow: hidden;
            max-width: 100%;
            padding: 8px 4px 12px;
            cursor: default;
            user-select: none;
            touch-action: auto;
        }
        .or-stage::-webkit-scrollbar {
            width: 0;
            height: 0;
            display: none;
        }
        .or-stage.dragging { cursor: grabbing; }
        .or-tree {
            width: 100%;
            min-width: 0;
            display: flex;
            justify-content: center;
            margin: 0 auto;
            transform: none !important;
        }
        .or-node {
            display: flex;
            flex-direction: column;
            align-items: center;
            position: relative;
            padding: 10px 4px 0;
            min-width: 0;
        }
        .or-tree > .or-node {
            padding: 2px 0 0;
            width: 100%;
            max-width: 100%;
        }
        .or-node::before,
        .or-node::after,
        .or-children::before,
        .or-children::after {
            display: none;
        }
        .or-fac-children {
            display: flex;
            flex-direction: column;
            align-items: center;
            width: 100%;
            max-width: 100%;
            margin: 0 auto;
            position: relative;
            padding-top: 0;
            gap: 0;
        }
        .or-fac-rows {
            display: flex;
            flex-direction: column;
            align-items: center;
            width: 100%;
            max-width: 100%;
            position: relative;
        }
        .or-fac-row {
            display: flex;
            justify-content: center;
            align-items: stretch;
            flex-wrap: nowrap;
            gap: 8px;
            width: 100%;
            max-width: 100%;
            margin: 0 auto;
            position: relative;
            padding-top: 0;
            overflow: visible;
        }
        .or-fac-row > .or-node {
            flex: 1 1 0;
            width: auto;
            min-width: 0;
            max-width: none;
            padding: 22px 0 0;
        }
        .or-fac-row > .or-node::before {
            display: block;
            content: "";
            position: absolute;
            left: 50%;
            right: auto;
            width: 2px;
            height: 22px;
            top: 0;
            background: #94a3b8;
            transform: translateX(-50%);
        }
        .or-fac-row::before {
            display: block;
            content: "";
            position: absolute;
            top: 0;
            height: 2px;
            background: #94a3b8;
            left: var(--bar-left, 16.666%);
            width: var(--bar-width, 66.668%);
            right: auto;
        }
        .or-fac-rows-split > .or-fac-row-3 > .or-node:nth-child(2)::after {
            display: block;
            content: "";
            position: absolute;
            left: 50%;
            top: 100%;
            width: 2px;
            height: 16px;
            background: #94a3b8;
            transform: translateX(-50%);
        }
        .or-fac-row-2 {
            width: 66.666%;
            max-width: 100%;
            margin-top: 16px;
        }
        .or-fac-rows::before {
            display: none;
            content: "";
            position: absolute;
            top: 0;
            height: 2px;
            background: #94a3b8;
            left: var(--bar-left, 10%);
            width: var(--bar-width, 80%);
            right: auto;
        }
        .or-fac-children > .or-line-stem {
            display: block;
            width: 2px;
            height: 14px;
            background: #94a3b8;
            margin: 0 auto;
        }
        .or-fac-head {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 4px;
            min-width: 0;
        }
        .or-card.facility {
            text-align: left;
            min-height: 92px;
            min-width: 0;
            width: 100%;
            overflow: hidden;
        }
        .or-fac-name {
            font-size: 12px;
            line-height: 1.2;
            font-weight: 800;
            color: var(--navy);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: clip;
            display: block;
            width: 100%;
            min-width: 0;
        }
        .or-fac-country {
            font-size: 11px;
            line-height: 1.2;
            font-weight: 650;
            color: var(--muted);
            white-space: nowrap;
            overflow: hidden;
            display: block;
            width: 100%;
        }
        .or-card {
            width: 100%;
            height: auto;
            min-height: 0;
            background: var(--card);
            border: 1px solid var(--line);
            border-top: 3px solid var(--accent);
            border-radius: 16px;
            box-shadow: 0 6px 18px rgba(15, 23, 42, 0.06);
            padding: 12px 12px 10px;
            cursor: pointer;
            outline: 2px solid transparent;
            outline-offset: 0;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .or-tree > .or-node > .or-card {
            width: min(210px, 100%);
            min-height: 0;
            height: auto;
            padding: 12px 14px;
            margin: 0 auto;
        }
        .or-card.order {
            width: 110px;
            border-top-color: var(--green);
        }
        .or-card.more {
            border-top-color: #94a3b8;
            background: #f8fafc;
        }
        .or-card.match {
            outline-color: rgba(245, 158, 11, 0.35);
        }
        .or-card.active {
            outline-color: rgba(13, 148, 136, 0.35);
            background: #f0fdfa;
        }
        .or-card-top {
            display: flex;
            align-items: flex-start;
            gap: 6px;
            min-height: 0;
            flex: 1;
        }
        .or-card-top.or-stack {
            flex-direction: column;
            align-items: flex-start;
            gap: 4px;
        }
        .or-icon {
            width: 24px;
            height: 24px;
            border-radius: 7px;
            background: #ecfdf5;
            color: var(--accent);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 24px;
            font-size: 11px;
            overflow: hidden;
        }
        .or-icon.or-flag {
            background: #fff;
            border: 1px solid #e5e7eb;
            padding: 0;
        }
        .or-icon.or-flag img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .or-name {
            font-size: clamp(11px, 1.15vw, 14px);
            line-height: 1.2;
            font-weight: 800;
            overflow: hidden;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
        }
        .or-subtitle {
            color: var(--muted);
            font-size: 9px;
            line-height: 1.2;
            margin-top: 2px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .or-amount {
            margin: 0;
            font-size: 12px;
            font-weight: 800;
            color: #0f766e;
            line-height: 1.2;
            white-space: nowrap;
        }
        .or-card-foot {
            margin-top: auto;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            justify-content: flex-start;
            gap: 2px;
        }
        .or-order-count {
            margin: 0;
            font-size: 11px;
            font-weight: 700;
            color: var(--muted);
            line-height: 1.2;
            white-space: nowrap;
        }
        .or-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 0;
            height: 22px;
            padding: 0 8px;
            border-radius: 999px;
            background: #ecfdf5;
            color: var(--accent-dark);
            font-size: 11px;
            font-weight: 800;
            flex: 0 0 auto;
            white-space: nowrap;
        }
        .or-badge i {
            font-size: 9px;
            margin-right: 4px;
        }
        .or-toggle {
            margin-top: 4px;
            width: 22px;
            height: 22px;
            border-radius: 50%;
            border: 1px solid var(--line);
            background: #fff;
            color: var(--accent);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.08);
            font-size: 9px;
        }
        .or-state {
            max-width: 420px;
            margin: 24px auto;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 14px;
            padding: 18px 14px;
            text-align: center;
            box-shadow: var(--shadow);
            color: var(--muted);
        }
        .or-state i {
            font-size: 28px;
            color: var(--accent);
            margin-bottom: 10px;
        }

        .or-sheet-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.4);
            z-index: 40;
        }
        .or-sheet {
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            width: 100%;
            max-width: 640px;
            margin: 0 auto;
            max-height: min(78dvh, 640px);
            background: #fff;
            z-index: 50;
            transform: translateY(105%);
            transition: transform 0.24s ease;
            border-radius: 20px 20px 0 0;
            box-shadow: 0 -12px 40px rgba(15, 23, 42, 0.2);
            padding: 10px 16px calc(16px + var(--safe-bottom));
            overflow: auto;
        }
        .or-sheet.open { transform: translateY(0); }
        .or-sheet-handle {
            width: 42px;
            height: 4px;
            border-radius: 999px;
            background: #d1d5db;
            margin: 0 auto 12px;
        }
        .or-sheet-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            border-bottom: 1px solid var(--line);
            padding-bottom: 12px;
            margin-bottom: 14px;
        }
        .or-sheet-title {
            font-size: 17px;
            font-weight: 800;
            line-height: 1.25;
        }
        .or-facts {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }
        .or-fact {
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 10px;
            background: #f8fafc;
        }
        .or-fact span {
            display: block;
            color: var(--muted);
            font-size: 11px;
            margin-bottom: 4px;
        }
        .or-fact strong {
            font-size: 13px;
            overflow-wrap: anywhere;
        }
        .or-open-link {
            margin-top: 14px;
            width: 100%;
            height: 44px;
            border-radius: 12px;
            border: 0;
            background: linear-gradient(135deg, var(--navy), var(--accent));
            color: #fff;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
        }

        .or-report {
            padding: 0 0 12px;
        }
        .or-report-head {
            display: flex;
            justify-content: space-between;
            gap: 8px;
            align-items: flex-start;
            margin-bottom: 8px;
        }
        .or-report-head h2 {
            margin: 0;
            font-size: 15px;
            line-height: 1.2;
            font-weight: 800;
        }
        .or-report-head span {
            color: var(--muted);
            font-size: 11px;
        }
        .or-report-head .or-btn {
            flex: 0 0 auto;
            min-width: 0;
            height: 32px;
            font-size: 11px;
            padding: 0 10px;
        }
        .or-kpis {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6px;
            margin-bottom: 8px;
        }
        .or-kpi,
        .or-panel {
            background: #fff;
            border: 1px solid rgba(0,0,0,0.04);
            border-radius: 12px;
            box-shadow: var(--shadow);
        }
        .or-kpi { padding: 8px 10px; }
        .or-kpi span {
            color: var(--muted);
            display: block;
            font-size: 10px;
            margin-bottom: 4px;
            font-weight: 600;
        }
        .or-kpi strong {
            font-size: 17px;
            line-height: 1;
            color: var(--navy);
        }
        .or-report-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 8px;
        }
        .or-panel {
            padding: 10px;
            min-width: 0;
        }
        .or-panel h3 {
            margin: 0 0 8px;
            font-size: 13px;
            font-weight: 800;
            color: var(--navy);
        }
        .or-chart {
            min-height: 260px;
            display: flex;
            align-items: flex-end;
            gap: 12px;
            padding: 12px 4px 4px;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        .or-bar-wrap {
            min-width: 88px;
            flex: 1 0 88px;
            max-width: 140px;
            height: 240px;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            align-items: center;
            gap: 6px;
        }
        .or-month-metrics {
            width: 100%;
            text-align: center;
            line-height: 1.2;
        }
        .or-month-orders {
            display: block;
            font-size: 13px;
            font-weight: 800;
            color: var(--navy);
        }
        .or-month-sales {
            display: block;
            font-size: 11px;
            font-weight: 700;
            color: var(--accent-dark);
            margin-top: 2px;
        }
        .or-dual {
            width: 100%;
            height: 150px;
            display: flex;
            align-items: flex-end;
            justify-content: center;
            gap: 6px;
        }
        .or-dual-col {
            flex: 1;
            max-width: 36px;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-end;
            gap: 4px;
        }
        .or-dual-tag {
            font-size: 9px;
            font-weight: 700;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: 0.02em;
        }
        .or-stack {
            width: 100%;
            height: 130px;
            display: flex;
            flex-direction: column-reverse;
            justify-content: flex-start;
            border-radius: 8px 8px 4px 4px;
            overflow: hidden;
            background: #f1f5f9;
        }
        .or-stack-seg {
            width: 100%;
            min-height: 0;
        }
        .or-month-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
            font-size: 12px;
        }
        .or-month-table th,
        .or-month-table td {
            border-bottom: 1px solid var(--line);
            padding: 8px 6px;
            text-align: left;
            vertical-align: top;
        }
        .or-month-table th:nth-child(2),
        .or-month-table th:nth-child(3),
        .or-month-table td:nth-child(2),
        .or-month-table td:nth-child(3) {
            text-align: right;
            white-space: nowrap;
        }
        .or-month-fac {
            display: block;
            font-size: 10px;
            color: var(--muted);
            margin-top: 3px;
        }
        .or-analytics {
            background: linear-gradient(180deg, #f6f3ff 0%, #ffffff 42%);
            border: 1px solid rgba(0,0,0,0.04);
            border-radius: 14px;
            box-shadow: var(--shadow);
            padding: 10px;
            margin-bottom: 8px;
        }
        .or-analytics-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 6px;
        }
        .or-analytics-head h3 {
            margin: 0;
            font-size: 14px;
            font-weight: 800;
            color: var(--navy);
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .or-analytics-head h3 i {
            color: var(--accent);
        }
        .or-analytics-range {
            flex-shrink: 0;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 999px;
            padding: 6px 10px;
            font-size: 10px;
            font-weight: 700;
            color: var(--muted);
            white-space: nowrap;
        }
        .or-analytics-tabs {
            display: inline-flex;
            gap: 4px;
            padding: 3px;
            background: #e5e7eb;
            border-radius: 10px;
            margin-bottom: 10px;
        }
        .or-analytics-tabs button {
            border: 0;
            background: transparent;
            color: #4b5563;
            font-size: 12px;
            font-weight: 700;
            padding: 7px 12px;
            border-radius: 8px;
            cursor: pointer;
        }
        .or-analytics-tabs button.active {
            background: #fff;
            color: var(--navy);
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .or-analytics-canvas-wrap {
            position: relative;
            width: 100%;
            height: 280px;
        }
        @media (min-width: 720px) {
            .or-analytics-canvas-wrap { height: 340px; }
        }
        .or-facility-chart {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-top: 4px;
        }
        .or-facility-row {
            display: grid;
            grid-template-columns: minmax(90px, 34%) 1fr auto;
            gap: 8px;
            align-items: center;
        }
        .or-facility-name {
            font-size: 12px;
            font-weight: 700;
            color: var(--navy);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .or-facility-track {
            height: 14px;
            border-radius: 999px;
            background: #eef2f7;
            overflow: hidden;
        }
        .or-facility-fill {
            height: 100%;
            border-radius: 999px;
            min-width: 4px;
        }
        .or-facility-val {
            font-size: 11px;
            font-weight: 800;
            color: var(--text);
            min-width: 72px;
            text-align: right;
            line-height: 1.25;
        }
        .or-facility-val small {
            display: block;
            font-size: 10px;
            font-weight: 650;
            color: var(--muted);
        }
        .or-legend {
            display: flex;
            flex-wrap: wrap;
            gap: 8px 12px;
            margin-top: 12px;
        }
        .or-legend-item {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 11px;
            font-weight: 650;
            color: var(--muted);
        }
        .or-legend-dot {
            width: 10px;
            height: 10px;
            border-radius: 3px;
            flex: 0 0 10px;
        }
        .or-bar-label {
            font-size: 11px;
            color: var(--navy);
            white-space: nowrap;
            font-weight: 800;
        }
        .or-chart-note {
            margin: 0 0 8px;
            font-size: 11px;
            color: var(--muted);
            font-weight: 600;
        }
        .or-mini {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }
        .or-mini th,
        .or-mini td {
            border-bottom: 1px solid var(--line);
            padding: 9px 4px;
            text-align: left;
            vertical-align: top;
        }
        .or-mini th:last-child,
        .or-mini td:last-child {
            text-align: right;
            white-space: nowrap;
        }
        .or-facts-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 8px;
            margin-top: 12px;
        }
        .or-fast-split {
            display: grid;
            grid-template-columns: 1fr;
            gap: 8px;
        }
        .or-fast-split > div {
            min-width: 0;
        }

        @media (min-width: 720px) {
            .app-wrap { max-width: min(1600px, 100%); }
            .or-tools {
                display: flex;
                flex-wrap: nowrap;
                align-items: center;
                gap: 8px;
            }
            .or-select {
                max-width: none;
                height: 40px;
                font-size: 12px;
                padding: 0 26px 0 10px;
            }
            .or-btn {
                height: 40px;
                min-width: 40px;
                flex: 0 0 40px;
            }
            .or-stage {
                height: auto;
                min-height: 0;
                overflow: hidden;
                padding: 8px clamp(8px, 1.5vw, 20px) 14px;
            }
            .or-stage-label .or-pan-hint { display: none; }
            .or-node { padding: 16px 0 0; }
            .or-tree > .or-node { padding: 4px 0 0; }
            .or-fac-row { gap: 8px; width: 100%; }
            .or-fac-row > .or-node { padding-top: 26px; padding-left: 0; padding-right: 0; flex: 1 1 0; width: auto; min-width: 0; max-width: none; }
            .or-fac-row > .or-node::before { height: 26px; }
            .or-card {
                border-top-width: 4px;
                border-radius: 14px;
                outline-width: 3px;
            }
            .or-card.order { width: 100%; }
            .or-fac-name { font-size: 13px; white-space: nowrap; }
            .or-fac-country { font-size: 11px; }
            .or-icon {
                width: clamp(24px, 2.4vw, 36px);
                height: clamp(24px, 2.4vw, 36px);
                border-radius: 10px;
                flex: 0 0 auto;
                font-size: 13px;
            }
            .or-subtitle { font-size: clamp(10px, 1vw, 12px); white-space: normal; overflow-wrap: anywhere; }
            .or-badge { min-width: 52px; height: 22px; font-size: 11px; }
            .or-toggle { margin-top: 8px; width: 30px; height: 30px; font-size: 12px; }
            .or-kpis { grid-template-columns: repeat(4, minmax(0, 1fr)); }
            .or-report-grid { grid-template-columns: 1fr; }
            .or-fast-split { grid-template-columns: 1fr 1fr; gap: 14px; }
            .or-facts-grid { grid-template-columns: 1fr 1fr; }
            .or-sheet {
                top: 0;
                bottom: auto;
                right: 0;
                left: auto;
                width: min(420px, 92vw);
                max-width: none;
                height: 100dvh;
                max-height: none;
                border-radius: 0;
                transform: translateX(105%);
                box-shadow: -16px 0 34px rgba(15, 23, 42, 0.18);
                padding: 18px;
            }
            .or-sheet.open { transform: translateX(0); }
            .or-sheet-handle { display: none; }
        }

        @media (min-width: 1100px), (orientation: landscape) and (min-width: 740px) {
            .or-fac-children {
                max-width: 100%;
            }
            .or-fac-rows {
                flex-direction: row;
                align-items: stretch;
                justify-content: center;
                width: 100%;
                max-width: 100%;
                margin: 0 auto;
            }
            .or-fac-rows::before {
                display: block;
            }
            .or-fac-row::before,
            .or-fac-rows-split > .or-fac-row-3 > .or-node:nth-child(2)::after {
                display: none;
            }
            .or-fac-row-3 {
                flex: 3 1 0;
                width: auto;
                min-width: 0;
                margin-top: 0;
            }
            .or-fac-row-2 {
                flex: 2 1 0;
                width: auto;
                min-width: 0;
                max-width: none;
                margin-top: 0;
            }
        }
    </style>
</head>
<body>
<div class="app-wrap">
    <div class="or-page-card">
        <div class="or-tools">
            <select class="or-select" id="orFacility">
                <option value="0">All Facilities</option>
            </select>
            <select class="or-select" id="orPeriod">
                <option value="this_month">This Month</option>
            </select>
            <button class="or-btn primary" id="orRefresh" type="button" title="Refresh"><i class="fas fa-rotate"></i></button>
        </div>

        <div class="or-stage-wrap">
            <div class="or-stage-label">
                <span id="orMeta">Facility organogram</span>
                <span class="or-pan-hint">Drag to pan</span>
            </div>
            <main class="or-stage" id="orStage">
                <div class="or-state"><i class="fas fa-sitemap"></i><div>Loading facility wise organogram…</div></div>
            </main>
        </div>

        <section class="or-report" id="orReport">
            <div class="or-state"><i class="fas fa-chart-column"></i><div>Loading report data…</div></div>
        </section>
    </div>
</div>

<div class="or-sheet-backdrop" id="orBackdrop"></div>
<aside class="or-sheet" id="orSheet" aria-hidden="true">
    <div class="or-sheet-handle"></div>
    <div class="or-sheet-head">
        <div>
            <div class="or-sheet-title" id="orSheetTitle"></div>
            <div class="or-subtitle" id="orSheetSubtitle"></div>
        </div>
        <button class="or-btn" id="orSheetClose" type="button" title="Close" style="flex:0 0 40px;min-width:40px;"><i class="fas fa-times"></i></button>
    </div>
    <div class="or-facts" id="orSheetFacts"></div>
    <a class="or-open-link" id="orSheetLink" href="#" target="_blank" rel="noopener">
        <i class="fas fa-file-pdf"></i> Open PDF
    </a>
</aside>

<script>
    (function () {
        var DATA_URL = @json($dataUrl);
        var stage = document.getElementById('orStage');
        var meta = document.getElementById('orMeta');
        var facility = document.getElementById('orFacility');
        var period = document.getElementById('orPeriod');
        var report = document.getElementById('orReport');
        var sheet = document.getElementById('orSheet');
        var backdrop = document.getElementById('orBackdrop');
        var treeData = null;
        var openNodes = {};
        var nodeMap = {};
        var analyticsChart = null;
        var analyticsMetric = 'sales';
        var isSyncingFilters = false;
        var loadRequestId = 0;

        function escapeHtml(value) {
            return String(value == null ? '' : value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function iconFor(node) {
            if (node.id === 'orders-root') return 'fa-sitemap';
            if (String(node.id).indexOf('facility-') === 0) return 'fa-industry';
            if (String(node.id).indexOf('status-') === 0) return 'fa-list-check';
            if (String(node.id).indexOf('stage-') === 0) return 'fa-gears';
            if (node.type === 'order') return 'fa-box';
            return 'fa-layer-group';
        }

        function iconHtml(node, border) {
            return '<span class="or-icon" style="color:' + escapeHtml(border) + '"><i class="fas ' + iconFor(node) + '"></i></span>';
        }

        function flatten(node) {
            nodeMap[node.id] = node;
            (node.children || []).forEach(flatten);
        }

        function nodeText(node) {
            var metaText = Object.keys(node.meta || {}).map(function (key) {
                return key + ' ' + node.meta[key];
            }).join(' ');
            return [node.name, node.subtitle, node.badge, metaText].join(' ').toLowerCase();
        }

        function hasMatch(node, q) {
            if (!q) return true;
            if (nodeText(node).indexOf(q) !== -1) return true;
            return (node.children || []).some(function (child) {
                return hasMatch(child, q);
            });
        }

        function isDirectMatch(node, q) {
            return q && nodeText(node).indexOf(q) !== -1;
        }

        function renderNode(node, q) {
            if (!hasMatch(node, q)) return '';

            var children = (node.children || []).filter(function (child) {
                return hasMatch(child, q);
            });
            var hasChildren = children.length > 0;
            var open = q ? hasChildren : (node.id === 'orders-root' || openNodes[node.id]);
            var border = node.color || (node.type === 'order' ? '#0f766e' : '#0d9488');
            var isActiveRoot = node.id === 'orders-root' && Number(treeData.selected_facility_id || 0) === 0;
            var isActiveFacility = String(node.id) === 'facility-' + String(treeData.selected_facility_id || 0);
            var cls = 'or-card ' + (node.type || 'summary') + (String(node.id).indexOf('facility-') === 0 ? ' facility' : '') + (isDirectMatch(node, q) ? ' match' : '') + ((isActiveRoot || isActiveFacility) ? ' active' : '');
            var html = '<div class="or-node">';
            html += '<div class="' + cls + '" data-node-id="' + escapeHtml(node.id) + '" style="border-top-color:' + escapeHtml(border) + '">';
            if (String(node.id).indexOf('facility-') === 0) {
                html += '<div class="or-fac-head">';
                html += '<div class="or-fac-name" title="' + escapeHtml(node.name) + '">' + escapeHtml(node.name) + '</div>';
                html += '<div class="or-fac-country">' + escapeHtml(node.country || '') + '</div>';
                html += '</div>';
            } else {
                html += '<div class="or-card-top">';
                html += iconHtml(node, border);
                html += '<div><div class="or-name">' + escapeHtml(node.name) + '</div>';
                html += '<div class="or-subtitle">' + escapeHtml(node.subtitle || '') + '</div></div></div>';
            }
            html += '<div class="or-card-foot">';
            html += '<span class="or-amount">' + money(node.sales || 0) + '</span>';
            if (node.weight != null) {
                html += '<span class="or-order-count">' + weightLabel(node.weight || 0) + '</span>';
            }
            html += '<span class="or-order-count">order#' + escapeHtml(node.badge || '0') + '</span>';
            html += '</div>';
            html += '</div>';
            if (hasChildren) {
                html += '<button class="or-toggle" type="button" data-toggle-id="' + escapeHtml(node.id) + '"><i class="fas ' + (open ? 'fa-chevron-up' : 'fa-chevron-down') + '"></i></button>';
            }
            if (hasChildren && open) {
                var isFacRow = children.length && String(children[0].id).indexOf('facility-') === 0;
                if (isFacRow) {
                    html += '<div class="or-fac-children">';
                    html += '<span class="or-line-stem"></span>';
                    html += '<div class="or-fac-rows' + (children.length > 3 ? ' or-fac-rows-split' : '') + '" style="--n:' + children.length + '">';
                    html += '<div class="or-fac-row or-fac-row-3">';
                    children.slice(0, 3).forEach(function (child) {
                        html += renderNode(child, q);
                    });
                    html += '</div>';
                    if (children.length > 3) {
                        html += '<div class="or-fac-row or-fac-row-2">';
                        children.slice(3).forEach(function (child) {
                            html += renderNode(child, q);
                        });
                        html += '</div>';
                    }
                    html += '</div>';
                    html += '</div>';
                } else {
                    html += '<div class="or-children">';
                    children.forEach(function (child) {
                        html += renderNode(child, q);
                    });
                    html += '</div>';
                }
            }
            html += '</div>';
            return html;
        }

        function render() {
            if (!treeData || !treeData.root) return;
            var q = '';
            stage.innerHTML = '<div class="or-tree">' + renderNode(treeData.root, q) + '</div>';
            if (meta) {
                meta.textContent = (treeData.selected_facility_name || 'All Facilities') + ' · ' + (treeData.subtitle || '');
            }
            if (!(treeData.root.children || []).length) {
                stage.innerHTML = '<div class="or-state"><i class="fas fa-circle-info"></i><div>No facility wise orders found.</div></div>';
            }
            renderReport();
            requestAnimationFrame(function () {
                fitTreeToWidth();
                layoutFacLines();
            });
        }

        function layoutFacLines() {
            function setBar(el, nodes) {
                if (!el || !nodes || nodes.length < 2) return;
                var rect = el.getBoundingClientRect();
                var a = nodes[0].getBoundingClientRect();
                var b = nodes[nodes.length - 1].getBoundingClientRect();
                var left = (a.left + a.width / 2) - rect.left;
                var right = (b.left + b.width / 2) - rect.left;
                el.style.setProperty('--bar-left', Math.round(left) + 'px');
                el.style.setProperty('--bar-width', Math.max(0, Math.round(right - left)) + 'px');
            }
            document.querySelectorAll('.or-fac-row').forEach(function (row) {
                setBar(row, row.querySelectorAll(':scope > .or-node'));
            });
            document.querySelectorAll('.or-fac-rows').forEach(function (wrap) {
                setBar(wrap, wrap.querySelectorAll(':scope > .or-fac-row > .or-node'));
            });
        }

        function fitTreeToWidth() {
            var tree = stage.querySelector('.or-tree');
            if (!tree) {
                stage.style.height = '';
                return;
            }
            tree.style.transform = 'none';
            tree.style.marginBottom = '0';
            stage.style.height = 'auto';
        }

        function fillFilters() {
            isSyncingFilters = true;
            var selectedFacility = facility.value || '0';
            var selectedPeriod = period.value || treeData.selected_period || 'this_month';
            facility.innerHTML = '<option value="0">All Facilities</option>';
            (treeData.facilities || []).forEach(function (item) {
                facility.innerHTML += '<option value="' + item.id + '">' + escapeHtml(item.name) + '</option>';
            });
            period.innerHTML = '';
            (treeData.periods || []).forEach(function (item) {
                period.innerHTML += '<option value="' + escapeHtml(item.id) + '">' + escapeHtml(item.name) + '</option>';
            });
            facility.value = selectedFacility;
            period.value = treeData.selected_period || selectedPeriod || 'this_month';
            // WebViews often fire change while options are rebuilt — ignore those.
            setTimeout(function () { isSyncingFilters = false; }, 0);
        }

        function onFilterChange() {
            if (isSyncingFilters) return;
            // Period/status change can alter tree counts — remount tree without loading flash.
            load({ soft: true, remountTree: true });
        }

        function applyFacilityHighlight() {
            var selectedId = String(treeData.selected_facility_id || 0);
            stage.querySelectorAll('.or-card').forEach(function (card) {
                var nodeId = card.getAttribute('data-node-id') || '';
                var active = (nodeId === 'orders-root' && selectedId === '0')
                    || (nodeId === 'facility-' + selectedId);
                card.classList.toggle('active', active);
            });
            if (meta) {
                meta.textContent = (treeData.selected_facility_name || 'All Facilities') + ' · ' + (treeData.subtitle || '');
            }
        }

        function load(options) {
            options = options || {};
            var soft = !!options.soft;
            var remountTree = !!options.remountTree;
            var url = new URL(DATA_URL, window.location.origin);
            url.searchParams.set('facility_id', facility.value || '0');
            url.searchParams.set('period', period.value || 'this_month');

            var requestId = ++loadRequestId;

            // Soft reload (facility card / filter change): keep organogram visible,
            // only refresh report — avoids repeated full-tree loading flash.
            if (!soft) {
                stage.innerHTML = '<div class="or-state"><i class="fas fa-sitemap"></i><div>Loading facility wise organogram…</div></div>';
            }
            report.innerHTML = '<div class="or-state"><i class="fas fa-chart-column"></i><div>Loading report data…</div></div>';

            fetch(url.toString(), {
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            })
                .then(function (response) {
                    if (!response.ok) throw new Error('Request failed');
                    return response.json();
                })
                .then(function (json) {
                    if (requestId !== loadRequestId) return;
                    if (!json || !json.success) throw new Error(json && json.message ? json.message : 'Invalid response');

                    // Facility card click: tree nodes are unchanged — only report/selection updates.
                    if (soft && !remountTree && treeData && treeData.root && stage.querySelector('.or-tree')) {
                        treeData.selected_facility_id = json.data.selected_facility_id;
                        treeData.selected_facility_name = json.data.selected_facility_name;
                        treeData.selected_period = json.data.selected_period;
                        treeData.subtitle = json.data.subtitle;
                        treeData.report = json.data.report;
                        fillFilters();
                        applyFacilityHighlight();
                        renderReport();
                        return;
                    }

                    var keepOpen = soft ? Object.assign({}, openNodes) : {};
                    treeData = json.data;
                    nodeMap = {};
                    flatten(treeData.root);
                    fillFilters();
                    openNodes = keepOpen;
                    render();
                })
                .catch(function (error) {
                    if (requestId !== loadRequestId) return;
                    if (!soft) {
                        stage.innerHTML = '<div class="or-state"><i class="fas fa-triangle-exclamation"></i><div>' + escapeHtml(error.message || 'Unable to load report.') + '</div></div>';
                    }
                    report.innerHTML = '<div class="or-state"><i class="fas fa-triangle-exclamation"></i><div>' + escapeHtml(error.message || 'Unable to load report.') + '</div></div>';
                    if (meta) meta.textContent = 'Unable to load report';
                });
        }

        function money(value) {
            var number = Number(value || 0);
            return '$' + number.toLocaleString(undefined, { maximumFractionDigits: 0 });
        }

        function weightLabel(value) {
            var n = Number(value || 0);
            return n.toLocaleString(undefined, { maximumFractionDigits: 2 }) + ' kg';
        }

        function renderReport() {
            var data = treeData.report || {};
            var summary = data.summary || {};
            var facilityBars = data.facility_bars || data.facility_legend || [];
            var legend = data.facility_legend || facilityBars;
            var analytics = data.analytics || {};
            var maxFacility = Math.max.apply(null, facilityBars.map(function (row) { return Number(row.orders || 0); }).concat([1]));

            var html = '<div class="or-report-head">';
            html += '<div><h2>' + escapeHtml(treeData.selected_facility_name || 'All Facilities') + '</h2>';
            html += '<span>Orders, sales and weight by selected period</span></div>';
            html += '<button class="or-btn" type="button" id="orResetFacility"><i class="fas fa-sitemap"></i> All</button>';
            html += '</div>';
            html += '<div class="or-kpis">';
            html += kpi('No. of Orders', Number(summary.orders || 0).toLocaleString());
            html += kpi('Sales', money(summary.sales || 0));
            html += kpi('Weight', weightLabel(summary.weight || 0));
            html += kpi('Avg. Sale', money(summary.avg_sale || 0));
            html += kpi('Facilities', Number(summary.facilities || 0).toLocaleString());
            html += '</div>';

            html += '<div class="or-analytics">';
            html += '<div class="or-analytics-head">';
            html += '<h3><i class="fas fa-chart-column"></i> ' + escapeHtml(analytics.title || 'Facility Analytics') + '</h3>';
            html += '<span class="or-analytics-range">' + escapeHtml(analytics.range_label || '') + '</span>';
            html += '</div>';
            html += '<div class="or-analytics-tabs">';
            html += '<button type="button" data-analytics-metric="sales" class="' + (analyticsMetric === 'sales' ? 'active' : '') + '">Sales</button>';
            html += '<button type="button" data-analytics-metric="orders" class="' + (analyticsMetric === 'orders' ? 'active' : '') + '">Orders</button>';
            html += '<button type="button" data-analytics-metric="weight" class="' + (analyticsMetric === 'weight' ? 'active' : '') + '">Weight</button>';
            html += '</div>';
            html += '<div class="or-analytics-canvas-wrap"><canvas id="orAnalyticsChart"></canvas></div>';
            html += '</div>';

            html += '<div class="or-panel" style="margin-bottom:8px"><h3>Facility Orders & Sales</h3><div class="or-facility-chart">';
            if (!facilityBars.length) {
                html += '<div class="or-subtitle">No facility data</div>';
            }
            facilityBars.forEach(function (row) {
                var pct = Math.max(4, Math.round((Number(row.orders || 0) / maxFacility) * 100));
                html += '<div class="or-facility-row" title="' + escapeHtml(row.name + ': ' + row.orders + ' orders, ' + money(row.sales) + ', ' + weightLabel(row.weight || 0)) + '">';
                html += '<div class="or-facility-name">' + escapeHtml(row.name) + '</div>';
                html += '<div class="or-facility-track"><div class="or-facility-fill" style="width:' + pct + '%;background:' + escapeHtml(row.color || '#0d9488') + '"></div></div>';
                html += '<div class="or-facility-val">' + Number(row.orders || 0).toLocaleString() + '<small>' + money(row.sales || 0) + ' · ' + weightLabel(row.weight || 0) + '</small></div></div>';
            });
            html += '</div><div class="or-legend" style="margin-top:10px">';
            legend.forEach(function (item) {
                html += '<span class="or-legend-item"><span class="or-legend-dot" style="background:' + escapeHtml(item.color || '#0d9488') + '"></span>' + escapeHtml(item.name) + '</span>';
            });
            html += '</div></div>';

            html += '<div class="or-report-grid">';
            html += '<div class="or-panel"><h3>Fast Report</h3>';
            html += '<div class="or-fast-split">';
            html += '<div>' + reportTable('Most Orders by Category', data.categories || []) + '</div>';
            html += '</div>';
            html += '<div class="or-facts-grid">';
            (data.fast_facts || []).forEach(function (item) {
                html += '<div class="or-fact"><span>' + escapeHtml(item.label) + '</span><strong>' + escapeHtml(item.value) + '</strong></div>';
            });
            html += '</div></div></div>';
            if (analyticsChart) {
                analyticsChart.destroy();
                analyticsChart = null;
            }
            report.innerHTML = html;
            paintAnalyticsChart();
        }

        function paintAnalyticsChart() {
            var analytics = (treeData && treeData.report && treeData.report.analytics) || {};
            var canvas = document.getElementById('orAnalyticsChart');
            if (!canvas || typeof Chart === 'undefined') return;

            if (analyticsChart) {
                analyticsChart.destroy();
                analyticsChart = null;
            }

            var metric = analyticsMetric || 'sales';
            var rawDatasets = metric === 'weight'
                ? (analytics.weight_datasets || [])
                : (metric === 'orders' ? (analytics.orders_datasets || []) : (analytics.sales_datasets || []));
            var yMax = metric === 'weight'
                ? Number(analytics.y_max_weight || 0)
                : (metric === 'orders' ? Number(analytics.y_max_orders || 0) : Number(analytics.y_max_sales || 0));
            var datasets = rawDatasets.map(function (item) {
                return {
                    label: item.label,
                    data: item.data || [],
                    backgroundColor: item.backgroundColor || '#0d9488',
                    stack: 'facilities',
                    borderWidth: 0,
                    borderRadius: 0,
                    barPercentage: 0.72,
                    categoryPercentage: 0.8
                };
            });

            analyticsChart = new Chart(canvas.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: analytics.labels || ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                    datasets: datasets
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                boxWidth: 10,
                                boxHeight: 10,
                                usePointStyle: true,
                                pointStyle: 'rectRounded',
                                font: { size: 11, weight: '600' },
                                color: '#64748b',
                                padding: 14
                            }
                        },
                        tooltip: {
                            backgroundColor: '#152238',
                            padding: 10,
                            callbacks: {
                                label: function (ctx) {
                                    var value = Number(ctx.raw || 0);
                                    var text = metric === 'sales'
                                        ? money(value)
                                        : (metric === 'weight'
                                            ? weightLabel(value)
                                            : (value.toLocaleString() + ' orders'));
                                    return ' ' + ctx.dataset.label + ': ' + text;
                                },
                                footer: function (items) {
                                    var total = items.reduce(function (sum, item) { return sum + Number(item.raw || 0); }, 0);
                                    if (metric === 'sales') return 'Total: ' + money(total);
                                    if (metric === 'weight') return 'Total: ' + weightLabel(total);
                                    return 'Total: ' + total.toLocaleString() + ' orders';
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            stacked: true,
                            grid: { display: false },
                            ticks: { color: '#64748b', font: { size: 11, weight: '600' } }
                        },
                        y: {
                            stacked: true,
                            beginAtZero: true,
                            suggestedMax: yMax || undefined,
                            grid: { color: 'rgba(148, 163, 184, 0.25)' },
                            ticks: {
                                color: '#64748b',
                                font: { size: 10, weight: '600' },
                                callback: function (value) {
                                    if (metric === 'sales') {
                                        if (value >= 1000000) return '$' + (value / 1000000).toFixed(1) + 'M';
                                        if (value >= 1000) return '$' + Math.round(value / 1000) + 'k';
                                        return '$' + value;
                                    }
                                    if (metric === 'weight') {
                                        if (value >= 1000) return Math.round(value / 1000) + 't';
                                        return Number(value).toLocaleString() + ' kg';
                                    }
                                    return value;
                                }
                            }
                        }
                    }
                }
            });
        }

        function kpi(label, value) {
            return '<div class="or-kpi"><span>' + escapeHtml(label) + '</span><strong>' + escapeHtml(value) + '</strong></div>';
        }

        function reportTable(title, rows) {
            var html = '<h3 style="margin:0 0 8px;font-size:12px">' + escapeHtml(title) + '</h3><table class="or-mini"><thead><tr><th>Name</th><th>Orders</th></tr></thead><tbody>';
            if (!rows.length) {
                html += '<tr><td colspan="2">No data</td></tr>';
            }
            rows.forEach(function (row) {
                html += '<tr><td>' + escapeHtml(row.name) + '<br><span style="color:var(--muted)">' + money(row.sales || 0) + '</span></td><td>' + Number(row.orders || 0).toLocaleString() + '</td></tr>';
            });
            html += '</tbody></table>';
            return html;
        }

        function setAll(open) {
            openNodes = {};
            Object.keys(nodeMap).forEach(function (id) {
                openNodes[id] = !!open;
            });
            render();
        }

        function openSheet(node) {
            if (!node) return;
            document.getElementById('orSheetTitle').textContent = node.name || '';
            document.getElementById('orSheetSubtitle').textContent = node.subtitle || '';
            var facts = document.getElementById('orSheetFacts');
            var metaFields = node.meta || {};
            var html = '';
            Object.keys(metaFields).forEach(function (key) {
                html += '<div class="or-fact"><span>' + escapeHtml(key) + '</span><strong>' + escapeHtml(metaFields[key]) + '</strong></div>';
            });
            if (!html) {
                html = '<div class="or-fact"><span>Total</span><strong>' + escapeHtml(node.badge || node.count || 0) + '</strong></div>';
            }
            facts.innerHTML = html;
            var link = document.getElementById('orSheetLink');
            if (node.url) {
                link.href = node.url;
                link.style.display = 'inline-flex';
                link.innerHTML = node.type === 'more'
                    ? '<i class="fas fa-table"></i> Open Table Report'
                    : '<i class="fas fa-file-pdf"></i> Open PDF';
            } else {
                link.style.display = 'none';
            }
            backdrop.style.display = 'block';
            sheet.classList.add('open');
            sheet.setAttribute('aria-hidden', 'false');
        }

        function closeSheet() {
            backdrop.style.display = 'none';
            sheet.classList.remove('open');
            sheet.setAttribute('aria-hidden', 'true');
        }

        stage.addEventListener('click', function (event) {
            var toggle = event.target.closest('[data-toggle-id]');
            if (toggle) {
                event.stopPropagation();
                var id = toggle.getAttribute('data-toggle-id');
                openNodes[id] = !openNodes[id];
                render();
                return;
            }
            var card = event.target.closest('[data-node-id]');
            if (card) {
                var nodeId = card.getAttribute('data-node-id');
                if (nodeId === 'orders-root') {
                    if (String(facility.value || '0') === '0') return;
                    isSyncingFilters = true;
                    facility.value = '0';
                    setTimeout(function () { isSyncingFilters = false; }, 0);
                    load({ soft: true });
                    return;
                }
                if (nodeId.indexOf('facility-') === 0) {
                    var nextFacilityId = nodeId.replace('facility-', '');
                    // Already selected — do not reload organogram again.
                    if (String(facility.value || '0') === String(nextFacilityId)) return;
                    isSyncingFilters = true;
                    facility.value = nextFacilityId;
                    setTimeout(function () { isSyncingFilters = false; }, 0);
                    load({ soft: true });
                    return;
                }
                openSheet(nodeMap[nodeId]);
            }
        });

        facility.addEventListener('change', onFilterChange);
        period.addEventListener('change', onFilterChange);
        report.addEventListener('click', function (event) {
            if (event.target.closest('#orResetFacility')) {
                if (String(facility.value || '0') === '0') return;
                isSyncingFilters = true;
                facility.value = '0';
                setTimeout(function () { isSyncingFilters = false; }, 0);
                load({ soft: true });
                return;
            }
            var metricBtn = event.target.closest('[data-analytics-metric]');
            if (metricBtn) {
                analyticsMetric = metricBtn.getAttribute('data-analytics-metric') || 'sales';
                report.querySelectorAll('[data-analytics-metric]').forEach(function (btn) {
                    btn.classList.toggle('active', btn === metricBtn);
                });
                paintAnalyticsChart();
            }
        });
        document.getElementById('orRefresh').addEventListener('click', load);
        document.getElementById('orSheetClose').addEventListener('click', closeSheet);
        backdrop.addEventListener('click', closeSheet);
        window.addEventListener('resize', function () {
            fitTreeToWidth();
            layoutFacLines();
        });

        load();
    })();
</script>
</body>
</html>
