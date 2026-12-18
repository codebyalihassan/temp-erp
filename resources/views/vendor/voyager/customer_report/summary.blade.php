<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Customer Summary Report - {{$customer->company_name ?? 'N/A'}}</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/js/bootstrap.min.js"></script>
    <!-- Select2 -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css"/>
    <style>
            .filter-card {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                border-radius: 15px;
                padding: 30px;
                margin-bottom: 30px;
                box-shadow: 0 15px 40px rgba(102, 126, 234, 0.4), 0 5px 15px rgba(0,0,0,0.2);
                border: 3px solid rgba(255, 255, 255, 0.3);
                position: relative;
                overflow: hidden;
            }
            .filter-card::before {
                content: '';
                position: absolute;
                top: -50%;
                left: -50%;
                width: 200%;
                height: 200%;
                background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
                animation: shimmer 3s infinite;
            }
            @keyframes shimmer {
                0% { transform: rotate(0deg); }
                100% { transform: rotate(360deg); }
            }
            .filter-card label {
                color: #fff;
                font-weight: 700;
                margin-bottom: 10px;
                display: block;
                font-size: 14px;
                text-transform: uppercase;
                letter-spacing: 1px;
                text-shadow: 0 2px 4px rgba(0,0,0,0.2);
            }
            .filter-card .form-control {
                border-radius: 8px;
                border: 2px solid rgba(255,255,255,0.3);
                box-shadow: 0 4px 10px rgba(0,0,0,0.15);
                font-weight: 600;
                padding: 10px 15px;
                transition: all 0.3s;
                background-color: #fff;
                color: #333 !important;
                font-size: 14px;
                height: auto;
            }
            .filter-card select.form-control {
                color: #333 !important;
                background-color: #fff !important;
            }
            .filter-card select.form-control option {
                color: #333 !important;
                background-color: #fff !important;
            }
            .filter-card .form-control:focus {
                border-color: #fff;
                box-shadow: 0 6px 20px rgba(255,255,255,0.4);
                transform: translateY(-2px);
                outline: none;
            }
            .filter-card input[type="date"] {
                background-color: #fff !important;
                color: #333 !important;
                -webkit-appearance: none;
                -moz-appearance: none;
                appearance: none;
            }
            .filter-card input[type="date"]::-webkit-calendar-picker-indicator {
                cursor: pointer;
                opacity: 0.7;
                filter: brightness(0) saturate(100%);
            }
            .filter-card input[type="date"]::-webkit-calendar-picker-indicator:hover {
                opacity: 1;
            }
            .filter-card input[type="date"]::-webkit-inner-spin-button,
            .filter-card input[type="date"]::-webkit-clear-button {
                opacity: 1;
            }
            .filter-card .select2-container {
                width: 100% !important;
                z-index: 1050;
                position: relative;
            }
            .filter-card .select2-container.select2-container--open {
                z-index: 10000 !important;
            }
            .filter-card .select2-container * {
                box-sizing: border-box;
            }
            .filter-card #date_filter {
                background-color: #fff !important;
                background: #fff !important;
                color: #333 !important;
            }
            .filter-card #date_filter option {
                background-color: #fff !important;
                color: #333 !important;
            }
            .filter-card .select2-container--default .select2-selection--single {
                border-radius: 8px;
                border: 2px solid rgba(255,255,255,0.3);
                box-shadow: 0 4px 10px rgba(0,0,0,0.15);
                font-weight: 600;
                padding: 0;
                height: auto;
                min-height: 42px;
                background-color: #fff !important;
                background: #fff !important;
                transition: all 0.3s;
            }
            .filter-card .select2-container--default .select2-selection--single .select2-selection__rendered {
                color: #333 !important;
                background-color: transparent !important;
                line-height: 42px;
                padding-left: 15px;
                padding-right: 30px;
                font-size: 14px;
                font-weight: 600;
            }
            .filter-card .select2-container--default .select2-selection--single .select2-selection__arrow {
                height: 42px;
                right: 10px;
            }
            .filter-card .select2-container--default .select2-selection--single .select2-selection__arrow b {
                border-color: #667eea transparent transparent transparent;
                border-style: solid;
                border-width: 6px 5px 0 5px;
                margin-top: -3px;
            }
            .filter-card .select2-container--default.select2-container--open .select2-selection--single .select2-selection__arrow b {
                border-color: transparent transparent #667eea transparent;
                border-width: 0 5px 6px 5px;
            }
            .filter-card .select2-container--default.select2-container--focus .select2-selection--single,
            .filter-card .select2-container--default.select2-container--open .select2-selection--single {
                border-color: #fff;
                box-shadow: 0 6px 20px rgba(255,255,255,0.4);
                transform: translateY(-2px);
                background-color: #fff !important;
                background: #fff !important;
            }
            .filter-card .select2-container--default.select2-container--focus .select2-selection--single .select2-selection__rendered,
            .filter-card .select2-container--default.select2-container--open .select2-selection--single .select2-selection__rendered {
                color: #333 !important;
                background-color: transparent !important;
            }
            .filter-card .select2-dropdown {
                border: 2px solid rgba(255,255,255,0.3) !important;
                border-radius: 8px !important;
                box-shadow: 0 6px 20px rgba(0,0,0,0.2) !important;
                background-color: #fff !important;
                z-index: 9999 !important;
            }
            .filter-card .select2-container--default .select2-results__option {
                padding: 10px 15px;
                font-size: 14px;
                font-weight: 500;
                color: #333 !important;
                background-color: #fff !important;
            }
            .filter-card .select2-container--default .select2-results__option--highlighted[aria-selected] {
                background-color: #667eea !important;
                color: #fff !important;
            }
            .filter-card .select2-container--default .select2-results__option[aria-selected="true"] {
                background-color: #764ba2 !important;
                color: #fff !important;
            }
            .filter-card .select2-results__options {
                background-color: #fff !important;
            }
            .filter-card .select2-search--dropdown .select2-search__field {
                border: 1px solid #ddd !important;
                border-radius: 4px !important;
                color: #333 !important;
                background-color: #fff !important;
            }
            /* Override any blue backgrounds from Bootstrap or Select2 theme */
            .filter-card .select2-container--bootstrap .select2-selection--single,
            .filter-card .select2-container--default .select2-selection--single,
            .filter-card .select2-container--bootstrap4 .select2-selection--single {
                background-color: #fff !important;
                background: #fff !important;
            }
            .filter-card .select2-container--bootstrap .select2-selection--single .select2-selection__rendered,
            .filter-card .select2-container--default .select2-selection--single .select2-selection__rendered,
            .filter-card .select2-container--bootstrap4 .select2-selection--single .select2-selection__rendered {
                color: #333 !important;
                background: transparent !important;
                background-color: transparent !important;
            }
            /* Force white background on all states */
            .filter-card .select2-container--default .select2-selection--single:hover,
            .filter-card .select2-container--default .select2-selection--single:focus,
            .filter-card .select2-container--default .select2-selection--single:active {
                background-color: #fff !important;
                background: #fff !important;
            }
            .filter-card .btn-info {
                background: #fff;
                color: #667eea;
                border: 3px solid rgba(255,255,255,0.5);
                border-radius: 8px;
                font-weight: 700;
                padding: 12px 30px;
                box-shadow: 0 6px 20px rgba(255,255,255,0.3);
                transition: all 0.3s;
                text-transform: uppercase;
                letter-spacing: 1px;
                font-size: 14px;
            }
            .filter-card .btn-info:hover {
                transform: translateY(-3px) scale(1.05);
                box-shadow: 0 10px 30px rgba(255,255,255,0.5);
                background: #f0f0f0;
            }
            .summary-card {
                background: #fff;
                border: none;
                border-radius: 12px;
                padding: 25px;
                margin-bottom: 25px;
                box-shadow: 0 5px 20px rgba(0,0,0,0.08);
                transition: all 0.3s;
                position: relative;
                overflow: hidden;
            }
            .summary-card::before {
                content: '';
                position: absolute;
                top: 0;
                left: 0;
                width: 4px;
                height: 100%;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            }
            .summary-card:hover {
                transform: translateY(-5px);
                box-shadow: 0 10px 30px rgba(0,0,0,0.15);
            }
            .summary-card h4 {
                margin-top: 0;
                color: #666;
                font-size: 13px;
                font-weight: 600;
                text-transform: uppercase;
                letter-spacing: 1px;
                margin-bottom: 15px;
            }
            .summary-card .value {
                font-size: 32px;
                font-weight: 700;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                -webkit-background-clip: text;
                -webkit-text-fill-color: transparent;
                background-clip: text;
                margin-top: 10px;
                line-height: 1.2;
            }
            .summary-card small {
                color: #999;
                font-size: 12px;
                display: block;
                margin-top: 8px;
            }
            .monthly-table {
                width: 100%;
                border-collapse: separate;
                border-spacing: 0;
                margin-top: 20px;
                background: #fff;
                border-radius: 10px;
                overflow: hidden;
                box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            }
            .monthly-table thead {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            }
            .monthly-table th {
                color: #fff;
                padding: 15px;
                text-align: left;
                font-weight: 600;
                font-size: 12px;
                text-transform: uppercase;
                letter-spacing: 0.5px;
                border: none;
            }
            .monthly-table td {
                padding: 15px;
                text-align: left;
                border-bottom: 1px solid #f0f0f0;
            }
            .monthly-table tbody tr {
                transition: all 0.3s;
            }
            .monthly-table tbody tr:hover {
                background-color: #f8f9ff;
            }
            .monthly-table tbody tr:last-child td {
                border-bottom: none;
            }
            .date-range {
                display: none;
            }
            .date-range.show {
                display: block;
            }
            .engagement-badge {
                display: inline-block;
                padding: 8px 20px;
                border-radius: 25px;
                font-weight: 600;
                color: white;
                font-size: 12px;
                text-transform: uppercase;
                letter-spacing: 0.5px;
                box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            }
            .engagement-green {
                background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            }
            .engagement-orange {
                background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            }
            .engagement-red {
                background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
                color: #333;
            }
            .engagement-blue {
                background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            }
            .badge {
                padding: 6px 12px;
                border-radius: 20px;
                font-weight: 600;
                font-size: 11px;
            }
            .badge-success {
                background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            }
            .badge-warning {
                background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            }
            .badge-danger {
                background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
                color: #333;
            }
            .btn-default {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: #fff;
                border: none;
                border-radius: 6px;
                padding: 10px 20px;
                font-weight: 600;
                transition: all 0.3s;
                box-shadow: 0 2px 5px rgba(102, 126, 234, 0.3);
            }
            .btn-default:hover {
                transform: translateY(-2px);
                box-shadow: 0 4px 10px rgba(102, 126, 234, 0.4);
                color: #fff;
            }
            .page-title {
                font-size: 28px;
                font-weight: 700;
                color: #333;
                margin-bottom: 20px;
            }
            .engagement-tabs {
                background: #fff;
                border-radius: 10px;
                padding: 0;
                box-shadow: 0 5px 15px rgba(0,0,0,0.08);
                margin-bottom: 20px;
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
        </style>
</head>
<body>
    <div class="container-fluid" style="padding: 20px;">
        <div class="row" style="padding-bottom: 0px; margin-bottom: 20px;">
            <div class="col-md-12" style="margin-bottom: 0px">
                <p class="page-title">
                    <i class="fa fa-users"></i>
                    Customer Summary Report - {{$customer->company_name ?? 'N/A'}}
                </p>
            </div>
        </div>
            <div class="page-content browse container-fluid">
                <div class="filter-card">
                    <div class="row">
                        <div class="col-md-2">
                            <label><i class="voyager-calendar"></i> Date Filter</label>
                            <select class="form-control select2" name="date_filter" id="date_filter">
                                <option value="current_year" @if(@$date_filter=="current_year") selected @endif>Current Year</option>
                                <option value="last_year" @if(@$date_filter=="last_year") selected @endif>Last Year</option>
                                <option value="last_3_months" @if(@$date_filter=="last_3_months") selected @endif>Last 3 Months</option>
                                <option value="last_6_months" @if(@$date_filter=="last_6_months") selected @endif>Last 6 Months</option>
                                <option value="custom_range" @if(@$date_filter=="custom_range") selected @endif>Custom Range</option>
                            </select>
                        </div>
                        <div class="col-md-2 date-range" id="from_date_div">
                            <label><i class="voyager-calendar"></i> From Date</label>
                            <input type="date" class="form-control" name="from_date" id="from_date" value="{{@$from_date}}">
                        </div>
                        <div class="col-md-2 date-range" id="to_date_div">
                            <label><i class="voyager-calendar"></i> To Date</label>
                            <input type="date" class="form-control" name="to_date" id="to_date" value="{{@$to_date}}">
                        </div>
                        <div class="col-md-2">
                            <label><i class="voyager-person"></i> Sales Rep</label>
                            <select class="form-control select2" name="sale_rep_filter" id="sale_rep_filter">
                                <option value="all" @if(@$sale_rep_filter=="all" || !isset($sale_rep_filter)) selected @endif>All</option>
                                <option value="all_sales_team" @if(@$sale_rep_filter=="all_sales_team") selected @endif>All Sales Team</option>
                                <option value="ecommerce" @if(@$sale_rep_filter=="ecommerce") selected @endif>Ecommerce</option>
                                <option value="usa_sale_agent" @if(@$sale_rep_filter=="usa_sale_agent") selected @endif>USA Sale Agent</option>
                                @if(isset($sale_reps))
                                    @foreach($sale_reps as $sale_rep)
                                        <option value="{{$sale_rep->id}}" @if(@$sale_rep_filter==$sale_rep->id) selected @endif>{{$sale_rep->name}}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                        <div class="col-md-2">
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
                    </div>
                    <div class="row" style="margin-top: 15px;">
                        <div class="col-md-2">
                            <label><i class="fa fa-calendar"></i> Eng From Date</label>
                            <input type="date" class="form-control" name="engagement_from_date" id="engagement_from_date" value="{{@$engagement_from_date ?? \Carbon\Carbon::now()->subMonths(2)->format('Y-m-d')}}">
                        </div>
                        <div class="col-md-2">
                            <label><i class="fa fa-calendar"></i> Eng To Date</label>
                            <input type="date" class="form-control" name="engagement_to_date" id="engagement_to_date" value="{{@$engagement_to_date ?? \Carbon\Carbon::now()->format('Y-m-d')}}">
                        </div>
                        <div class="col-md-2">
                            <label>&nbsp;</label>
                            <button type="button" id="filter-btn" class="btn btn-info btn-block">
                                <i class="fa fa-search"></i> Filter
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Loading Indicator -->
                <div id="loading-indicator" style="display: none; text-align: center; padding: 40px;">
                    <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;">
                        <span class="sr-only">Loading...</span>
                    </div>
                    <p style="margin-top: 15px; color: #667eea; font-weight: 600;">Loading summary data...</p>
                </div>

                <div id="summary-content">

                    <!-- Summary Cards -->
                    <div class="row">
                        <div class="col-md-3">
                            <div class="summary-card">
                                <h4><i class="fa fa-dollar"></i> Revenue</h4>
                                <div class="value" id="revenue-value">${{number_format($revenue ?? 0, 2)}}</div>
                                <small>Total payments received</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="summary-card">
                                <h4><i class="fa fa-file-text"></i> Sales</h4>
                                <div class="value" id="sales-value">${{number_format($sales ?? 0, 2)}}</div>
                                <small>Invoices total (with payment)</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="summary-card">
                                <h4><i class="fa fa-file-text"></i> Quoted Products</h4>
                                <div class="value" id="quoted-products-value">{{$number_of_quoted_products ?? 0}}</div>
                                <small>Total quoted items</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="summary-card">
                                <h4><i class="fa fa-list"></i> Orders</h4>
                                <div class="value" id="orders-value">{{$number_of_orders ?? 0}}</div>
                                <small>Total orders placed</small>
                            </div>
                        </div>
                    </div>

                    <!-- Payment Summary Cards -->
                    <div class="row" style="margin-top: 20px;">
                        <div class="col-md-3">
                            <div class="summary-card">
                                <h4><i class="fa fa-wallet"></i> Overall Payment</h4>
                                <div class="value" id="overall-payment-value">${{number_format($overall_payment ?? 0, 2)}}</div>
                                <small>From 2023 Till Today</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="summary-card">
                                <h4><i class="fa fa-dollar"></i> Filter Payment</h4>
                                <div class="value" id="filtered-payment-value">${{number_format($filtered_payment ?? $revenue ?? 0, 2)}}</div>
                                <small>Selected Date Range</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="summary-card">
                                <h4><i class="fa fa-heart"></i> Engagement Payment</h4>
                                <div class="value" id="engagement-payment-value">${{number_format($engagement_payment ?? 0, 2)}}</div>
                                <small>Engagement Date Range</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="summary-card">
                                <h4><i class="fa fa-users"></i> Total Customers</h4>
                                <div class="value" id="total-customers-value">{{$total_customers ?? 1}}</div>
                                <small>Customer Count</small>
                            </div>
                        </div>
                    </div>

                    <!-- Customer Engagement Tabs -->

                    <!-- Additional Info -->
                    <div class="row">
                        <div class="col-md-4">
                            <div class="summary-card">
                                <h4><i class="fa fa-calendar"></i> Last Order Date</h4>
                                <div class="value" id="last-order-date">{{$last_order_date ?? 'N/A'}}</div>
                                <small>Most recent order placement</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="summary-card">
                                <h4><i class="fa fa-calendar"></i> Last Activity Date</h4>
                                <div class="value" id="last-order-date">{{$last_activity_date ?? 'N/A'}}</div>
                                <small>Most recent Activity</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="summary-card">
                                <h4><i class="fa fa-clock-o"></i> Customer Age</h4>
                                <div class="value" id="customer-age">{{$customer_age_text ?? 'N/A'}}</div>
                                <small>Time since customer registration</small>
                            </div>
                        </div>
                    </div>

                    <!-- Month-wise Breakdown - Cards View (100% width) -->
                    <div class="row">
                        <div class="col-md-12">
                            <div class="summary-card">
                                <h4><i class="fa fa-bar-chart"></i> Month-wise Breakdown (<span id="monthly-date-range">{{date('M d, Y', strtotime($from_date))}} - {{date('M d, Y', strtotime($to_date))}}</span>)</h4>
                                <div id="monthly-cards-container" style="display: flex; flex-wrap: wrap; justify-content: flex-start; align-items: stretch; margin-top: 20px; overflow-x: auto; padding: 10px 0;">
                                    @if(count($monthly_data) > 0)
                                        @foreach($monthly_data as $month)
                                            @php
                                                $hasPayment = floatval($month['revenue']) > 0;
                                                $hasSales = floatval($month['revenue']) > 0 || floatval($month['sales']) > 0;
                                                $salesTag = $hasSales ? '<span style="display: inline-block; background: #28a745; color: #fff; font-size: 9px; font-weight: 700; padding: 2px 6px; border-radius: 10px; margin-left: 5px; text-transform: uppercase;"><i class="fa fa-check"></i></span>' : '';
                                                $cardBg = $hasPayment ?
                                                    'background: linear-gradient(135deg, #f0f9f4 0%, #e8f5e9 100%); border: 2px solid #28a745;' :
                                                    'background: linear-gradient(135deg, #fff3e0 0%, #ffe0b2 100%); border: 2px solid #ff9800;';
                                                $revenueColor = $hasPayment ? '#28a745' : '#ff9800';
                                            @endphp
                                            <div style="flex: 1; min-width: 120px; margin: 0 8px; padding: 15px; border-radius: 10px; text-align: center; box-shadow: 0 3px 10px rgba(0,0,0,0.08); {{$cardBg}}">
                                                <div style="font-size: 12px; font-weight: 700; color: #666; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 10px;">{{$month['month_name']}}{!! $salesTag !!}</div>
                                                <div style="font-size: 18px; font-weight: 700; color: {{$revenueColor}}; margin-bottom: 5px;">${{number_format($month['revenue'], 2)}}</div>
                                                <div style="font-size: 11px; color: #999; margin-top: 8px; padding-top: 8px; border-top: 1px solid #e0e0e0;">
                                                    <div style="margin-bottom: 3px;"><span style="color: #667eea; font-weight: 600;">Sales:</span> ${{number_format($month['sales'], 2)}}</div>
                                                    <div style="margin-bottom: 3px;"><span style="color: #666; font-weight: 600;">Orders:</span> {{$month['orders']}}</div>
                                                    <div><span style="color: #666; font-weight: 600;">Quotes:</span> {{$month['quoted_products']}}</div>
                                                </div>
                                            </div>
                                        @endforeach
                                    @else
                                        <div style="text-align: center; padding: 40px; color: #999; width: 100%;">No data available for the selected period.</div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Month-wise Breakdown - Table View (50% width) and Invoices (50% width) -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="summary-card">
                                <h4><i class="fa fa-bar-chart"></i> Month-wise Breakdown (<span id="monthly-table-date-range">{{date('M d, Y', strtotime($from_date))}} - {{date('M d, Y', strtotime($to_date))}}</span>)</h4>
                                <table class="monthly-table">
                                    <thead>
                                        <tr>
                                            <th>Month</th>
                                            <th>Revenue</th>
                                            <th>Sales</th>
                                            <th>Quoted Products</th>
                                            <th>Orders</th>
                                        </tr>
                                    </thead>
                                    <tbody id="monthly-table-body">
                                        @if(count($monthly_data) > 0)
                                            @foreach($monthly_data as $month)
                                                <tr>
                                                    <td><strong>{{$month['month_name']}}</strong></td>
                                                    <td><span style="color: #28a745; font-weight: 700;">${{number_format($month['revenue'], 2)}}</span></td>
                                                    <td><span style="color: #667eea; font-weight: 700;">${{number_format($month['sales'], 2)}}</span></td>
                                                    <td><strong>{{$month['quoted_products']}}</strong></td>
                                                    <td><strong>{{$month['orders']}}</strong></td>
                                                </tr>
                                            @endforeach
                                        @else
                                            <tr>
                                                <td colspan="5" style="text-align: center; padding: 20px;">
                                                    No data available for the selected period.
                                                </td>
                                            </tr>
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="summary-card">
                                <h4><i class="fa fa-file-text"></i> Last 10 Invoices (<span id="invoices-date-range">{{date('M d, Y', strtotime($from_date))}} - {{date('M d, Y', strtotime($to_date))}}</span>)</h4>
                                <table class="monthly-table">
                                    <thead>
                                        <tr>
                                            <th>Invoice Ref</th>
                                            <th>Date</th>
                                            <th>Total Amount</th>
                                            <th>Quote No</th>
                                            <th>Order Form No</th>
                                            <th>Payment Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="invoices-table-body">
                                        @if(count($last_invoices) > 0)
                                            @foreach($last_invoices as $invoice)
                                                @php
                                                    $paid_amount = $invoice->customer_payment_status_detail()->sum('amount');
                                                    $payment_status = 'Unpaid';
                                                    if ($paid_amount >= $invoice->total) {
                                                        $payment_status = 'Paid';
                                                    } elseif ($paid_amount > 0) {
                                                        $payment_status = 'Partial';
                                                    }
                                                    $priceColor = $invoice->price_color ?? 'black';
                                                    $rowStyle = '';
                                                    if ($priceColor == 'green') {
                                                        $rowStyle = 'background-color: #d4edda; border-left: 4px solid #28a745;';
                                                    } elseif ($priceColor == 'red') {
                                                        $rowStyle = 'background-color: #f8d7da; border-left: 4px solid #dc3545;';
                                                    } else {
                                                        $rowStyle = 'background-color: #f5f5f5; border-left: 4px solid #333;';
                                                    }
                                                @endphp
                                                <tr style="{{$rowStyle}}">
                                                    <td><strong>{{$invoice->inv_ref ?? 'N/A'}}</strong></td>
                                                    <td>{{$invoice->date ? date('M d, Y', strtotime($invoice->date)) : 'N/A'}}</td>
                                                    <td><span style="color: #667eea; font-weight: 700;">${{number_format($invoice->total ?? 0, 2)}}
                                                            <br>
                                                            @if($invoice->indicator)
                                                                <span style="color: {{ $invoice->price_color }}">
        {{ ucfirst($invoice->indicator) }}
        ({{ number_format($invoice->percentage_diff, 2) }}%)
    </span>
                                                            @else
                                                                <span style="color: {{ $invoice->price_color }}">
        Neutral
    </span>
                                                            @endif</span></td>
                                                    <td>
                                                        @if($invoice->quote_id)
                                                            <a href="{{url('admin/us-customer-order-latests/' . $invoice->quote_id)}}" target="_blank" style="color: #667eea; text-decoration: none; font-weight: 600; padding: 4px 10px; background: #f0f4ff; border-radius: 4px; display: inline-block;">
                                                                <i class="fa fa-file-text"></i> {{$invoice->quote_no ?? 'N/A'}}
                                                            </a>
                                                        @else
                                                            <span style="color: #999;">N/A</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @if(count($invoice->order_form_ids) > 0)
                                                            @foreach($invoice->order_form_ids as $keycount=>$order_id)
                                                                <a href="{{url('admin/customer-orders-view/' . $order_id)}}" target="_blank" style="color: #667eea; text-decoration: none; font-weight: 600; padding: 4px 10px; background: #f0f4ff; border-radius: 4px; display: inline-block; margin: 2px;">
                                                                    <i class="fa fa-list"></i> {{$invoice->order_form_nos[$keycount] ?? 'N/A'}}
                                                                </a>
                                                            @endforeach
                                                        @else
                                                            <span style="color: #999;">N/A</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @if($payment_status == 'Paid')
                                                            <span class="badge badge-success">Paid</span>
                                                        @elseif($payment_status == 'Partial')
                                                            <span class="badge badge-warning">Partial</span>
                                                        @else
                                                            <span class="badge badge-danger">Unpaid</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                                            <a href="{{url('admin/invoices/' . $invoice->id)}}" target="_blank" style="color: #667eea; text-decoration: none; font-weight: 600; padding: 6px 12px; background: #f0f4ff; border-radius: 4px; display: inline-block; border: 1px solid #667eea;">
                                                                <i class="fa fa-eye"></i> View Invoice
                                                            </a>
                                                            @if($invoice->quote_id)
                                                                <a href="{{url('admin/us-customer-order-latests/calculate_price/web/' . $invoice->quote_id . '/edit')}}" target="_blank" style="color: #28a745; text-decoration: none; font-weight: 600; padding: 6px 12px; background: #e8f5e9; border-radius: 4px; display: inline-block; border: 1px solid #28a745;">
                                                                    <i class="fa fa-calculator"></i> Calculate Price
                                                                </a>
                                                            @endif
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        @else
                                            <tr>
                                                <td colspan="7" style="text-align: center; padding: 20px;">
                                                    No invoices found.
                                                </td>
                                            </tr>
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Last 10 Quotes -->
                    <div class="row">
                        <div class="col-md-12">
                            <div class="summary-card">
                                <h4><i class="fa fa-file-text"></i> Last 10 Quotes (<span id="quotes-date-range">{{date('M d, Y', strtotime($from_date))}} - {{date('M d, Y', strtotime($to_date))}}</span>)</h4>
                                <table class="monthly-table">
                                    <thead>
                                        <tr>
                                            <th>Quotation No</th>
                                            <th>Up / Down</th>
                                            <th>Date</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="quotes-table-body">
                                        @if(isset($last_quotes) && count($last_quotes) > 0)
                                            @foreach($last_quotes as $quote)
                                                @php
                                                    $priceColor = $quote->price_color ?? 'black';
                                                    $rowStyle = '';
                                                    if ($priceColor == 'green') {
                                                        $rowStyle = 'background-color: #d4edda; border-left: 4px solid #28a745;';
                                                    } elseif ($priceColor == 'red') {
                                                        $rowStyle = 'background-color: #f8d7da; border-left: 4px solid #dc3545;';
                                                    } else {
                                                        $rowStyle = 'background-color: #f5f5f5; border-left: 4px solid #333;';
                                                    }
                                                @endphp
                                                <tr style="{{$rowStyle}}">
                                                    <td>
                                                        <a href="{{url('admin/us-customer-order-latests/' . $quote->id)}}" target="_blank" style="color: #667eea; text-decoration: none; font-weight: 600; padding: 4px 10px; background: #f0f4ff; border-radius: 4px; display: inline-block;">
                                                            <i class="fa fa-file-text"></i> {{$quote->order_ref ?? 'N/A'}}
                                                        </a>
                                                    </td>
                                                    <td>
                                                        @if($quote->indicator)
                                                            <span style="color: {{ $quote->price_color }}">
        {{ ucfirst($quote->indicator) }}
        ({{ number_format($quote->percentage_diff, 2) }}%)
    </span>
                                                        @else
                                                            <span style="color: {{ $quote->price_color }}">
        Neutral
    </span>
                                                        @endif
                                                    </td>
                                                    <td>{{$quote->created_at ? $quote->created_at->format('M d, Y') : 'N/A'}}</td>
                                                    <td>
                                                        @if($quote->status_order == 5)
                                                            <span class="badge badge-success">Estimate</span>
                                                        @else
                                                            <span class="badge badge-warning">Quote</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <a href="{{url('admin/us-customer-order-latests/calculate_price/web/' . $quote->id . '/edit')}}" target="_blank" style="color: #28a745; text-decoration: none; font-weight: 600; padding: 6px 12px; background: #e8f5e9; border-radius: 4px; display: inline-block; border: 1px solid #28a745;">
                                                            <i class="fa fa-calculator"></i> Calculate Price
                                                        </a>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        @else
                                            <tr>
                                                <td colspan="4" style="text-align: center; padding: 20px;">
                                                    No quotes found.
                                                </td>
                                            </tr>
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>
    <script>
        $(document).ready(function() {
            var customerId = {{ $customer->id }};

            // Initialize Select2
            if ($.fn.select2) {
                $('#date_filter').select2({
                    theme: 'bootstrap',
                    width: '100%',
                    minimumResultsForSearch: Infinity
                });
                $('#sale_rep_filter').select2({
                    theme: 'bootstrap',
                    width: '100%'
                });
                $('#top_filter').select2({
                    theme: 'bootstrap',
                    width: '100%',
                    minimumResultsForSearch: Infinity
                });
            }

            // Show/hide date range inputs based on filter selection
            function toggleDateRange() {
                var dateFilter = $('#date_filter').val();
                if (dateFilter === 'custom_range') {
                    $('#from_date_div').addClass('show');
                    $('#to_date_div').addClass('show');
                } else {
                    $('#from_date_div').removeClass('show');
                    $('#to_date_div').removeClass('show');
                }
            }

            // Initial check
            toggleDateRange();

            // On change event
            $('#date_filter').on('change', function() {
                toggleDateRange();
            });

            // Load data via AJAX
            function loadSummaryData() {
                var dateFilter = $('#date_filter').val();
                var fromDate = $('#from_date').val();
                var toDate = $('#to_date').val();
                var saleRepFilter = $('#sale_rep_filter').val();
                var topFilter = $('#top_filter').val();
                var engagementFromDate = $('#engagement_from_date').val();
                var engagementToDate = $('#engagement_to_date').val();

                // Show loading indicator
                $('#loading-indicator').show();
                $('#summary-content').hide();

                $.ajax({
                    url: '{{ route("voyager.customer-reports.summary.ajax.data", $customer->id) }}',
                    type: 'GET',
                    data: {
                        date_filter: dateFilter,
                        from_date: fromDate,
                        to_date: toDate,
                        sale_rep_filter: saleRepFilter,
                        top_filter: topFilter,
                        engagement_from_date: engagementFromDate,
                        engagement_to_date: engagementToDate
                    },
                    success: function(response) {
                        if (response.success) {
                            // Update summary cards
                            $('#revenue-value').text('$' + response.revenue);
                            $('#sales-value').text('$' + response.sales);
                            $('#quoted-products-value').text(response.number_of_quoted_products);
                            $('#orders-value').text(response.number_of_orders);
                            $('#last-order-date').text(response.last_order_date);
                            $('#customer-age').text(response.customer_age || 'N/A');

                            // Update payment summary cards
                            if (response.overall_payment) {
                                $('#overall-payment-value').text('$' + response.overall_payment);
                            }
                            if (response.filtered_payment) {
                                $('#filtered-payment-value').text('$' + response.filtered_payment);
                            }
                            if (response.engagement_payment) {
                                $('#engagement-payment-value').text('$' + response.engagement_payment);
                            }
                            if (response.total_customers !== undefined) {
                                $('#total-customers-value').text(response.total_customers);
                            }

                            // Update engagement tabs
                            var engagementText = (response.engagement_text || '').toLowerCase();
                            // Remove active class from all tabs
                            $('#engagement-tabs .nav-link').removeClass('active');
                            // Activate the correct tab based on engagement_text
                            var activeTab = $('#engagement-tabs .nav-link[data-engagement="' + engagementText + '"]');
                            if (activeTab.length > 0) {
                                activeTab.addClass('active');
                            } else {
                                // If engagement doesn't match, default to 'all'
                                $('#engagement-tabs .nav-link[data-engagement="all"]').addClass('active');
                            }

                            // Update engagement payment amounts
                            var engagementPayment = response.engagement_payment || '0.00';
                            $('#engagement-tabs .nav-link[data-engagement="all"] .engagement-payment').text('$' + engagementPayment);

                            // Set payment for active engagement tab
                            var paymentColors = {
                                'high': '#28a745',
                                'medium': '#ff9800',
                                'low': '#e74c3c',
                                'no': '#6c757d',
                                'new': '#4facfe'
                            };
                            var paymentColor = paymentColors[engagementText] || '#28a745';
                            activeTab.find('.engagement-payment').text('$' + engagementPayment).css('color', paymentColor);

                            // Reset other tabs to $0.00
                            $('#engagement-tabs .nav-link').not(activeTab).each(function() {
                                var tabEngagement = $(this).attr('data-engagement');
                                if (tabEngagement !== 'all') {
                                    var color = paymentColors[tabEngagement] || '#666';
                                    $(this).find('.engagement-payment').text('$0.00').css('color', color);
                                }
                            });

                            // Update monthly breakdown
                            var dateRangeText = formatDate(response.from_date) + ' - ' + formatDate(response.to_date);
                            $('#monthly-date-range').text(dateRangeText);
                            $('#monthly-table-date-range').text(dateRangeText);
                            $('#invoices-date-range').text(dateRangeText);
                            $('#quotes-date-range').text(dateRangeText);

                            // Update monthly cards (100% width)
                            var monthlyCardsContainer = $('#monthly-cards-container');
                            if (monthlyCardsContainer.length) {
                                monthlyCardsContainer.empty();
                                if (response.monthly_data && response.monthly_data.length > 0) {
                                    response.monthly_data.forEach(function(month) {
                                        var hasPayment = parseFloat(month.revenue) > 0;
                                        var hasSales = parseFloat(month.revenue) > 0 || parseFloat(month.sales) > 0;
                                        var salesTag = hasSales ? '<span style="display: inline-block; background: #28a745; color: #fff; font-size: 9px; font-weight: 700; padding: 2px 6px; border-radius: 10px; margin-left: 5px; text-transform: uppercase;"><i class="fa fa-check"></i></span>' : '';
                                        var cardBg = hasPayment ?
                                            'background: linear-gradient(135deg, #f0f9f4 0%, #e8f5e9 100%); border: 2px solid #28a745;' :
                                            'background: linear-gradient(135deg, #fff3e0 0%, #ffe0b2 100%); border: 2px solid #ff9800;';
                                        var revenueColor = hasPayment ? '#28a745' : '#ff9800';

                                        var card = '<div style="flex: 1; min-width: 120px; margin: 0 8px; padding: 15px; border-radius: 10px; text-align: center; box-shadow: 0 3px 10px rgba(0,0,0,0.08); ' + cardBg + '">' +
                                            '<div style="font-size: 12px; font-weight: 700; color: #666; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 10px;">' + month.month_name + salesTag + '</div>' +
                                            '<div style="font-size: 18px; font-weight: 700; color: ' + revenueColor + '; margin-bottom: 5px;">$' + parseFloat(month.revenue).toFixed(2) + '</div>' +
                                            '<div style="font-size: 11px; color: #999; margin-top: 8px; padding-top: 8px; border-top: 1px solid #e0e0e0;">' +
                                            '<div style="margin-bottom: 3px;"><span style="color: #667eea; font-weight: 600;">Sales:</span> $' + parseFloat(month.sales).toFixed(2) + '</div>' +
                                            '<div style="margin-bottom: 3px;"><span style="color: #666; font-weight: 600;">Orders:</span> ' + month.orders + '</div>' +
                                            '<div><span style="color: #666; font-weight: 600;">Quotes:</span> ' + month.quoted_products + '</div>' +
                                            '</div>' +
                                            '</div>';
                                        monthlyCardsContainer.append(card);
                                    });
                                } else {
                                    monthlyCardsContainer.html('<div style="text-align: center; padding: 40px; color: #999; width: 100%;">No data available for the selected period.</div>');
                                }
                            }

                            // Update monthly table (50% width)
                            $('#monthly-table-body').empty();
                            if (response.monthly_data && response.monthly_data.length > 0) {
                                response.monthly_data.forEach(function(month) {
                                    var row = '<tr>' +
                                        '<td><strong>' + month.month_name + '</strong></td>' +
                                        '<td><span style="color: #28a745; font-weight: 700;">$' + parseFloat(month.revenue).toFixed(2) + '</span></td>' +
                                        '<td><span style="color: #667eea; font-weight: 700;">$' + parseFloat(month.sales).toFixed(2) + '</span></td>' +
                                        '<td><strong>' + month.quoted_products + '</strong></td>' +
                                        '<td><strong>' + month.orders + '</strong></td>' +
                                        '</tr>';
                                    $('#monthly-table-body').append(row);
                                });
                            } else {
                                $('#monthly-table-body').append(
                                    '<tr><td colspan="5" style="text-align: center; padding: 20px;">No data available for the selected period.</td></tr>'
                                );
                            }

                            // Update quotes table
                            $('#quotes-table-body').empty();
                            if (response.last_quotes && response.last_quotes.length > 0) {
                                response.last_quotes.forEach(function(quote) {
                                    var statusBadgeClass = quote.status_order == 5 ? 'success' : 'warning';
                                    var statusText = quote.status_order == 5 ? 'Estimate' : 'Quote';
                                    var statusBadge = '<span class="badge badge-' + statusBadgeClass + '">' + statusText + '</span>';

                                    // Determine row style based on price color
                                    var priceColor = quote.price_color || 'black';
                                    var rowStyle = '';
                                    if (priceColor === 'green') {
                                        rowStyle = 'background-color: #d4edda; border-left: 4px solid #28a745;';
                                    } else if (priceColor === 'red') {
                                        rowStyle = 'background-color: #f8d7da; border-left: 4px solid #dc3545;';
                                    } else {
                                        rowStyle = 'background-color: #f5f5f5; border-left: 4px solid #333;';
                                    }

                                    var row = '<tr style="' + rowStyle + '">' +
                                        '<td><a href="{{ url("admin/us-customer-order-latests") }}/' + quote.id + '" target="_blank" style="color: #667eea; text-decoration: none; font-weight: 600; padding: 4px 10px; background: #f0f4ff; border-radius: 4px; display: inline-block;"><i class="fa fa-file-text"></i> ' + quote.order_ref + '</a></td>' +
                                        '<td>' + quote.created_at + '</td>' +
                                        '<td>' + statusBadge + '</td>' +
                                        '<td><a href="{{ url("admin/us-customer-order-latests/calculate_price/web") }}/' + quote.id + '/edit" target="_blank" style="color: #28a745; text-decoration: none; font-weight: 600; padding: 6px 12px; background: #e8f5e9; border-radius: 4px; display: inline-block; border: 1px solid #28a745;"><i class="fa fa-calculator"></i> Calculate Price</a></td>' +
                                        '</tr>';
                                    $('#quotes-table-body').append(row);
                                });
                            } else {
                                $('#quotes-table-body').append(
                                    '<tr><td colspan="4" style="text-align: center; padding: 20px;">No quotes found.</td></tr>'
                                );
                            }

                            // Update invoices table
                            $('#invoices-table-body').empty();
                            if (response.last_invoices && response.last_invoices.length > 0) {
                                response.last_invoices.forEach(function(invoice) {
                                    var quoteCell = invoice.quote_id ?
                                        '<a href="{{ url("admin/us-customer-order-latests") }}/' + invoice.quote_id + '" target="_blank" style="color: #667eea; text-decoration: none; font-weight: 600; padding: 4px 10px; background: #f0f4ff; border-radius: 4px; display: inline-block;"><i class="fa fa-file-text"></i> ' + invoice.quote_no + '</a>' :
                                        '<span style="color: #999;">N/A</span>';

                                    var orderFormsCell = '';
                                    if (invoice.order_form_ids && invoice.order_form_ids.length > 0) {
                                        invoice.order_form_ids.forEach(function(orderId) {
                                            orderFormsCell += '<a href="{{ url("admin/customer-orders-view") }}/' + orderId + '" target="_blank" style="color: #667eea; text-decoration: none; font-weight: 600; padding: 4px 10px; background: #f0f4ff; border-radius: 4px; display: inline-block; margin: 2px;"><i class="fa fa-list"></i> ' + orderId + '</a>';
                                        });
                                    } else {
                                        orderFormsCell = '<span style="color: #999;">N/A</span>';
                                    }

                                    var paymentBadgeClass = invoice.payment_status === 'Paid' ? 'success' : (invoice.payment_status === 'Partial' ? 'warning' : 'danger');
                                    var paymentBadge = '<span class="badge badge-' + paymentBadgeClass + '">' + invoice.payment_status + '</span>';

                                    // Determine row style based on price color
                                    var priceColor = invoice.price_color || 'black';
                                    var rowStyle = '';
                                    if (priceColor === 'green') {
                                        rowStyle = 'background-color: #d4edda; border-left: 4px solid #28a745;';
                                    } else if (priceColor === 'red') {
                                        rowStyle = 'background-color: #f8d7da; border-left: 4px solid #dc3545;';
                                    } else {
                                        rowStyle = 'background-color: #f5f5f5; border-left: 4px solid #333;';
                                    }

                                    var actionCell = '<div style="display: flex; gap: 8px; flex-wrap: wrap;">' +
                                        '<a href="{{ url("admin/invoices/view-order") }}/' + invoice.id + '" target="_blank" style="color: #667eea; text-decoration: none; font-weight: 600; padding: 6px 12px; background: #f0f4ff; border-radius: 4px; display: inline-block; border: 1px solid #667eea;"><i class="fa fa-eye"></i> View Invoice</a>';
                                    if (invoice.quote_id) {
                                        actionCell += '<a href="{{ url("admin/us-customer-order-latests/calculate_price/web") }}/' + invoice.quote_id + '/edit" target="_blank" style="color: #28a745; text-decoration: none; font-weight: 600; padding: 6px 12px; background: #e8f5e9; border-radius: 4px; display: inline-block; border: 1px solid #28a745;"><i class="fa fa-calculator"></i> Calculate Price</a>';
                                    }
                                    actionCell += '</div>';

                                    var row = '<tr style="' + rowStyle + '">' +
                                        '<td><strong>' + invoice.inv_ref + '</strong></td>' +
                                        '<td>' + invoice.date + '</td>' +
                                        '<td><span style="color: #667eea; font-weight: 700;">$' + invoice.total + '</span></td>' +
                                        '<td>' + quoteCell + '</td>' +
                                        '<td>' + orderFormsCell + '</td>' +
                                        '<td>' + paymentBadge + '</td>' +
                                        '<td>' + actionCell + '</td>' +
                                        '</tr>';
                                    $('#invoices-table-body').append(row);
                                });
                            } else {
                                $('#invoices-table-body').append(
                                    '<tr><td colspan="7" style="text-align: center; padding: 20px;">No invoices found.</td></tr>'
                                );
                            }
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('Error loading data:', error);
                        alert('Error loading data. Please try again.');
                    },
                    complete: function() {
                        // Hide loading indicator
                        $('#loading-indicator').hide();
                        $('#summary-content').show();
                    }
                });
            }

            // Format date helper
            function formatDate(dateString) {
                var date = new Date(dateString);
                var months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                return months[date.getMonth()] + ' ' + date.getDate() + ', ' + date.getFullYear();
            }

            // Filter button click
            $('#filter-btn').on('click', function() {
                loadSummaryData();
            });
        });
    </script>
</body>
</html>

