@extends('voyager::master')

@php  $customerset=App\Models\UsCustomer::first(); @endphp
@can('browse',$customerset)
    @section('page_header')
        <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css"/>
        <style>
            /* Optimized CSS - Critical styles first */
            * {
                box-sizing: border-box;
            }
            .filter-card {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                border-radius: 10px;
                padding: 12px 15px;
                margin-bottom: 15px;
                box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            }
            .filter-card label {
                color: #fff;
                font-weight: 600;
                margin-bottom: 4px;
                display: block;
                font-size: 12px;
            }
            .filter-card .form-control {
                height: 36px;
                font-size: 13px;
                padding: 6px 10px;
            }
            .filter-card .form-control {
                border-radius: 6px;
                border: none;
                box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            }
            .filter-card .btn-info {
                background: #fff;
                color: #667eea;
                border: none;
                border-radius: 6px;
                font-weight: 600;
                padding: 8px 15px;
                box-shadow: 0 4px 10px rgba(0,0,0,0.2);
                transition: all 0.3s;
                font-size: 13px;
            }
            .filter-card .btn-info:hover {
                transform: translateY(-2px);
                box-shadow: 0 6px 15px rgba(0,0,0,0.3);
            }
            .filter-card .row {
                align-items: flex-end;
            }
            .engagement-tabs {
                background: #fff;
                border-radius: 10px;
                padding: 0;
                box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            }
            .engagement-tabs .nav-tabs {
                border-bottom: 2px solid #e9ecef;
                margin: 0;
            }
            .engagement-tabs .nav-link {
                padding: 15px 30px;
                font-weight: 600;
                color: #666;
                border: none;
                border-bottom: 4px solid transparent;
                background: transparent;
                transition: all 0.3s;
                cursor: pointer;
                text-align: center;
                font-size: 13px;
                line-height: 1.4;
                min-width: 140px;
            }
            .engagement-tabs .nav-link:hover {
                color: #667eea;
                border-bottom-color: #667eea;
            }
            .engagement-tabs .nav-link.active {
                color: #667eea;
                border-bottom-color: #667eea;
                background: rgba(102, 126, 234, 0.05);
            }
            .engagement-payment {
                display: block;
                margin-top: 3px;
            }
            /* Payment Summary Cards - Beautiful Design */
            .payment-card {
                position: relative;
                overflow: hidden;
                transition: all 0.3s ease;
                border: 1px solid rgba(255, 255, 255, 0.1);
            }
            .payment-card::before {
                content: '';
                position: absolute;
                top: -50%;
                right: -50%;
                width: 200%;
                height: 200%;
                background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
                opacity: 0;
                transition: opacity 0.3s ease;
            }
            .payment-card:hover {
                transform: translateY(-5px);
                box-shadow: 0 10px 25px rgba(0,0,0,0.2) !important;
            }
            .payment-card:hover::before {
                opacity: 1;
            }
            .payment-card .card-icon {
                position: absolute;
                top: 15px;
                right: 15px;
                font-size: 48px;
                opacity: 0.15;
                transform: rotate(-15deg);
                transition: all 0.3s ease;
            }
            .payment-card:hover .card-icon {
                opacity: 0.25;
                transform: rotate(0deg) scale(1.1);
            }
            .payment-card .card-title {
                font-size: 11px;
                text-transform: uppercase;
                letter-spacing: 1.5px;
                opacity: 0.9;
                margin-bottom: 8px;
                font-weight: 600;
                display: flex;
                align-items: center;
                gap: 6px;
            }
            .payment-card .card-value {
                font-size: 28px;
                font-weight: 700;
                margin: 10px 0;
                text-shadow: 0 2px 8px rgba(0,0,0,0.2);
                position: relative;
                z-index: 1;
                letter-spacing: 0.5px;
                transition: transform 0.3s ease;
            }
            .payment-card:hover .card-value {
                transform: scale(1.05);
            }
            .payment-card .card-description {
                font-size: 11px;
                opacity: 0.9;
                margin-top: 8px;
                position: relative;
                z-index: 1;
                font-weight: 500;
                letter-spacing: 0.3px;
            }
            @keyframes cardPulse {
                0%, 100% { transform: scale(1); }
                50% { transform: scale(1.02); }
            }
            .payment-card {
                animation: cardPulse 3s ease-in-out infinite;
            }
            .payment-card:hover {
                animation: none;
            }
            .tablenre tfoot tr.table-total-row {
                background: linear-gradient(135deg, #f8f9ff 0%, #eef1ff 100%);
            }
            .tablenre tfoot tr.table-total-row td {
                padding: 12px;
                font-weight: 700;
                color: #333;
                border-top: 2px solid #667eea;
                border-bottom: none;
            }
            .filter-totals-label {
                font-size: 11px;
                color: #888;
                font-weight: 500;
                margin-top: 4px;
            }
            .tablenre{
                width: 100%;
                border-collapse: separate;
                border-spacing: 0;
                margin-top: 0;
                background: #fff;
                border-radius: 10px;
                overflow: hidden;
                box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            }
            .tablenre thead {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            }
            .tablenre th {
                color: #fff;
                padding: 10px 12px;
                text-align: left;
                font-weight: 600;
                font-size: 12px;
                text-transform: uppercase;
                letter-spacing: 0.5px;
                border: none;
            }
            .tablenre td {
                padding: 10px 12px;
                text-align: left;
                border-bottom: 1px solid #f0f0f0;
                border-right: none;
                border-left: none;
            }
            .tablenre tbody tr {
                transition: background-color 0.2s ease;
                will-change: background-color;
            }
            .tablenre tbody tr:hover {
                background-color: #f8f9ff;
            }
            .tablenre tbody tr:last-child td {
                border-bottom: none;
            }
            .tablenre tbody tr.sales-rep-header {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
            }
            .tablenre tbody tr.sales-rep-header:hover {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
            }
            .tablenre tbody tr.sales-rep-header {
                cursor: pointer !important;
            }
            .tablenre tbody tr.sales-rep-header td {
                border-bottom: 2px solid rgba(255, 255, 255, 0.3);
                cursor: pointer !important;
                user-select: none;
                pointer-events: auto !important;
            }
            .tablenre tbody tr.sales-rep-header:hover {
                background: linear-gradient(135deg, #5568d3 0%, #653a8f 100%) !important;
            }
            .tablenre tbody tr.sales-rep-header * {
                pointer-events: none;
            }
            .tablenre tbody tr.sales-rep-header .collapse-icon {
                display: inline-block;
                margin-right: 10px;
                transition: transform 0.3s ease;
                font-size: 14px;
                width: 16px;
                text-align: center;
                vertical-align: middle;
                opacity: 1;
            }
            .tablenre tbody tr.sales-rep-header.collapsed .collapse-icon {
                transform: rotate(-90deg);
            }
            .tablenre tbody tr.sales-rep-header .collapse-icon:before {
                content: "\e92b"; /* voyager-chevron-down */
                font-family: 'voyager';
                display: inline-block;
            }
            .tablenre tbody tr.sales-rep-header.collapsed .collapse-icon:before {
                content: "\e92a"; /* voyager-chevron-right */
            }
            .tablenre tbody tr.sales-rep-customers {
                display: table-row !important;
            }
            .tablenre tbody tr.sales-rep-customers.collapsed {
                display: none !important;
            }
            .engagement-badge {
                display: inline-block;
                padding: 6px 18px;
                border-radius: 25px;
                font-weight: 600;
                color: white;
                font-size: 11px;
                text-transform: uppercase;
                letter-spacing: 0.5px;
                box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            }
            .engagement-green {
                background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
                color: #fff;
            }
            .engagement-orange {
                background: linear-gradient(135deg, #ff9800 0%, #ff6b35 100%);
                color: #fff;
            }
            .engagement-red {
                background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
                color: #fff;
            }
            .engagement-blue {
                background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
                color: #fff;
            }
            .engagement-count {
                font-weight: 400;
                font-size: 11px;
                opacity: 0.8;
                margin-left: 4px;
            }
            .customer-progress-container {
                margin-top: 6px;
                width: 100%;
            }
            .customer-name-display {
                font-size: 13px;
                font-weight: 700;
                color: #333;
                margin-bottom: 4px;
            }
            .customer-tr-display {
                font-size: 11px;
                font-weight: 700;
                color: #28a745;
                margin-bottom: 4px;
            }
            .customer-info-row {
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin-bottom: 3px;
                font-size: 10px;
            }
            .customer-info-label {
                font-weight: 600;
                color: #667eea;
                margin-right: 6px;
            }
            .customer-info-value {
                font-weight: 700;
                color: #333;
            }
            .customer-progress-bar-wrapper {
                width: 200px;
                height: 6px;
                background-color: #e0e0e0;
                border-radius: 6px;
                overflow: hidden;
                position: relative;
                margin-top: 3px;
            }
            .customer-progress-bar {
                height: 100%;
                background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
                border-radius: 6px;
                transition: width 0.5s ease;
                min-width: 1px;
            }
            #collapse-all-reps {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: #fff;
                border: none;
                border-radius: 6px;
                font-weight: 600;
                transition: all 0.3s;
                box-shadow: 0 2px 5px rgba(102, 126, 234, 0.3);
            }
            #collapse-all-reps:hover {
                transform: translateY(-2px);
                box-shadow: 0 4px 10px rgba(102, 126, 234, 0.4);
                color: #fff;
            }
            .date-range {
                display: none;
            }
            .date-range.show {
                display: block;
            }
            .revenue-amount {
                font-weight: 700;
                color: #28a745;
                font-size: 15px;
            }
            .btn-primary {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                border: none;
                border-radius: 6px;
                padding: 8px 20px;
                font-weight: 600;
                transition: all 0.3s;
                box-shadow: 0 2px 5px rgba(102, 126, 234, 0.3);
                cursor: pointer !important;
                pointer-events: auto !important;
                position: relative;
                z-index: 10;
            }
            .btn-primary:hover {
                transform: translateY(-2px);
                box-shadow: 0 4px 10px rgba(102, 126, 234, 0.4);
            }
            .page-title {
                font-size: 24px;
                font-weight: 700;
                color: #333;
                margin-bottom: 10px;
            }
            .container-fluid {
                padding: 10px 15px;
            }
            .page-content {
                padding: 10px 0;
            }
            .search-card {
                background: #fff;
                border-radius: 10px;
                padding: 15px;
                margin-bottom: 15px;
                box-shadow: 0 5px 15px rgba(0,0,0,0.08);
                border-left: 4px solid #667eea;
            }
            .search-card label {
                font-weight: 600;
                color: #333;
                margin-bottom: 5px;
                display: block;
                font-size: 13px;
            }
            .search-card #customer-search {
                border: 2px solid #e0e0e0;
                border-radius: 8px;
                padding: 12px 15px;
                font-size: 14px;
                transition: all 0.3s;
            }
            .search-card #customer-search:focus {
                border-color: #667eea;
                box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
                outline: none;
            }
            .btn-default {
                background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
                color: #fff;
                border: none;
                border-radius: 6px;
                padding: 10px 20px;
                font-weight: 600;
                transition: all 0.3s;
                box-shadow: 0 2px 5px rgba(108, 117, 125, 0.3);
            }
            .btn-default:hover {
                transform: translateY(-2px);
                box-shadow: 0 4px 10px rgba(108, 117, 125, 0.4);
                color: #fff;
            }
            @media print {
                .filter-card, .engagement-tabs, .search-card, #filter-btn, #customer-search, #print-btn, #collapse-all-reps, .view-summary-btn, .page-title {
                    display: none !important;
                }
                .container-fluid {
                    padding: 0 !important;
                }
                .tablenre {
                    box-shadow: none !important;
                    border: 1px solid #ddd !important;
                }
                .tablenre thead {
                    background: #667eea !important;
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }
                .tablenre tbody tr.sales-rep-header {
                    background: #667eea !important;
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                    page-break-inside: avoid;
                }
                .tablenre tbody tr.sales-rep-customers.collapsed {
                    display: table-row !important;
                }
                .tablenre tbody tr {
                    page-break-inside: avoid;
                }
                .engagement-badge {
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }
            }
        </style>

        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-12" style="margin-bottom: 0px">
                    <p class="page-title">
                        <i class="voyager-people"></i>
                        Customer Report
                    </p>
                </div>
            </div>
        </div>
    @stop

    @section('content')
        <div class="container-fluid">
            <div class="page-content browse container-fluid">
                <div class="filter-card" style=" margin-top: -42px !important; ">
                    <div class="row" style="margin: 0;">
                        <div class="col-md-2" style="padding: 0 8px;">
                            <label><i class="voyager-calendar"></i> Date Filter</label>
                            <select class="form-control select2" name="date_filter" id="date_filter">
                                <option value="last_year" @if(@$date_filter=="last_year") selected @endif>Last Year</option>
                                <option value="current_year" @if(@$date_filter=="current_year") selected @endif>Current Year</option>
                                <option value="last_3_months" @if(@$date_filter=="last_3_months") selected @endif>Last 3 Months</option>
                                <option value="last_6_months" @if(@$date_filter=="last_6_months") selected @endif>Last 6 Months</option>
                                <option value="custom_range" @if(@$date_filter=="custom_range") selected @endif>Custom Range</option>
                            </select>
                        </div>
                        <div class="col-md-2 date-range" id="date_range_div" style="padding: 0 8px; display: none;">
                            <label><i class="voyager-calendar"></i> Date Range</label>
                            <input type="text" class="form-control" name="date_range" id="date_range" placeholder="Select date range" readonly style="cursor: pointer;">
                            <input type="hidden" name="from_date" id="from_date" value="{{@$from_date}}">
                            <input type="hidden" name="to_date" id="to_date" value="{{@$to_date}}">
                        </div>
                        <div class="col-md-2" style="padding: 0 8px;">
                            <label><i class="voyager-person"></i> Sales Rep</label>
                            <select class="form-control select2" name="sale_rep_filter" id="sale_rep_filter">
                                <option value="all" @if(@$sale_rep_filter=="all") selected @endif>All</option>
                                <option value="all_sales_team" @if(@$sale_rep_filter=="all_sales_team") selected @endif>All Sales Team</option>
                                <option value="ecommerce" @if(@$sale_rep_filter=="ecommerce") selected @endif>Ecommerce</option>
                                <option value="usa_sale_agent" @if(@$sale_rep_filter=="usa_sale_agent") selected @endif>USA Sale Agent</option>
                                @foreach($sale_reps as $sale_rep)
                                    <option value="{{$sale_rep->id}}" @if(@$sale_rep_filter==$sale_rep->id) selected @endif>{{$sale_rep->name}}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2" style="padding: 0 8px;">
                            <label><i class="voyager-trophy"></i> Top Customers</label>
                            <select class="form-control select2" name="top_filter" id="top_filter">
                                <option value="all" @if(@$top_filter=="all" || !isset($top_filter)) selected @endif>All</option>
                                <option value="10" @if(@$top_filter=="10") selected @endif>Top 10</option>
                                <option value="20" @if(@$top_filter=="20") selected @endif>Top 20</option>
                                <option value="30" @if(@$top_filter=="30") selected @endif>Top 30</option>
                                <option value="40" @if(@$top_filter=="40") selected @endif>Top 40</option>
                                <option value="50" @if(@$top_filter=="50") selected @endif>Top 50</option>
                            </select>
                        </div>
                        <div class="col-md-2" style="padding: 0 8px;">
                            <label><i class="voyager-heart"></i> Engagement Date Range</label>
                            <input type="text" class="form-control" name="engagement_date_range" id="engagement_date_range" placeholder="Select engagement date range" readonly style="cursor: pointer;">
                            <input type="hidden" name="engagement_from_date" id="engagement_from_date" value="{{@$engagement_from_date ?? date('Y-m-d', strtotime('-2 months'))}}">
                            <input type="hidden" name="engagement_to_date" id="engagement_to_date" value="{{@$engagement_to_date ?? date('Y-m-d')}}">
                        </div>
                        <div class="col-md-1" style="padding: 0 8px;margin-top: 17px;">
                            <button type="button" id="filter-btn" class="btn btn-info btn-block" style="height: 36px; padding: 0;">
                                <i class="voyager-search"></i> Filter
                            </button>
                        </div>
                    </div>

                </div>

                <!-- Engagement Filter Tabs -->
                <div class="row">
                    <div class="col-md-12">
                        <div class="engagement-tabs" style="margin-bottom: 20px; position: relative;">
                            <button type="button" id="print-btn" class="btn btn-sm btn-default" style="position: absolute; right: 10px; top: 10px; z-index: 10; padding: 5px 15px; font-size: 12px;">
                                <i class="voyager-printer"></i> Print Report
                            </button>
                            <ul class="nav nav-tabs" id="engagement-tabs" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <a class="nav-link active" href="#" data-engagement="all" role="tab">
                                        <i class="voyager-list"></i> All <span class="engagement-count" data-count-type="all">(@if(isset($engagement_counts)){{$engagement_counts['all'] ?? 0}}@else 0 @endif)</span>
                                    </a>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <a class="nav-link" href="#" data-engagement="high" role="tab">
                                        <i class="voyager-check-circle"></i> High <span class="engagement-count" data-count-type="high">(@if(isset($engagement_counts)){{$engagement_counts['high'] ?? 0}}@else 0 @endif)</span>
                                    </a>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <a class="nav-link" href="#" data-engagement="medium" role="tab">
                                        <i class="voyager-dollar"></i> Medium <span class="engagement-count" data-count-type="medium">(@if(isset($engagement_counts)){{$engagement_counts['medium'] ?? 0}}@else 0 @endif)</span>
                                    </a>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <a class="nav-link" href="#" data-engagement="low" role="tab">
                                        <i class="voyager-file-text"></i> Low <span class="engagement-count" data-count-type="low">(@if(isset($engagement_counts)){{$engagement_counts['low'] ?? 0}}@else 0 @endif)</span>
                                    </a>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <a class="nav-link" href="#" data-engagement="no" role="tab">
                                        <i class="voyager-x"></i> No Engage <span class="engagement-count" data-count-type="no">(@if(isset($engagement_counts)){{$engagement_counts['no'] ?? 0}}@else 0 @endif)</span>
                                    </a>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <a class="nav-link" href="#" data-engagement="new" role="tab">
                                        <i class="voyager-star"></i> New <span class="engagement-count" data-count-type="new">(@if(isset($engagement_counts)){{$engagement_counts['new'] ?? 0}}@else 0 @endif)</span>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Payment Summary Cards -->
                <div class="row" id="payment-summary-cards" style="margin-bottom: 20px;">
                    <div class="col-md-2" style="padding: 0 8px; margin-bottom: 10px;">
                        <div class="payment-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 10px; padding: 15px; color: #fff; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                            <i class="voyager-people card-icon"></i>
                            <div class="card-title"><i class="voyager-people"></i> Total Customers</div>
                            <div class="card-value" id="total-customers-value">0</div>
                            <div class="card-description filter-totals-label" id="totals-filter-label">Based on selected filters</div>
                        </div>
                    </div>
                    <div class="col-md-2" style="padding: 0 8px; margin-bottom: 10px;">
                        <div class="payment-card" style="background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); border-radius: 10px; padding: 15px; color: #fff; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                            <i class="voyager-dollar card-icon"></i>
                            <div class="card-title"><i class="voyager-dollar"></i> Overall Revenue</div>
                            <div class="card-value" id="overall-revenue-value">$0.00</div>
                            <div class="card-description filter-totals-label" id="filtered-revenue-date-label">Recurring + New Customer Payment</div>
                        </div>
                    </div>
                    <div class="col-md-2" style="padding: 0 8px; margin-bottom: 10px;">
                        <div class="payment-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); border-radius: 10px; padding: 15px; color: #fff; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                            <i class="voyager-list card-icon"></i>
                            <div class="card-title"><i class="voyager-list"></i> Total Orders</div>
                            <div class="card-value" id="filtered-orders-value">0</div>
                            <div class="card-description filter-totals-label">From filtered customers</div>
                        </div>
                    </div>
                    <div class="col-md-2" style="padding: 0 8px; margin-bottom: 10px;">
                        <div class="payment-card" style="background: linear-gradient(135deg, #ff9800 0%, #ff6b35 100%); border-radius: 10px; padding: 15px; color: #fff; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                            <i class="voyager-file-text card-icon"></i>
                            <div class="card-title"><i class="voyager-file-text"></i> Quoted Products</div>
                            <div class="card-value" id="filtered-quotes-value">0</div>
                            <div class="card-description filter-totals-label">From filtered customers</div>
                        </div>
                    </div>
                    <div class="col-md-2" style="padding: 0 8px; margin-bottom: 10px;">
                        <div class="payment-card" style="background: linear-gradient(135deg, #434343 0%, #000000 100%); border-radius: 10px; padding: 15px; color: #fff; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                            <i class="voyager-wallet card-icon"></i>
                            <div class="card-title"><i class="voyager-wallet"></i> All-Time Revenue</div>
                            <div class="card-value" id="filtered-alltime-value">$0.00</div>
                            <div class="card-description filter-totals-label">From 2023 till today</div>
                        </div>
                    </div>
                </div>

                <div class="row" id="customer-type-payment-cards" style="margin-bottom: 20px;">
                    <div class="col-md-3" style="padding: 0 8px; margin-bottom: 10px;">
                        <div class="payment-card" style="background: linear-gradient(135deg, #141E30 0%, #243B55 100%); border-radius: 10px; padding: 15px; color: #fff; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                            <i class="voyager-refresh card-icon"></i>
                            <div class="card-title"><i class="voyager-refresh"></i> Recurring Order Payment</div>
                            <div class="card-value" id="recurring-payment-value">$0.00</div>
                            <div class="card-description filter-totals-label"><span id="recurring-customer-count">0</span> customers with order before selected period</div>
                        </div>
                    </div>
                    <div class="col-md-3" style="padding: 0 8px; margin-bottom: 10px;">
                        <div class="payment-card" style="background: linear-gradient(135deg, #56ab2f 0%, #a8e063 100%); border-radius: 10px; padding: 15px; color: #fff; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                            <i class="voyager-star card-icon"></i>
                            <div class="card-title"><i class="voyager-star"></i> New Customer Payment</div>
                            <div class="card-value" id="new-customer-payment-value">$0.00</div>
                            <div class="card-description filter-totals-label"><span id="new-customer-count">0</span> customers with first order in selected period</div>
                        </div>
                    </div>
                </div>

                <!-- Loading Indicator -->
                <div id="loading-indicator" style="display: none; text-align: center; padding: 40px;">
                    <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;">
                        <span class="sr-only">Loading...</span>
                    </div>
                    <p style="margin-top: 15px; color: #667eea; font-weight: 600;">Loading customer data...</p>
                </div>

                <div class="row" id="table-container">
                    <div class="col-md-12">
                        <table class="tablenre" id="customer-report-table">
                            <thead>
                                <tr>
                                    <th>Customer Company Name</th>
                                    <th id="revenue-header">Revenue</th>
                                    <th>Customer Engagement</th>
                                    <th>Total Orders</th>
                                    <th>Total Quoted Products</th>
                                    <th>Last Activity Time</th>
                                    <th>Last Order Date</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody id="customer-table-body">
                                @if(count($customers) > 0)
                                    @if($sale_rep_filter == 'all')
                                        @php
                                            $groupedCustomers = $customers->groupBy(function($customer) {
                                                return $customer->sale_rep_name ?? 'No Sales Rep';
                                            });
                                        @endphp
                                        @foreach($groupedCustomers as $index => $repCustomers)
                                            @php
                                                $repName = $repCustomers->first()->sale_rep_name ?? 'No Sales Rep';
                                                $repId = 'rep-group-' . $index;
                                            @endphp
                                            <tr class="sales-rep-header" data-rep-group="{{$repId}}" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                                                <td colspan="8" style="padding: 15px; color: #fff; font-weight: 700; font-size: 14px;">
                                                    <i class="voyager-chevron-down collapse-icon" style="font-size: 14px; margin-right: 10px; display: inline-block; width: 16px; text-align: center;"></i>
                                                    <i class="voyager-person"></i> {{$repName}}
                                                    <span style="font-weight: 400; font-size: 12px; opacity: 0.9;">({{$repCustomers->count()}} customer{{$repCustomers->count() != 1 ? 's' : ''}})</span>
                                                </td>
                                            </tr>
                                            @foreach($repCustomers as $customer)
                                                @php
                                                    $totalRevenue = floatval($customer->total_revenue ?? $customer->revenue ?? 0);
                                                    $progressPercent = min(($totalRevenue / 1000), 100);
                                                @endphp
                                                <tr class="sales-rep-customers" data-rep-group="{{$repId}}">
                                                    <td>
                                                        <div class="customer-progress-container">
                                                            <div class="customer-name-display">{{$customer->company_name ?? 'N/A'}}</div>
                                                            <div class="customer-tr-display">TR: ${{number_format($totalRevenue, 2)}}</div>
                                                            <div class="customer-info-row">
                                                                <span><span class="customer-info-label">CPLI:</span><span class="customer-info-value">{{number_format($progressPercent, 1)}}%</span></span>
                                                            </div>
                                                            <div class="customer-progress-bar-wrapper">
                                                                <div class="customer-progress-bar" style="width: {{$progressPercent}}%;"></div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td><span class="revenue-amount">${{number_format($customer->revenue ?? 0, 2)}}</span></td>
                                                    <td>
                                                        <span class="engagement-badge engagement-{{$customer->engagement ?? 'red'}}">
                                                            {{$customer->engagement_text ?? 'Low'}}
                                                        </span>
                                                    </td>
                                                <td><strong>{{$customer->total_orders ?? 0}}</strong></td>
                                                <td><strong>{{$customer->total_quoted_products ?? 0}}</strong></td>
                                                <td><span style="color: #666; font-size: 12px;">{{$customer->last_activity_time ? \Carbon\Carbon::parse($customer->last_activity_time)->format('M d, Y H:i') : 'N/A'}}</span></td>
                                                <td><span style="color: #666; font-size: 12px;">{{$customer->last_order_date ?? 'N/A'}}</span></td>
                                                <td>
                                                    <button type="button" class="btn btn-sm btn-primary view-summary-btn" data-customer-id="{{$customer->id}}" data-customer-name="{{$customer->company_name ?? 'N/A'}}">
                                                        <i class="voyager-eye"></i> View Summary
                                                    </button>
                                                </td>
                                            </tr>
                                            @endforeach
                                        @endforeach
                                    @else
                                        @foreach($customers as $customer)
                                            @php
                                                $totalRevenue = floatval($customer->total_revenue ?? $customer->revenue ?? 0);
                                                $progressPercent = min(($totalRevenue / 1000), 100);
                                            @endphp
                                            <tr>
                                                <td>
                                                    <div class="customer-progress-container">
                                                        <div class="customer-name-display">{{$customer->company_name ?? 'N/A'}}</div>
                                                        <div class="customer-tr-display">TR: ${{number_format($totalRevenue, 2)}}</div>
                                                        <div class="customer-info-row">
                                                            <span><span class="customer-info-label">CPLI:</span><span class="customer-info-value">{{number_format($progressPercent, 1)}}%</span></span>
                                                        </div>
                                                        <div class="customer-progress-bar-wrapper">
                                                            <div class="customer-progress-bar" style="width: {{$progressPercent}}%;"></div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td><span class="revenue-amount">${{number_format($customer->revenue ?? 0, 2)}}</span></td>
                                                <td>
                                                    <span class="engagement-badge engagement-{{$customer->engagement ?? 'red'}}">
                                                        {{$customer->engagement_text ?? 'Low'}}
                                                    </span>
                                                </td>
                                                <td><strong>{{$customer->total_orders ?? 0}}</strong></td>
                                                <td><strong>{{$customer->total_quoted_products ?? 0}}</strong></td>
                                                <td><span style="color: #666; font-size: 12px;">{{$customer->last_activity_time ? \Carbon\Carbon::parse($customer->last_activity_time)->format('M d, Y H:i') : 'N/A'}}</span></td>
                                                <td><span style="color: #666; font-size: 12px;">{{$customer->last_order_date ?? 'N/A'}}</span></td>
                                                <td>
                                                    <button type="button" class="btn btn-sm btn-primary view-summary-btn" data-customer-id="{{$customer->id}}" data-customer-name="{{$customer->company_name ?? 'N/A'}}">
                                                        <i class="voyager-eye"></i> View Summary
                                                    </button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    @endif
                                @else
                                    <tr>
                                        <td colspan="8" style="text-align: center; padding: 20px;">
                                            No customers found for the selected filters.
                                        </td>
                                    </tr>
                                @endif
                            </tbody>
                            <tfoot id="customer-table-footer">
                                <tr class="table-total-row">
                                    <td><strong>Total (<span id="footer-customer-count">0</span> customers)</strong></td>
                                    <td><strong class="revenue-amount" id="footer-total-revenue">$0.00</strong></td>
                                    <td></td>
                                    <td><strong id="footer-total-orders">0</strong></td>
                                    <td><strong id="footer-total-quotes">0</strong></td>
                                    <td colspan="3"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @stop

@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan

@section('javascript')
    <script src="https://cdn.jsdelivr.net/momentjs/latest/moment.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>
    <script>
        $(document).ready(function() {
            // Initialize Date Range Picker for Custom Range
            var fromDate = $('#from_date').val() || moment().startOf('year').format('YYYY-MM-DD');
            var toDate = $('#to_date').val() || moment().format('YYYY-MM-DD');
            
            $('#date_range').daterangepicker({
                startDate: fromDate,
                endDate: toDate,
                opens: 'left',
                locale: {
                    format: 'YYYY-MM-DD'
                }
            }, function(start, end) {
                $('#from_date').val(start.format('YYYY-MM-DD'));
                $('#to_date').val(end.format('YYYY-MM-DD'));
                $('#date_range').val(start.format('MM/DD/YYYY') + ' - ' + end.format('MM/DD/YYYY'));
            });

            // Set initial value
            if (fromDate && toDate) {
                $('#date_range').val(moment(fromDate).format('MM/DD/YYYY') + ' - ' + moment(toDate).format('MM/DD/YYYY'));
            }

            // Initialize Engagement Date Range Picker
            var engagementFromDate = $('#engagement_from_date').val() || moment().subtract(2, 'months').format('YYYY-MM-DD');
            var engagementToDate = $('#engagement_to_date').val() || moment().format('YYYY-MM-DD');
            
            $('#engagement_date_range').daterangepicker({
                startDate: engagementFromDate,
                endDate: engagementToDate,
                opens: 'left',
                locale: {
                    format: 'YYYY-MM-DD'
                }
            }, function(start, end) {
                $('#engagement_from_date').val(start.format('YYYY-MM-DD'));
                $('#engagement_to_date').val(end.format('YYYY-MM-DD'));
                $('#engagement_date_range').val(start.format('MM/DD/YYYY') + ' - ' + end.format('MM/DD/YYYY'));
            });

            // Set initial value
            if (engagementFromDate && engagementToDate) {
                $('#engagement_date_range').val(moment(engagementFromDate).format('MM/DD/YYYY') + ' - ' + moment(engagementToDate).format('MM/DD/YYYY'));
            }

            // Show/hide date range inputs based on filter selection
            function toggleDateRange() {
                var dateFilter = $('#date_filter').val();
                if (dateFilter === 'custom_range') {
                    $('#date_range_div').show();
                } else {
                    $('#date_range_div').hide();
                }
            }

            // Initial check
            toggleDateRange();

            // On change event
            $('#date_filter').on('change', function() {
                toggleDateRange();
            });

            // Current engagement filter (default: all — show full period payment total)
            var currentEngagementFilter = 'all';
            var lastFilterTotals = null;

            // Debounce function for performance
            function debounce(func, wait) {
                var timeout;
                return function executedFunction() {
                    var context = this;
                    var args = arguments;
                    var later = function() {
                        timeout = null;
                        func.apply(context, args);
                    };
                    clearTimeout(timeout);
                    timeout = setTimeout(later, wait);
                };
            }

            // Load data via AJAX
            function loadCustomerData() {
                var dateFilter = $('#date_filter').val();
                var fromDate = $('#from_date').val();
                var toDate = $('#to_date').val();
                var saleRepFilter = $('#sale_rep_filter').val();
                var engagementFilter = currentEngagementFilter;
                var engagementFromDate = $('#engagement_from_date').val();
                var engagementToDate = $('#engagement_to_date').val();
                var topFilter = $('#top_filter').val();

                // Show loading indicator
                $('#loading-indicator').show();
                $('#table-container').hide();

                $.ajax({
                    url: '{{ route("voyager.customer-reports.ajax.data") }}',
                    type: 'GET',
                    data: {
                        date_filter: dateFilter,
                        from_date: fromDate,
                        to_date: toDate,
                        sale_rep_filter: saleRepFilter,
                        ecommerce_filter: 'all', // Always all since filter is integrated into sale_rep_filter
                        engagement_filter: engagementFilter,
                        engagement_from_date: engagementFromDate,
                        engagement_to_date: engagementToDate,
                        top_filter: topFilter
                    },
                    success: function(response) {
                        renderCustomerData(response);
                    },
                    error: function(xhr, status, error) {
                        console.error('Error loading data:', error);
                        $('#customer-table-body').html(
                            '<tr><td colspan="8" style="text-align: center; padding: 20px; color: #dc3545;">Error loading data. Please try again.</td></tr>'
                        );
                    },
                    complete: function() {
                        // Hide loading indicator
                        $('#loading-indicator').hide();
                        $('#table-container').show();
                    }
                });
            }

            // Update totals display (cards + table footer)
            function parseMoney(value) {
                return parseFloat(String(value || '0').replace(/[$,]/g, '')) || 0;
            }

            function formatMoney(amount) {
                return parseFloat(amount || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            }

            function updateTotalsDisplay(totals) {
                if (!totals) {
                    return;
                }

                // Summary cards: full period totals (recurring + new = overall)
                var recurringRaw = totals.recurring_payment_raw !== undefined ? parseFloat(totals.recurring_payment_raw) : parseMoney(totals.recurring_payment);
                var newRaw = totals.new_customer_payment_raw !== undefined ? parseFloat(totals.new_customer_payment_raw) : parseMoney(totals.new_customer_payment);
                var overallRaw = recurringRaw + newRaw;

                // Table footer: totals for customers currently shown in table
                var tableOverallRaw = totals.filtered_payment_raw !== undefined ? parseFloat(totals.filtered_payment_raw) : overallRaw;

                $('#total-customers-value').text(totals.total_count || 0);
                $('#overall-revenue-value').text('$' + formatMoney(overallRaw));
                $('#filtered-orders-value').text(totals.filtered_total_orders || 0);
                $('#filtered-quotes-value').text(totals.filtered_total_quoted_products || 0);
                $('#filtered-alltime-value').text('$' + (totals.filtered_alltime_revenue || '0.00'));
                $('#recurring-payment-value').text('$' + formatMoney(recurringRaw));
                $('#new-customer-payment-value').text('$' + formatMoney(newRaw));
                $('#recurring-customer-count').text(totals.recurring_customer_count || 0);
                $('#new-customer-count').text(totals.new_customer_count || 0);

                $('#footer-customer-count').text(totals.total_count || 0);
                $('#footer-total-revenue').text('$' + formatMoney(tableOverallRaw));
                $('#footer-total-orders').text(totals.filtered_total_orders || 0);
                $('#footer-total-quotes').text(totals.filtered_total_quoted_products || 0);

                if (totals.from_date && totals.to_date) {
                    var dateRangeText = formatDate(totals.from_date) + ' - ' + formatDate(totals.to_date);
                    $('#filtered-revenue-date-label').text(dateRangeText + ' | Recurring + New = Overall');
                }

                var filterParts = [];
                if (totals.engagement_filter && totals.engagement_filter !== 'all') {
                    filterParts.push(totals.engagement_filter.charAt(0).toUpperCase() + totals.engagement_filter.slice(1) + ' engagement');
                }
                if (totals.top_filter && totals.top_filter !== 'all') {
                    filterParts.push('Top ' + totals.top_filter);
                }
                $('#totals-filter-label').text(filterParts.length ? filterParts.join(' | ') : 'Based on selected filters');
            }

            // Recalculate totals from visible table rows (for search)
            function updateVisibleTotals() {
                var searchText = ($('#customer-search').val() || '').trim();
                if (!searchText && lastFilterTotals) {
                    updateTotalsDisplay(lastFilterTotals);
                    return;
                }

                var rows = $('#customer-report-table tbody tr.sales-rep-customers:visible, #customer-report-table tbody tr:not(.sales-rep-header):not(.sales-rep-customers):not(.no-results):visible');
                var totalCount = 0;
                var totalOrders = 0;
                var totalQuotes = 0;
                var recurringRevenue = 0;
                var newCustomerRevenue = 0;
                var recurringCount = 0;
                var newCustomerCount = 0;

                rows.each(function() {
                    totalCount++;
                    var rowRevenue = parseFloat($(this).attr('data-revenue') || 0);
                    var isRecurring = parseInt($(this).attr('data-is-recurring') || 0, 10);
                    totalOrders += parseInt($(this).attr('data-orders') || 0, 10);
                    totalQuotes += parseInt($(this).attr('data-quotes') || 0, 10);

                    if (isRecurring === 1) {
                        recurringRevenue += rowRevenue;
                        recurringCount++;
                    } else {
                        newCustomerRevenue += rowRevenue;
                        newCustomerCount++;
                    }
                });

                var formattedRecurring = recurringRevenue.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
                var formattedNewCustomer = newCustomerRevenue.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
                var formattedOverall = (recurringRevenue + newCustomerRevenue).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});

                $('#total-customers-value').text(totalCount);
                $('#overall-revenue-value').text('$' + formattedOverall);
                $('#filtered-orders-value').text(totalOrders);
                $('#filtered-quotes-value').text(totalQuotes);
                $('#recurring-payment-value').text('$' + formattedRecurring);
                $('#new-customer-payment-value').text('$' + formattedNewCustomer);
                $('#recurring-customer-count').text(recurringCount);
                $('#new-customer-count').text(newCustomerCount);
                $('#footer-customer-count').text(totalCount);
                $('#footer-total-revenue').text('$' + formattedOverall);
                $('#footer-total-orders').text(totalOrders);
                $('#footer-total-quotes').text(totalQuotes);

                if (searchText) {
                    $('#totals-filter-label').text('Search: "' + searchText + '"');
                }
            }

            function parseNumericValue(value) {
                return parseFloat(String(value || '0').replace(/[$,]/g, '')) || 0;
            }

            function buildCustomerRow(customer, repId) {
                var engagementClass = customer.engagement || 'red';
                var engagementText = customer.engagement_text || 'Low';
                var customerName = (customer.company_name || 'N/A').replace(/'/g, "&#39;").replace(/"/g, "&quot;").replace(/&/g, "&amp;");
                var totalRevenue = customer.total_revenue || customer.revenue || '0.00';
                var progressBar = generateProgressBar(totalRevenue, customer.company_name || 'N/A');
                var lastActivityTime = customer.last_activity_time || 'N/A';
                var lastOrderDate = customer.last_order_date || 'N/A';
                var revenueValue = customer.revenue_raw !== undefined ? parseFloat(customer.revenue_raw) : parseNumericValue(customer.revenue);
                var ordersValue = parseInt(customer.total_orders || 0, 10);
                var quotesValue = parseInt(customer.total_quoted_products || 0, 10);
                var isRecurringValue = customer.is_recurring ? 1 : 0;
                var rowClass = repId ? 'sales-rep-customers' : '';
                var repAttr = repId ? ' data-rep-group="' + repId + '"' : '';

                return '<tr class="' + rowClass + '"' + repAttr +
                    ' data-revenue="' + revenueValue + '"' +
                    ' data-orders="' + ordersValue + '"' +
                    ' data-quotes="' + quotesValue + '"' +
                    ' data-is-recurring="' + isRecurringValue + '">' +
                    '<td>' + progressBar + '</td>' +
                    '<td><span class="revenue-amount">$' + customer.revenue + '</span></td>' +
                    '<td><span class="engagement-badge engagement-' + engagementClass + '">' + engagementText + '</span></td>' +
                    '<td><strong>' + customer.total_orders + '</strong></td>' +
                    '<td><strong>' + customer.total_quoted_products + '</strong></td>' +
                    '<td><span style="color: #666; font-size: 12px;">' + lastActivityTime + '</span></td>' +
                    '<td><span style="color: #666; font-size: 12px;">' + lastOrderDate + '</span></td>' +
                    '<td><button type="button" class="btn btn-sm btn-primary view-summary-btn" data-customer-id="' + customer.id + '" data-customer-name="' + customerName + '"><i class="voyager-eye"></i> View Summary</button></td>' +
                    '</tr>';
            }

            // Render customer data (separated for performance)
            function renderCustomerData(response) {
                if (response.success) {
                    // Update revenue header
                    var dateRangeText = formatDate(response.from_date) + ' - ' + formatDate(response.to_date);
                    $('#revenue-header').text('Revenue (' + dateRangeText + ')');

                    // Update engagement date range display
                    if (response.engagement_from_date && response.engagement_to_date) {
                        var engagementDateRange = formatDate(response.engagement_from_date) + ' - ' + formatDate(response.engagement_to_date);
                        $('#engagement-date-range').text('Based on payment & quote activity (' + engagementDateRange + ')');
                    }

                    // Update engagement counts in tabs
                    if (response.engagement_counts) {
                        $('.engagement-count[data-count-type="all"]').text('(' + (response.engagement_counts.all || 0) + ')');
                        $('.engagement-count[data-count-type="high"]').text('(' + (response.engagement_counts.high || 0) + ')');
                        $('.engagement-count[data-count-type="medium"]').text('(' + (response.engagement_counts.medium || 0) + ')');
                        $('.engagement-count[data-count-type="low"]').text('(' + (response.engagement_counts.low || 0) + ')');
                        $('.engagement-count[data-count-type="new"]').text('(' + (response.engagement_counts.new || 0) + ')');
                        $('.engagement-count[data-count-type="no"]').text('(' + (response.engagement_counts.no || 0) + ')');
                    }

                    // Update payment summary cards and table footer
                    lastFilterTotals = {
                        total_count: response.total_count || 0,
                        filtered_payment: response.filtered_payment || '0.00',
                        filtered_payment_raw: response.filtered_payment_raw,
                        overall_revenue: response.overall_revenue || response.filtered_payment || '0.00',
                        overall_revenue_raw: response.overall_revenue_raw,
                        filtered_total_orders: response.filtered_total_orders || 0,
                        filtered_total_quoted_products: response.filtered_total_quoted_products || 0,
                        filtered_alltime_revenue: response.filtered_alltime_revenue || '0.00',
                        overall_payment: response.overall_payment || '0.00',
                        overall_payment_raw: response.overall_payment_raw,
                        recurring_payment: response.recurring_payment || '0.00',
                        new_customer_payment: response.new_customer_payment || '0.00',
                        recurring_payment_raw: response.recurring_payment_raw,
                        new_customer_payment_raw: response.new_customer_payment_raw,
                        filtered_recurring_payment_raw: response.filtered_recurring_payment_raw,
                        filtered_new_customer_payment_raw: response.filtered_new_customer_payment_raw,
                        recurring_customer_count: response.recurring_customer_count || 0,
                        new_customer_count: response.new_customer_count || 0,
                        filtered_recurring_customer_count: response.filtered_recurring_customer_count || 0,
                        filtered_new_customer_count: response.filtered_new_customer_count || 0,
                        from_date: response.from_date,
                        to_date: response.to_date,
                        engagement_filter: response.engagement_filter,
                        top_filter: response.top_filter
                    };
                    updateTotalsDisplay(lastFilterTotals);

                    if (response.alltime_payment) {
                        $('#alltime-payment-value').text('$' + response.alltime_payment);
                    }
                    if (response.engagement_payments) {
                        $('#high-payment-value').text('$' + (response.engagement_payments.high || '0.00'));
                        $('#medium-payment-value').text('$' + (response.engagement_payments.medium || '0.00'));
                        $('#low-payment-value').text('$' + (response.engagement_payments.low || '0.00'));
                        var noNewPayment = parseFloat((response.engagement_payments.no || '0').replace(/,/g, '')) + parseFloat((response.engagement_payments.new || '0').replace(/,/g, ''));
                        $('#no-new-payment-value').text('$' + noNewPayment.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}));

                        // Update tab-wise payments (overall_payment = all customers before engagement tab filter)
                        $('.engagement-payment[data-payment-type="all"]').text('$' + (response.overall_payment || '0.00'));
                        $('.engagement-payment[data-payment-type="high"]').text('$' + (response.engagement_payments.high || '0.00'));
                        $('.engagement-payment[data-payment-type="medium"]').text('$' + (response.engagement_payments.medium || '0.00'));
                        $('.engagement-payment[data-payment-type="low"]').text('$' + (response.engagement_payments.low || '0.00'));
                        $('.engagement-payment[data-payment-type="no"]').text('$' + (response.engagement_payments.no || '0.00'));
                        $('.engagement-payment[data-payment-type="new"]').text('$' + (response.engagement_payments.new || '0.00'));
                    }

                    // Clear existing rows
                    $('#customer-table-body').empty();

                    // Check if grouped by sales rep
                    if (response.grouped && response.grouped_by_rep && response.grouped_by_rep.length > 0) {
                        // Display grouped by sales rep
                        response.grouped_by_rep.forEach(function(repGroup, index) {
                            var repId = 'rep-group-' + index;
                            // Add sales rep header row with collapse icon
                            var headerRow = '<tr class="sales-rep-header" data-rep-group="' + repId + '" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">' +
                                '<td colspan="8" style="padding: 15px; color: #fff; font-weight: 700; font-size: 14px;">' +
                                '<i class="voyager-chevron-down collapse-icon" style="font-size: 14px; margin-right: 10px; display: inline-block; width: 16px; text-align: center;"></i> ' +
                                '<i class="voyager-person"></i> ' + (repGroup.sale_rep_name || 'No Sales Rep') +
                                ' <span style="font-weight: 400; font-size: 12px; opacity: 0.9;">(' + repGroup.count + ' customer' + (repGroup.count !== 1 ? 's' : '') + ')</span>' +
                                '</td>' +
                                '</tr>';
                            $('#customer-table-body').append(headerRow);

                            // Add customers for this sales rep
                            if (repGroup.customers && repGroup.customers.length > 0) {
                                repGroup.customers.forEach(function(customer) {
                                    $('#customer-table-body').append(buildCustomerRow(customer, repId));
                                });
                            }
                        });
                    } else {
                        // Display flat list (not grouped)
                        if (response.customers && response.customers.length > 0) {
                            response.customers.forEach(function(customer) {
                                $('#customer-table-body').append(buildCustomerRow(customer, null));
                            });
                        } else {
                            $('#customer-table-body').append(
                                '<tr><td colspan="8" style="text-align: center; padding: 20px;">No customers found for the selected filters.</td></tr>'
                            );
                        }
                    }

                    // Update collapse all button after rendering
                    setTimeout(function() {
                        updateCollapseAllButton();
                    }, 100);
                }
            }

            // Format date helper
            function formatDate(dateString) {
                var date = new Date(dateString);
                var months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                return months[date.getMonth()] + ' ' + date.getDate() + ', ' + date.getFullYear();
            }

            // Calculate progress percentage based on revenue
            // 1% = $1000, max 100% at $100,000+
            function calculateProgress(revenueStr) {
                // Remove $ and commas, convert to number
                var revenue = parseFloat(revenueStr.replace(/[$,]/g, '')) || 0;
                var percentage = (revenue / 1000); // 1% per $1000
                if (percentage > 100) percentage = 100; // Max 100%
                return Math.round(percentage * 100) / 100; // Round to 2 decimal places
            }

            // Generate progress bar HTML
            function generateProgressBar(revenueStr, customerName) {
                var percentage = calculateProgress(revenueStr);
                var revenue = parseFloat(revenueStr.replace(/[$,]/g, '')) || 0;
                var revenueFormatted = '$' + revenue.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});

                return '<div class="customer-progress-container">' +
                    '<div class="customer-name-display">' + (customerName || 'N/A') + '</div>' +
                    '<div class="customer-tr-display">TR: ' + revenueFormatted + '</div>' +
                    '<div class="customer-info-row">' +
                    '<span><span class="customer-info-label">CPLI:</span><span class="customer-info-value">' + percentage.toFixed(1) + '%</span></span>' +
                    '</div>' +
                    '<div class="customer-progress-bar-wrapper">' +
                    '<div class="customer-progress-bar" style="width: ' + percentage + '%;"></div>' +
                    '</div>' +
                    '</div>';
            }

            // Filter button click
            $('#filter-btn').on('click', function() {
                loadCustomerData();
            });

            // Print button click
            $('#print-btn').on('click', function() {
                // Expand all collapsed groups for printing
                $('.sales-rep-header.collapsed').each(function() {
                    var $header = $(this);
                    var repGroup = $header.attr('data-rep-group');
                    var $customers = $('tr.sales-rep-customers[data-rep-group="' + repGroup + '"]');
                    var $icon = $header.find('.collapse-icon');
                    $header.removeClass('collapsed');
                    $customers.removeClass('collapsed').show();
                    $icon.removeClass('voyager-chevron-right').addClass('voyager-chevron-down');
                });

                // Wait a moment for DOM to update, then print
                setTimeout(function() {
                    window.print();
                }, 100);
            });

            // Engagement tab clicks - use event delegation for dynamically added elements
            $(document).on('click', '.engagement-tabs .nav-link', function(e) {
                e.preventDefault();
                e.stopPropagation();
                // Remove active class from all tabs
                $('.engagement-tabs .nav-link').removeClass('active');
                // Add active class to clicked tab
                $(this).addClass('active');
                // Update current engagement filter
                currentEngagementFilter = $(this).data('engagement');
                // Load data with new filter
                loadCustomerData();
            });

            // Sales rep header collapse/expand functionality - works individually for each sales rep
            $(document).on('click', '.sales-rep-header', function(e) {
                e.preventDefault();
                e.stopPropagation();

                var $header = $(this);
                // Get rep-group attribute using attr() for more reliable access
                var repGroup = $header.attr('data-rep-group');

                if (!repGroup) {
                    return false;
                }

                // Find only the customer rows that belong to THIS specific sales rep group
                // Use more specific selector to ensure we get the right rows
                var $customers = $('tr.sales-rep-customers[data-rep-group="' + repGroup + '"]');

                var $icon = $header.find('.collapse-icon');

                if ($header.hasClass('collapsed')) {
                    // Expand this specific sales rep group
                    $header.removeClass('collapsed');
                    $customers.removeClass('collapsed').show();
                    // Change icon to chevron-down
                    $icon.removeClass('voyager-chevron-right').addClass('voyager-chevron-down');
                } else {
                    // Collapse this specific sales rep group
                    $header.addClass('collapsed');
                    $customers.addClass('collapsed').hide();
                    // Change icon to chevron-right
                    $icon.removeClass('voyager-chevron-down').addClass('voyager-chevron-right');
                }

                // Update the collapse all button state
                updateCollapseAllButton();

                return false;
            });

            // Collapse/Expand All Sales Rep Groups
            var allCollapsed = false;
            $('#collapse-all-reps').on('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                var $button = $(this);
                var $headers = $('.sales-rep-header');

                if (allCollapsed) {
                    // Expand all
                    $headers.each(function() {
                        var $header = $(this);
                        var repGroup = $header.attr('data-rep-group');
                        var $customers = $('tr.sales-rep-customers[data-rep-group="' + repGroup + ']');
                        var $icon = $header.find('.collapse-icon');
                        $header.removeClass('collapsed');
                        $customers.removeClass('collapsed').show();
                        $icon.removeClass('voyager-chevron-right').addClass('voyager-chevron-down');
                    });
                    $button.html('<i class="voyager-chevron-down"></i> Collapse All');
                    allCollapsed = false;
                } else {
                    // Collapse all
                    $headers.each(function() {
                        var $header = $(this);
                        var repGroup = $header.attr('data-rep-group');
                        var $customers = $('tr.sales-rep-customers[data-rep-group="' + repGroup + ']');
                        var $icon = $header.find('.collapse-icon');
                        $header.addClass('collapsed');
                        $customers.addClass('collapsed').hide();
                        $icon.removeClass('voyager-chevron-down').addClass('voyager-chevron-right');
                    });
                    $button.html('<i class="voyager-chevron-right"></i> Expand All');
                    allCollapsed = true;
                }
            });

            // Update collapse all button state
            function updateCollapseAllButton() {
                var $headers = $('.sales-rep-header');
                if ($headers.length === 0) {
                    $('#collapse-all-reps').hide();
                    return;
                }
                $('#collapse-all-reps').show();
                var collapsedCount = $headers.filter('.collapsed').length;
                if (collapsedCount === 0) {
                    allCollapsed = false;
                    $('#collapse-all-reps').html('<i class="voyager-chevron-down"></i> Collapse All');
                } else if (collapsedCount === $headers.length) {
                    allCollapsed = true;
                    $('#collapse-all-reps').html('<i class="voyager-chevron-right"></i> Expand All');
                } else {
                    // Mixed state - show collapse all
                    allCollapsed = false;
                    $('#collapse-all-reps').html('<i class="voyager-chevron-down"></i> Collapse All');
                }
            }

            // Initialize button state on page load
            $(document).ready(function() {
                updateCollapseAllButton();
                // Load initial data to populate payment summaries
                loadCustomerData();
            });


            // Auto-load on filter change (optional - can be removed if you want manual filter only)
            // $('#date_filter, #sale_rep_filter').on('change', function() {
            //     loadCustomerData();
            // });

            // Optimized search functionality with debounce
            var debouncedSearch = debounce(function(searchText) {
                if (!searchText || searchText.trim() === '') {
                    // If search is empty, show all rows
                    $('#customer-report-table tbody tr').show();
                    $('.no-results').remove();
                    updateVisibleTotals();
                    return;
                }

                var rows = $('#customer-report-table tbody tr:not(.no-results):not(.sales-rep-header)');
                var headerRows = $('#customer-report-table tbody tr.sales-rep-header');
                var visibleCount = 0;
                var searchLower = searchText.toLowerCase().trim();
                var visibleReps = {};

                // First, hide all rows
                rows.hide();
                headerRows.hide();

                // Show matching customer rows and track their sales reps
                rows.each(function() {
                    var $row = $(this);
                    var rowText = $row.text().toLowerCase();
                    if (rowText.indexOf(searchLower) > -1) {
                        $row.show().removeClass('collapsed');
                        visibleCount++;
                        // Find the sales rep header for this row
                        var $header = $row.prevAll('.sales-rep-header').first();
                        if ($header.length) {
                            // Expand the group if it was collapsed
                            $header.removeClass('collapsed');
                            var repName = $header.find('td').text().trim();
                            visibleReps[repName] = true;
                        }
                    }
                });

                // Show sales rep headers that have visible customers
                headerRows.each(function() {
                    var $header = $(this);
                    var repName = $header.find('td').text().trim();
                    // Check if any customer row after this header is visible
                    var $nextRows = $header.nextUntil('.sales-rep-header');
                    var hasVisible = false;
                    $nextRows.each(function() {
                        if ($(this).is(':visible')) {
                            hasVisible = true;
                            return false; // break
                        }
                    });
                    if (hasVisible || visibleReps[repName]) {
                        $header.show();
                    }
                });

                // Show/hide no results message
                var noResultsRow = $('#customer-report-table tbody tr.no-results');
                if (visibleCount === 0 && searchText.trim() !== '') {
                    if (noResultsRow.length === 0) {
                        $('#customer-report-table tbody').append(
                            '<tr class="no-results"><td colspan="8" style="text-align: center; padding: 30px; color: #999;">No customers found matching your search.</td></tr>'
                        );
                    }
                } else {
                    noResultsRow.remove();
                }

                updateVisibleTotals();
            }, 200);

            $('#customer-search').on('keyup input', function() {
                var searchText = $(this).val();
                debouncedSearch(searchText);
            });

            // Clear search
            $('#clear-search').on('click', function() {
                $('#customer-search').val('');
                $('#customer-report-table tbody tr').show();
                $('.no-results').remove();
                updateVisibleTotals();
            });

            // Also trigger search on paste
            $('#customer-search').on('paste', function() {
                var $this = $(this);
                setTimeout(function() {
                    var searchText = $this.val();
                    debouncedSearch(searchText);
                }, 10);
            });

        });
    </script>
@stop

