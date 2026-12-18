@extends('voyager::master')
@php  $access = new App\DesignerReport(); @endphp
@can('browse',$access)
    @section('page_header')
        <p style="display: none" class="page-title">Designer Reports</p>
        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }

            body {
                font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                background-color: #f9fafb;
                color: #374151;
                line-height: 1.6;
            }

            .container {
                max-width: 1200px;
                margin: 0 auto;
                padding: 2rem;
            }

            .header {
                margin-bottom: 2rem;
            }

            .header h1 {
                font-size: 2rem;
                font-weight: bold;
                color: #111827;
                margin-bottom: 1rem;
            }

            .tabs-container {
                display: flex;
                justify-content: space-between;
                align-items: center;
                border-bottom: 2px solid #e5e7eb;
                margin-bottom: 2rem;
            }

            .tabs {
                display: flex;
                border-bottom: none;
                margin-bottom: 0;
            }

            .refresh-btn {
                display: inline-flex;
                align-items: center;
                gap: 0.5rem;
                padding: 0.75rem 1.5rem;
                background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
                color: white;
                border: none;
                border-radius: 8px;
                font-size: 0.875rem;
                font-weight: 500;
                cursor: pointer;
                transition: all 0.2s ease;
                box-shadow: 0 2px 4px rgba(59, 130, 246, 0.2);
            }

            .export-commission-btn {
                display: none;
                align-items: center;
                gap: 0.5rem;
                padding: 0.75rem 1.25rem;
                background: linear-gradient(135deg, #059669 0%, #047857 100%);
                color: white;
                border: none;
                border-radius: 8px;
                font-size: 0.875rem;
                font-weight: 500;
                cursor: pointer;
                transition: all 0.2s ease;
                box-shadow: 0 2px 4px rgba(5, 150, 105, 0.2);
                text-decoration: none;
            }

            .export-commission-btn.visible {
                display: inline-flex;
            }

            .export-commission-btn:hover {
                background: linear-gradient(135deg, #047857 0%, #065f46 100%);
                color: white;
                text-decoration: none;
                box-shadow: 0 4px 8px rgba(5, 150, 105, 0.3);
                transform: translateY(-1px);
            }

            .print-commission-btn {
                display: none;
                align-items: center;
                gap: 0.5rem;
                padding: 0.75rem 1.25rem;
                background: linear-gradient(135deg, #64748b 0%, #475569 100%);
                color: white;
                border: none;
                border-radius: 8px;
                font-size: 0.875rem;
                font-weight: 500;
                cursor: pointer;
                transition: all 0.2s ease;
                box-shadow: 0 2px 4px rgba(71, 85, 105, 0.2);
            }

            .print-commission-btn.visible {
                display: inline-flex;
            }

            .print-commission-btn:hover {
                background: linear-gradient(135deg, #475569 0%, #334155 100%);
                box-shadow: 0 4px 8px rgba(71, 85, 105, 0.3);
                transform: translateY(-1px);
            }

            .refresh-btn:hover {
                background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
                box-shadow: 0 4px 8px rgba(59, 130, 246, 0.3);
                transform: translateY(-1px);
            }

            .refresh-btn:active {
                transform: translateY(0);
                box-shadow: 0 2px 4px rgba(59, 130, 246, 0.2);
            }

            .refresh-btn:disabled {
                background: #9ca3af;
                cursor: not-allowed;
                transform: none;
                box-shadow: none;
            }

            .refresh-icon {
                width: 16px;
                height: 16px;
                transition: transform 0.6s ease;
            }

            .refresh-btn.loading .refresh-icon {
                animation: spin 1s linear infinite;
            }

            @keyframes spin {
                from {
                    transform: rotate(0deg);
                }
                to {
                    transform: rotate(360deg);
                }
            }

            .loading-overlay {
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(0, 0, 0, 0.1);
                display: flex;
                align-items: center;
                justify-content: center;
                z-index: 1000;
            }

            .loading-spinner {
                background: white;
                padding: 2rem;
                border-radius: 12px;
                box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
                display: flex;
                flex-direction: column;
                align-items: center;
                gap: 1rem;
            }

            .spinner {
                width: 40px;
                height: 40px;
                border: 3px solid #e5e7eb;
                border-top: 3px solid #3b82f6;
                border-radius: 50%;
                animation: spin 1s linear infinite;
            }

            @media (max-width: 768px) {
                .tabs-container {
                    flex-direction: column;
                    gap: 1rem;
                    align-items: stretch;
                }

                .refresh-btn {
                    justify-content: center;
                }
            }

            .tab {
                padding: 0.75rem 1.5rem;
                background: none;
                border: none;
                font-size: 1rem;
                font-weight: 500;
                color: #6b7280;
                cursor: pointer;
                border-bottom: 2px solid transparent;
                transition: all 0.2s ease;
                position: relative;
            }

            .tab:hover {
                color: #374151;
            }

            .tab.active {
                color: #3b82f6;
                border-bottom-color: #3b82f6;
            }

            .tab-badge {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                background: #e5e7eb;
                color: #6b7280;
                font-size: 0.75rem;
                font-weight: 600;
                min-width: 1.5rem;
                height: 1.5rem;
                border-radius: 0.75rem;
                margin-left: 0.5rem;
                transition: all 0.2s ease;
            }

            .tab.active .tab-badge {
                background: #3b82f6;
                color: white;
            }

            .grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
                gap: 1.5rem;
            }

            .employee-card {
                background: white;
                border-radius: 12px;
                box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
                transition: box-shadow 0.2s ease;
                overflow: hidden;
                border-left: 4px solid transparent;
            }

            .employee-card:hover {
                box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
            }

            .employee-card.active {
                border-left-color: #10b981;
            }

            .employee-card.idle {
                border-left-color: #f59e0b;
            }

            .employee-header {
                padding: 1.5rem;
                border-bottom: 1px solid #e5e7eb;
            }

            .employee-header-with-status {
                display: flex;
                justify-content: space-between;
                align-items: flex-start;
            }

            .employee-info {
                display: flex;
                align-items: center;
                gap: 1rem;
            }

            .avatar {
                width: 48px;
                height: 48px;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                font-weight: bold;
                color: white;
                font-size: 1.1rem;
            }

            .employee-name {
                font-size: 1.125rem;
                font-weight: 600;
                color: #111827;
                margin-bottom: 0.25rem;
            }

            .employee-role {
                font-size: 0.875rem;
                color: #6b7280;
                display: flex;
                align-items: center;
                gap: 0.25rem;
            }

            .status-indicator {
                display: inline-flex;
                align-items: center;
                gap: 0.25rem;
                padding: 0.25rem 0.5rem;
                border-radius: 4px;
                font-size: 0.75rem;
                font-weight: 500;
                text-transform: uppercase;
                letter-spacing: 0.05em;
            }

            .status-active {
                background-color: #dcfce7;
                color: #166534;
            }

            .status-idle {
                background-color: #fef3c7;
                color: #92400e;
            }

            .job-card {
                margin: 1.5rem;
                background: #eff6ff;
                border: 1px solid #bfdbfe;
                border-radius: 8px;
                overflow: hidden;
            }

            .job-header {
                padding: 1rem;
                background: #dbeafe;
                border-bottom: 1px solid #bfdbfe;
            }

            .job-title {
                font-size: 1rem;
                font-weight: 600;
                color: #1e40af;
                display: flex;
                align-items: center;
                gap: 0.5rem;
            }

            .job-content {
                padding: 1rem;
            }

            .job-detail {
                margin-bottom: 1rem;
            }

            .job-detail:last-child {
                margin-bottom: 0;
            }

            .job-label {
                font-size: 0.875rem;
                font-weight: 500;
                color: #374151;
                margin-bottom: 0.25rem;
            }

            .job-value {
                font-size: 0.875rem;
                color: #111827;
            }

            .job-grid {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 1rem;
            }

            .idle-status {
                background: #fef3c7;
                border: 1px solid #fde68a;
                border-radius: 8px;
                padding: 1rem;
                margin: 1.5rem;
                text-align: center;
            }

            .idle-status-title {
                font-size: 1rem;
                font-weight: 600;
                color: #92400e;
                margin-bottom: 0.5rem;
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 0.5rem;
            }

            .idle-status-message {
                font-size: 0.875rem;
                color: #78350f;
            }
            /* Last Active Time inside Idle Status */
            .last-active-info {
                margin-top: 0.75rem;
                padding-top: 0.75rem;
                border-top: 1px solid #fde68a;
            }

            .last-active-label {
                font-size: 0.75rem;
                font-weight: 600;
                color: #92400e;
                text-transform: uppercase;
                letter-spacing: 0.05em;
                margin-bottom: 0.25rem;
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 0.25rem;
            }

            .last-active-value {
                font-size: 0.875rem;
                color: #78350f;
                font-weight: 500;
            }

            .stats-section {
                padding: 1.5rem;
                border-top: 1px solid #e5e7eb;
            }

            .stats-grid {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 1rem;
            }

            .stat-item {
                text-align: center;
            }

            .stat-label {
                font-size: 0.75rem;
                font-weight: 500;
                color: #6b7280;
                margin-bottom: 0.5rem;
                text-transform: uppercase;
                letter-spacing: 0.05em;
            }

            .stat-badge {
                display: inline-flex;
                align-items: center;
                gap: 0.25rem;
                padding: 0.375rem 0.75rem;
                border-radius: 6px;
                font-size: 0.875rem;
                font-weight: 500;
            }

            .stat-badge.completed {
                background-color: #E8F5E9;
                color: #2E7D32;
                border: 1px solid #C8E6C9;
            }

            .stat-badge.revision {
                background-color: #FFF3E0;
                color: #EF6C00;
                border: 1px solid #FFE0B2;
            }

            .stat-badge.time {
                background-color: #E3F2FD;
                color: #1565C0;
                border: 1px solid #BBDEFB;
            }

            .icon {
                width: 16px;
                height: 16px;
                display: inline-block;
            }

            .hidden {
                display: none !important;
            }

            .empty-state {
                text-align: center;
                padding: 3rem;
                color: #6b7280;
            }

            .empty-state-icon {
                font-size: 3rem;
                margin-bottom: 1rem;
            }

            .empty-state-title {
                font-size: 1.25rem;
                font-weight: 600;
                margin-bottom: 0.5rem;
                color: #374151;
            }

            @media (max-width: 768px) {
                .grid {
                    grid-template-columns: 1fr;
                }

                .container {
                    padding: 1rem;
                }

                .job-grid {
                    grid-template-columns: 1fr;
                }

                .stats-grid {
                    grid-template-columns: 1fr;
                    gap: 0.75rem;
                }

                .tabs {
                    flex-wrap: wrap;
                }

                .tab {
                    flex: 1;
                    min-width: 80px;
                }
            }
            .custom-response-message{
                position: fixed;
                top: 20px;
                right: 20px;
                color: white;
                padding: 1rem 1.5rem;
                border-radius: 8px;
                box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
                z-index: 1001;
                font-weight: 500;
            }

            .period-btn.active {
                background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%) !important;
                color: white !important;
                box-shadow: 0 2px 4px rgba(59, 130, 246, 0.2);
            }

            .period-btn:hover:not(.active) {
                background: #d1d5db !important;
            }

            @media (max-width: 768px) {
                .period-filter {
                    margin-right: 0.5rem !important;
                }
                .period-btn {
                    padding: 0.375rem 0.75rem !important;
                    font-size: 0.75rem !important;
                }
            }

            .order-type-filters {
                display: none;
                align-items: center;
                gap: 1rem;
                flex-wrap: wrap;
                margin-bottom: 1.25rem;
                padding: 1rem 1.25rem;
                background: #fff;
                border-radius: 16px;
                border: 1px solid #e5e7eb;
                box-shadow: 0 8px 24px rgba(15, 23, 42, 0.04);
            }

            .order-type-filters.visible {
                display: flex;
            }

            .order-type-filters .select-wrapper {
                max-width: 110px;
            }

            .order-type-filters #order-type-year {
                height: 42px;
                border-radius: 10px;
                border: 1px solid #dbe3ef;
                font-weight: 600;
                color: #1e293b;
                box-shadow: none;
            }

            .order-type-filters .month-selector {
                display: flex;
                align-items: center;
                gap: 0.4rem;
                flex-wrap: wrap;
            }

            .order-type-filters .month-btn {
                padding: 0.55rem 0;
                width: 46px;
                text-align: center;
                border-radius: 10px;
                font-size: 0.8rem;
                font-weight: 600;
                cursor: pointer;
                border: 1px solid transparent;
                color: #475569;
                background: #f1f5f9;
            }

            .order-type-filters .month-btn:hover {
                background: #e2e8f0;
            }

            .order-type-filters .month-btn.active {
                background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
                color: white;
                box-shadow: 0 6px 14px rgba(37, 99, 235, 0.28);
            }

            .order-type-table-wrap {
                display: none;
            }

            .order-type-table-wrap.visible {
                display: block;
            }

            .ot-card {
                background: #fff;
                border-radius: 16px;
                border: 1px solid #e5e7eb;
                box-shadow: 0 12px 32px rgba(15, 23, 42, 0.06);
                overflow: hidden;
            }

            .ot-card-head {
                display: flex;
                justify-content: space-between;
                align-items: flex-start;
                gap: 1rem;
                padding: 1.25rem 1.5rem;
                border-bottom: 1px solid #eef2f7;
                background: linear-gradient(180deg, #f8fbff 0%, #ffffff 100%);
            }

            .ot-card-head h3 {
                margin: 0 0 0.25rem;
                font-size: 1.05rem;
                font-weight: 700;
                color: #0f172a;
            }

            .ot-card-head p {
                margin: 0;
                font-size: 0.82rem;
                color: #64748b;
            }

            .ot-legend {
                display: flex;
                flex-wrap: wrap;
                gap: 0.4rem;
            }

            .ot-legend-item {
                font-size: 0.72rem;
                font-weight: 700;
                padding: 0.28rem 0.6rem;
                border-radius: 999px;
            }

            .ot-table-scroll {
                overflow-x: auto;
            }

            .order-type-table {
                width: 100%;
                border-collapse: separate;
                border-spacing: 0;
                min-width: 760px;
            }

            .order-type-table th,
            .order-type-table td {
                padding: 0.95rem 1rem;
                text-align: center;
                border-bottom: 1px solid #eef2f7;
                vertical-align: middle;
            }

            .order-type-table thead th {
                position: sticky;
                top: 0;
                z-index: 1;
                background: #f8fafc;
                font-size: 0.72rem;
                font-weight: 700;
                letter-spacing: 0.04em;
                text-transform: uppercase;
                color: #64748b;
            }

            .order-type-table .ot-col-designer {
                text-align: left;
                width: 240px;
            }

            .order-type-table tbody tr:hover {
                background: #f8fbff;
            }

            .ot-designer {
                display: flex;
                align-items: center;
                gap: 0.75rem;
            }

            .ot-avatar {
                width: 36px;
                height: 36px;
                border-radius: 50%;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                background: linear-gradient(135deg, #60a5fa 0%, #2563eb 100%);
                color: #fff;
                font-weight: 700;
                font-size: 0.9rem;
                flex-shrink: 0;
            }

            .ot-designer-name {
                font-weight: 600;
                color: #0f172a;
            }

            .ot-count {
                display: inline-flex;
                min-width: 42px;
                justify-content: center;
                padding: 0.28rem 0.7rem;
                border-radius: 999px;
                font-weight: 700;
                font-size: 0.9rem;
            }

            .ot-count.is-zero {
                background: #f8fafc;
                color: #94a3b8;
            }

            .ot-type-re-order .ot-count.has-value { background: #eff6ff; color: #1d4ed8; }
            .ot-type-scratch .ot-count.has-value { background: #f5f3ff; color: #6d28d9; }
            .ot-type-date-change .ot-count.has-value { background: #fff7ed; color: #c2410c; }
            .ot-type-design-proof .ot-count.has-value { background: #ecfdf5; color: #047857; }
            .ot-count.total.has-value { background: #eef2ff; color: #3730a3; }

            .ot-legend-item.ot-type-re-order { background: #eff6ff; color: #1d4ed8; }
            .ot-legend-item.ot-type-scratch { background: #f5f3ff; color: #6d28d9; }
            .ot-legend-item.ot-type-date-change { background: #fff7ed; color: #c2410c; }
            .ot-legend-item.ot-type-design-proof { background: #ecfdf5; color: #047857; }

            .ot-type-commission .ot-count.has-value { background: #fef3c7; color: #b45309; }
            .ot-count.commission.has-value { background: #fde68a; color: #92400e; }
            .ot-legend-item.ot-type-commission { background: #fef3c7; color: #b45309; }

            .ot-count.target { background: #f1f5f9; color: #64748b; }
            .ot-legend-item.ot-type-target { background: #f1f5f9; color: #64748b; }
            .ot-type-eligible .ot-count.has-value { background: #ecfdf5; color: #047857; }
            .ot-legend-item.ot-type-eligible { background: #ecfdf5; color: #047857; }
            .ot-type-amount .ot-count.has-value { background: #fee2e2; color: #b91c1c; font-size: 1rem; }
            .ot-count.amount.has-value { background: #fecaca; color: #991b1b; font-size: 1rem; }
            .ot-legend-item.ot-type-amount { background: #fee2e2; color: #b91c1c; }

            .ot-mgmt-badge {
                font-size: 0.68rem;
                font-weight: 700;
                padding: 0.18rem 0.5rem;
                border-radius: 999px;
                background: #e0e7ff;
                color: #4338ca;
                white-space: nowrap;
                cursor: default;
            }
            .ot-legend-item.ot-type-management { background: #e0e7ff; color: #4338ca; }
            .ot-count.target.is-mgmt { background: #e0e7ff; color: #4338ca; }

            .ot-target-input {
                width: 88px;
                height: 38px;
                text-align: center;
                font-weight: 700;
                font-size: 0.95rem;
                color: #0f172a;
                border: 1px solid #cbd5e1;
                border-radius: 10px;
                background: #fff;
                padding: 0.25rem 0.5rem;
            }

            .ot-target-input:focus {
                outline: none;
                border-color: #3b82f6;
                box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.18);
            }

            .ot-name-input {
                width: 100%;
                min-width: 140px;
                height: 38px;
                font-weight: 600;
                font-size: 0.95rem;
                color: #0f172a;
                border: 1px solid #cbd5e1;
                border-radius: 10px;
                background: #fff;
                padding: 0.25rem 0.75rem;
            }

            .ot-name-input:focus {
                outline: none;
                border-color: #3b82f6;
                box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.18);
            }

            .ot-progress {
                width: 140px;
                height: 10px;
                background: #f1f5f9;
                border-radius: 999px;
                overflow: hidden;
                display: inline-block;
                vertical-align: middle;
                margin-right: 0.5rem;
            }
            .ot-progress-fill {
                display: block;
                height: 100%;
                border-radius: 999px;
                background: linear-gradient(90deg, #3b82f6 0%, #1d4ed8 100%);
            }
            .ot-progress-fill.complete { background: linear-gradient(90deg, #10b981 0%, #047857 100%); }
            .ot-progress-text {
                font-size: 0.8rem;
                font-weight: 700;
                color: #475569;
                display: inline-flex;
                align-items: center;
            }
            .ot-progress-text.is-complete { color: #047857; }
            .ot-col-progress { min-width: 180px; }

            .order-type-table tfoot td {
                background: #f8fafc;
                font-weight: 700;
                border-bottom: none;
            }

            .ot-empty {
                text-align: center;
                padding: 2.5rem 1rem;
                color: #64748b;
            }

            @media (max-width: 768px) {
                .ot-card-head {
                    flex-direction: column;
                }
            }
        </style>
    @stop
    @section('content')
        <div class="" style="padding: 0 5%">
            <div class="header">
                <h1>Designer Reports</h1>
                <div class="tabs-container">
                    <div class="tabs">
                        <button class="tab active" data-tab="all" onclick="handleTabClick(this)">
                            All
                            <span class="tab-badge" id="all-count">8</span>
                        </button>
                        <button class="tab" data-tab="active" onclick="handleTabClick(this)">
                            Active
                            <span class="tab-badge" id="active-count">4</span>
                        </button>
                        <button class="tab" data-tab="idle" onclick="handleTabClick(this)">
                            Idle
                            <span class="tab-badge" id="idle-count">4</span>
                        </button>
                        <button class="tab" data-tab="order_types" onclick="handleTabClick(this)">
                            Order Types
                        </button>
                        @if ($isAdmin ?? false)
                            <button class="tab" data-tab="commission" onclick="handleTabClick(this)">
                                Commission
                            </button>
                            <button class="tab" data-tab="targets" onclick="handleTabClick(this)">
                                Targets
                            </button>
                        @endif
                    </div>
                    <div style="display: flex; gap: 0.5rem; align-items: center;">
                        <div class="period-filter" id="period-filter" style="display: flex; gap: 0.25rem; margin-right: 1rem;">
                            <button class="period-btn active" data-period="daily" onclick="handlePeriodClick(this)" style="padding: 0.5rem 1rem; background: #e5e7eb; border: none; border-radius: 6px; cursor: pointer; font-size: 0.875rem; font-weight: 500; color: #374151; transition: all 0.2s;">
                                Daily
                            </button>
                            <button class="period-btn" data-period="monthly" onclick="handlePeriodClick(this)" style="padding: 0.5rem 1rem; background: #e5e7eb; border: none; border-radius: 6px; cursor: pointer; font-size: 0.875rem; font-weight: 500; color: #374151; transition: all 0.2s;">
                                Monthly
                            </button>
                            <button class="period-btn" data-period="yearly" onclick="handlePeriodClick(this)" style="padding: 0.5rem 1rem; background: #e5e7eb; border: none; border-radius: 6px; cursor: pointer; font-size: 0.875rem; font-weight: 500; color: #374151; transition: all 0.2s;">
                                Yearly
                            </button>
                        </div>
                        <a href="#" class="export-commission-btn" id="export-commission-btn" onclick="exportCommissionReport(event)">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                <polyline points="7 10 12 15 17 10"/>
                                <line x1="12" y1="15" x2="12" y2="3"/>
                            </svg>
                            Export Excel
                        </a>
                        <button type="button" class="print-commission-btn" id="print-commission-btn" onclick="printCommissionReport()">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="6 9 6 2 18 2 18 9"/>
                                <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                                <rect x="6" y="14" width="12" height="8"/>
                            </svg>
                            Print
                        </button>
                        <button class="refresh-btn" id="refresh-btn" onclick="refreshData()">
                            <svg class="refresh-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/>
                                <path d="M21 3v5h-5"/>
                                <path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/>
                                <path d="M3 21v-5h5"/>
                            </svg>
                            Refresh Reports
                        </button>
                    </div>
                </div>
            </div>

            <div class="order-type-filters" id="order-type-filters">
                <div class="select-wrapper">
                    <select class="form-control" id="order-type-year" onchange="inActiveAllMonths()">
                        @php $currentYear = date('Y'); @endphp
                        @foreach (range($currentYear, 2019, -1) as $year)
                            <option value="{{ $year }}" @if ($year == $currentYear) selected @endif>{{ $year }}</option>
                        @endforeach
                    </select>
                </div>
                @php $selectedMonth = date('n'); @endphp
                @php $months = ['','Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']; @endphp
                <div class="month-selector">
                    @foreach ($months as $key => $val)
                        @if ($key != 0)
                            <button type="button" data-value="{{ $key }}"
                                class="month-btn @if ($selectedMonth == $key) active @endif">{{ $val }}</button>
                        @endif
                    @endforeach
                </div>
            </div>

            <div class="grid" id="employee-grid"></div>
            <div class="order-type-table-wrap" id="order-type-table-wrap"></div>
            <div class="order-type-table-wrap" id="commission-table-wrap"></div>
            <div class="order-type-table-wrap" id="targets-table-wrap"></div>
            <div class="empty-state hidden" id="empty-state">
                <div class="empty-state-icon">📭</div>
                <div class="empty-state-title">No Designers found</div>
                <div>No Designer match the current filter criteria.</div>
            </div>
        </div>
    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan
@section('javascript')
    <script>
        // Tab functionality
        const tabs = document.querySelectorAll('.tab');
        const employeeGrid = document.getElementById('employee-grid');
        const emptyState = document.getElementById('empty-state');
        const orderTypeFilters = document.getElementById('order-type-filters');
        const orderTypeTableWrap = document.getElementById('order-type-table-wrap');
        const commissionTableWrap = document.getElementById('commission-table-wrap');
        const targetsTableWrap = document.getElementById('targets-table-wrap');
        const periodFilter = document.getElementById('period-filter');
        const exportCommissionBtn = document.getElementById('export-commission-btn');
        const printCommissionBtn = document.getElementById('print-commission-btn');
        let currentPeriod = 'daily';
        let currentTab = 'all';

        function updateCounts() {
            const employeeCards = document.querySelectorAll('.employee-card');
            const allCount = employeeCards.length;
            const activeCount = document.querySelectorAll('[data-status="active"]').length;
            const idleCount = document.querySelectorAll('[data-status="idle"]').length;

            document.getElementById('all-count').textContent = allCount;
            document.getElementById('active-count').textContent = activeCount;
            document.getElementById('idle-count').textContent = idleCount;
        }

        // Filter employees based on tab
        function filterEmployees(status) {
            let visibleCount = 0
            const employeeCards = employeeGrid.querySelectorAll('.employee-card');
            console.log("employeeCards",employeeCards)

            employeeCards.forEach(card => {
                if (status === 'all' || card.dataset.status === status) {
                    card.classList.remove('hidden');
                    visibleCount++;
                } else {
                    card.classList.add('hidden');
                }
            })

            if (visibleCount === 0) {
                employeeGrid.classList.add('hidden');
                emptyState.classList.remove('hidden');
            } else {
                employeeGrid.classList.remove('hidden');
                emptyState.classList.add('hidden');
            }
        }

        const refreshBtn = document.getElementById('refresh-btn');

        function handleTabClick (tab) {
            tabs.forEach(t => t.classList.remove('active'));
            tab.classList.add('active');
            currentTab = tab.dataset.tab;

            if (currentTab === 'order_types' || currentTab === 'commission' || currentTab === 'targets') {
                const isCommission = currentTab === 'commission';
                const isTargets = currentTab === 'targets';
                periodFilter.style.display = 'none';
                employeeGrid.classList.add('hidden');
                emptyState.classList.add('hidden');
                orderTypeFilters.classList.add('visible');
                orderTypeTableWrap.classList.toggle('visible', !isCommission && !isTargets);
                commissionTableWrap.classList.toggle('visible', isCommission);
                targetsTableWrap.classList.toggle('visible', isTargets);
                if (exportCommissionBtn) {
                    exportCommissionBtn.classList.toggle('visible', isCommission);
                }
                if (printCommissionBtn) {
                    printCommissionBtn.classList.toggle('visible', isCommission);
                }
                loadPeriodReport();
                return;
            }

            periodFilter.style.display = 'flex';
            orderTypeFilters.classList.remove('visible');
            orderTypeTableWrap.classList.remove('visible');
            commissionTableWrap.classList.remove('visible');
            targetsTableWrap.classList.remove('visible');
            if (exportCommissionBtn) {
                exportCommissionBtn.classList.remove('visible');
            }
            if (printCommissionBtn) {
                printCommissionBtn.classList.remove('visible');
            }
            employeeGrid.classList.remove('hidden');
            filterEmployees(currentTab);
        }

        function exportCommissionReport(e) {
            e.preventDefault();
            const year = document.getElementById('order-type-year').value;
            const monthBtn = document.querySelector('#order-type-filters .month-btn.active');
            let url = '/admin/designer-commission-export?year=' + encodeURIComponent(year);
            if (monthBtn) {
                url += '&month=' + encodeURIComponent(monthBtn.dataset.value);
            }
            window.location.href = url;
        }

        function printCommissionReport() {
            const content = commissionTableWrap ? commissionTableWrap.innerHTML : '';
            if (!content || !content.trim()) {
                alert('Commission report is not loaded yet.');
                return;
            }

            const year = document.getElementById('order-type-year')?.value || '';
            const monthBtn = document.querySelector('#order-type-filters .month-btn.active');
            const months = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            const period = monthBtn
                ? (months[parseInt(monthBtn.dataset.value, 10)] || '') + ' ' + year
                : year;

            let iframe = document.getElementById('commission-print-frame');
            if (iframe) {
                iframe.remove();
            }
            iframe = document.createElement('iframe');
            iframe.id = 'commission-print-frame';
            iframe.style.position = 'fixed';
            iframe.style.right = '0';
            iframe.style.bottom = '0';
            iframe.style.width = '0';
            iframe.style.height = '0';
            iframe.style.border = '0';
            iframe.setAttribute('aria-hidden', 'true');
            document.body.appendChild(iframe);

            const doc = iframe.contentWindow.document;
            doc.open();
            doc.write(`<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Designer Commission ${period}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; color: #111; margin: 16px; }
        h1 { font-size: 18px; margin: 0 0 12px; }
        .ot-card { border: 1px solid #ddd; border-radius: 8px; overflow: hidden; }
        .ot-card-head { padding: 12px 14px; border-bottom: 1px solid #eee; }
        .ot-card-head h3 { margin: 0 0 4px; font-size: 15px; }
        .ot-card-head p { margin: 0; font-size: 11px; color: #555; }
        .ot-legend { display: none; }
        .ot-table-scroll { overflow: visible; }
        table { width: 100%; border-collapse: collapse; font-size: 11px; }
        th, td { border: 1px solid #ccc; padding: 6px 8px; text-align: center; vertical-align: middle; }
        th { background: #f1f5f9; font-size: 10px; text-transform: uppercase; }
        .ot-col-designer { text-align: left; }
        .ot-designer { display: flex; align-items: center; gap: 6px; }
        .ot-avatar { display: none; }
        .ot-designer-name { font-weight: 600; }
        .ot-mgmt-badge { font-size: 9px; border: 1px solid #999; padding: 1px 4px; border-radius: 4px; }
        .ot-count { font-weight: 700; }
        .ot-count.is-zero { color: #999; }
        tfoot td { background: #f8fafc; font-weight: 700; }
        @media print {
            body { margin: 0; }
            .ot-card { border: none; }
            thead { display: table-header-group; }
            tr { page-break-inside: avoid; }
        }
    </style>
</head>
<body>
    <h1>Designer Commission — ${period}</h1>
    ${content}
</body>
</html>`);
            doc.close();

            setTimeout(function () {
                iframe.contentWindow.focus();
                iframe.contentWindow.print();
            }, 250);
        }

        function inActiveAllMonths() {
            document.querySelectorAll('#order-type-filters .month-btn').forEach(function(month) {
                month.classList.remove('active');
            });
            loadPeriodReport();
        }

        document.querySelectorAll('#order-type-filters .month-btn').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                document.querySelectorAll('#order-type-filters .month-btn').forEach(function(month) {
                    month.classList.remove('active');
                });
                e.currentTarget.classList.add('active');
                loadPeriodReport();
            });
        });

        // Load whichever year/month based report matches the active tab
        function loadPeriodReport() {
            if (currentTab === 'commission') {
                loadCommissionReport();
            } else if (currentTab === 'targets') {
                loadTargetsReport();
            } else {
                loadOrderTypeReport();
            }
        }

        function loadOrderTypeReport() {
            const year = document.getElementById('order-type-year').value;
            const monthBtn = document.querySelector('#order-type-filters .month-btn.active');
            const body = { report: 'order_types', year: year };
            if (monthBtn) {
                body.month = monthBtn.dataset.value;
            }
            showLoading();
            fetch('/admin/designer-reports', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content
                },
                body: JSON.stringify(body)
            })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    orderTypeTableWrap.innerHTML = data.html;
                })
                .catch(() => {
                    orderTypeTableWrap.innerHTML = '<div class="empty-state"><div class="empty-state-title">Failed to load order type report.</div></div>';
                })
                .finally(() => {
                    hideLoading();
                });
        }

        function loadCommissionReport() {
            const year = document.getElementById('order-type-year').value;
            const monthBtn = document.querySelector('#order-type-filters .month-btn.active');
            const body = { report: 'commission', year: year };
            if (monthBtn) {
                body.month = monthBtn.dataset.value;
            }
            showLoading();
            fetch('/admin/designer-reports', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content
                },
                body: JSON.stringify(body)
            })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    commissionTableWrap.innerHTML = data.html;
                })
                .catch(() => {
                    commissionTableWrap.innerHTML = '<div class="empty-state"><div class="empty-state-title">Failed to load commission report.</div></div>';
                })
                .finally(() => {
                    hideLoading();
                });
        }

        function loadTargetsReport() {
            const year = document.getElementById('order-type-year').value;
            const monthBtn = document.querySelector('#order-type-filters .month-btn.active');
            const body = { report: 'targets', year: year };
            if (monthBtn) {
                body.month = monthBtn.dataset.value;
            }
            showLoading();
            fetch('/admin/designer-reports', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content
                },
                body: JSON.stringify(body)
            })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    targetsTableWrap.innerHTML = data.html;
                })
                .catch(() => {
                    targetsTableWrap.innerHTML = '<div class="empty-state"><div class="empty-state-title">Failed to load designer targets report.</div></div>';
                })
                .finally(() => {
                    hideLoading();
                });
        }

        function getSelectedPeriodMultiplier() {
            return document.querySelector('#order-type-filters .month-btn.active') ? 1 : 12;
        }

        function recalcTargetRow(input) {
            const row = input.closest('tr');
            if (!row || row.dataset.isManagement === '1') {
                return;
            }
            const monthly = Math.max(0, parseInt(input.value || '0', 10) || 0);
            const periodTarget = monthly * getSelectedPeriodMultiplier();
            const achieved = parseInt(row.querySelector('.achieved-count')?.dataset.achieved || '0', 10) || 0;
            const remaining = Math.max(0, periodTarget - achieved);
            const progress = periodTarget > 0 ? Math.min(100, Math.round(achieved / periodTarget * 100)) : 0;

            const periodEl = row.querySelector('.period-target');
            if (periodEl) {
                periodEl.textContent = periodTarget;
            }
            const remainingEl = row.querySelector('.remaining-count');
            if (remainingEl) {
                remainingEl.textContent = remaining;
                remainingEl.classList.toggle('has-value', remaining > 0);
                remainingEl.classList.toggle('is-zero', remaining === 0);
            }
            const fill = row.querySelector('.ot-progress-fill');
            const progressText = row.querySelector('.ot-progress-text');
            if (fill) {
                fill.style.width = progress + '%';
                fill.classList.toggle('complete', progress >= 100);
            }
            if (progressText) {
                progressText.textContent = progress + '%';
                progressText.classList.toggle('is-complete', progress >= 100);
            }

            let grandMonthly = 0;
            let grandPeriod = 0;
            let grandRemaining = 0;
            document.querySelectorAll('#designer-targets-table tbody tr[data-user-id]').forEach(function (tr) {
                if (tr.dataset.isManagement === '1') {
                    return;
                }
                const val = Math.max(0, parseInt(tr.querySelector('.ot-target-input')?.value || '0', 10) || 0);
                const period = val * getSelectedPeriodMultiplier();
                const ach = parseInt(tr.querySelector('.achieved-count')?.dataset.achieved || '0', 10) || 0;
                grandMonthly += val;
                grandPeriod += period;
                grandRemaining += Math.max(0, period - ach);
            });
            const gm = document.getElementById('grand-monthly-target');
            const gp = document.getElementById('grand-period-target');
            const gr = document.getElementById('grand-remaining');
            if (gm) gm.textContent = grandMonthly;
            if (gp) gp.textContent = grandPeriod;
            if (gr) gr.textContent = grandRemaining;
        }

        async function saveDesignerTargets() {
            const rows = document.querySelectorAll('#designer-targets-table tbody tr[data-user-id]');
            if (!rows.length) {
                return;
            }
            const targets = Array.from(rows).map(function (tr) {
                const userId = parseInt(tr.dataset.userId, 10);
                const nameInput = tr.querySelector('.ot-name-input');
                const targetInput = tr.querySelector('.ot-target-input');
                return {
                    user_id: userId,
                    display_name: (nameInput?.value || '').trim(),
                    monthly_target: targetInput
                        ? Math.max(0, parseInt(targetInput.value || '0', 10) || 0)
                        : null
                };
            });

            const year = document.getElementById('order-type-year').value;
            const monthBtn = document.querySelector('#order-type-filters .month-btn.active');
            const body = { report: 'save_targets', year: year, targets: targets };
            if (monthBtn) {
                body.month = monthBtn.dataset.value;
            }

            const btn = document.getElementById('save-targets-btn');
            showLoading();
            if (btn) {
                btn.disabled = true;
            }
            try {
                const response = await fetch('/admin/designer-reports', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content
                    },
                    body: JSON.stringify(body)
                });
                if (!response.ok) {
                    throw new Error('Failed to save targets');
                }
                const data = await response.json();
                targetsTableWrap.innerHTML = data.html;

                const successMsg = document.createElement('div');
                successMsg.classList.add('custom-response-message');
                successMsg.style.backgroundColor = '#10b981';
                successMsg.textContent = data.message || 'Targets saved successfully!';
                document.body.appendChild(successMsg);
                setTimeout(() => successMsg.remove(), 3000);
            } catch (error) {
                const errorMsg = document.createElement('div');
                errorMsg.classList.add('custom-response-message');
                errorMsg.style.backgroundColor = '#ef4444';
                errorMsg.textContent = 'Failed to save targets. Please try again.';
                document.body.appendChild(errorMsg);
                setTimeout(() => errorMsg.remove(), 3000);
            } finally {
                hideLoading();
                if (btn) {
                    btn.disabled = false;
                }
            }
        }

        // Handle period filter click
        function handlePeriodClick(button) {
            // Remove active class from all period buttons
            document.querySelectorAll('.period-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Add active class to clicked button
            button.classList.add('active');
            
            // Update current period
            currentPeriod = button.dataset.period;
            
            // Refresh data with new period
            refreshData();
        }

        // Simulate AJAX call
        function refreshReports() {
            return fetch('/admin/designer-reports', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    // Include CSRF token if needed
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content
                },
                body: JSON.stringify({
                    period: currentPeriod
                })
            })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json(); // assuming server returns JSON
                })
                .then(data => {
                    console.log("data",data)
                    return data.html;
                })
                .catch(error => {
                    console.error('Error fetching designer reports:', error);
                    return [];
                });
        }


        // Show loading overlay
        function showLoading() {
            const overlay = document.createElement('div');
            overlay.className = 'loading-overlay';
            overlay.id = 'loading-overlay';
            overlay.innerHTML = `
        <div class="loading-spinner">
            <div class="spinner"></div>
            <div>Refreshing employee reports...</div>
        </div>
    `;
            document.body.appendChild(overlay);
        }

        // Hide loading overlay
        function hideLoading() {
            const overlay = document.getElementById('loading-overlay');
            if (overlay) {
                overlay.remove();
            }
        }

        // Handle refresh button click

        refreshData()

        async function refreshData(){
            if (currentTab === 'order_types' || currentTab === 'commission' || currentTab === 'targets') {
                loadPeriodReport();
                return;
            }
            try {
                // Disable button and show loading state
                refreshBtn.disabled = true;
                refreshBtn.classList.add('loading');
                showLoading();

                // Simulate AJAX call
                const updatedData = await refreshReports();
                console.log("updatedData",updatedData)
                console.log("employeeGrid",employeeGrid)
                employeeGrid.innerHTML = updatedData


                // Show success message (optional)
                const successMsg = document.createElement('div');
                successMsg.classList.add("custom-response-message")
                successMsg.style.backgroundColor = '#10b981'
                successMsg.textContent = 'Reports refreshed successfully!';
                document.body.appendChild(successMsg);

                // Remove success message after 3 seconds
                setTimeout(() => {
                    successMsg.remove();
                    console.log("employeeGrid",employeeGrid)

                }, 3000);

                // Update counts (simulate random changes)
                await updateCounts();

                await filterEmployees(currentTab === 'order_types' ? 'all' : currentTab);

            } catch (error) {
                console.error('Error refreshing reports:', error);

                // Show error message
                const errorMsg = document.createElement('div');
                errorMsg.classList.add("custom-response-message")
                errorMsg.style.backgroundColor = '#ef4444'
                errorMsg.textContent = 'Failed to refresh reports. Please try again.';
                document.body.appendChild(errorMsg);

                setTimeout(() => {
                    errorMsg.remove();
                }, 3000);

            } finally {
                // Re-enable button and hide loading state
                hideLoading();
                refreshBtn.disabled = false;
                refreshBtn.classList.remove('loading');
            }
        }
    </script>
@stop
