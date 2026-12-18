<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#2b2b2b">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black">
    <meta name="mobile-web-app-capable" content="yes">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <title>Folding Carton Price Calculator</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        html, body {
            height: 100%;
            overscroll-behavior-y: contain;
            touch-action: manipulation;
        }
        body {
            font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, Roboto, sans-serif;
            background: #f6eadc;
            min-height: 100vh;
            min-height: 100dvh;
            font-size: 15px;
            color: #2d2d2d;
            -webkit-font-smoothing: antialiased;
        }
        .wrap {
            max-width: 430px;
            margin: 0 auto;
            min-height: 100vh;
            min-height: 100dvh;
            background: #f6eadc;
            padding: 0;
            display: flex;
            flex-direction: column;
        }
        .app-body { padding: 12px 12px 20px; flex: 1; }
        .estimator-card {
            background: #fff;
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 8px 24px rgba(80, 50, 20, 0.08);
            margin-bottom: 12px;
        }
        .estimator-head {
            background: #2b2b2b;
            padding: 16px 16px 14px;
        }
        .estimator-head h1 {
            font-size: 16px;
            font-weight: 800;
            color: #fff;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }
        .estimator-head p {
            margin-top: 4px;
            font-size: 12px;
            color: #b8b8b8;
        }
        .estimator-body { padding: 14px 14px 16px; }
        .section { margin-bottom: 8px; }
        .card {
            background: transparent;
            border-radius: 0;
            padding: 0;
            box-shadow: none;
            margin: 0 0 14px;
        }
        .card:last-child { margin-bottom: 0; }
        .card.disabled { opacity: 0.38; pointer-events: none; }
        .card-title {
            font-size: 12px;
            font-weight: 800;
            color: #3a3a3a;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin: 0 0 8px;
        }
        #card-finishes { padding: 0; }
        #card-finishes .card-title { display: block; }
        .select2-container { width: 100% !important; }
        .select2-container .select2-selection--single {
            height: 42px;
            border: 1px solid #d8d8d8;
            border-radius: 8px;
            background: #fff;
        }
        .select2-container .select2-selection--single .select2-selection__rendered {
            line-height: 40px;
            padding-left: 8px;
            color: #2d2d2d;
            font-size: 14px;
        }
        .select2-container .select2-selection--single .select2-selection__arrow {
            height: 40px;
            right: 6px;
        }
        .select2-container--default .select2-selection--single .select2-selection__placeholder {
            color: #8e8e93;
        }
        .select2-dropdown {
            border: 0;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 12px 40px rgba(0,0,0,0.18);
        }
        .select2-search--dropdown .select2-search__field {
            font-size: 16px;
            border-radius: 10px;
            border: 0;
            background: #f2f2f7;
            padding: 10px;
        }
        .select2-product-option {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .select2-product-option img {
            width: 28px;
            height: 28px;
            object-fit: contain;
            background: #f8fafc;
            border-radius: 4px;
            flex-shrink: 0;
        }
        .select2-product-option .ph {
            width: 28px;
            height: 28px;
            border-radius: 4px;
            background: #e2e8f0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.5rem;
            color: #64748b;
            flex-shrink: 0;
        }
        .select2-results__option { padding: 6px 8px; }
        .select2-container--default .select2-results__option--highlighted[aria-selected] {
            background: #c8102e;
        }
        .form-control {
            width: 100%;
            padding: 8px 10px;
            border: 1px solid #d8d8d8;
            border-radius: 8px;
            font-size: 16px;
            background: #fff;
            color: #2d2d2d;
        }
        .form-control:focus {
            outline: none;
            border-color: #c8102e;
            background: #fff;
        }
        .select2-container .select2-selection--single {
            border: 1px solid #d8d8d8 !important;
            height: 42px;
        }
        .select2-container .select2-selection--single .select2-selection__rendered {
            line-height: 40px;
        }
        .select2-container .select2-selection--single .select2-selection__arrow {
            height: 40px;
        }
        .select2-container--default.select2-container--focus .select2-selection--single,
        .select2-container--default.select2-container--open .select2-selection--single {
            border-color: #c8102e !important;
        }
        .mini-field {
            flex: 1;
            min-width: 0;
            background: #fff;
            border: 1px solid #d8d8d8;
            border-radius: 8px;
            padding: 8px 10px 8px;
        }
        .mini-field .form-control {
            border: 0;
            padding-left: 0;
            padding-right: 0;
        }
        .mini-field .select2-container .select2-selection--single {
            height: 28px;
            background: transparent;
            border: 0 !important;
        }
        .mini-field .select2-container .select2-selection--single .select2-selection__rendered {
            line-height: 28px;
            padding-left: 0;
        }
        .mini-field .select2-container .select2-selection--single .select2-selection__arrow {
            height: 28px;
        }
        .mini-field .hint,
        .dim-field label {
            display: block;
            font-size: 11px;
            font-weight: 800;
            color: #c8102e;
            margin-bottom: 4px;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }
        .dim-row { display: flex; gap: 8px; }
        .dim-field {
            flex: 1;
            background: #fff;
            border: 1px solid #d8d8d8;
            border-radius: 8px;
            padding: 8px 10px;
        }
        .dim-field .form-control {
            border: 0;
            padding-left: 0;
            padding-right: 0;
        }
        .qty-row { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 8px; }
        .total-units-box {
            background: #d8f3ea;
            border: 1px solid #b7e4d4;
        }
        .total-units-box .hint { color: #0d7377 !important; }
        .total-units-value {
            font-size: 18px;
            font-weight: 800;
            color: #0d7377;
            line-height: 28px;
        }
        .spec-block { margin-top: 12px; }
        .spec-block:first-of-type { margin-top: 0; }
        #card-dims { margin-top: 12px; }
        .hint { font-size: 11px; color: #c8102e; font-weight: 800; display: block; margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.04em; }
        #finish-wrap { display: flex; flex-direction: column; gap: 0; }
        .finish-group {
            margin-bottom: 0;
            background: transparent;
            border-radius: 0;
            padding: 5px 2px 6px;
            border-bottom: 0.5px solid rgba(60, 60, 67, 0.12);
        }
        .finish-group:first-child { padding-top: 0; }
        .finish-group:last-child { margin-bottom: 0; border-bottom: 0; padding-bottom: 0; }
        .finish-group-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 4px;
        }
        .finish-group-name {
            font-size: 12px;
            font-weight: 800;
            color: #3a3a3a;
            margin-bottom: 0;
            text-transform: none;
            letter-spacing: 0;
        }
        .finish-options { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
        .finish-more { display: none; }
        .finish-more.visible { display: contents; }
        .btn-more-finishes {
            margin: 0;
            border: 0;
            background: #ececec;
            color: #4a4a4a;
            font-size: 11px;
            font-weight: 700;
            padding: 7px 10px;
            border-radius: 8px;
            cursor: pointer;
            letter-spacing: 0.01em;
        }
        .finish-option {
            display: inline-flex;
            align-items: center;
            gap: 0;
            cursor: pointer;
            padding: 7px 10px;
            min-height: 0;
            border-radius: 8px;
            border: 0;
            background: #fff;
            font-size: 12px;
            font-weight: 600;
            color: #3a3a3a;
            line-height: 1.15;
            box-shadow: 0 0 0 1px #d8d8d8 inset;
        }
        .finish-option:active { transform: scale(0.97); }
        .finish-option:has(input:checked) {
            background: #fff;
            color: #c8102e;
            box-shadow: 0 0 0 1.5px #c8102e inset;
            font-weight: 700;
        }
        .finish-option input {
            position: absolute;
            opacity: 0;
            width: 0;
            height: 0;
            pointer-events: none;
        }
        .finish-option.locked {
            background: #fff5f5;
            color: #c8102e;
            box-shadow: 0 0 0 1px #f0b8bf inset;
            cursor: default;
        }
        .finish-option.locked:has(input:checked) {
            background: #fff5f5;
            color: #c8102e;
            box-shadow: 0 0 0 1.5px #c8102e inset;
        }
        .children {
            display: none;
            flex-direction: column;
            gap: 4px;
            margin: 4px 0 6px 12px;
        }
        .children.visible { display: flex; }
        .finish-options .children,
        .finish-more .children { width: 100%; }
        .calc-bar {
            position: static;
            width: 100%;
            padding: 0 0 8px;
            background: transparent;
            border: 0;
        }
        .btn-calc {
            width: 100%;
            padding: 14px;
            font-size: 15px;
            font-weight: 800;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            border: none;
            border-radius: 10px;
            background: #c8102e;
            color: #fff;
            cursor: pointer;
        }
        .btn-calc:active { transform: scale(0.985); }
        .btn-calc:disabled { opacity: 0.4; cursor: not-allowed; transform: none; }
        .loader {
            display: none;
            text-align: center;
            padding: 14px;
            color: #c8102e;
            font-weight: 600;
        }
        .loader.visible { display: block; }
        .spinner {
            width: 28px;
            height: 28px;
            margin: 0 auto 8px;
            border: 3px solid #f8d0d6;
            border-top-color: #c8102e;
            border-radius: 50%;
            animation: spin 0.7s linear infinite;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
        .result {
            display: none;
            background: #0f172a;
            color: #e2e8f0;
            border-radius: 10px;
            padding: 10px;
            white-space: pre-wrap;
            word-break: break-word;
            font-size: 0.72rem;
            max-height: 280px;
            overflow: auto;
        }
        .result.visible { display: block; }
        .error {
            display: none;
            background: #fff;
            color: #ff3b30;
            padding: 8px 10px;
            border-radius: 10px;
            font-size: 13px;
            margin-bottom: 8px;
        }
        .error.visible { display: block; }
        .empty { font-size: 13px; color: #8e8e93; padding: 4px 0; }
        .upping-source-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4px;
            background: #f3f3f3;
            border-radius: 10px;
            padding: 3px;
        }
        .upping-source-option {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0;
            cursor: pointer;
            border: 0;
            border-radius: 8px;
            padding: 7px 6px;
            background: transparent;
            text-align: center;
        }
        .upping-source-option input { position: absolute; opacity: 0; pointer-events: none; }
        .upping-source-option .src-copy { display: flex; flex-direction: column; gap: 1px; }
        .upping-source-option .src-title { font-size: 13px; font-weight: 700; color: #3c3c43; }
        .upping-source-option .src-sub { display: none; }
        .upping-source-option.selected {
            background: #fff;
            box-shadow: 0 0 0 1.5px #c8102e inset;
        }
        .upping-source-option.selected .src-title { color: #c8102e; }
        .rtu-response-card {
            margin-top: 0;
            background: #fff;
            padding: 14px;
            border-radius: 14px;
            box-shadow: 0 8px 24px rgba(80, 50, 20, 0.08);
        }
        .rtu-response-empty { color: #8e8e93; text-align: center; padding: 8px 4px; font-size: 13px; }
        .bd-card {
            background: #1c2430;
            color: #e8edf3;
            border-radius: 16px;
            padding: 12px;
        }
        .bd-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 10px;
        }
        .bd-head h2 { font-size: 15px; font-weight: 800; color: #fff; margin: 0; }
        .bd-head p { font-size: 11px; color: #94a3b8; margin: 2px 0 0; }
        .bd-qty {
            background: #134e4a;
            color: #5eead4;
            font-size: 11px;
            font-weight: 800;
            border-radius: 999px;
            padding: 5px 8px;
            white-space: nowrap;
        }
        .bd-pills {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin-bottom: 8px;
        }
        .bd-pill {
            text-align: center;
            border: 0;
            border-radius: 999px;
            padding: 10px 8px;
            font-size: 13px;
            font-weight: 800;
            color: #fff;
            cursor: pointer;
            pointer-events: auto;
        }
        .bd-val.cheaper { color: #34d399 !important; font-weight: 400; }
        .bd-val.dearer { color: #f87171 !important; font-weight: 400; }
        .bd-pill.cheaper { background: #065f46; }
        .bd-pill.dearer { background: #9f1239; }
        .bd-row {
            display: grid;
            grid-template-columns: 1.15fr 1fr 1fr;
            gap: 6px;
            align-items: center;
            padding: 6px 0;
            border-bottom: 1px solid rgba(148,163,184,0.12);
            font-size: 12px;
        }
        .bd-row:last-child { border-bottom: 0; }
        .bd-label { color: #fff; font-weight: 400; }
        .bd-val {
            text-align: center;
            color: #fff;
            font-variant-numeric: tabular-nums;
            cursor: default;
            font-weight: 400;
        }
        .bd-val.box {
            background: #0f172a;
            border-radius: 8px;
            padding: 6px 4px;
        }
        .bd-row.bd-plain .bd-val,
        .bd-row.bd-plain .bd-val.cheaper,
        .bd-row.bd-plain .bd-val.dearer {
            color: #fff !important;
        }
        .bd-row.bd-bold .bd-val,
        .bd-row.bd-bold .bd-label { font-weight: 700; }
        .bd-row.total .bd-val { font-size: 13px; font-weight: 400; }
        .bd-row.total .bd-label { color: #fff; font-weight: 400; }
        .bd-row.bd-shared {
            grid-template-columns: 1.15fr 1fr 1fr;
        }
        .bd-row.bd-shared .bd-label {
            color: #fff;
            font-weight: 700;
        }
        .bd-row.bd-shared .bd-val {
            grid-column: 2 / 4;
            color: #fff !important;
            font-weight: 700;
            background: #0f172a;
            border-radius: 8px;
            padding: 6px 4px;
        }
        .bd-row.bd-ai { display: none; }
        .bd-row.bd-ai .bd-label { color: #7dd3fc; font-weight: 800; }
        .bd-row.bd-ai .bd-val {
            background: #082f49;
            color: #e0f2fe !important;
            border-radius: 8px;
            padding: 6px 4px;
            font-weight: 800;
        }
        .bd-ai-meta {
            font-size: 10px;
            font-weight: 500;
            color: #7dd3fc;
            display: block;
            margin-top: 2px;
        }
        .bd-ai-total {
            display: block;
            margin-top: 3px;
            font-size: 10px;
            font-weight: 600;
            color: #94a3b8;
        }
        .bd-export { margin-top: 12px; padding-top: 10px; border-top: 1px solid rgba(148,163,184,0.16); }
        .bd-export-label {
            font-size: 10px; font-weight: 800; letter-spacing: 0.08em;
            color: #94a3b8; margin-bottom: 8px;
        }
        .bd-export-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }
        .bd-export-btn {
            border: 0;
            border-radius: 10px;
            padding: 10px 8px;
            font-size: 12px;
            font-weight: 800;
            color: #fff;
            cursor: pointer;
        }
        .bd-export-btn.copy-pk { background: #0d9488; }
        .bd-export-btn.copy-ko { background: #2563eb; }
        .rtu-plan-wrap {
            margin-bottom: 12px;
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 10px;
        }
        .rtu-plan-press-title {
            font-size: 0.85rem;
            font-weight: 800;
            margin: 0 0 8px;
            padding-bottom: 6px;
            border-bottom: 2px solid #0f172a;
        }
        .rtu-plan-press-title.pk { color: #065f46; }
        .rtu-plan-press-title.komori { color: #991b1b; }
        .rtu-price-meta { font-size: 0.7rem; color: #334155; line-height: 1.45; word-break: break-word; }
        .rtu-calculated-summary {
            background: #fff;
            border: 0;
            border-radius: 12px;
            margin-bottom: 10px;
            overflow: hidden;
        }
        .rtu-calculated-summary table { width: 100%; border-collapse: collapse; min-width: 280px; }
        .rtu-calculated-summary th, .rtu-calculated-summary td {
            padding: 12px;
            text-align: left;
            border-bottom: 0.5px solid rgba(60,60,67,0.18);
            font-size: 13px;
        }
        .rtu-calculated-summary th { background: #f2f2f7; color: #6e6e73; font-weight: 600; }
        .rtu-calculated-summary td.name { font-weight: 700; }
        .rtu-calculated-summary tr.pk td.name { color: #065f46; }
        .rtu-calculated-summary tr.komori td.name { color: #991b1b; }
        .rtu-calculated-summary td.money { font-variant-numeric: tabular-nums; white-space: nowrap; }
        .rtu-plan-form h1 { font-size: 1rem; font-weight: 700; margin: 6px 0 10px; text-align: center; }
        .rtu-main-tables { display: grid; grid-template-columns: 1fr; gap: 8px; }
        .rtu-main-table1 { border: 1px solid #000; background: #fff; }
        .rtu-main-table1 h4, .rtu-form2 h4 {
            margin: 0; padding: 5px 8px; border-bottom: 1px solid #000; font-size: 0.72rem; font-weight: 700;
        }
        .rtu-main-table1 table { width: 100%; border-collapse: collapse; }
        .rtu-main-table1 th, .rtu-main-table1 td { padding: 3px 6px; font-size: 0.68rem; text-align: left; }
        .rtu-main-table1 th { border-right: 1px solid #000; width: 42%; }
        .rtu-form2 { overflow-x: auto; }
        .rtu-form2 table { width: 100%; min-width: 420px; border-collapse: collapse; border: 1px solid #000; }
        .rtu-form2 th, .rtu-form2 td {
            border-right: 1px solid #000; border-bottom: 1px solid #000;
            padding: 4px; font-size: 0.62rem; text-align: center;
        }
        .rtu-plan-image { margin-top: 10px; text-align: center; }
        .rtu-plan-image img { max-width: 100%; height: auto; max-height: 42vh; border: 1px solid #e2e8f0; }
        .rtu-plan-image embed { max-height: 42vh; }
        .rtu-summary { margin-top: 14px; background: #fff; border: 1px solid #000; padding: 8px; }
        .rtu-summary h3 { text-align: center; font-size: 1.05rem; font-weight: 800; margin: 4px 0 10px; }
        .rtu-summary h4 {
            margin: 8px 0 0; padding: 5px 8px; border: 1px solid #000; border-bottom: 0;
            font-size: 0.72rem; font-weight: 700; background: #fff;
        }
        .rtu-summary table { width: 100%; border-collapse: collapse; border: 1px solid #000; margin-bottom: 8px; font-size: 0.62rem; }
        .rtu-summary th, .rtu-summary td {
            border-right: 1px solid #000; border-bottom: 1px solid #000;
            padding: 4px; text-align: center;
        }
        .rtu-summary td.name, .rtu-summary th:first-child { text-align: left; }
        .rtu-summary .totals td { font-weight: 700; }
        .rtu-json-toggle { margin: 8px 0; font-size: 0.7rem; font-weight: 600; color: #475569; cursor: pointer; }
        #apiResponseContent {
            display: none; margin: 0; padding: 10px; background: #0f172a; color: #e2e8f0;
            border-radius: 8px; font-size: 0.65rem; white-space: pre-wrap; word-break: break-word;
            max-height: 220px; overflow: auto;
        }
        #apiResponseLoader { display: none; text-align: center; padding: 18px 8px; }
        .rtu-calculated-summary tbody tr { cursor: pointer; }
        .rtu-calculated-summary tbody tr:active { background: #f1f5f9; }
        @media (max-width: 380px) {
            .qty-row { grid-template-columns: 1fr 1fr; }
            .total-units-box { grid-column: 1 / -1; }
        }
        .plan-modal {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 9999;
            background: rgba(0, 0, 0, 0.35);
            padding: 0;
            overflow: hidden;
            -webkit-overflow-scrolling: touch;
        }
        .plan-modal.visible { display: flex; align-items: flex-end; justify-content: center; }
        .plan-modal-box {
            width: 100%;
            max-width: 430px;
            margin: 0 auto;
            background: #f6eadc;
            border-radius: 18px 18px 0 0;
            box-shadow: 0 -8px 40px rgba(0,0,0,0.2);
            overflow: hidden;
            max-height: 92dvh;
            display: flex;
            flex-direction: column;
            animation: sheet-up 0.28s ease;
        }
        @keyframes sheet-up {
            from { transform: translateY(24px); opacity: 0.6; }
            to { transform: translateY(0); opacity: 1; }
        }
        .plan-modal-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 14px 16px 12px;
            background: #fff;
            color: #1c1c1e;
            border-bottom: 0.5px solid rgba(60,60,67,0.18);
        }
        .plan-modal-head:before {
            content: '';
            position: absolute;
            left: 50%;
            top: 6px;
            width: 36px;
            height: 5px;
            margin-left: -18px;
            border-radius: 99px;
            background: #c7c7cc;
        }
        .plan-modal-head { position: relative; padding-top: 18px; }
        .plan-modal-head h3 { font-size: 17px; font-weight: 700; }
        .plan-modal-close {
            border: 0;
            background: #e5e5ea;
            color: #1c1c1e;
            width: 30px;
            height: 30px;
            border-radius: 15px;
            font-size: 1.05rem;
            cursor: pointer;
            line-height: 1;
        }
        .plan-modal-body { padding: 12px 16px calc(20px + env(safe-area-inset-bottom, 0px)); overflow: auto; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="app-body">
    <div class="estimator-card">
        <div class="estimator-head">
            <h1>Folding Carton Estimator</h1>
            <p>Carton pricing calculator</p>
        </div>
        <div class="estimator-body">

    <div class="card">
        <div class="spec-block">
            <div class="mini-field">
                <label class="hint" for="product-select">Product</label>
                <select id="product-select" class="form-control">
                    <option value="">Select product</option>
                </select>
            </div>
        </div>
        <div id="card-dims" class="disabled">
            <div class="spec-block">
                <div class="dim-row" id="dim-row">
                    <div class="empty">Select a product first.</div>
                </div>
            </div>
            <div class="spec-block">
                <div class="mini-field">
                    <label class="hint" for="material-select">Material</label>
                    <select id="material-select" class="form-control">
                        <option value="">Select material</option>
                    </select>
                </div>
            </div>
            <div class="qty-row spec-block">
                <div class="mini-field">
                    <label class="hint" for="no-of-ups">Designs (SKUs)</label>
                    <input type="number" min="1" step="1" id="no-of-ups" class="form-control" value="1">
                </div>
                <div class="mini-field">
                    <label class="hint" for="qty">Qty / Design</label>
                    <input type="number" min="1" step="1" id="qty" class="form-control" value="1000">
                </div>
                <div class="mini-field total-units-box">
                    <label class="hint">Total Units</label>
                    <div class="total-units-value" id="total-units">1,000</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card disabled" id="card-finishes">
        <div class="card-title">Finishing Options</div>
        <div id="finish-wrap">
            <div class="empty">Select a product first.</div>
        </div>
    </div>

    <div class="card" id="card-upping-source">
        <div class="card-title">Upping</div>
        <div class="upping-source-row">
            <label class="upping-source-option selected">
                <input type="radio" name="upping_source" value="dct" checked>
                <span class="src-copy">
                    <span class="src-title">DCT</span>
                    <span class="src-sub">DCT nesting</span>
                </span>
            </label>
            <label class="upping-source-option">
                <input type="radio" name="upping_source" value="imp">
                <span class="src-copy">
                    <span class="src-title">IMP</span>
                    <span class="src-sub">IMP nesting</span>
                </span>
            </label>
        </div>
    </div>

    <div class="calc-bar">
        <button type="button" class="btn-calc" id="btn-calc" disabled>Calculate Estimate</button>
    </div>
        </div>
    </div>

    <div class="error" id="error"></div>
    <div class="card rtu-response-card">
        <div class="rtu-response-empty" id="apiResponseEmpty">Submit to see plans and prices here.</div>
        <div id="apiResponseLoader">
            <div class="spinner"></div>
        </div>
        <div id="apiResponsePlans"></div>
    </div>
    </div>
</div>

<div class="plan-modal" id="plan-modal">
    <div class="plan-modal-box">
        <div class="plan-modal-head">
            <h3 id="plan-modal-title">Plan detail</h3>
            <button type="button" class="plan-modal-close" id="plan-modal-close">&times;</button>
        </div>
        <div class="plan-modal-body" id="plan-modal-body"></div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    const products = @json($productsPayload);
    const materials = @json($materialsPayload);
    const defaultMaterialId = {{ (int) $defaultMaterialId }};
    const optionsUrl = '{{ url('folding-carton-mobile/product') }}';
    const calcUrl = '{{ url('folding-carton-mobile/calculate') }}';
    const predictAiUrl = '{{ url('folding-carton-mobile/predict-ai') }}';
    const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    let selectedProductId = null;
    let currentOptions = null;

    const productSelect = document.getElementById('product-select');
    const dimRow = document.getElementById('dim-row');
    const finishWrap = document.getElementById('finish-wrap');
    const materialSelect = document.getElementById('material-select');
    const btnCalc = document.getElementById('btn-calc');
    const errorBox = document.getElementById('error');

    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function setReadyCards(ready) {
        ['card-dims', 'card-finishes'].forEach(function (id) {
            document.getElementById(id).classList.toggle('disabled', !ready);
        });
        updateCalcButton();
    }

    function showError(message) {
        errorBox.textContent = message || 'Something went wrong.';
        errorBox.classList.add('visible');
    }

    function hideError() {
        errorBox.classList.remove('visible');
        errorBox.textContent = '';
    }

    function renderProducts() {
        products.forEach(function (p) {
            const option = document.createElement('option');
            option.value = p.id;
            option.textContent = p.name;
            if (p.image) {
                option.setAttribute('data-image', p.image);
            }
            productSelect.appendChild(option);
        });

        function formatProduct(option) {
            if (!option.id) {
                return option.text;
            }
            const image = $(option.element).data('image');
            const imgHtml = image
                ? '<img src="' + escapeHtml(image) + '" alt="">'
                : '<span class="ph">No img</span>';
            return $('<span class="select2-product-option">' + imgHtml + '<span>' + escapeHtml(option.text) + '</span></span>');
        }

        $('#product-select').select2({
            placeholder: 'Select product',
            allowClear: true,
            width: '100%',
            dropdownParent: $(document.body),
            templateResult: formatProduct,
            templateSelection: formatProduct
        }).on('change', function () {
            loadProduct($(this).val());
        });
    }

    function loadProduct(id) {
        if (!id) {
            selectedProductId = null;
            currentOptions = null;
            setReadyCards(false);
            dimRow.innerHTML = '<div class="empty">Select a product first.</div>';
            finishWrap.innerHTML = '<div class="empty">Select a product first.</div>';
            return;
        }
        selectedProductId = id;
        currentOptions = null;
        setReadyCards(false);
        hideError();
        fetch(optionsUrl + '/' + id, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (res) { return res.json(); })
            .then(function (json) {
                if (!json.success) {
                    showError(json.message);
                    return;
                }
                currentOptions = json;
                renderDimensions(json.product.dimension_names);
                renderFinishes(json.finish_groups || []);
                setReadyCards(true);
                clearPrices();
            })
            .catch(function () {
                showError('Could not load product options.');
            });
    }

    function renderDimensions(names) {
        dimRow.innerHTML = names.map(function (name, index) {
            return '<div class="dim-field"><label>' + escapeHtml(name) + '</label>' +
                '<input type="number" min="0.001" step="0.001" class="form-control dim-input" data-index="' + index + '"></div>';
        }).join('');
    }

    function normalizeFinishName(name) {
        return String(name || '').toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim();
    }

    const COATING_PRIMARY = ['gloss finish', 'matte finish', 'soft touch finish', 'spot uv', 'dripoff uv'];
    const FOIL_PRIMARY = ['embossing', 'cold foil'];
    const COATING_HINTS = COATING_PRIMARY.concat(['3d raised spot uv', 'aq semi gloss', 'aq semi matte', 'drip off uv', 'drip off']);
    const FOIL_HINTS = FOIL_PRIMARY.concat([
        'debossing', 'micro deep embossing', 'silver hot foil', 'silver spot raised foil',
        'holo hot foil', 'holo spot raised foil', 'hot foil'
    ]);

    function finishKind(finish) {
        const n = normalizeFinishName(finish.name);
        if (n === 'drip off uv' || n === 'drip off') {
            return 'dripoff uv';
        }
        return n;
    }

    function groupPrimarySet(group) {
        const names = (group.finishes || []).map(finishKind);
        const coatingHits = names.filter(function (n) { return COATING_HINTS.indexOf(n) !== -1; }).length;
        const foilHits = names.filter(function (n) { return FOIL_HINTS.indexOf(n) !== -1; }).length;
        if (coatingHits >= 2) {
            return COATING_PRIMARY.concat(['drip off uv', 'drip off']);
        }
        if (foilHits >= 2) {
            return FOIL_PRIMARY;
        }
        return null;
    }

    function renderFinishItem(finish) {
        const auto = !!finish.auto_selected;
        const locked = !!finish.locked;
        const children = (finish.children || []).map(function (child) {
            const childChecked = child.auto_selected || (auto && child.locked) ? ' checked' : '';
            const childDisabled = child.locked ? ' disabled' : '';
            const childClass = child.locked ? ' finish-option locked' : 'finish-option';
            return '<label class="' + childClass + '"><input type="checkbox" class="child-finish" data-parent="' + finish.id + '" value="' + child.id + '"' + childChecked + childDisabled + '><span>' +
                escapeHtml(child.name) + '</span></label>';
        }).join('');
        const showChildren = auto && children;
        const childWrap = children
            ? '<div class="children' + (showChildren ? ' visible' : '') + '" data-parent-children="' + finish.id + '">' + children + '</div>'
            : '';
        const parentClass = locked ? 'finish-option locked' : 'finish-option';
        return '<label class="' + parentClass + '"><input type="checkbox" class="parent-finish" data-has-children="' + (children ? '1' : '0') + '" data-default-child="' + (finish.default_child_id || '') + '" value="' + finish.id + '"' +
            (auto ? ' checked' : '') + (locked ? ' disabled' : '') + '><span>' +
            escapeHtml(finish.name) + '</span></label>' + childWrap;
    }

    function renderFinishes(groups) {
        if (!groups.length) {
            finishWrap.innerHTML = '<div class="empty">No finishes for this product.</div>';
            return;
        }
        function finishGroupOrder(group) {
            const n = normalizeFinishName(group.attribute_name);
            if (n.indexOf('print') !== -1) return 1;
            if (n.indexOf('lamin') !== -1 || n.indexOf('coat') !== -1) return 2;
            if (n.indexOf('extra') !== -1) return 3;
            if (n.indexOf('standard') !== -1) return 4;
            if (n.indexOf('add') !== -1) return 5;
            return 99;
        }

        finishWrap.innerHTML = groups.slice().sort(function (a, b) {
            return finishGroupOrder(a) - finishGroupOrder(b);
        }).map(function (group, groupIndex) {
            const primarySet = groupPrimarySet(group);
            let primaryHtml = '';
            let moreHtml = '';
            let moreHasChecked = false;
            (group.finishes || []).forEach(function (finish) {
                const html = renderFinishItem(finish);
                const kind = finishKind(finish);
                const isPrimary = !primarySet || primarySet.indexOf(kind) !== -1;
                if (isPrimary) {
                    primaryHtml += html;
                } else {
                    moreHtml += html;
                    if (finish.auto_selected) {
                        moreHasChecked = true;
                    }
                }
            });
            const moreCount = (group.finishes || []).filter(function (finish) {
                return primarySet && primarySet.indexOf(finishKind(finish)) === -1;
            }).length;
            const moreBlock = moreHtml
                ? '<span class="finish-more' + (moreHasChecked ? ' visible' : '') + '" data-more-group="' + groupIndex + '">' + moreHtml + '</span>' +
                    '<button type="button" class="btn-more-finishes" data-more-toggle="' + groupIndex + '" data-more-count="' + moreCount + '">' +
                    (moreHasChecked ? 'Less' : '+' + moreCount + ' More') + '</button>'
                : '';
            return '<div class="finish-group"><div class="finish-group-head"><div class="finish-group-name">' + escapeHtml(group.attribute_name) + '</div></div>' +
                '<div class="finish-options">' + primaryHtml + moreBlock + '</div></div>';
        }).join('');
    }

    function initMaterialSelect() {
        var $material = $('#material-select');
        if ($material.hasClass('select2-hidden-accessible')) {
            $material.select2('destroy');
        }
        $material.select2({
            placeholder: 'Select material',
            allowClear: true,
            width: '100%',
            dropdownParent: $(document.body)
        }).off('change.material').on('change.material', function () {
            updateCalcButton();
        });
    }

    function renderMaterials(list) {
        materialSelect.innerHTML = '<option value="">Select material</option>' + list.map(function (m) {
            return '<option value="' + m.id + '">' + escapeHtml(m.name) + '</option>';
        }).join('');
        initMaterialSelect();
        var hasDefault = list.some(function (m) { return parseInt(m.id, 10) === defaultMaterialId; });
        if (hasDefault) {
            $('#material-select').val(String(defaultMaterialId)).trigger('change');
        }
    }

    function allDimsFilled() {
        const inputs = document.querySelectorAll('.dim-input');
        if (!inputs.length) return false;
        return Array.from(inputs).every(function (input) {
            return parseFloat(input.value) > 0;
        });
    }

    function parentChildValid() {
        const parents = document.querySelectorAll('.parent-finish:checked');
        for (let i = 0; i < parents.length; i++) {
            if (parents[i].getAttribute('data-has-children') !== '1') continue;
            const wrap = document.querySelector('[data-parent-children="' + parents[i].value + '"]');
            if (!wrap) continue;
            if (!wrap.querySelector('.child-finish:checked')) {
                return false;
            }
        }
        return true;
    }

    function updateTotalUnits() {
        const designs = parseInt(document.getElementById('no-of-ups').value, 10) || 0;
        const qty = parseFloat(document.getElementById('qty').value) || 0;
        const el = document.getElementById('total-units');
        if (el) {
            el.textContent = (designs * qty).toLocaleString();
        }
    }

    function updateCalcButton() {
        const ready = !!selectedProductId
            && allDimsFilled()
            && !!materialSelect.value
            && parseInt(document.getElementById('no-of-ups').value, 10) >= 1
            && parseFloat(document.getElementById('qty').value) >= 1
            && parentChildValid();
        btnCalc.disabled = !ready;
    }

    function selectedFinishIds() {
        const ids = [];
        document.querySelectorAll('.parent-finish:checked, .child-finish:checked').forEach(function (el) {
            ids.push(parseInt(el.value, 10));
        });
        return ids;
    }

    function isQuoteField(el) {
        if (!el || !el.classList) return false;
        return el.classList.contains('dim-input')
            || el.classList.contains('parent-finish')
            || el.classList.contains('child-finish')
            || el.id === 'no-of-ups'
            || el.id === 'qty'
            || el.id === 'material-select'
            || el.id === 'product-select'
            || el.name === 'upping_source';
    }

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-more-toggle]');
        if (!btn) return;
        const wrap = document.querySelector('[data-more-group="' + btn.getAttribute('data-more-toggle') + '"]');
        if (!wrap) return;
        const open = wrap.classList.toggle('visible');
        const count = btn.getAttribute('data-more-count') || '';
        btn.textContent = open ? 'Less' : '+' + count + ' More';
    });

    document.addEventListener('change', function (e) {
        if (e.target.classList.contains('parent-finish')) {
            const wrap = document.querySelector('[data-parent-children="' + e.target.value + '"]');
            if (wrap) {
                wrap.classList.toggle('visible', e.target.checked);
                if (!e.target.checked) {
                    wrap.querySelectorAll('input:not(:disabled)').forEach(function (input) { input.checked = false; });
                } else if (e.target.dataset.defaultChild && !wrap.querySelector('input:checked')) {
                    const preferred = wrap.querySelector('input[value="' + e.target.dataset.defaultChild + '"]');
                    if (preferred && !preferred.disabled) preferred.checked = true;
                }
            }
        }
        updateCalcButton();
        updateTotalUnits();
        if (isQuoteField(e.target)) {
            clearPrices();
        }
    });

    $(document).on('change', 'input[name="upping_source"]', function () {
        $('.upping-source-option').removeClass('selected');
        $(this).closest('.upping-source-option').addClass('selected');
        clearPrices();
    });

    document.addEventListener('input', function (e) {
        updateCalcButton();
        updateTotalUnits();
        if (isQuoteField(e.target)) {
            clearPrices();
        }
    });

    function getResponseImageUrls(payload) {
        if (payload.image_urls && payload.image_urls.length) {
            return payload.image_urls;
        }
        const apiData = payload.data || {};
        const paths = apiData.image_paths || payload.image_paths || [];
        if (!paths.length) {
            return [];
        }
        const base = window.location.origin;
        return paths.map(function (path) {
            const normalized = String(path).replace(/\\/g, '/');
            const match = normalized.match(/real_time_upping\/.+$/i);
            return match ? (base + '/' + match[0]) : null;
        }).filter(Boolean);
    }

    function formatMoney(value) {
        const num = parseFloat(value);
        if (isNaN(num)) {
            return '-';
        }
        return '$' + num.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 3 });
    }

    function formatPlainNumber(value) {
        const num = parseFloat(value);
        if (isNaN(num)) {
            return value === 0 ? '0' : '-';
        }
        return num.toLocaleString(undefined, { maximumFractionDigits: 3 });
    }

    function formatPercent(value) {
        const num = parseFloat(value);
        if (isNaN(num)) {
            return '-';
        }
        return num.toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 2 }) + '%';
    }

    function renderPlanImage(url, alt) {
        if (!url) {
            return '';
        }
        const isPdf = /\.pdf(\?|$)/i.test(url);
        if (isPdf) {
            return '<div class="rtu-plan-image">' +
                '<embed src="' + url + '" type="application/pdf" width="100%" height="280">' +
                '<div><a href="' + url + '" target="_blank">Open nesting PDF</a></div></div>';
        }
        return '<div class="rtu-plan-image"><a href="' + url + '" target="_blank">' +
            '<img src="' + url + '" alt="' + (alt || 'Nesting') + '"></a></div>';
    }

    function renderPlanForm(form) {
        if (!form) {
            return '';
        }
        const sheet = form.sheet || {};
        let html = '<div class="rtu-plan-form">';
        html += '<h1>Form ' + (form.form_index || 1) + '</h1>';
        html += '<div class="rtu-main-tables"><div class="rtu-sheet-col">';
        html += '<div class="rtu-main-table1"><h4>Sheet</h4><table>';
        html += '<tr><th>Material</th><td>' + (sheet.material || '-') + '</td></tr>';
        html += '<tr><th>Size</th><td>' + (sheet.size || '-') + '</td></tr>';
        html += '<tr><th>Copies</th><td>' + (sheet.copies_display || '-') + '</td></tr>';
        html += '<tr><th>Area</th><td>' + (sheet.carton_area_cm2 ? formatPlainNumber(sheet.carton_area_cm2) + ' cm²' : '-') + '</td></tr>';
        html += '<tr><th>Press</th><td>' + (sheet.press || '-') + '</td></tr>';
        html += '</table></div>';
        html += '<div class="rtu-main-table1"><h4>Cost details</h4><table>';
        (form.cost_details || []).forEach(function (row) {
            if (/waste/i.test(String(row.name || ''))) return;
            const val = row.is_money ? formatMoney(row.value) : formatPlainNumber(row.value);
            html += '<tr><th>' + (row.name || '-') + '</th><td>' + val + '</td></tr>';
        });
        html += '</table></div></div>';
        html += '<div class="rtu-form2"><h4>Form ' + (form.form_index || 1) + '</h4>';
        html += '<table><thead><tr><th>Name</th><th>Ups</th><th>Required Qty</th><th>Output Qty</th>' +
            '<th>Area usage</th><th>Unit Price</th><th>Total Price</th></tr></thead><tbody>';
        (form.components || []).forEach(function (comp) {
            html += '<tr><td>' + (comp.name || '-') + '</td><td>' + (comp.ups || 0) + '</td>' +
                '<td>' + (comp.required_qty || 0) + '</td><td>' + (comp.output_qty || 0) + '</td>' +
                '<td>' + (comp.area_usage !== '' && comp.area_usage != null ? (comp.area_usage + ' %') : '-') + '</td>' +
                '<td>' + formatMoney(comp.unit_price) + '</td><td>' + formatMoney(comp.total_price) + '</td></tr>';
        });
        html += '</tbody></table></div></div>';
        html += renderPlanImage(form.image_url, 'Form ' + (form.form_index || 1));
        html += '</div>';
        return html;
    }

    function renderPlanBlock(title, className, price) {
        if (!price) {
            return '<div class="empty">No plan detail available.</div>';
        }
        let html = '<div class="rtu-plan-wrap">';
        html += '<div class="rtu-plan-press-title ' + className + '">' + title + '</div>';
        html += '<div class="rtu-price-meta">Product: ' + formatMoney(price.product_total) +
            ' · Shipment: ' + formatMoney(price.shipment) +
            ' · Weight: ' + formatPlainNumber(price.shipment_weight) + ' kg' +
            (price.carton_area_cm2 ? (' · Area: ' + formatPlainNumber(price.carton_area_cm2) + ' cm²') : '') +
            ' · <strong>Total: ' + formatMoney(price.total) + '</strong>' +
            ' · Unit: ' + formatMoney(price.unit_price) + '</div>';
        (price.forms || []).forEach(function (form) {
            html += renderPlanForm(form);
        });
        html += renderCombinedSummary(price);
        html += '</div>';
        return html;
    }

    function renderCombinedSummary(price) {
        const forms = (price && price.forms) ? price.forms : [];
        if (!forms.length) {
            return '';
        }
        let html = '<div class="rtu-summary"><h3>SUMMARY</h3>';
        forms.forEach(function (form) {
            const sheet = form.sheet || {};
            html += '<h4>Form ' + (form.form_index || 1) + ': ' + (sheet.copies_display || '') + '</h4>';
            html += '<table><thead><tr><th>Name</th><th>Ups</th><th>Required Qty</th><th>Output Qty</th>' +
                '<th>Area usage</th><th>Unit Price</th><th>Total Price</th></tr></thead><tbody>';
            (form.components || []).forEach(function (comp) {
                html += '<tr><td class="name">' + (comp.name || '-') + '</td><td>' + (comp.ups || 0) + '</td>' +
                    '<td>' + (comp.required_qty || 0) + '</td><td>' + (comp.output_qty || 0) + '</td>' +
                    '<td>' + (comp.area_usage !== '' && comp.area_usage != null ? (comp.area_usage + ' %') : '-') + '</td>' +
                    '<td>' + formatMoney(comp.unit_price) + '</td><td>' + formatMoney(comp.total_price) + '</td></tr>';
            });
            html += '</tbody></table>';
        });

        const merged = {};
        forms.forEach(function (form) {
            (form.components || []).forEach(function (comp) {
                const key = String(comp.name || 'SKU');
                if (!merged[key]) {
                    merged[key] = { name: key, qty: 0, total: 0 };
                }
                merged[key].qty += parseFloat(comp.required_qty) || 0;
                merged[key].total += parseFloat(comp.total_price) || 0;
            });
        });
        html += '<h4>Components</h4><table><thead><tr><th>Name</th><th>Required Qty</th><th>Unit Price</th><th>Total Price</th></tr></thead><tbody>';
        let componentsTotal = 0;
        Object.keys(merged).forEach(function (key) {
            const row = merged[key];
            componentsTotal += row.total;
            const unit = row.qty > 0 ? (row.total / row.qty) : 0;
            html += '<tr><td class="name">' + row.name + '</td><td>' + row.qty + '</td>' +
                '<td>' + formatMoney(unit) + '</td><td>' + formatMoney(row.total) + '</td></tr>';
        });
        html += '<tr class="totals"><td></td><td></td><td>Total</td><td>' + formatMoney(componentsTotal) + '</td></tr></tbody></table>';

        const costs = {};
        forms.forEach(function (form) {
            (form.cost_details || []).forEach(function (row) {
                if (row.is_total) return;
                const name = String(row.name || '');
                if (!name) return;
                if (/shipment/i.test(name)) return;
                if (/waste/i.test(name)) return;
                if (/^area\b/i.test(name)) return;
                if (!costs[name]) {
                    costs[name] = { name: name, value: 0, qty: 0, rate: 0, is_money: !!row.is_money };
                }
                costs[name].value += parseFloat(row.value) || 0;
                costs[name].qty += parseFloat(row.qty) || 0;
                if (row.is_money) {
                    costs[name].is_money = true;
                }
            });
        });
        html += '<h4>Cost Break Down</h4><table><thead><tr><th>Narrations</th><th>Qty</th><th>@</th><th>Total</th></tr></thead><tbody>';
        Object.keys(costs).forEach(function (name) {
            const row = costs[name];
            const qty = row.qty;
            const rate = qty > 0 && row.is_money ? (row.value / qty) : (parseFloat(row.rate) || 0);
            const qtyText = qty ? formatPlainNumber(qty) : '';
            const rateText = row.is_money && (qty || rate) ? formatMoney(rate) : '';
            if (row.is_money) {
                html += '<tr><td class="name">' + row.name + '</td><td>' + qtyText + '</td><td>' + rateText + '</td><td>' + formatMoney(row.value) + '</td></tr>';
            } else {
                html += '<tr><td class="name">' + row.name + '</td><td>' + formatPlainNumber(row.value) + '</td><td></td><td></td></tr>';
            }
        });
        html += '<tr class="totals"><td class="name">Product Cost Total</td><td></td><td></td><td>' + formatMoney(price.product_total) + '</td></tr>';
        html += '<tr><td class="name">Area</td><td>' + formatPlainNumber(price.carton_area_cm2) + '</td><td></td><td></td></tr>';
        html += '<tr><td class="name">Shipment Weight</td><td>' + formatPlainNumber(price.shipment_weight) + '</td><td></td><td></td></tr>';
        html += '<tr class="totals"><td class="name">Shipment Cost</td><td></td><td></td><td>' + formatMoney(price.shipment) + '</td></tr>';
        html += '<tr class="totals"><td class="name">Final Total</td><td></td><td></td><td>' + formatMoney(price.total) + '</td></tr>';
        html += '</tbody></table></div>';
        return html;
    }

    function renderCalculatedSummary(pricing) {
        const pk = pricing.prices.pk_sm || null;
        const komori = pricing.prices.komori || null;
        if (!pk && !komori) {
            return '';
        }
        function metric(price, key, fallbackKey) {
            if (!price) return '-';
            const value = (typeof price[key] !== 'undefined' && price[key] !== null) ? price[key] : price[fallbackKey];
            return value;
        }
        function num(value) {
            const n = parseFloat(value);
            return isNaN(n) ? null : n;
        }
        function compareClass(left, right, isLeft) {
            const a = num(left);
            const b = num(right);
            if (a == null || b == null) return '';
            if (a === b) return ' cheaper';
            const cheaper = a < b;
            if (isLeft) return cheaper ? ' cheaper' : ' dearer';
            return cheaper ? ' dearer' : ' cheaper';
        }
        function cell(plan, text, boxed, tone) {
            if (!plan) return '<div class="bd-val">-</div>';
            return '<div class="bd-val' + (boxed ? ' box' : '') + tone + '">' + text + '</div>';
        }
        const qtyPerDesign = parseFloat(document.getElementById('qty').value) || 0;
        const designs = parseInt(document.getElementById('no-of-ups').value, 10) || 1;
        const qty = qtyPerDesign * designs;
        const pkUnit = metric(pk, 'unit_price');
        const koUnit = metric(komori, 'unit_price');
        const pkCalcUnit = metric(pk, 'calculated_unit', 'unit_price');
        const koCalcUnit = metric(komori, 'calculated_unit', 'unit_price');
        const pkCalcTotal = metric(pk, 'calculated_total', 'total');
        const koCalcTotal = metric(komori, 'calculated_total', 'total');
        const pkFinal = metric(pk, 'total');
        const koFinal = metric(komori, 'total');
        const pkProduct = metric(pk, 'product_total', 'total');
        const koProduct = metric(komori, 'product_total', 'total');
        const pkShip = metric(pk, 'shipment');
        const koShip = metric(komori, 'shipment');
        const pkWeight = metric(pk, 'shipment_weight');
        const koWeight = metric(komori, 'shipment_weight');
        const pkArea = metric(pk, 'carton_area_cm2');
        const koArea = metric(komori, 'carton_area_cm2');
        const pkPremium = metric(pk, 'premium_percentage');
        const koPremium = metric(komori, 'premium_percentage');
        const pkProductUnit = (qty > 0 && num(pkProduct) != null) ? num(pkProduct) / qty : null;
        const koProductUnit = (qty > 0 && num(koProduct) != null) ? num(koProduct) / qty : null;
        const pkShipUnit = (qty > 0 && num(pkShip) != null) ? num(pkShip) / qty : null;
        const koShipUnit = (qty > 0 && num(koShip) != null) ? num(koShip) / qty : null;
        const pkCostPerKg = (num(pkWeight) > 0 && num(pkCalcTotal) != null) ? (num(pkCalcTotal) / num(pkWeight)) : null;
        const koCostPerKg = (num(koWeight) > 0 && num(koCalcTotal) != null) ? (num(koCalcTotal) / num(koWeight)) : null;
        function row(label, pkVal, koVal, extraClass, boxed, plain, noColor, asPercent) {
            let pkText;
            let koText;
            if (asPercent) {
                pkText = formatPercent(pkVal);
                koText = formatPercent(koVal);
            } else if (plain) {
                pkText = formatPlainNumber(pkVal);
                koText = formatPlainNumber(koVal);
            } else {
                pkText = formatMoney(pkVal);
                koText = formatMoney(koVal);
            }
            const pkTone = noColor ? '' : compareClass(pkVal, koVal, true);
            const koTone = noColor ? '' : compareClass(pkVal, koVal, false);
            return '<div class="bd-row' + (extraClass ? ' ' + extraClass : '') + '"><div class="bd-label">' + label + '</div>' +
                cell(pk ? 'pk' : '', pkText, boxed, pkTone) +
                cell(komori ? 'komori' : '', koText, boxed, koTone) +
                '</div>';
        }
        function sharedRow(label, pkVal, koVal) {
            const value = (pkVal != null && pkVal !== '') ? pkVal : koVal;
            return '<div class="bd-row bd-shared bd-plain"><div class="bd-label">' + label + '</div>' +
                '<div class="bd-val">' + formatPlainNumber(value) + '</div></div>';
        }
        const pkPillTone = compareClass(pkFinal, koFinal, true).trim();
        const koPillTone = compareClass(pkFinal, koFinal, false).trim();
        return '<div class="bd-card">' +
            '<div class="bd-head"><div><h2>Price Breakdown</h2><p>PK SM vs Komori comparison</p></div>' +
            '<div class="bd-qty">' + qty.toLocaleString() + ' units</div></div>' +
            '<div class="bd-pills">' +
            (pk ? '<button type="button" class="bd-pill ' + (pkPillTone || 'pk') + ' bd-open-plan" data-plan="pk">PK SM</button>' : '<div></div>') +
            (komori ? '<button type="button" class="bd-pill ' + (koPillTone || 'komori') + ' bd-open-plan" data-plan="komori">Komori</button>' : '<div></div>') +
            '</div>' +
            sharedRow('Area', pkArea, koArea) +
            sharedRow('Weight (kg)', pkWeight, koWeight) +
            row('Product Cost / Unit', pkProductUnit, koProductUnit, 'bd-bold', false) +
            row('Shipment Cost / Unit', pkShipUnit, koShipUnit, 'bd-plain', false, false, true) +
            row('Total Unit Price', pkUnit, koUnit, 'bd-bold', true) +
            row('Premium Percentage', pkPremium, koPremium, 'bd-plain', false, false, true, true) +
            row('Calculated Unit Price', pkCalcUnit, koCalcUnit, 'bd-bold', true) +
            row('Suggested Unit Price', pkCalcUnit, koCalcUnit, 'bd-bold', true) +
            '<div class="bd-row bd-ai bd-bold" id="ai-suggestion-row"><div class="bd-label">AI Suggestion<span class="bd-ai-meta" id="ai-suggestion-meta">loading…</span></div>' +
            '<div class="bd-val box" id="ai-pk-val">…</div>' +
            '<div class="bd-val box" id="ai-ko-val">…</div></div>' +
            row('Final Cost / Kg', pkCostPerKg, koCostPerKg, 'total bd-plain', false, false, true) +
            row('Total Price', pkCalcTotal, koCalcTotal, 'total bd-bold', false) +
            '<div class="bd-export"><div class="bd-export-label">EXPORT QUOTE</div><div class="bd-export-grid">' +
            (pk ? '<button type="button" class="bd-export-btn copy-pk" data-export="copy" data-plan="pk">Copy PK</button>' : '') +
            (komori ? '<button type="button" class="bd-export-btn copy-ko" data-export="copy" data-plan="komori">Copy Komori</button>' : '') +
            '</div></div></div>';
    }

    function renderDctNestingMetaHtml(dctNesting) {
        if (!dctNesting) return '';
        if (!dctNesting.success) {
            return '<div class="alert alert-warning">' + (dctNesting.message || 'Die Cut Templates nesting was not available.') + '</div>';
        }
        return '';
    }

    let lastPlanPayload = { pk: null, komori: null, dctNesting: null, titles: {} };
    let lastAiTiers = { pk: null, komori: null };

    function aiTierText(tier) {
        if (!tier || tier.predicted_unit_price == null) return '—';
        const unit = formatMoney(tier.predicted_unit_price);
        const total = (tier.predicted_total_price != null)
            ? '<span class="bd-ai-total">Total: ' + formatMoney(tier.predicted_total_price) + '</span>'
            : '';
        return unit + total;
    }

    function applyAiSuggestion(data) {
        const tiers = (data && data.tiers) ? data.tiers : [];
        lastAiTiers = { pk: tiers[0] || null, komori: tiers[1] || null };
        const pkEl = document.getElementById('ai-pk-val');
        const koEl = document.getElementById('ai-ko-val');
        const metaEl = document.getElementById('ai-suggestion-meta');
        if (pkEl) pkEl.innerHTML = lastPlanPayload.pk ? aiTierText(lastAiTiers.pk) : '-';
        if (koEl) koEl.innerHTML = lastPlanPayload.komori ? aiTierText(lastAiTiers.komori) : '-';
        if (metaEl) {
            const parts = [];
            if (data && data.confidence) parts.push('confidence: ' + data.confidence);
            if (data && data.model_version != null) parts.push('model v' + data.model_version);
            if (data && data.currency) parts.push(data.currency);
            metaEl.textContent = parts.length ? parts.join(' • ') : '';
        }
    }

    function fetchAiSuggestion(pricing) {
        const pk = pricing && pricing.prices ? pricing.prices.pk_sm : null;
        const komori = pricing && pricing.prices ? pricing.prices.komori : null;
        const qtyPerDesign = parseFloat(document.getElementById('qty').value) || 0;
        const designs = parseInt(document.getElementById('no-of-ups').value, 10) || 1;
        const qty = Math.max(1, qtyPerDesign * designs);
        const area = (pk && pk.carton_area_cm2 != null) ? pk.carton_area_cm2
            : (komori && komori.carton_area_cm2 != null ? komori.carton_area_cm2 : null);
        const dimensions = Array.from(document.querySelectorAll('.dim-input')).map(function (input) {
            return parseFloat(input.value);
        });

        fetch(predictAiUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                product_id: parseInt(selectedProductId, 10),
                material_id: parseInt(materialSelect.value, 10),
                no_of_ups: designs,
                qty: qtyPerDesign,
                dimensions: dimensions.filter(function (n) { return !isNaN(n) && n > 0; }),
                finishing_ids: selectedFinishIds(),
                area: area,
                quantities: [qty, qty, qty]
            })
        })
            .then(function (res) { return res.json().then(function (json) { return { ok: res.ok, json: json }; }); })
            .then(function (payload) {
                if (!payload.json || !payload.json.success || !payload.json.data) {
                    const metaEl = document.getElementById('ai-suggestion-meta');
                    const pkEl = document.getElementById('ai-pk-val');
                    const koEl = document.getElementById('ai-ko-val');
                    if (pkEl) pkEl.textContent = '—';
                    if (koEl) koEl.textContent = '—';
                    if (metaEl) {
                        metaEl.textContent = (payload.json && payload.json.message)
                            ? payload.json.message
                            : 'unavailable';
                    }
                    return;
                }
                applyAiSuggestion(payload.json.data);
            })
            .catch(function () {
                const metaEl = document.getElementById('ai-suggestion-meta');
                const pkEl = document.getElementById('ai-pk-val');
                const koEl = document.getElementById('ai-ko-val');
                if (pkEl) pkEl.textContent = '—';
                if (koEl) koEl.textContent = '—';
                if (metaEl) metaEl.textContent = 'request failed';
            });
    }

    function renderPlans(pricing) {
        const $container = $('#apiResponsePlans');
        lastPlanPayload = { pk: null, komori: null, dctNesting: lastPlanPayload.dctNesting, titles: {} };
        if (!pricing || !pricing.success || !pricing.prices) {
            if (pricing && pricing.message) {
                $container.html('<div class="alert alert-warning">' + pricing.message + '</div>').show();
                return;
            }
            $container.hide().empty();
            return;
        }
        const pk = pricing.prices.pk_sm || null;
        const komori = pricing.prices.komori || null;
        lastPlanPayload.pk = pk;
        lastPlanPayload.komori = komori;
        lastPlanPayload.titles.pk = pricing.imp_source === 'diecuttemplates' ? 'PK SM Plan — Die Cut Templates' : 'PK SM Plan — IMP';
        lastPlanPayload.titles.komori = pricing.imp_source === 'diecuttemplates' ? 'Komori Plan — Die Cut Templates' : 'Komori Plan — IMP';
        window.lastFoldingPlans = lastPlanPayload;
        $container.html(renderCalculatedSummary(pricing)).show();
        fetchAiSuggestion(pricing);
    }

    function openPlanModal(key) {
        const planKey = String(key) === 'komori' ? 'komori' : 'pk';
        const store = window.lastFoldingPlans || lastPlanPayload;
        const price = planKey === 'komori' ? store.komori : store.pk;
        const title = planKey === 'komori' ? (store.titles && store.titles.komori) || 'Komori' : (store.titles && store.titles.pk) || 'PK SM';
        if (!price) {
            showError('Plan detail is not available yet. Get prices again.');
            return;
        }
        const html = renderPlanBlock(title, planKey, price) + renderDctNestingMetaHtml(store.dctNesting);
        const modal = document.getElementById('plan-modal');
        document.getElementById('plan-modal-title').textContent = planKey === 'komori' ? 'Komori' : 'PK SM';
        document.getElementById('plan-modal-body').innerHTML = html || '<div class="empty">No plan detail available.</div>';
        modal.classList.add('visible');
        document.body.style.overflow = 'hidden';
    }

    window.openFoldingPlan = openPlanModal;

    function quoteTextForPlan(key) {
        const planKey = key === 'komori' ? 'komori' : 'pk';
        const store = window.lastFoldingPlans || lastPlanPayload;
        const price = planKey === 'komori' ? store.komori : store.pk;
        const label = planKey === 'komori' ? 'Komori' : 'PK SM';
        if (!price) {
            return '';
        }
        const qtyPerDesign = parseFloat(document.getElementById('qty').value) || 0;
        const designs = parseInt(document.getElementById('no-of-ups').value, 10) || 1;
        const qty = qtyPerDesign * designs;
        const calcUnit = (typeof price.calculated_unit !== 'undefined') ? price.calculated_unit : price.unit_price;
        const calcTotal = (typeof price.calculated_total !== 'undefined') ? price.calculated_total : price.total;
        const weight = parseFloat(price.shipment_weight) || 0;
        const productUnit = qty > 0 ? ((parseFloat(price.product_total) || 0) / qty) : null;
        const shipUnit = qty > 0 ? ((parseFloat(price.shipment) || 0) / qty) : null;
        const costPerKg = weight > 0 ? (parseFloat(calcTotal) / weight) : null;
        const premium = (typeof price.premium_percentage !== 'undefined') ? price.premium_percentage : null;
        return 'Folding Carton — ' + label +
            '\nDesigns: ' + designs +
            '\nQty / design: ' + qtyPerDesign.toLocaleString() +
            '\nTotal qty: ' + qty.toLocaleString() +
            '\nArea: ' + formatPlainNumber(price.carton_area_cm2) + ' cm²' +
            '\nWeight: ' + formatPlainNumber(price.shipment_weight) + ' kg' +
            '\nProduct cost / unit: ' + formatMoney(productUnit) +
            '\nShipment cost / unit: ' + formatMoney(shipUnit) +
            '\nTotal unit price: ' + formatMoney(price.unit_price) +
            '\nPremium percentage: ' + formatPercent(premium) +
            '\nCalculated unit price: ' + formatMoney(calcUnit) +
            '\nSuggested unit price: ' + formatMoney(calcUnit) +
            '\nFinal cost / kg: ' + (costPerKg != null ? formatMoney(costPerKg) : '-') +
            '\nTotal price: ' + formatMoney(calcTotal);
    }

    function copyQuoteText(text, btn) {
        if (!text) return Promise.resolve(false);
        const done = function () {
            if (!btn) return true;
            const old = btn.textContent;
            btn.textContent = 'Copied';
            setTimeout(function () { btn.textContent = old; }, 1200);
            return true;
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            return navigator.clipboard.writeText(text).then(done).catch(function () {
                return fallbackCopy(text) ? done() : false;
            });
        }
        if (fallbackCopy(text)) {
            done();
            return Promise.resolve(true);
        }
        window.prompt('Copy quote', text);
        done();
        return Promise.resolve(true);
    }

    function fallbackCopy(text) {
        try {
            const ta = document.createElement('textarea');
            ta.value = text;
            ta.setAttribute('readonly', '');
            ta.style.position = 'fixed';
            ta.style.left = '-9999px';
            document.body.appendChild(ta);
            ta.select();
            const ok = document.execCommand('copy');
            document.body.removeChild(ta);
            return ok;
        } catch (e) {
            return false;
        }
    }

    function closePlanModal() {
        $('#plan-modal').removeClass('visible');
        document.body.style.overflow = '';
    }

    function renderApiResponse(payload, isError) {
        $('#apiResponseLoader').hide();
        $('#apiResponseEmpty').hide();
        const imageUrls = getResponseImageUrls(payload || {});
        const pricing = (payload && payload.pricing) ? payload.pricing : null;
        const dctNesting = (payload && payload.dct_nesting) ? payload.dct_nesting : null;
        const uppingSource = (payload && payload.upping_source) ? payload.upping_source : 'dct';
        if (pricing && pricing.prices) {
            ['pk_sm', 'komori'].forEach(function (key) {
                const price = pricing.prices[key];
                if (!price || !price.forms) return;
                price.forms.forEach(function (form, index) {
                    const dctImage = dctNesting && (dctNesting.preview_url || dctNesting.download_url);
                    if (uppingSource === 'dct' && dctImage) {
                        form.image_url = dctImage;
                    } else if (!form.image_url && imageUrls[index]) {
                        form.image_url = imageUrls[index];
                    } else if (!form.image_url && imageUrls[0]) {
                        form.image_url = imageUrls[0];
                    }
                });
            });
        }
        lastPlanPayload.dctNesting = uppingSource === 'dct' ? dctNesting : null;
        renderPlans(pricing);
    }

    function startResponseLoader() {
        $('#apiResponseEmpty').hide();
        $('#apiResponsePlans').hide().empty();
        $('#apiResponseLoader').show();
    }

    function clearPrices() {
        lastPlanPayload = { pk: null, komori: null, dctNesting: null, titles: {} };
        lastAiTiers = { pk: null, komori: null };
        $('#apiResponseLoader').hide();
        $('#apiResponsePlans').hide().empty();
        $('#apiResponseEmpty').show();
        closePlanModal();
        hideError();
    }

    $(document).on('click', '.bd-pill', function (e) {
        e.preventDefault();
        e.stopPropagation();
        openPlanModal(String($(this).attr('data-plan') || 'pk'));
    });
    $(document).on('click', '[data-export]', function (e) {
        e.preventDefault();
        e.stopPropagation();
        const plan = String($(this).attr('data-plan') || 'pk');
        const text = quoteTextForPlan(plan);
        copyQuoteText(text, this);
    });
    $('#plan-modal-close').on('click', closePlanModal);
    $('#plan-modal').on('click', function (e) {
        if (e.target.id === 'plan-modal') {
            closePlanModal();
        }
    });

    btnCalc.addEventListener('click', function () {
        if (btnCalc.disabled) return;
        if (!parentChildValid()) {
            showError('Select at least one child option for each selected parent finish.');
            return;
        }
        hideError();
        startResponseLoader();
        btnCalc.disabled = true;

        const dimensions = Array.from(document.querySelectorAll('.dim-input')).map(function (input) {
            return parseFloat(input.value);
        });

        fetch(calcUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                product_id: parseInt(selectedProductId, 10),
                material_id: parseInt(materialSelect.value, 10),
                no_of_ups: parseInt(document.getElementById('no-of-ups').value, 10),
                qty: parseFloat(document.getElementById('qty').value),
                dimensions: dimensions,
                finishing_ids: selectedFinishIds(),
                upping_source: ($('input[name="upping_source"]:checked').val() === 'imp' ? 'imp' : 'dct')
            })
        })
            .then(function (res) { return res.json().then(function (json) { return { ok: res.ok, json: json }; }); })
            .then(function (payload) {
                updateCalcButton();
                if (!payload.json || !payload.json.success) {
                    showError((payload.json && payload.json.message) || 'Could not get prices.');
                    try { renderApiResponse(payload.json || {}, true); } catch (e) {}
                    return;
                }
                try {
                    renderApiResponse(payload.json, false);
                } catch (e) {
                    showError('Prices received but the breakdown could not be shown.');
                    $('#apiResponseLoader').hide();
                }
            })
            .catch(function () {
                updateCalcButton();
                showError('Could not reach the price / upping API.');
                $('#apiResponseLoader').hide();
            });
    });

    renderProducts();
    renderMaterials(materials);
    setReadyCards(false);
    updateTotalUnits();
</script>
</body>
</html>
