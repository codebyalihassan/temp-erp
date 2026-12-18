@if (checkUserRoles('developer'))
    <a target="_blank" href="{{ url("admin/rfq-reports?type=id&record_id={$order_taking->id}&module=1") }}"
        class="rfq-report-btn" title="Open RFQ Report">
        <i class="voyager-bar-chart"></i>
        <span>Report</span>
    </a>
    <style>
        .rfq-report-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 7px 14px;
            border-radius: 8px;
            background: linear-gradient(180deg, #fff7ed 0%, #ffedd5 100%);
            color: #c2410c !important;
            border: 1px solid #fdba74;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none !important;
            box-shadow: 0 1px 3px rgba(194, 65, 12, 0.12);
            transition: all 0.15s ease;
            line-height: 1.2;
            margin-right: 8px;
            vertical-align: middle;
        }

        .rfq-report-btn:hover {
            background: linear-gradient(180deg, #ffedd5 0%, #fed7aa 100%);
            color: #9a3412 !important;
            border-color: #fb923c;
            box-shadow: 0 2px 8px rgba(194, 65, 12, 0.18);
            transform: translateY(-1px);
        }

        .rfq-report-btn i {
            font-size: 14px;
        }
    </style>
@endif
