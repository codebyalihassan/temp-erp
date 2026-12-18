<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="theme-color" content="#f2f4f7">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>RFQ</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <style>
        :root {
            --rfq-bg: #f0f2f5;
            --rfq-card: #ffffff;
            --rfq-ink: #1a1a1a;
            --rfq-ink-soft: #334155;
            --rfq-muted: #757575;
            --rfq-line: #e8eaed;
            --rfq-accent: #0d9488;
            --rfq-accent-dark: #0f766e;
            --rfq-navy: #152238;
            --safe-bottom: env(safe-area-inset-bottom, 0px);
        }
        * { box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        html, body {
            margin: 0;
            padding: 0;
            background: var(--rfq-bg);
            overscroll-behavior-y: none;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "SF Pro Text", "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            font-size: 14px;
            color: var(--rfq-ink);
            overflow-x: hidden;
            min-height: 100vh;
            min-height: 100dvh;
            -webkit-font-smoothing: antialiased;
        }
        .app-wrap {
            max-width: 640px;
            width: 100%;
            margin: 0 auto;
            padding: 8px 12px calc(16px + var(--safe-bottom));
            box-sizing: border-box;
        }
        .panel, .panel-body, .panel-bordered {
            border: none !important;
            box-shadow: none !important;
            background: transparent !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        .app-hero {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            background: linear-gradient(135deg, var(--rfq-navy) 0%, #1a4d63 48%, var(--rfq-accent) 100%);
            border-radius: 18px;
            padding: 14px 16px;
            color: #fff;
            margin-bottom: 12px;
            box-shadow: 0 12px 28px rgba(15, 36, 56, 0.28);
            position: relative;
            overflow: hidden;
        }
        .app-hero::after {
            content: "";
            position: absolute;
            right: -20px;
            top: -30px;
            width: 110px;
            height: 110px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.08);
            pointer-events: none;
        }
        .app-hero h1 {
            margin: 0;
            font-size: 1.15rem;
            font-weight: 800;
            letter-spacing: 0.04em;
            position: relative;
            z-index: 1;
        }
        .app-hero p {
            margin: 3px 0 0;
            font-size: 0.72rem;
            opacity: 0.82;
            font-weight: 500;
            position: relative;
            z-index: 1;
        }
        .app-hero__badge {
            flex-shrink: 0;
            position: relative;
            z-index: 1;
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.22);
            border-radius: 999px;
            padding: 6px 11px;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        /* Native segmented control */
        .app-filter-bar {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 8px;
            padding: 4px;
            background: #e5e7eb;
            border-radius: 12px;
            flex-wrap: nowrap;
            width: 100%;
        }
        .app-filter-bar .nav-tabs {
            display: flex;
            flex-wrap: nowrap;
            border: none;
            gap: 2px;
            margin: 0;
            flex: 1 1 auto;
            min-width: 0;
            width: auto;
            background: transparent;
        }
        .app-filter-bar .nav-tabs > li {
            float: none;
            margin: 0;
            flex: 1 1 0;
            min-width: 0;
        }
        .app-filter-bar .nav-tabs > li > a {
            display: block;
            margin: 0;
            border: none !important;
            border-radius: 9px !important;
            background: transparent;
            color: #4b5563;
            padding: 8px 4px;
            font-size: 12px;
            font-weight: 650;
            line-height: 1.1;
            text-align: center;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            box-shadow: none;
        }
        .app-filter-bar .nav-tabs > li.active > a,
        .app-filter-bar .nav-tabs > li.active > a:hover,
        .app-filter-bar .nav-tabs > li.active > a:focus {
            background: #fff !important;
            color: var(--rfq-ink) !important;
            border: none !important;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .app-filter-bar .nav-tabs > li > a .span-count {
            opacity: 0.65;
            font-weight: 600;
            font-size: 11px;
        }

        #date_filter {
            flex: 0 0 auto;
            width: 78px;
            min-width: 74px;
            min-height: 32px;
            height: 32px;
            border: none;
            border-radius: 9px;
            padding: 4px 20px 4px 8px;
            font-weight: 650;
            font-size: 11px;
            color: var(--rfq-ink);
            background: #fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6' viewBox='0 0 12 8'%3E%3Cpath fill='%236b7280' d='M1 1l5 5 5-5'/%3E%3C/svg%3E") no-repeat right 7px center;
            -webkit-appearance: none;
            appearance: none;
            box-shadow: 0 1px 3px rgba(0,0,0,0.08);
            line-height: 1.2;
        }

        #loader-container {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 9999;
            align-items: center;
            justify-content: center;
            background: rgba(242, 244, 247, 0.72);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            margin: 0;
            padding: 0;
        }
        #loader-container.is-active {
            display: flex !important;
        }
        #loader-container:empty { display: none !important; }
        .rfq-loader {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 12px;
            padding: 22px 28px;
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 12px 32px rgba(17, 24, 39, 0.12);
        }
        .rfq-loader__spin {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            border: 3.5px solid rgba(15, 118, 110, 0.15);
            border-top-color: var(--rfq-accent);
            animation: rfqSpin 0.75s linear infinite;
        }
        .rfq-loader__text {
            font-size: 13px;
            font-weight: 700;
            color: var(--rfq-muted);
            letter-spacing: 0.02em;
        }
        @keyframes rfqSpin {
            to { transform: rotate(360deg); }
        }

        /* DataTables — compact mobile toolbar */
        .dataTables_wrapper {
            margin-top: 0;
            width: 100% !important;
        }
        .rfq-dt-tools {
            display: block;
            margin-bottom: 8px;
        }
        .rfq-dt-tools .dataTables_filter {
            float: none !important;
            width: 100% !important;
            margin: 0 !important;
        }
        .dataTables_wrapper .dataTables_length {
            display: none !important;
        }
        .rfq-table-wrap.table-responsive {
            overflow: visible !important;
            width: 100%;
            border: none;
            margin: 0;
        }
        .tab-content {
            min-height: 0 !important;
        }
        .tab-pane {
            margin-top: 0 !important;
        }
        .dataTables_wrapper > table.dataTable {
            width: 100% !important;
            display: table !important;
        }
        .dataTables_wrapper > table.dataTable > thead {
            display: none !important;
        }
        /* Pagination at end of list — hidden unless > 25 records */
        .rfq-dt-foot {
            position: relative !important;
            left: auto !important;
            right: auto !important;
            bottom: auto !important;
            transform: none !important;
            z-index: 5 !important;
            display: none !important;
            flex-wrap: nowrap !important;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin: 10px 0 0 !important;
            padding: 10px 4px 4px !important;
            background: transparent !important;
            border-top: 1px solid #e2e8f0 !important;
            box-shadow: none !important;
            width: 100% !important;
            max-width: 100%;
            box-sizing: border-box;
            float: none !important;
            clear: both !important;
        }
        body.rfq-has-pager .rfq-dt-foot {
            display: flex !important;
        }
        .rfq-dt-foot .dataTables_info,
        .rfq-dt-foot .dataTables_paginate {
            float: none !important;
            width: auto !important;
            text-align: left !important;
            padding: 0 !important;
            margin: 0 !important;
            clear: none !important;
        }
        .rfq-dt-foot .dataTables_info {
            flex: 1 1 auto;
            min-width: 0;
            font-size: 12px !important;
            font-weight: 600 !important;
            color: var(--rfq-muted) !important;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .rfq-dt-foot .dataTables_paginate {
            flex: 0 0 auto !important;
            margin-left: auto !important;
            text-align: right !important;
            display: inline-flex !important;
            flex-wrap: nowrap !important;
            align-items: center;
            justify-content: flex-end;
            gap: 6px;
            white-space: nowrap !important;
            float: none !important;
        }
        .rfq-dt-foot .dataTables_paginate .paginate_button {
            display: inline-flex !important;
            align-items: center;
            justify-content: center;
            min-width: 36px !important;
            width: 36px !important;
            height: 36px !important;
            padding: 0 !important;
            margin: 0 !important;
            border-radius: 10px !important;
            border: 1px solid #e2e8f0 !important;
            background: #f8fafc !important;
            color: var(--rfq-ink) !important;
            font-size: 18px !important;
            font-weight: 700 !important;
            line-height: 1 !important;
            box-shadow: none !important;
            box-sizing: border-box;
            cursor: pointer;
        }
        .rfq-dt-foot .dataTables_paginate .paginate_button:hover,
        .rfq-dt-foot .dataTables_paginate .paginate_button:active {
            background: #fff !important;
            color: var(--rfq-ink) !important;
            border-color: #cbd5e1 !important;
        }
        .rfq-dt-foot .dataTables_paginate .paginate_button.current {
            background: var(--rfq-accent) !important;
            border-color: var(--rfq-accent) !important;
            color: #fff !important;
        }
        .rfq-dt-foot .dataTables_paginate .paginate_button.disabled,
        .rfq-dt-foot .dataTables_paginate .paginate_button.disabled:hover {
            opacity: 0.35 !important;
            pointer-events: none;
            background: #f8fafc !important;
            color: var(--rfq-muted) !important;
        }
        .rfq-dt-foot .rfq-page-ind {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 52px;
            padding: 0 6px;
            font-size: 12px;
            font-weight: 700;
            color: var(--rfq-ink);
            white-space: nowrap;
        }
        .dataTables_wrapper .dataTables_length,
        .dataTables_wrapper .dataTables_filter {
            float: none !important;
            text-align: left !important;
            margin: 0 !important;
            padding: 0;
        }
        .dataTables_wrapper .dataTables_length {
            display: flex;
            align-items: center;
            gap: 4px;
            color: var(--rfq-muted);
            font-size: 10px;
            font-weight: 600;
        }
        .dataTables_wrapper .dataTables_length label {
            display: flex;
            align-items: center;
            gap: 4px;
            margin: 0;
            font-weight: 600;
            color: var(--rfq-muted);
            font-size: 10px;
            white-space: nowrap;
        }
        .dataTables_wrapper .dataTables_filter {
            width: auto !important;
        }
        .dataTables_wrapper .dataTables_filter label {
            display: block;
            width: 100%;
            margin: 0;
            font-size: 0;
            position: relative;
        }
        .dataTables_wrapper .dataTables_filter label::before {
            content: "";
            position: absolute;
            left: 9px;
            top: 50%;
            width: 11px;
            height: 11px;
            transform: translateY(-50%);
            background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' stroke='%236b7c90' stroke-width='2' viewBox='0 0 24 24'%3E%3Ccircle cx='11' cy='11' r='7'/%3E%3Cpath d='M20 20l-3.5-3.5'/%3E%3C/svg%3E") center / contain no-repeat;
            pointer-events: none;
            z-index: 1;
        }
        .dataTables_wrapper .dataTables_filter input {
            width: 100% !important;
            margin: 0 !important;
            min-height: 40px;
            height: 40px;
            border: none !important;
            border-radius: 12px !important;
            padding: 8px 14px 8px 38px !important;
            background: #fff !important;
            box-shadow: 0 1px 3px rgba(0,0,0,0.06);
            font-size: 15px !important;
            font-weight: 500;
            color: var(--rfq-ink);
            -webkit-appearance: none;
        }
        .dataTables_wrapper .dataTables_filter input::placeholder {
            color: #9ca3af;
            font-weight: 500;
        }
        .dataTables_wrapper .dataTables_filter input:focus {
            outline: none;
            box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.15);
        }
        .dataTables_wrapper .dataTables_filter label::before {
            left: 12px !important;
            width: 14px !important;
            height: 14px !important;
        }
        table.dataTable td.dataTables_empty {
            border: none !important;
            padding: 40px 16px !important;
            background: transparent !important;
            text-align: center !important;
            color: var(--rfq-muted) !important;
            font-size: 14px !important;
            font-weight: 600 !important;
        }
        .rfq-empty {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 6px;
            padding: 20px 8px;
        }
        .rfq-empty__title { font-size: 16px; font-weight: 700; color: var(--rfq-ink); }
        .rfq-empty__sub { font-size: 13px; color: var(--rfq-muted); font-weight: 500; }
        .dataTables_wrapper .dataTables_info {
            float: none !important;
            padding: 2px 0 !important;
            color: var(--rfq-muted);
            font-size: 12px !important;
            font-weight: 600;
        }
        .dataTables_wrapper .dataTables_paginate {
            float: none !important;
            padding: 0 !important;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button {
            box-sizing: border-box;
        }

        /* Dense RFQ rows — ~5 visible on mobile */
        .rfq-row td { border: none !important; padding: 0 0 5px !important; background: transparent !important; }
        .rfq-card {
            position: relative;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            overflow: visible;
            box-shadow: 0 1px 4px rgba(18, 32, 51, 0.05);
            width: 100%;
            max-width: 100%;
            box-sizing: border-box;
        }
        .rfq-card::before {
            content: "";
            position: absolute;
            left: 0; top: 0; bottom: 0;
            width: 3px;
            background: var(--rfq-accent);
        }
        .rfq-card--ceo::before,
        .rfq-card--manager::before { background: #d97706; }
        .rfq-card--die::before { background: #2563eb; }
        .rfq-card--quote::before { background: #0891b2; }
        .rfq-card--estimate::before { background: #059669; }
        .rfq-card--cancel::before { background: #dc2626; }
        .rfq-card--created::before { background: #94a3b8; }
        .rfq-card--commercial { border-color: #bfdbfe; background: #f8fbff; }

        .rfq-card__main {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 10px 12px 9px 14px;
        }
        .rfq-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 11px;
            flex-shrink: 0;
            margin-top: 0;
            letter-spacing: 0.02em;
        }
        .rfq-avatar--muted { background: #94a3b8; }
        .rfq-card__content { flex: 1; min-width: 0; }
        .rfq-card__row1 {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 8px;
            width: 100%;
            min-width: 0;
        }
        .rfq-card__identity {
            display: flex;
            flex-wrap: wrap;
            align-items: baseline;
            gap: 2px 8px;
            min-width: 0;
            flex: 1 1 auto;
        }
        .rfq-person-name {
            font-weight: 800;
            font-size: 13px;
            line-height: 1.25;
            color: var(--rfq-ink);
            letter-spacing: -0.01em;
        }
        .rfq-query-mini {
            font-size: 11px;
            font-weight: 600;
            color: var(--rfq-accent);
            letter-spacing: 0.01em;
        }
        .rfq-card__status,
        .rfq-card__row1 > .rfq-status-pill {
            display: inline-flex !important;
            flex-wrap: wrap;
            align-items: center;
            justify-content: flex-end;
            gap: 5px;
            flex: 0 0 auto !important;
            max-width: 48%;
            min-width: 0;
            margin: 0;
        }
        .rfq-calc-btn {
            display: inline-flex !important;
            align-items: center;
            justify-content: center;
            width: 28px;
            height: 28px;
            border-radius: 7px;
            background: #f59e0b;
            color: #fff !important;
            text-decoration: none !important;
            box-shadow: 0 2px 5px rgba(245, 158, 11, 0.3);
            flex-shrink: 0;
        }
        .rfq-calc-btn:active {
            transform: scale(0.96);
            background: #d97706;
        }
        .rfq-calc-btn svg {
            display: block;
            width: 15px;
            height: 15px;
        }
        .rfq-card__status .rfq-status-pill,
        .rfq-card__row1 > .rfq-status-pill {
            padding: 4px 9px;
            border-radius: 999px;
            background: #fff7e8;
            border: 1px solid #efd29a;
            white-space: nowrap;
        }
        .rfq-card__status .rfq-status-pill strong,
        .rfq-card__row1 > .rfq-status-pill strong {
            font-size: 10px !important;
            font-weight: 800 !important;
            color: #b45309 !important;
            margin: 0 !important;
        }
        .rfq-card__status .pricing-button {
            display: inline-flex !important;
            align-items: center;
            gap: 3px;
            margin: 0 !important;
            padding: 0 !important;
            border: none;
            background: transparent;
        }
        .rfq-card__status a[style*="background"],
        .rfq-card__status .rfq-status-icon {
            border-radius: 7px !important;
            padding: 5px 7px !important;
            font-size: 11px !important;
            font-weight: 700 !important;
            display: inline-flex !important;
            align-items: center;
            justify-content: center;
            line-height: 1 !important;
            min-width: 24px;
            min-height: 24px;
            box-shadow: none;
        }
        .rfq-card__status span,
        .rfq-card__status .rfq-status-pill {
            display: inline-flex;
            align-items: center;
            padding: 4px 9px;
            border-radius: 999px;
            background: #fff7e8;
            border: 1px solid #efd29a;
            white-space: nowrap;
        }
        .rfq-card__status span strong,
        .rfq-card__status .rfq-status-pill strong {
            font-size: 10px !important;
            font-weight: 800 !important;
            color: #b45309 !important;
            margin: 0 !important;
        }
        .rfq-status-pill--die {
            background: #eff6ff !important;
            border-color: #93c5fd !important;
        }
        .rfq-status-pill--die strong { color: #1d4ed8 !important; }
        .rfq-status-pill--quote {
            background: #ecfeff !important;
            border-color: #67e8f9 !important;
        }
        .rfq-status-pill--quote strong { color: #0e7490 !important; }
        .rfq-status-pill--ok {
            background: #ecfdf5 !important;
            border-color: #6ee7b7 !important;
        }
        .rfq-status-pill--ok strong { color: #047857 !important; }
        .rfq-status-pill--cancel {
            background: #fef2f2 !important;
            border-color: #fca5a5 !important;
        }
        .rfq-status-pill--cancel strong { color: #b91c1c !important; }
        .rfq-status-pill--warn {
            background: #fff7e8 !important;
            border-color: #efd29a !important;
        }
        .rfq-status-pill--warn strong { color: #b45309 !important; }

        .rfq-card__meta {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 2px 4px;
            margin-top: 3px;
            font-size: 12px;
            font-weight: 600;
            color: #64748b;
            line-height: 1.25;
        }
        .rfq-k {
            display: inline-block;
            font-size: 9px;
            font-weight: 800;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: var(--rfq-muted);
            margin-right: 4px;
            vertical-align: middle;
        }
        .rfq-card__customer {
            font-size: 12px !important;
            font-weight: 700 !important;
            color: var(--rfq-ink) !important;
            max-width: 100% !important;
            white-space: normal !important;
            overflow: visible !important;
            text-overflow: unset !important;
            word-break: break-word;
            line-height: 1.3;
        }
        .rfq-card__job {
            margin-top: 2px;
            font-size: 11.5px;
            font-weight: 700;
            color: var(--rfq-ink-soft);
            line-height: 1.35;
            white-space: normal;
            overflow: visible;
            text-overflow: unset;
            word-break: break-word;
        }
        .rfq-card__category-wrap {
            margin-top: 4px;
        }
        .rfq-card__category {
            display: inline-flex !important;
            align-items: center;
            padding: 2px 8px;
            border-radius: 999px;
            border: 1.5px solid;
            background: #fff;
            font-size: 10px !important;
            font-weight: 700 !important;
            line-height: 1.2;
            white-space: nowrap;
            max-width: 100% !important;
        }
        .rfq-card__meta {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 2px 4px;
            margin-top: 4px;
            font-size: 12px;
            font-weight: 600;
            color: var(--rfq-muted);
            line-height: 1.3;
        }
        .rfq-card__meta > span {
            white-space: normal;
            overflow: visible;
            text-overflow: unset;
            max-width: 100%;
            word-break: break-word;
        }
        .rfq-dot { opacity: 0.45; flex-shrink: 0; max-width: none !important; }

        .rfq-card__footer {
            padding: 6px 8px 8px 10px;
            border-top: 1px solid #eef2f6;
            background: #f8fafc;
            display: flex !important;
            flex-direction: row !important;
            flex-wrap: nowrap !important;
            gap: 8px;
            align-items: center;
            width: 100%;
            max-width: 100%;
            box-sizing: border-box;
            overflow: visible;
        }
        .rfq-card__status-change {
            flex: 1 1 auto !important;
            width: auto !important;
            min-width: 0 !important;
            max-width: none !important;
            position: relative;
            z-index: 4;
        }
        .rfq-status-picker {
            position: relative;
            width: 100%;
        }
        .rfq-status-picker__btn {
            display: flex !important;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            width: 100% !important;
            min-height: 34px !important;
            height: 34px !important;
            padding: 0 10px !important;
            border-radius: 8px !important;
            border: 1px solid #cbd5e1 !important;
            background: #fff !important;
            font-size: 11px !important;
            font-weight: 600;
            color: var(--rfq-ink) !important;
            box-shadow: none !important;
            text-align: left;
            line-height: 1.2;
        }
        .rfq-status-picker__label {
            flex: 1 1 auto;
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .rfq-status-picker__caret {
            flex: 0 0 auto;
            width: 0;
            height: 0;
            border-left: 4px solid transparent;
            border-right: 4px solid transparent;
            border-top: 5px solid #64748b;
        }
        .rfq-status-picker.is-open .rfq-status-picker__caret {
            transform: rotate(180deg);
        }
        .rfq-status-picker__menu {
            display: none;
            position: absolute;
            left: 0;
            right: 0;
            bottom: calc(100% + 4px);
            z-index: 2100;
            margin: 0;
            padding: 4px;
            list-style: none;
            max-height: 200px;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
            background: #fff;
            border: 1px solid var(--rfq-line);
            border-radius: 10px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.14);
        }
        .rfq-status-picker.is-open .rfq-status-picker__menu {
            display: block;
        }
        .rfq-status-picker__menu > li {
            display: block;
            padding: 8px 10px;
            border-radius: 7px;
            font-size: 12px;
            font-weight: 600;
            color: var(--rfq-ink);
            line-height: 1.25;
            cursor: pointer;
        }
        .rfq-status-picker__menu > li + li {
            margin-top: 2px;
        }
        .rfq-status-picker__menu > li:active,
        .rfq-status-picker__menu > li.is-selected {
            background: #f0fdfa;
            color: var(--rfq-accent-dark);
        }
        .rfq-card__status-change select.changestatus,
        .rfq-status-picker > select.changestatus {
            position: absolute !important;
            width: 1px !important;
            height: 1px !important;
            padding: 0 !important;
            margin: -1px !important;
            overflow: hidden !important;
            clip: rect(0, 0, 0, 0) !important;
            border: 0 !important;
            opacity: 0 !important;
            pointer-events: none !important;
        }
        .rfq-row:has(.rfq-status-picker.is-open) { z-index: 60; }
        .rfq-card__actions {
            flex: 0 0 auto !important;
            display: block !important;
            width: auto !important;
            min-width: 0 !important;
            max-width: none !important;
            position: relative;
            z-index: 5;
        }
        .rfq-actions-dd,
        .rfq-card__actions .dropdown {
            display: block !important;
            position: relative !important;
            width: auto !important;
            min-width: 0 !important;
            flex-direction: row !important;
        }
        .rfq-actions-btn,
        .rfq-card__actions .dropdown > .btn {
            display: flex !important;
            align-items: center;
            justify-content: center;
            gap: 4px;
            width: auto !important;
            min-width: 88px !important;
            margin: 0 !important;
            border-radius: 8px !important;
            background: var(--rfq-accent) !important;
            border: none !important;
            color: #fff !important;
            font-weight: 700;
            font-size: 11px !important;
            min-height: 34px !important;
            height: 34px !important;
            padding: 0 12px !important;
            line-height: 1 !important;
            box-shadow: none !important;
            white-space: nowrap;
        }
        .rfq-actions-menu,
        .rfq-card__actions .dropdown-menu {
            display: none;
            width: 200px;
            min-width: 180px;
            right: 0 !important;
            left: auto !important;
            top: 100% !important;
            position: absolute !important;
            float: none !important;
            margin: 4px 0 0 !important;
            border-radius: 10px;
            border: 1px solid var(--rfq-line);
            box-shadow: 0 10px 24px rgba(0,0,0,0.16);
            padding: 6px;
            z-index: 2000 !important;
            background: #fff !important;
        }
        .rfq-actions-dd.open > .rfq-actions-menu,
        .rfq-card__actions .dropdown.open > .dropdown-menu {
            display: block !important;
        }
        .rfq-actions-menu > li > a,
        .rfq-actions-menu > li > button,
        .rfq-card__actions .dropdown-menu > li > a,
        .rfq-card__actions .dropdown-menu > li > button {
            border-radius: 7px !important;
            margin-bottom: 2px !important;
            display: block !important;
            width: 100% !important;
            text-align: left !important;
            font-size: 12px !important;
            font-weight: 600 !important;
            padding: 8px 10px !important;
            color: var(--rfq-ink) !important;
            background: #f8fafc !important;
            border: none !important;
            text-decoration: none !important;
        }
        .rfq-row { position: relative; }
        .rfq-row:has(.dropdown.open) { z-index: 50; }
        .table-responsive:not(.rfq-table-wrap),
        .dataTables_scroll,
        table.dataTable tbody,
        table.dataTable tbody tr,
        table.dataTable tbody td {
            overflow: visible !important;
        }

        table.dataTable thead { display: none; }
        table.dataTable,
        table.dataTable tbody tr { background: transparent !important; border: none !important; }
        table.dataTable.no-footer { border: none !important; }
        .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
            background: #f8fafc !important;
            color: var(--rfq-ink) !important;
            border-color: #cbd5e1 !important;
        }
        .nav-tabs > li > a:hover,
        .nav-tabs > li > a:focus {
            background: transparent !important;
            border: none !important;
        }
        .tab-content { min-height: 0; }
        .panel { border: none; box-shadow: none; background: transparent; margin: 0; }
        .panel-body { padding: 0; }
        .table > tbody > tr > td { vertical-align: top; }
        .table { margin-bottom: 0; }
    </style>
</head>
<body>
@php $jobcardss = new App\Models\UsCustomerOrderLastest(); @endphp
@can('browse', $jobcardss)
<div class="app-wrap">
    <div class="panel panel-bordered">
        <div class="panel-body">
            <div class="app-filter-bar">
                <ul class="nav nav-tabs" id="myTab">
                    @foreach($tabData as $tabkey => $singletab)
                        <li class="data-tab-heading" data-browse="{{ $tabkey }}" style="pointer-events: auto;">
                            <a data-toggle="tab" href="#{{ $tabkey }}">{{ $singletab }}<span class="span-count">(0)</span></a>
                        </li>
                    @endforeach
                </ul>
                <select id="date_filter" aria-label="Date filter">
                    @php
                        $dateFilterLabels = [
                            'last_5_days' => '5 Days',
                            'last_10_days' => '10 Days',
                            'last_15_days' => '15 Days',
                            'last_30_days' => '30 Days',
                            'this_month' => 'Month',
                            'last_2_month' => '2 Mo',
                            'last_3_month' => '3 Mo',
                            'last_6_month' => '6 Mo',
                            'this_year' => 'Year',
                            'last_year' => 'Last Yr',
                            'all' => 'All Time',
                        ];
                    @endphp
                    @foreach(array_keys(dateFilters()) as $filter)
                        <option value="{{ $filter }}">{{ $dateFilterLabels[$filter] ?? ucwords(str_replace('_', ' ', $filter)) }}</option>
                    @endforeach
                </select>
            </div>

            <div id="loader-container" class="custom-loader"></div>
            <div class="tab-content"></div>
        </div>
    </div>
</div>

<div class="modal fade" id="myModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form action="{{ url('/admin/query_tag') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    <h5 class="modal-title">Add Tag</h5>
                </div>
                <div class="modal-body">
                    <input type="hidden" value="" name="query_id" id="modal-id">
                    <div class="form-group">
                        <label>Select Tag</label>
                        <select name="tag" class="form-control" id="tag-select" required>
                            <option value="">Please Select</option>
                            @foreach($querytag as $singletag)
                                <option value="{{ $singletag->id }}" data-req="{{ $singletag->attachment_req }}">{{ $singletag->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Comment</label>
                        <textarea name="comment" id="comment" class="form-control" rows="3" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<input type="hidden" id="usernamelogin" value="{{ Auth::user()->name }}">
<input type="hidden" id="hasWeightCalculateRole" value="{{ checkUserRoles('weight_calculate') ? 1 : 0 }}">
@else
    <div class="app-wrap"><div class="alert alert-danger">You do not have permission to browse RFQs.</div></div>
@endcan

<script>
    var baseURL = @json(url('/'));
</script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/js/bootstrap.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
<script>
    const hasWeightCalculateRole = document.getElementById('hasWeightCalculateRole')?.value === '1';
    var current_tab;

    $(document).ready(function () {
        @if(auth()->user()->id == 17)
            getTabData('pendingManager', false);
            current_tab = 'pendingManager';
        @else
            if (hasWeightCalculateRole) {
                getTabData('pendingDie', false);
                current_tab = 'pendingDie';
            } else {
                getTabData('pendingSup', false);
                current_tab = 'pendingSup';
            }
        @endif
    });

    $(document).on('change', '#date_filter', function () {
        let current = $('li.data-tab-heading.active').attr('data-browse') || current_tab;
        getTabData(current, false);
    });

    $(document).on('click', '.data-tab-heading', function () {
        let tab_data = $(this).attr('data-browse');
        if (tab_data !== current_tab) {
            getTabData(tab_data, false);
            $('.data-tab-heading').css('pointer-events', 'none');
            $('.tab-content').html('');
            current_tab = tab_data;
        }
    });

    $(document).on('click', '.open-modal', function () {
        $('#modal-id').val($(this).data('id'));
        $('#tag-select').val($(this).data('tag'));
        $('#comment').val($(this).data('comment'));
    });

    function closeAllStatusPickers() {
        $('.rfq-status-picker.is-open').removeClass('is-open')
            .find('.rfq-status-picker__btn').attr('aria-expanded', 'false')
            .end()
            .find('.rfq-status-picker__menu').attr('hidden', true);
    }

    function resetStatusPickerLabel($select) {
        var $picker = $select.closest('.rfq-status-picker');
        if (!$picker.length) return;
        $picker.find('.rfq-status-picker__label').text('Please Select');
        $picker.find('.rfq-status-picker__menu > li')
            .removeClass('is-selected')
            .attr('aria-selected', 'false')
            .first()
            .addClass('is-selected')
            .attr('aria-selected', 'true');
    }

    $(document).on('click', '.rfq-status-picker__btn', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var $picker = $(this).closest('.rfq-status-picker');
        var willOpen = !$picker.hasClass('is-open');
        closeAllStatusPickers();
        $('.rfq-actions-dd.open, .dropdown.open').removeClass('open');
        if (willOpen) {
            $picker.addClass('is-open');
            $(this).attr('aria-expanded', 'true');
            $picker.find('.rfq-status-picker__menu').removeAttr('hidden');
        }
    });

    $(document).on('click', '.rfq-status-picker__menu > li', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var $item = $(this);
        var $picker = $item.closest('.rfq-status-picker');
        var $select = $picker.find('select.changestatus');
        var index = $item.index();
        var label = $.trim($item.text()) || 'Please Select';

        $picker.find('.rfq-status-picker__menu > li')
            .removeClass('is-selected')
            .attr('aria-selected', 'false');
        $item.addClass('is-selected').attr('aria-selected', 'true');
        $picker.find('.rfq-status-picker__label').text(label);

        var $option = $select.find('option').eq(index);
        if ($option.length) {
            $select.find('option').prop('selected', false);
            $option.prop('selected', true);
        } else {
            $select.val($item.attr('data-value') || '');
        }

        closeAllStatusPickers();
        $select.trigger('change');
    });

    $(document).on('click', function (e) {
        if (!$(e.target).closest('.rfq-status-picker').length) {
            closeAllStatusPickers();
        }
    });

    $(document).on('change', '.changestatus', function () {
        var $select = $(this);
        var commercial_order = $select.hasClass('commercial-order');
        var selectedOption = $select.find('option:selected');
        var request = selectedOption.attr('data-request');
        var isRequestFor = request === '1' ? 1 : 0;
        var askComments = selectedOption.attr('data-ask-comments') === '1';
        var isReload = parseInt(selectedOption.attr('data-reload') || '0', 10) === 1;
        var csrftoken = $('meta[name=csrf-token]').attr('content');
        var resourceId = selectedOption.data('id');
        var newStatus = $select.val();

        if (newStatus === '' || newStatus === null) {
            resetStatusPickerLabel($select);
            return;
        }
        if (!confirm('Are you sure you want to proceed?')) {
            $select.val('');
            resetStatusPickerLabel($select);
            return;
        }

        var comments = '';
        if (isRequestFor === 1 || askComments) {
            while (true) {
                comments = prompt('Reason for Request (Required)');
                if (comments === null) {
                    $select.val('');
                    resetStatusPickerLabel($select);
                    return;
                }
                if (comments.trim() === '') {
                    alert('Comments are required. Please provide a reason for this request.');
                    continue;
                }
                break;
            }
        }

        $.ajax({
            url: baseURL + '/admin/resource/' + resourceId + '/status',
            type: 'post',
            data: {
                status: newStatus,
                commercial_order: commercial_order,
                isRequestFor: isRequestFor,
                comments: comments
            },
            headers: { 'X-CSRF-TOKEN': csrftoken },
            success: function (response) {
                if (response.status === 'success') {
                    toastr.success(response.message || 'Status updated');
                    if (isReload) {
                        window.location.reload();
                    } else {
                        refreshTab();
                    }
                } else {
                    toastr.error(response.message || 'Failed to update status');
                    $select.val('');
                    resetStatusPickerLabel($select);
                }
            },
            error: function () {
                toastr.error('Failed to update status');
                $select.val('');
                resetStatusPickerLabel($select);
            }
        });
    });

    function getTabData(tab_data) {
        showLoader();
        $('.data-tab-heading').each(function () {
            if ($(this).attr('data-browse') == tab_data) {
                $(this).addClass('active');
            } else {
                $(this).removeClass('active');
            }
        });
        $.ajax({
            type: 'POST',
            url: baseURL + '/us-customer-order-latests-mobile/tab-data',
            data: {
                tab_data: tab_data,
                date_filter: $('#date_filter').val(),
                _token: $('meta[name=csrf-token]').attr('content')
            },
            success: function (response) {
                let content_tab = $('.tab-content');
                content_tab.html(response.html);
                updateQueryDataTable();
                content_tab.find('div.tab-pane').addClass('active');
                let count = response.count || {};
                $('ul.nav-tabs').find('li.data-tab-heading').each(function () {
                    let tab_type = $(this).attr('data-browse');
                    $(this).find('span.span-count').text('(' + (count[tab_type] ?? 0) + ')');
                });
            },
            error: function (error) {
                console.error('Error:', error);
                toastr.error('Failed to load data');
            },
            complete: function () {
                hideLoader();
                $('.data-tab-heading').css('pointer-events', 'auto');
            }
        });
    }

    function showLoader() {
        $('#loader-container')
            .addClass('is-active')
            .html('<div class="rfq-loader"><div class="rfq-loader__spin"></div><div class="rfq-loader__text">Loading…</div></div>');
    }
    function hideLoader() {
        $('#loader-container').removeClass('is-active').empty();
    }

    $(document).on('click', 'a.rfq-open-calc', function () {
        showLoader();
    });
    $(window).on('pageshow', function () {
        hideLoader();
    });
    function updateRfqPageIndicator(api) {
        var info = api.page.info();
        var $pag = $('.rfq-dt-foot .dataTables_paginate');
        $pag.find('.rfq-page-ind').remove();
        if (info.pages > 0) {
            $pag.find('.paginate_button.previous').after(
                '<span class="rfq-page-ind">' + (info.page + 1) + ' / ' + info.pages + '</span>'
            );
        }
    }
    function toggleRfqPagination(api) {
        var info = api.page.info();
        var showPager = info.recordsDisplay > 25;
        if (showPager) {
            $('body').addClass('rfq-has-pager');
        } else {
            $('body').removeClass('rfq-has-pager');
        }
    }
    function updateQueryDataTable() {
        if ($.fn.DataTable.isDataTable('.querytable')) {
            $('.querytable').DataTable().destroy();
        }
        $('body > .rfq-dt-foot').remove();
        $('body').removeClass('rfq-has-pager');
        $('.querytable').DataTable({
            order: false,
            pageLength: 25,
            bLengthChange: false,
            pagingType: 'simple',
            language: {
                search: '',
                searchPlaceholder: 'Search RFQs',
                info: '_START_–_END_ of _TOTAL_',
                infoEmpty: '',
                infoFiltered: '',
                zeroRecords: '<div class="rfq-empty"><div class="rfq-empty__title">No RFQs found</div><div class="rfq-empty__sub">Try another tab or date range</div></div>',
                paginate: { previous: '‹', next: '›' }
            },
            dom: '<"rfq-dt-tools"<f>>t<"rfq-dt-foot"<i><p>>',
            drawCallback: function () {
                var api = this.api();
                updateRfqPageIndicator(api);
                toggleRfqPagination(api);
            },
            initComplete: function () {
                var api = this.api();
                updateRfqPageIndicator(api);
                toggleRfqPagination(api);
            }
        });
    }
    function refreshTab() {
        getTabData($('li.data-tab-heading.active').attr('data-browse') || current_tab);
    }
</script>
</body>
</html>
