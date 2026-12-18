@extends('voyager::master')
@if(checkUserRoles("admin"))
    @section('page_header')
        <p class="page-title"><i class=""></i>Price Calculator</p>
    @stop

    @section('css')
        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }

            body {
                font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                background-color: #f5f5f5;
                line-height: 1.4;
            }

            .container {
                max-width: 1200px;
                margin: 0 auto;
                padding: 20px;
            }

            .header {
                background: white;
                padding: 20px;
                border-radius: 8px;
                margin-bottom: 20px;
                display: flex;
                justify-content: space-between;
                align-items: center;
                box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            }

            .header h1 {
                font-size: 24px;
                font-weight: 600;
            }

            .qr-code {
                width: 60px;
                height: 60px;
                background: #000;
                display: flex;
                align-items: center;
                justify-content: center;
                color: white;
                font-size: 12px;
                border-radius: 4px;
            }

            /* Collapsible Section Styles */
            .collapsible-section {
                background: white;
                border-radius: 8px;
                margin-bottom: 20px;
                box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
                overflow: hidden;
            }

            .collapsible-header {
                padding: 15px 20px;
                background: #f8f9fa;
                border-bottom: 1px solid #e9ecef;
                cursor: pointer;
                display: flex;
                justify-content: space-between;
                align-items: center;
                font-weight: 600;
                user-select: none;
            }

            .collapsible-header:hover {
                background: #e9ecef;
            }

            .collapse-toggle {
                display: none;
            }

            .collapse-icon {
                transition: transform 0.3s ease;
                font-size: 18px;
            }

            .collapse-toggle:checked + .collapsible-header .collapse-icon {
                transform: rotate(180deg);
            }

            .collapsible-content {
                max-height: 0;
                overflow: hidden;
                transition: max-height 0.3s ease;
            }

            .collapse-toggle:checked + .collapsible-header + .collapsible-content {
                max-height: 2000px;
            }

            .content-inner {
                padding: 20px;
            }

            /* Project Group Styles */
            .project-group {
                border: 2px solid #e9ecef;
                border-radius: 12px;
                margin-bottom: 30px;
                overflow: hidden;
                background: white;
            }

            .project-main-header {
                padding: 20px;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: white;
                cursor: pointer;
                display: flex;
                justify-content: space-between;
                align-items: center;
                font-weight: 700;
                font-size: 18px;
                user-select: none;
            }

            .project-main-header:hover {
                background: linear-gradient(135deg, #5a6fd8 0%, #6a4190 100%);
            }

            .project-main-toggle {
                display: none;
            }

            .project-main-icon {
                transition: transform 0.3s ease;
                font-size: 20px;
            }

            .project-main-toggle:checked + .project-main-header .project-main-icon {
                transform: rotate(180deg);
            }

            .project-details-wrapper {
                max-height: 0;
                overflow: hidden;
                transition: max-height 0.4s ease;
            }

            .project-main-toggle:checked + .project-main-header + .project-details-wrapper {
                max-height: 5000px;
            }

            /* Sub-section styles within project */
            .project-sub-section {
                background: #f8f9fa;
                border-bottom: 1px solid #e9ecef;
            }

            .project-sub-section:last-child {
                border-bottom: none;
            }

            .sub-section-header {
                padding: 12px 20px;
                background: #e9ecef;
                cursor: pointer;
                display: flex;
                justify-content: space-between;
                align-items: center;
                font-weight: 600;
                user-select: none;
                font-size: 16px;
            }

            .sub-section-header:hover {
                background: #dee2e6;
            }

            .sub-section-toggle {
                display: none;
            }

            .sub-section-icon {
                transition: transform 0.3s ease;
                font-size: 16px;
            }

            .sub-section-toggle:checked + .sub-section-header .sub-section-icon {
                transform: rotate(180deg);
            }

            .sub-section-content {
                max-height: 0;
                overflow: hidden;
                transition: max-height 0.3s ease;
            }

            .sub-section-toggle:checked + .sub-section-header + .sub-section-content {
                max-height: 2000px;
            }

            /* Query Section */
            .query-section {
                display: flex;
                align-items: center;
                gap: 10px;
                margin-bottom: 15px;
            }

            .query-badge {
                background: #007bff;
                color: white;
                padding: 4px 8px;
                border-radius: 4px;
                font-size: 12px;
            }

            /* Logs Table */
            .logs-table {
                width: 100%;
                border-collapse: collapse;
                margin-top: 15px;
            }

            .logs-table th,
            .logs-table td {
                padding: 12px;
                text-align: left;
                border-bottom: 1px solid #e9ecef;
            }

            .logs-table th {
                background: #f8f9fa;
                font-weight: 600;
            }

            .user-avatar {
                width: 32px;
                height: 32px;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                color: white;
                font-weight: bold;
                font-size: 14px;
            }

            /* Form Styles */
            .form-row {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                gap: 15px;
                margin-bottom: 20px;
            }

            .form-group {
                display: flex;
                flex-direction: column;
            }

            .form-group label {
                margin-bottom: 5px;
                font-weight: 500;
                color: #333;
            }

            .form-group input,
            .form-group select {
                padding: 8px 12px;
                border: 1px solid #ddd;
                border-radius: 4px;
                font-size: 14px;
            }

            /* Projects Grid */
            .projects-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
                gap: 20px;
                margin-bottom: 20px;
            }

            .project-card {
                border: 2px solid #ddd;
                border-radius: 8px;
                padding: 15px;
                text-align: center;
                position: relative;
            }

            .project-card.active {
                border-color: #007bff;
            }

            /* Compact card style for category cards */
            .project-card.compact {
                min-height: auto;
                display: flex;
                flex-direction: column;
                justify-content: center;
                align-items: center;
                padding: 20px 15px;
            }

            .project-image {
                width: 60px;
                height: 60px;
                background: #17a2b8;
                border-radius: 8px;
                margin: 0 auto 10px;
                display: flex;
                align-items: center;
                justify-content: center;
                color: white;
            }

            .project-image img {
                width: 100%;
            }

            .project-badge {
                position: absolute;
                top: -8px;
                left: 10px;
                background: #dc3545;
                color: white;
                padding: 2px 8px;
                border-radius: 12px;
                font-size: 11px;
            }

            /* Pricing Table */
            .pricing-table {
                width: 100%;
                border-collapse: collapse;
                margin: 20px 0;
                position: relative;
            }

            .pricing-table th,
            .pricing-table td {
                padding: 10px;
                text-align: center;
                border: 1px solid #ddd;
                vertical-align: middle;
            }

            .pricing-table th {
                background: #f8f9fa;
                font-weight: 600;
                position: relative;
            }

            /* Tier header styling with eye icon */
            .tier-header {
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 8px;
                font-weight: 600;
            }

            .tier-eye-icon {
                background: #007bff;
                color: white;
                width: 24px;
                height: 24px;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 12px;
                cursor: pointer;
                transition: all 0.3s ease;
                border: none;
                outline: none;
            }

            .tier-eye-icon:hover {
                background: #0056b3;
                transform: scale(1.1);
            }

            .tier-eye-icon:active {
                transform: scale(0.95);
            }

            .pricing-table input,
            .pricing-table select {
                width: 100%;
                padding: 8px 12px;
                border: 1px solid #ddd;
                border-radius: 4px;
                text-align: center;
                font-size: 13px;
                background: white;
                box-sizing: border-box;
                min-height: 36px;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }

            .pricing-table select {
                cursor: pointer;
                appearance: none;
                background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6,9 12,15 18,9'%3e%3c/polyline%3e%3c/svg%3e");
                background-repeat: no-repeat;
                background-position: right 8px center;
                background-size: 14px;
                padding-right: 30px;
                text-align: left;
                font-size: 12px;
                line-height: 1.2;
            }

            .pricing-table select:focus,
            .pricing-table input:focus {
                outline: none;
                border-color: #007bff;
                box-shadow: 0 0 0 2px rgba(0, 123, 255, 0.25);
            }

            /* Special styling for tier header selects */
            .pricing-table thead select {
                font-weight: 600;
                background-color: #f8f9fa;
                border: 2px solid #dee2e6;
                font-size: 11px;
                padding: 6px 8px;
                padding-right: 26px;
                min-height: 32px;
            }

            .pricing-table thead select:hover {
                border-color: #007bff;
                background-color: #e9ecef;
            }

            /* Suggested Unit Price Row Styling */
            .suggested-price-row {
                position: relative;
            }

            .suggested-price-header {
                position: relative;
                cursor: pointer;
                user-select: none;
            }

            .suggested-price-header::after {
                content: "•";
                color: #dc3545;
                font-size: 16px;
                margin-left: 4px;
            }


            /* Color-coded rows */
            .yellow-row {
                background-color: #fff3cd;
            }

            .green-row {
                background-color: #d4edda;
            }

            .blue-row {
                background-color: #cce7ff;
            }

            .orange-row {
                background-color: #eac465;
            }

            .pink-row {
                background-color: #f8d7da;
            }

            /* Checkboxes Section */
            .checkbox-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                gap: 20px;
            }

            .checkbox-group h4 {
                margin-bottom: 10px;
                color: #333;
                border-bottom: 1px solid #ddd;
                padding-bottom: 5px;
            }

            .checkbox-item {
                display: flex;
                align-items: center;
                margin-bottom: 8px;
            }

            .checkbox-item input[type="checkbox"] {
                margin-right: 8px;
            }

            .checkbox-item label {
                font-size: 14px;
                cursor: pointer;
            }

            /* Enhanced Dimensions Styling - Clean Table Format */
            .project-title {
                font-weight: 600;
                margin-bottom: 15px;
                color: #333;
            }

            .dimensions-container {
                background: #ffffff;
                border-radius: 8px;
                padding: 15px;
                margin-top: 15px;
                border: 1px solid #e5e7eb;
                box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            }

            .dimensions-header {
                margin-bottom: 12px;
            }

            .dimensions-label {
                font-weight: 600;
                color: #374151;
                font-size: 14px;
            }

            .dimensions-table {
                width: 100%;
                border-collapse: collapse;
                background: white;
                border-radius: 6px;
                overflow: hidden;
                border: 1px solid #e5e7eb;
            }

            .dimensions-table th {
                background: #f9fafb;
                color: #374151;
                padding: 12px 16px;
                font-size: 13px;
                font-weight: 600;
                text-align: center;
                border-bottom: 1px solid #e5e7eb;
                border-right: 1px solid #e5e7eb;
            }

            .dimensions-table th:first-child {
                width: 60px;
                background: #f9fafb;
            }

            .dimensions-table th:last-child {
                border-right: none;
            }

            .dimensions-table td {
                padding: 12px 16px;
                text-align: center;
                border-bottom: 1px solid #f3f4f6;
                border-right: 1px solid #f3f4f6;
                font-size: 14px;
                color: #374151;
            }

            .dimensions-table td:last-child {
                border-right: none;
            }

            .dimensions-table tbody tr:last-child td {
                border-bottom: none;
            }

            .dim-label-cell {
                background: #f9fafb !important;
                font-weight: 700 !important;
                color: #6b7280 !important;
                text-align: center !important;
            }

            .dimensions-table tbody tr:hover {
                background: #f8fafc;
            }

            td, th, input {
                color: black !important;
            }

            .three-cols td {
                width: 33.33%;
            }
            .tooltip {
                position: absolute;
                background-color: #333;
                color: #fff;
                padding: 6px 10px;
                border-radius: 4px;
                font-size: 12px;
                white-space: nowrap;
                display: none;
                z-index: 1000;
                opacity: 0;
                transition: opacity 0.3s ease;
            }
            .tooltip.show {
                display: block;
                opacity: 1;
            }


            /* Mobile Responsiveness */
            @media (max-width: 768px) {
                .container {
                    padding: 10px;
                }

                .header {
                    flex-direction: column;
                    gap: 15px;
                    text-align: center;
                }

                .header h1 {
                    font-size: 20px;
                }

                .project-main-header {
                    padding: 15px;
                    font-size: 16px;
                }

                .form-row {
                    grid-template-columns: 1fr;
                }

                .projects-grid {
                    grid-template-columns: 1fr;
                }

                .pricing-table {
                    font-size: 12px;
                }

                .pricing-table th,
                .pricing-table td {
                    padding: 6px 4px;
                }

                .tier-header {
                    gap: 4px;
                    font-size: 12px;
                }

                .tier-eye-icon {
                    width: 20px;
                    height: 20px;
                    font-size: 10px;
                }

                .logs-table {
                    font-size: 12px;
                }

                .logs-table th,
                .logs-table td {
                    padding: 8px 4px;
                }

                .checkbox-grid {
                    grid-template-columns: 1fr;
                }

                .collapsible-header {
                    padding: 12px 15px;
                    font-size: 14px;
                }

                .sub-section-header {
                    padding: 10px 15px;
                    font-size: 14px;
                }

                .content-inner {
                    padding: 15px;
                }

                /* Mobile Dimensions Table - Keep Clean Layout */
                .dimensions-container {
                    padding: 12px;
                    margin-top: 12px;
                }

                .dimensions-table {
                    font-size: 13px;
                }

                .dimensions-table th,
                .dimensions-table td {
                    padding: 10px 8px;
                }

                .dimensions-table th:first-child {
                    width: 50px;
                }

                .dim-label-cell {
                    font-size: 13px !important;
                }
            }

            @media (max-width: 480px) {
                .pricing-table,
                .logs-table {
                    font-size: 11px;
                }

                .pricing-table th,
                .pricing-table td,
                .logs-table th,
                .logs-table td {
                    padding: 4px 2px;
                }

                .tier-header {
                    gap: 2px;
                    font-size: 10px;
                }

                .tier-eye-icon {
                    width: 16px;
                    height: 16px;
                    font-size: 8px;
                }

                .user-avatar {
                    width: 24px;
                    height: 24px;
                    font-size: 12px;
                }

                /* Optimize dimensions table for very small screens */
                .dimensions-container {
                    padding: 10px;
                }

                .dimensions-table {
                    font-size: 12px;
                }

                .dimensions-table th,
                .dimensions-table td {
                    padding: 8px 6px;
                }

                .dimensions-table th:first-child {
                    width: 40px;
                }

                .dim-label-cell {
                    font-size: 12px !important;
                }

                .dimensions-label {
                    font-size: 13px;
                }
            }

            /* Mobile responsive adjustments for pricing table */
            @media (max-width: 768px) {
                .pricing-table input,
                .pricing-table select {
                    padding: 6px 8px;
                    font-size: 11px;
                    min-height: 32px;
                }

                .pricing-table select {
                    background-size: 12px;
                    padding-right: 26px;
                    font-size: 10px;
                }

                .pricing-table thead select {
                    font-size: 9px;
                    padding: 4px 6px;
                    padding-right: 22px;
                    min-height: 28px;
                }
            }

            @media (max-width: 480px) {
                .pricing-table input,
                .pricing-table select {
                    padding: 4px 6px;
                    font-size: 10px;
                    min-height: 28px;
                }

                .pricing-table select {
                    background-size: 10px;
                    padding-right: 22px;
                    font-size: 9px;
                }

                .pricing-table thead select {
                    font-size: 8px;
                    padding: 3px 4px;
                    padding-right: 18px;
                    min-height: 24px;
                }
            }
        </style>
    @stop

    @section('content')
        @php $isQuoteCreated = $order_taking->status_order > 3; @endphp
        <div class="container">
            <!-- Header -->
            <div class="header">
                <h1>Price Calculator</h1>
                <div class="qr-code">QR</div>
            </div>

            <!-- Logs Detail Section -->
            <div class="collapsible-section">
                <input type="checkbox" id="logs-toggle" class="collapse-toggle">
                <label for="logs-toggle" class="collapsible-header">
                    <span>Logs Detail</span>
                    <span class="collapse-icon">▼</span>
                </label>
                <div class="collapsible-content">
                    <div class="content-inner">
                        <div class="query-section">
                            <span>Query # {{$order_taking->order_ref}}</span>
                            <span class="query-badge">Active</span>
                        </div>
                        @php
                            $string = timeDifferenceForLogs($order_taking->created_at,$order_taking->updated_at);
                            $totalTimeConsumed = trim(substr($string, 0, strpos($string, '(')));
                        @endphp
                        <table class="logs-table">
                            <thead>
                            <tr>
                                <th>User</th>
                                <th>To</th>
                                <th>From</th>
                                <th>Time Consumed ({{$totalTimeConsumed}})</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($order_taking->logs_time as $log)
                                <tr>
                                    <td>
                                        <div class="user-avatar" style="background: {{$log["color"]}}"
                                             title="{{$log["complete_name"]}}">{{$log["user"]}}</div>
                                    </td>
                                    <td>{{$log["old_values"]}}</td>
                                    <td>{{$log["new_values"]}}</td>
                                    <td>{{$log["actual_dif"]}}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Company Information Section -->
            <div class="collapsible-section">
                <input type="checkbox" id="company-toggle" class="collapse-toggle">
                <label for="company-toggle" class="collapsible-header">
                    <span>Company Information</span>
                    <span class="collapse-icon">▼</span>
                </label>
                <div class="collapsible-content">
                    <div class="content-inner">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="company-name">Company Name</label>
                                <select id="company-name" disabled readonly>
                                    <option>{{@$order_taking->customer->company_name}}</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="sales-rep">Sale Representative</label>
                                <select id="sales-rep" disabled readonly>
                                    <option>{{@$order_taking->sale_represent->name}}</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="date">Date</label>
                                <input type="date" id="date" value="{{$order_taking->job_date}}">
                            </div>
                            <div class="form-group">
                                <label for="change-status">Change Status</label>
                                <select id="change-status">
                                    <option>Please Select</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            @php
                $plans = [];
                foreach($order_taking->plans as $plan){
                    $plans[] = [
                        "id"=>$plan->id,
                        "tier"=>$plan->tier,
                        "plan_method"=>$plan->plan_method,
                        ];
                }
                    $pricesplit = 1;
                    $enable=1;
                $priceCalculation = $order_taking->calculate;
                $machine29PlanMethods = [];
                foreach ($order_taking->plans as $m29DropdownPlan) {
                    if ((int) $m29DropdownPlan->machine_id !== 29) {
                        continue;
                    }
                    $m29DropdownMethod = (string) $m29DropdownPlan->plan_method;
                    $machine29PlanMethods[$m29DropdownMethod] = true;
                    $machine29PlanMethods[str_replace('_individual', '', $m29DropdownMethod)] = true;
                }
                $planNames = array_keys($priceCalculation);
                $resultArray = array_map(function($element) {
                    return strpos($element, '_gang') !== false;
                }, $planNames);
                $isGang = in_array(true, $resultArray);
                $updatedCalculation = [];
                if(in_array(true, $resultArray)){
                    foreach($priceCalculation as $machineName => $calculation){
                        $updatedCalculation[$machineName] = $calculation;
                        if(strpos($machineName,"_individual") !== false){
                            $machineName = str_replace("_individual","",$machineName);
                            $updatedCalculation[$machineName] = $calculation;
                        }
                    }
                    $priceCalculation = $updatedCalculation;
                }
                $user = auth()->user();
            @endphp

            @foreach($order_taking->order_Detail as $key => $detail)
                <!-- Project Group {{$key}} -->
                <div class="project-group">
                    <input type="checkbox" id="project-main-toggle-{{$key}}" class="project-main-toggle" checked>
                    <label for="project-main-toggle-{{$key}}" class="project-main-header">
                        <span>🚀 Project {{$key}} - {{$detail->job_name}}</span>
                        <span class="project-main-icon">▼</span>
                    </label>

                    <div class="project-details-wrapper">
                        <!-- Projects Overview Section -->
                        <div class="project-sub-section">
                            <input type="checkbox" id="projects-overview-toggle-{{$key}}" class="sub-section-toggle"
                                   checked>
                            <label for="projects-overview-toggle-{{$key}}" class="sub-section-header">
                                <span>📊 Projects Overview</span>
                                <span class="sub-section-icon">▼</span>
                            </label>
                            <div class="sub-section-content">
                                <div class="content-inner">
                                    <!-- Enhanced Project Cards with Balanced Layout -->
                                    <div class="projects-grid">
                                        <!-- Compact Category Card -->
                                        <div class="project-card compact active">
                                            <div class="project-badge">Category</div>
                                            <div class="project-image category">
                                                <img
                                                    src="{{"https://erp.print247.us/storage/".$detail->category_type->image}}"
                                                    alt="">
                                            </div>
                                            {{--                                            <div class="project-title">{{$detail->category_type->name}}</div>--}}
                                        </div>
                                        <!-- Full Product Card with Dimensions -->
                                        <div class="project-card">
                                            <div class="project-badge">Product</div>
                                            <div class="project-image">
                                                <img
                                                    src="{{"https://erp.print247.us/storage/".$detail->usOrderdelImg->name}}"
                                                    alt="">
                                            </div>
                                            <div class="project-title">{{$detail->usOrderdelImg->img_name}}</div>

                                            <!-- Clean Dimensions Table -->
                                            <div class="dimensions-container">
                                                <div class="dimensions-header">
                                                    <span class="dimensions-label">📏 Dimensions</span>
                                                </div>

                                                <table class="dimensions-table">
                                                    <thead>
                                                    <tr>
                                                        <th></th>
                                                        <th>Inches</th>
                                                        <th>MM</th>
                                                        <th>Old Dimension</th>
                                                    </tr>
                                                    </thead>
                                                    <tbody>

                                                    @foreach($detail->dimensions_as_array as $dim)
                                                        <tr>
                                                            <td class="dim-label-cell"><strong>{{$dim["name"]}}</strong>
                                                            </td>
                                                            <td>{{$dim["inch"]}}</td>
                                                            <td>{{$dim["mm"]}}</td>
                                                            <td>{{$dim["inch"] != $dim["old"] ? $dim["old"] : ""}}</td>
                                                        </tr>

                                                    @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Project Detail Section -->
                        <div class="project-sub-section">
                            <input type="checkbox" id="project-detail-toggle-{{$key}}" class="sub-section-toggle"
                                   checked>
                            <label for="project-detail-toggle-{{$key}}" class="sub-section-header">
                                <span>⚙️ Project Configuration</span>
                                <span class="sub-section-icon">▼</span>
                            </label>
                            <div class="sub-section-content">
                                <div class="content-inner">
                                    <div class="form-row">
                                        <div class="form-group">
                                            <label for="select-service-{{$key}}">Select Service</label>
                                            <select id="select-service-{{$key}}" readonly disabled>
                                                <option>{{$detail->shipmentService->service}}</option>
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label for="turnaround-{{$key}}">Turnaround Time</label>
                                            <select id="turnaround-{{$key}}" readonly disabled>
                                                <option>{{$detail->shipmentService->time}}</option>
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label for="project-name-{{$key}}">Project Name</label>
                                            <input type="text" id="project-name-{{$key}}" readonly
                                                   placeholder="Enter project name" value="{{$detail->job_name}}">
                                        </div>
                                        @php $oldSku = $detail->noofsku(); @endphp
                                        <div class="form-group">
                                            <label for="number-skus-{{$key}}">Number of SKUs</label>
                                            <input style="color:{{color_change($detail->no_of_qty,$oldSku)}};" type="number" id="number-skus-{{$key}}" class="tooltip-input"
                                                   value="{{$detail->no_of_qty}}" data-tooltip="Old: {{$oldSku}}">
                                        </div>
                                    </div>
                                    @php
                                        $area = $detail->area;
                                        $oldArea = (float)$detail->old_area;
                                        $areaColor = $oldArea && $oldArea != $area ? ($area < $oldArea ? "green" : "red") : "black";
                                        $oldAreaColor = $areaColor == "green" ? "red" : ($areaColor == "red" ? "green" : "black");
                                    @endphp
                                    <div class="form-row">
                                        <div class="form-group">
                                            <label>Area: <span style="color:{{$areaColor}}; font-weight: bold">{{$area}}</span>
                                                @if($areaColor != "black")
                                                <span style="color:black;">(old <span style="color:{{$oldAreaColor}};">{{$oldArea}}</span>)</span>
                                                @endif
                                            </label>
                                            @if($isBoxes)
                                                @php
                                                    $calculatedArea = $detail->area_calculate_check;
                                                    $snapArea = $calculatedArea["sa"];
                                                    $flapArea = $calculatedArea["sas"];
                                                @endphp
                                                <div>Snap Area = <span style="color:red;">{{$snapArea}}</span></div>
                                                <div>Short Flap Area = <span style="color:red;">{{$flapArea}}</span></div>
                                            @endif
                                        </div>
                                        <div class="form-group">
                                            <label>View CAD</label>
                                            <button
                                                style="background: #28a745; color: white; border: none; padding: 8px 16px; border-radius: 4px;">
                                                View CAD
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Pricing Table Section -->
                        <div class="project-sub-section">
                            <input type="checkbox" id="pricing-toggle-{{$key}}" class="sub-section-toggle" checked>
                            <label for="pricing-toggle-{{$key}}" class="sub-section-header">
                                <span>💰 Pricing Details</span>
                                <span class="sub-section-icon">▼</span>
                            </label>
                            <div class="sub-section-content">
                                <div class="content-inner">
                                    <table class="pricing-table">
                                        <thead>
                                        @if($isBoxes)
                                            @php
                                                $detailPlans = json_decode($detail->plans);
                                            @endphp
                                            {{--                                            @php include(base_path('resources/views/vendor/voyager/us_customer_order_leatest/calculation-of-boxes.php')); @endphp--}}
                                            <tr>
                                                <th></th>
                                                @for($i = 1; $i <= 3; $i++)
                                                    <th>
                                                        <select class="plan" data-tier="{{$i}}">
                                                            @foreach(array_keys($priceCalculation) as $machine)
                                                                @continue(!empty($machine29PlanMethods[$machine]))
                                                                <option
                                                                    @if($detailPlans && $detailPlans[$i-1] == $machine) selected
                                                                    @endif value="{{$machine}}">{{$machine}}</option>
                                                            @endforeach
                                                        </select>
                                                    </th>
                                                @endfor
                                            </tr>
                                        @else
                                            @php include(base_path('resources/views/vendor/voyager/us_customer_order_leatest/calculation.php')); @endphp
                                        @endif
                                        <tr>
                                            <th>Description</th>

                                            @for($i = 1; $i <= 3; $i++)
                                                <th>
                                                    {{--                                                Tier {{$i}}--}}
                                                    @if($isBoxes)

                                                        <div class="tier-header">
                                                            <span>Tier 1</span>
                                                            <a target="_blank"
                                                               @if($isQuoteCreated && $detailPlans)
                                                                   href="{{url("admin/show_plan")}}/{{$priceCalculation[$detailPlans[$i-1]][$i]["id"]}}"
                                                               @endif
                                                               class="tier-eye-icon">👁</a>
                                                        </div>
                                                    @endif</th>
                                            @endfor
                                        </tr>
                                        </thead>
                                        <tbody>
                                        @php
                                            $skuNames = json_decode($detail->sku_name);
                                            $sku1 = json_decode($detail->sku_qty1);
                                            $sku2 = json_decode($detail->sku_qty2);
                                            $sku3 = json_decode($detail->sku_qty3);
                                            $qty = [$sku1,$sku2,$sku3];
                                            $wps = $detail->wps ?? [0, 0, 0];
                                            $qty = updateKeysForTiers($qty);
                                            $wps = updateKeysForTiers($wps);

                                            $oldQty = $detail->change_qty();
                                            dd($oldQty,$qty);
                                        @endphp
                                        @foreach($skuNames as $skuNameKey => $skuName)
                                            <tr>
                                                <td><strong>{{$skuName}}</strong></td>
                                                @foreach($qty as $tier => $singleTier)
                                                    <td>
                                                        <input type="number" value="{{$singleTier[$skuNameKey]}}"
                                                               readonly>
                                                    </td>
                                                @endforeach
                                            </tr>
                                        @endforeach
                                        <tr>
                                            <td><strong>Total Qty</strong></td>
                                            @foreach($qty as $tier => $singleTier)
                                                <td>
                                                    <input type="number" class="total_qty qty-main-refrel" data-tier="{{$tier}}"
                                                           value="{{array_sum($singleTier)}}" readonly>
                                                </td>
                                            @endforeach
                                        </tr>
                                        <tr class="yellow-row">
                                            <td><strong>Single Unit Weight / Gram</strong></td>
                                            <td colspan="3">
                                                <input type="number" class="single_unit_weight"
                                                       value="{{round($detail->weight,3)}}" readonly>
                                            </td>
                                        </tr>
                                        <tr class="yellow-row">
                                            <td><strong>Weight/Shipment</strong></td>
                                            @foreach($wps as $tier => $singleWps)
                                                <td>
                                                    <input type="number" class="wps" data-tier="{{$tier}}"
                                                           value="{{$singleWps}}" readonly>
                                                </td>
                                            @endforeach
                                        </tr>
                                        @php $shipmentCostUnit = json_decode($detail->shipment_cost_unit); @endphp
                                        <tr class="yellow-row">
                                            <td><strong>Shipment Cost / Unit</strong></td>
                                            @for($i = 1; $i <= 3; $i++)
                                                <td>
                                                    <input type="number" class="shipment_cost_unit" data-tier="{{$i}}"
                                                           readonly disabled
                                                           value="{{@$shipmentCostUnit && $isQuoteCreated ? round($shipmentCostUnit[$i-1],3) : ""}}">
                                                </td>
                                            @endfor
                                        </tr>
                                        @php $shipmentCostPerKG = json_decode($detail->shipment_cost_per_kg); @endphp
                                        <tr class="yellow-row">
                                            <td><strong>Shipment Cost / KG</strong></td>
                                            @for($i = 1; $i <= 3; $i++)
                                                <td>
                                                    <input type="number" class="shipment_cost_per_kg" data-tier="{{$i}}"
                                                           readonly disabled
                                                           value="{{@$shipmentCostPerKG && $isQuoteCreated ? round($shipmentCostPerKG[$i-1],3) : ""}}">
                                                </td>
                                            @endfor
                                        </tr>
                                        @php $totalShipmentCost = json_decode($detail->total_shipment_cost); @endphp
                                        <tr class="yellow-row">
                                            <td><strong>Total Shipment Cost</strong></td>
                                            @for($i = 1; $i <= 3; $i++)
                                                <td>
                                                    <input type="number" class="total_shipment_cost" data-tier="{{$i}}"
                                                           readonly disabled
                                                           value="{{@$totalShipmentCost && $isQuoteCreated ? round($totalShipmentCost[$i-1],3) : ""}}">
                                                </td>
                                            @endfor
                                        </tr>
                                        @php $productCost = json_decode($detail->product_cost); @endphp
                                        <tr class="green-row">
                                            <td><strong>Product Cost / Unit</strong></td>
                                            @for($i = 1; $i <= 3; $i++)
                                                <td>
                                                    <input type="number" class="product_cost" data-tier="{{$i}}"
                                                           readonly disabled
                                                           value="{{@$productCost && $isQuoteCreated ? round($productCost[$i-1],3) : ""}}">
                                                </td>
                                            @endfor
                                        </tr>
                                        @php $productCostPerKG = json_decode($detail->product_cost_per_kg); @endphp
                                        <tr class="green-row">
                                            <td><strong>Product Cost / KG</strong></td>
                                            @for($i = 1; $i <= 3; $i++)
                                                <td>
                                                    <input type="number" class="product_cost_per_kg" data-tier="{{$i}}"
                                                           readonly disabled
                                                           value="{{@$productCostPerKG && $isQuoteCreated ? round($productCostPerKG[$i-1],3) : ""}}">
                                                </td>
                                            @endfor
                                        </tr>
                                        @php $totalProductCost = json_decode($detail->total_product_cost); @endphp
                                        <tr class="green-row">
                                            <td><strong>Total Product Cost</strong></td>@for($i = 1; $i <= 3; $i++)
                                                <td>
                                                    <input type="number" class="total_product_cost" data-tier="{{$i}}"
                                                           readonly disabled
                                                           value="{{@$totalProductCost && $isQuoteCreated ? round($totalProductCost[$i-1],3) : ""}}">
                                                </td>
                                            @endfor
                                        </tr>
                                        @php $totalUnitPrice = json_decode($detail->total_unit_price); @endphp
                                        <tr class="green-row">
                                            <td><strong>Total Unit Price</strong></td>@for($i = 1; $i <= 3; $i++)
                                                <td>
                                                    <input type="number" class="total_unit_price" data-tier="{{$i}}"
                                                           readonly disabled
                                                           value="{{@$totalUnitPrice && $isQuoteCreated ? round($totalUnitPrice[$i-1],3) : ""}}">
                                                </td>
                                            @endfor
                                        </tr>
                                        @if(@$isFoam || @$isBlister)
                                            <tr class="green-row">
                                                <td><strong>Extra Pricing</strong></td>

                                                @php $extraPrices = json_decode($detail->extra_prices); @endphp
                                                @for($i = 1; $i <= 3; $i++)
                                                    @php $extraPriceValue = $extraPrices && $isQuoteCreated ? round(@$extraPrices[$i-1],3) : 0; @endphp
                                                    <td>
                                                        <input type="number" data-tier="{{$i}}" class="extra_prices"
                                                               value="{{$extraPriceValue}}"
                                                               data-old_extra_price="{{$extraPriceValue}}"
                                                        ></td>
                                                @endfor
                                            </tr>
                                        @endif
                                        @php $premiumPercentage = json_decode($detail->premium_percentage); @endphp
                                        <tr class="blue-row">
                                            <td><strong>Premium Percentage</strong></td>
                                            @for($i = 1; $i <= 3; $i++)
                                                <td>
                                                    <input type="number" class="premium_percentage" data-tier="{{$i}}"
                                                           readonly disabled
                                                           value="{{@$premiumPercentage && $isQuoteCreated ? round($premiumPercentage[$i-1],3) : ""}}">
                                                </td>
                                            @endfor
                                        </tr>
                                        @php $premiumAmount = json_decode($detail->premium_amount); @endphp
                                        <tr class="blue-row">
                                            <td><strong>Premium Amount</strong></td>
                                            @for($i = 1; $i <= 3; $i++)
                                                <td>
                                                    <input type="number" class="premium_amount" data-tier="{{$i}}"
                                                           readonly disabled
                                                           value="{{@$premiumAmount && $isQuoteCreated ? round($premiumAmount[$i-1],3) : ""}}">
                                                </td>
                                            @endfor
                                        </tr>
                                        @php $totalUnitPrice = json_decode($detail->total_unit_price); @endphp
                                        <tr class="blue-row">
                                            <td><strong>Calculated Unit Price</strong></td>
                                            @for($i = 1; $i <= 3; $i++)
                                                @php $columnKeyName = "actual_cost".($i); $calculatedUnitPrice[$i] = round(@$detail[$columnKeyName],3);@endphp
                                                <td>
                                                    <input type="number"
                                                           class="calculated_unit_price @if(@$isBlur) blur-input @endif"
                                                           data-tier="{{$i}}"
                                                           readonly disabled title="{{@$oldCalculatedPrice}}"
                                                           value="{{ $isQuoteCreated ? $calculatedUnitPrice[$i] : ""}}">
                                                </td>
                                            @endfor
                                        </tr>
                                        <tr class="blue-row suggested-price-row">
                                            <td class="suggested-price-header"><strong>Suggested Unit Price</strong>
                                            </td>
                                            @php
                                                $oldTotalPrices = [];
                                                $oldFinalCosts = [];
                                                $oldSuggestedPrice = [];
                                                $oldSuggested = json_decode($detail->old_suggested);
                                            @endphp
                                            @for($i = 1;$i <= 3;$i++)
                                                @php

                                                    $columnKeyName = "unit_cost$i";
                                                    if($isQuoteCreated){
                                                        $suggestedOld = $oldSuggested ? $oldSuggested[$i-1] : 0;
                                                    }else{
                                                        if($detail->plans){
                                                            $suggestedOld = $oldSuggested ? $oldSuggested[$i-1] : 0;
                                                        }else{
                                                            $suggestedOld = @$order_detail["unit_cost$i"] ?? (@$order_detail["unit_price$i"] ?? 0);
                                                        }
                                                    }
                                                    $total = $suggestedOld * array_sum($qty[$i]);


                                                    $oldSuggestedPrice[] = $suggestedOld;
                                                    $oldTotalPrices[] = $total;

                                                    $oldFinalCosts[] = $wps[$i] != 0 ? $total / $wps[$i] : $total;
                                                    $color = "yellow";
                                                    $textContent = "=";

                                                    if($isQuoteCreated){
                                                        $suggestedNew = round($detail[$columnKeyName],3);
                                                        $suggestedOld = round($suggestedOld,2);
                                                        if($suggestedNew !== $suggestedOld){
                                                            if($suggestedNew > $suggestedOld){
                                                                $textContent = '<i class="fa-solid fa-arrow-up"></i>';
                                                                $color = "green";
                                                            }else{
                                                                $textContent = '<i class="fa-solid fa-arrow-down"></i>';
                                                                $color = "red";
                                                            }
                                                        }
                                                    }
                                                    $old_query_suggested_price=json_decode(@$detail->old_suggested_price);

                                                @endphp
                                                <td class="suggested-price-input" data-tier="{{$i}}">
                                                    @if($detail->ups_service == 5 || $detail->ups_service == 10)
                                                        <span class="badge badge-primary">Ex Work</span>
                                                    @endif
                                                    @if($order_taking->tags == 1)
                                                        <span class="badge badge-success">Reprint</span>
                                                    @endif
                                                    <input type="number" class="suggested_unit_price sugested-main-price"
                                                           data-tier="{{$i}}"
{{--                                                           @if($isQuoteCreated) disabled @endif--}}
                                                           style="background: aquamarine;"
                                                           value="{{ $isQuoteCreated ? $suggestedNew : ""}}"
                                                           @if(@$detail->old_detail_id!=null) data-toggle="tooltip"
                                                           title="Old Quote Price: {{$old_query_suggested_price[$i-1]}}"
                                                        @endif>
                                                </td>
                                            @endfor
                                        </tr>
                                        @if(@$_REQUEST["suggest"] == 1)
                                            <tr class="suggestion suggestion-1 suggestion-2 suggestion-3">
                                                <td style="border-right: 1px solid;"></td>
                                                <th style="border:1px solid;">Weight</th>
                                                <th style="border:1px solid;">Price per kg</th>
                                                <th style="border:1px solid;">Unit Price</th>
                                            </tr>
                                            @for($i = 1;$i <= 3;$i++)
                                                @foreach($detail->suggestions[$i-1] as $suggestion)
                                                    <tr class="suggestion suggestion-{{$i}}">
                                                        <td style="border-right: 1px solid;"></td>
                                                        <td style="border:1px solid; @if($order_taking->customer_id == $suggestion["customer_id"]) background-color: skyblue !important; @endif ">
                                                            {{$suggestion["wps"]}}</td>
                                                        <td style="border:1px solid;">{{$suggestion["price_per_kg"]}}</td>
                                                        <td style="border:1px solid;">{{$suggestion["unit_cost"]}}</td>
                                                    </tr>
                                                @endforeach
                                            @endfor
                                        @endif
                                        @php $finalCost = json_decode($detail->final_cost);@endphp
                                        <tr class="blue-row">
                                            <td><strong>Final Cost / KG</strong></td>
                                            @for($i = 1; $i <= 3; $i++)
                                                <td>
                                                    <input type="number" class="final_cost" data-tier="{{$i}}"
                                                           readonly disabled
                                                           value="{{@$finalCost && $isQuoteCreated ? round($finalCost[$i-1],3) : ""}}">
                                                </td>
                                            @endfor
                                        </tr>
                                        <tr class="blue-row">
                                            <td><strong>Total Price</strong></td>
                                            @for($i = 1; $i <= 3; $i++)
                                                @php $columnKeyName = "price$i"; @endphp
                                                <td>
                                                    <input type="number" class="price" data-tier="{{$i}}"
                                                           readonly disabled
                                                           value="{{@$detail->$columnKeyName && $isQuoteCreated ? round($detail->$columnKeyName,3) : ""}}">
                                                </td>
                                            @endfor
                                        </tr>
                                        @if(checkUserRoles('admin'))
                                            @php
                                                $m29MobileMethod = null;
                                                foreach ($order_taking->plans as $m29MobilePlan) {
                                                    if ((int) $m29MobilePlan->machine_id !== 29 || (int) $m29MobilePlan->processing_type === 291) {
                                                        continue;
                                                    }
                                                    if (!empty($priceCalculation[$m29MobilePlan->plan_method])) {
                                                        $m29MobileMethod = $m29MobilePlan->plan_method;
                                                        break;
                                                    }
                                                }
                                                $m29MobileRows = [1 => null, 2 => null, 3 => null];
                                                if ($m29MobileMethod) {
                                                    foreach ([1, 2, 3] as $m29MobileTier) {
                                                        $m29MobileLine = $priceCalculation[$m29MobileMethod][$m29MobileTier]['individual'][$detail->order_no]
                                                            ?? $priceCalculation[$m29MobileMethod][$m29MobileTier]['individual'][(string) $detail->order_no]
                                                            ?? null;
                                                        if (!$m29MobileLine) {
                                                            continue;
                                                        }
                                                        $m29MobileBase = (float) ($m29MobileLine['main_total'] ?? 0);
                                                        $m29MobileQty = (float) ($m29MobileLine['qty'] ?? 0);
                                                        if ($m29MobileQty <= 0) {
                                                            continue;
                                                        }
                                                        $m29MobilePremium = $m29MobileBase + (($m29MobileBase / 100) * (float) getPercentageOfPrice($m29MobileBase, 0));
                                                        $m29MobileRows[$m29MobileTier] = [
                                                            'product' => round($m29MobileBase / $m29MobileQty, 3),
                                                            'unit' => round($m29MobilePremium / $m29MobileQty, 3),
                                                            'total' => round($m29MobilePremium, 0),
                                                            'id' => $priceCalculation[$m29MobileMethod][$m29MobileTier]['id'] ?? null,
                                                        ];
                                                    }
                                                }
                                            @endphp
                                            @if($m29MobileMethod && count(array_filter($m29MobileRows)))
                                                @foreach(['product' => 'ColorWing Folding Product Cost', 'unit' => 'ColorWing Folding Unit Cost', 'total' => 'ColorWing Folding Total Price'] as $m29MobileField => $m29MobileLabel)
                                                    <tr style="background: #eda6b9;">
                                                        <td><strong>{{ $m29MobileLabel }}</strong></td>
                                                        @foreach([1, 2, 3] as $m29MobileTier)
                                                            <td>
                                                                <input type="text" readonly disabled
                                                                       value="{{ $m29MobileRows[$m29MobileTier][$m29MobileField] ?? 0 }}">
                                                                @if($m29MobileField === 'product' && !empty($m29MobileRows[$m29MobileTier]['id']))
                                                                    <a target="_blank" class="btn btn-success"
                                                                       style="background-color: grey; margin-top: 4px;"
                                                                       href="{{ url('admin/show_plan') }}/{{ $m29MobileRows[$m29MobileTier]['id'] }}">
                                                                        <i class="voyager-eye"></i>
                                                                    </a>
                                                                @endif
                                                            </td>
                                                        @endforeach
                                                    </tr>
                                                @endforeach
                                            @endif
                                        @endif
                                        @if($order_taking->customer->referral_id != null)
                                            @php
                                                $selectedPercentageReferral =$order_detail->referral_percentage ?? $order_taking->customer->referral_commission;
                                            @endphp
                                            <tr class="orange-row">
                                                <td style="display: flex;justify-content: end;"><strong>Referral Unit Price</strong><select  name="referral_percentage[]" class="percentagemain form-control" style="min-width: 20%;max-width: 25%;margin-left: 10px;font-size: 16px;">
                                                        <option value="">Select Option</option>
                                                        @for ($i = 0; $i <= referralPercentageLimit(); $i++)
                                                            <option @if($selectedPercentageReferral==$i) selected @endif value="{{ $i }}">{{ $i }} %</option>
                                                        @endfor
                                                    </select></td>
                                                @for($i = 1; $i <= 3; $i++)
                                                    <td>
                                                        <input type="number" class="referral_unitprice" data-tier="{{$i}}"
                                                               readonly disabled
                                                               value="">
                                                    </td>
                                                @endfor
                                            </tr>
                                            <tr class="orange-row">
                                                <td><strong>Referral Total Price</strong></td>
                                                @for($i = 1; $i <= 3; $i++)
                                                    <td>
                                                        <input type="number" class="referral_totalprice" data-tier="{{$i}}"
                                                               readonly disabled
                                                               value="">
                                                    </td>
                                                @endfor
                                            </tr>
                                            <tr class="orange-row">
                                                <td><strong>Final Unit Price</strong></td>
                                                @for($i = 1; $i <= 3; $i++)
                                                    <td>
                                                        <input type="number" class="final_unit_price" data-tier="{{$i}}"
                                                               readonly disabled
                                                               value="">
                                                    </td>
                                                @endfor
                                            </tr>
                                            <tr class="orange-row">
                                                <td><strong>Final Total Price</strong></td>
                                                @for($i = 1; $i <= 3; $i++)
                                                    <td>
                                                        <input type="number" class="final_total_price" data-tier="{{$i}}"
                                                               readonly disabled
                                                               value="">
                                                    </td>
                                                @endfor
                                            </tr>
                                        @endif
                                        <tr class="pink-row">
                                            <td><strong>Old Suggested Unit Price</strong></td>
                                            @for($i = 1; $i <= 3; $i++)
                                                <td>
                                                    <input style="background: #e5d34f" type="number" class="old_suggested" data-tier="{{$i}}"
                                                           readonly disabled
                                                           value="{{round($oldSuggestedPrice[$i-1],3)}}">
                                                </td>
                                            @endfor
                                        </tr>
                                        <tr class="pink-row">
                                            <td><strong>Old Final Cost / KG</strong></td>
                                            @for($i = 1; $i <= 3; $i++)
                                                <td>
                                                    <input type="number" class="old_final_cost" data-tier="{{$i}}"
                                                           readonly disabled
                                                           value="{{round($oldFinalCosts[$i-1],3)}}">
                                                </td>
                                            @endfor
                                        </tr>
                                        <tr class="pink-row">
                                            <td><strong>Old Total Price</strong></td>
                                            @for($i = 1; $i <= 3; $i++)
                                                <td>
                                                    <input type="number" class="old_total" data-tier="{{$i}}"
                                                           readonly disabled
                                                           value="{{round($oldTotalPrices[$i-1],3)}}">
                                                </td>
                                            @endfor
                                        </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- Product Material & Finishing Details Section -->
                        <div class="project-sub-section">
                            <input type="checkbox" id="materials-toggle-{{$key}}" class="sub-section-toggle" checked>
                            <label for="materials-toggle-{{$key}}" class="sub-section-header">
                                <span>🎨 Material & Finishing</span>
                                <span class="sub-section-icon">▼</span>
                            </label>
                            <div class="sub-section-content">
                                <div class="content-inner">
                                    <div class="form-group" style="margin-bottom: 20px;">
                                        <label for="materials-{{$key}}">Materials</label>
                                        <select id="materials-{{$key}}">
                                            <option>16 PT White Card Board</option>
                                        </select>
                                    </div>
                                    <div class="checkbox-grid">
                                        <div class="checkbox-group">
                                            <h4>Printing Process</h4>
                                            <div class="checkbox-item">
                                                <input type="checkbox" id="white-{{$key}}">
                                                <label for="white-{{$key}}">White</label>
                                            </div>
                                            <div class="checkbox-item">
                                                <input type="checkbox" id="cmyk-{{$key}}" checked>
                                                <label for="cmyk-{{$key}}">CMYK 4/4</label>
                                            </div>
                                            <div class="checkbox-item">
                                                <input type="checkbox" id="pantone-{{$key}}">
                                                <label for="pantone-{{$key}}">Pantone Color</label>
                                            </div>
                                        </div>
                                        <div class="checkbox-group">
                                            <h4>Lamination & Coating</h4>
                                            <div class="checkbox-item">
                                                <input type="checkbox" id="gloss-finish-{{$key}}">
                                                <label for="gloss-finish-{{$key}}">Gloss Finish</label>
                                            </div>
                                            <div class="checkbox-item">
                                                <input type="checkbox" id="gloss-lamination-{{$key}}">
                                                <label for="gloss-lamination-{{$key}}">Gloss Lamination</label>
                                            </div>
                                            <div class="checkbox-item">
                                                <input type="checkbox" id="matte-finish-{{$key}}">
                                                <label for="matte-finish-{{$key}}">Matte Finish</label>
                                            </div>
                                            <div class="checkbox-item">
                                                <input type="checkbox" id="spot-uv-{{$key}}" checked>
                                                <label for="spot-uv-{{$key}}">Spot UV</label>
                                            </div>
                                            <div class="checkbox-item">
                                                <input type="checkbox" id="off-air-sku-{{$key}}">
                                                <label for="off-air-sku-{{$key}}">Off Air Sku Spot/fx</label>
                                            </div>
                                            <div class="checkbox-item">
                                                <input type="checkbox" id="silver-air-sku-{{$key}}">
                                                <label for="silver-air-sku-{{$key}}">Silver Air Sku Spot/fx</label>
                                            </div>
                                            <div class="checkbox-item">
                                                <input type="checkbox" id="gold-air-sku-{{$key}}">
                                                <label for="gold-air-sku-{{$key}}">Gold Air Sku Spot/fx</label>
                                            </div>
                                            <div class="checkbox-item">
                                                <input type="checkbox" id="aqueous-coating-{{$key}}">
                                                <label for="aqueous-coating-{{$key}}">Aqueous Coating</label>
                                            </div>
                                            <div class="checkbox-item">
                                                <input type="checkbox" id="soft-touch-{{$key}}" checked>
                                                <label for="soft-touch-{{$key}}">Soft Touch Finish</label>
                                            </div>
                                        </div>
                                        <div class="checkbox-group">
                                            <h4>Add-Ons</h4>
                                            <div class="checkbox-item">
                                                <input type="checkbox" id="window-pvc-{{$key}}">
                                                <label for="window-pvc-{{$key}}">Window PVC</label>
                                            </div>
                                            <div class="checkbox-item">
                                                <input type="checkbox" id="window-glassine-{{$key}}">
                                                <label for="window-glassine-{{$key}}">Window Glassine</label>
                                            </div>
                                            <div class="checkbox-item">
                                                <input type="checkbox" id="window-acetate-{{$key}}">
                                                <label for="window-acetate-{{$key}}">Window Acetate</label>
                                            </div>
                                            <div class="checkbox-item">
                                                <input type="checkbox" id="no-tuck-{{$key}}">
                                                <label for="no-tuck-{{$key}}">No Tuck/Seal</label>
                                            </div>
                                        </div>
                                        <div class="checkbox-group">
                                            <h4>Standard Process</h4>
                                            <div class="checkbox-item">
                                                <input type="checkbox" id="die-cutting-{{$key}}" checked>
                                                <label for="die-cutting-{{$key}}">Die Cutting</label>
                                            </div>
                                            <div class="checkbox-item">
                                                <input type="checkbox" id="straight-line-{{$key}}" checked>
                                                <label for="straight-line-{{$key}}">Straight Line Gluing</label>
                                            </div>
                                        </div>
                                        <div class="checkbox-group">
                                            <h4>Extra Finishes</h4>
                                            <div class="checkbox-item">
                                                <input type="checkbox" id="embossing-{{$key}}">
                                                <label for="embossing-{{$key}}">Embossing</label>
                                            </div>
                                            <div class="checkbox-item">
                                                <input type="checkbox" id="debossing-{{$key}}">
                                                <label for="debossing-{{$key}}">Debossing</label>
                                            </div>
                                            <div class="checkbox-item">
                                                <input type="checkbox" id="auto-deep-{{$key}}">
                                                <label for="auto-deep-{{$key}}">Auto Deep Embossing</label>
                                            </div>
                                            <div class="checkbox-item">
                                                <input type="checkbox" id="silver-foil-{{$key}}">
                                                <label for="silver-foil-{{$key}}">Silver Foil Foil</label>
                                            </div>
                                            <div class="checkbox-item">
                                                <input type="checkbox" id="gold-foil-{{$key}}">
                                                <label for="gold-foil-{{$key}}">Gold Foil Stamped For Text/Art</label>
                                            </div>
                                            <div class="checkbox-item">
                                                <input type="checkbox" id="copper-foil-{{$key}}">
                                                <label for="copper-foil-{{$key}}">Copper Foil Stamped For
                                                    Text/Art</label>
                                            </div>
                                            <div class="checkbox-item">
                                                <input type="checkbox" id="holographic-{{$key}}">
                                                <label for="holographic-{{$key}}">Holographic Foil Stamped For
                                                    Text/Art</label>
                                            </div>
                                            <div class="checkbox-item">
                                                <input type="checkbox" id="hole-foil-{{$key}}">
                                                <label for="hole-foil-{{$key}}">Hole Foil</label>
                                            </div>
                                            <div class="checkbox-item">
                                                <input type="checkbox" id="spot-gold-{{$key}}">
                                                <label for="spot-gold-{{$key}}">Spot Gold foil</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>


                        <!-- Special Requirements Section -->
                        <div class="project-sub-section">
                            <input type="checkbox" id="requirements-toggle-{{$key}}" class="sub-section-toggle">
                            <label for="requirements-toggle-{{$key}}" class="sub-section-header">
                                <span>📝 Special Requirements</span>
                                <span class="sub-section-icon">▼</span>
                            </label>
                            <div class="sub-section-content">
                                <div class="content-inner">
                                    <textarea
                                        style="width: 100%; height: 100px; padding: 10px; border: 1px solid #ddd; border-radius: 4px; resize: vertical;"
                                        placeholder="Enter any special requirements..."></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="tooltip" id="tooltip"></div>
    @stop
    @section("javascript")
        <script>
            const suggestions = document.querySelectorAll(".suggestion")
            suggestions.forEach((suggestion) => {
                suggestion.style.display = "none"
            })
            $(document).on("dblclick", ".suggested_unit_price", function (e) {
                const element = e.target
                const currentProject = element.closest(".project-group")
                const tier = element.getAttribute("data-tier")
                const suggestions = currentProject.querySelectorAll(".suggestion")
                suggestions.forEach((suggestion) => {
                    console.log("suggestion", suggestion, suggestion.classList.contains(`suggestion-${tier}`))
                    if (suggestion.classList.contains(`suggestion-${tier}`)) {
                        suggestion.style.display = ""

                    } else {
                        suggestion.style.display = "none"

                    }
                })

            })

            $(document).on("click", ".suggested-price-header", function (e) {
                const element = e.target
                const currentProject = element.closest(".project-group")
                const suggestions = currentProject.querySelectorAll(".suggestion")
                suggestions.forEach((suggestion) => {
                    suggestion.style.display = "none"
                })

            })

            const tooltip = document.getElementById("tooltip");
            let activeInput = null;

            function showTooltip(input) {
                const tooltipText = input.getAttribute("data-tooltip");
                if (!tooltipText) return;

                const rect = input.getBoundingClientRect();
                const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
                const scrollLeft = window.pageXOffset || document.documentElement.scrollLeft;

                tooltip.textContent = tooltipText;
                tooltip.classList.add("show");

                const tooltipWidth = tooltip.offsetWidth;
                const tooltipHeight = tooltip.offsetHeight;

                tooltip.style.left = (rect.left + scrollLeft + rect.width / 2 - tooltipWidth / 2) + "px";
                tooltip.style.top = (rect.top + scrollTop - tooltipHeight - 8) + "px";

                activeInput = input;
            }

            function hideTooltip() {
                tooltip.classList.remove("show");
                activeInput = null;
            }

            // Handle multiple inputs with tooltip-input class
            document.querySelectorAll(".tooltip-input").forEach(input => {
                input.addEventListener("focus", (e) => {
                    e.stopPropagation();
                    showTooltip(input);
                });
                input.addEventListener("click", (e) => {
                    e.stopPropagation();
                    showTooltip(input);
                });
            });

            // Hide tooltip when clicking outside
            document.addEventListener("click", (e) => {
                if (activeInput && !e.target.classList.contains("tooltip-input")) {
                    hideTooltip();
                }
            });

            // Optional: Hide tooltip on scroll or resize
            window.addEventListener("scroll", hideTooltip);
            window.addEventListener("resize", hideTooltip);
        </script>
    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')
@endif
