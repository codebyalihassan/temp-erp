@extends('voyager::master')
@php  $outward=new App\ShipmentTag(); @endphp
@can('browse',$outward)
    @section('page_header')
        <div class="container-fluid">
            <div class="row" style="display: flex;align-items: center">
                <div class="col-md-4">
                    <p class="page-title">
                        <i class="voyager-double-left"></i>
                        Shipment Tag V2
                    </p>
                </div>
            </div>
        </div>
    @stop
    @section('content')
        <style>
            .panel:hover {
                box-shadow: rgba(0, 0, 0, 0.35) 0 5px 15px !important;
            }

            .copy-address-btn {
                flex-shrink: 0;
                padding: 2px 8px;
                line-height: 1.4;
                border: 1px solid #d1d5db;
                background: #fff;
                color: #374151;
            }

            .copy-address-btn:hover {
                background: #f3f4f6;
                color: #111827;
            }

            .shipment-address-row {
                display: flex;
                align-items: flex-start;
                gap: 6px;
                min-height: 40px;
            }

            .shipment-address-row h6 {
                flex: 1;
                margin: 0;
                height: auto !important;
            }

            .shipment-address-block + .shipment-address-block {
                margin-top: 8px;
            }

            .tag-contact-grid {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 6px;
                margin: 2px 0 8px;
            }
            .tag-contact-col {
                min-width: 0;
                padding: 5px 7px;
                border-radius: 4px;
                border: 1px solid transparent;
            }
            .tag-contact-col.primary {
                background: #e8f1fb;
                border-color: #90caf9;
            }
            .tag-contact-col.secondary {
                background: #f3f4f6;
                border-color: #d1d5db;
            }
            .tag-contact-label {
                font-size: 10px;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: 0.03em;
                margin: 0 0 3px;
            }
            .tag-contact-col.primary .tag-contact-label,
            .tag-contact-col.primary h5 {
                color: #1565c0;
            }
            .tag-contact-col.secondary .tag-contact-label,
            .tag-contact-col.secondary h5 {
                color: #4b5563;
            }
            .tag-contact-col h5 {
                margin: 0;
                font-size: 12px;
                font-weight: 700;
                line-height: 1.3;
                word-break: break-word;
            }

            .st-top {
                display: flex;
                align-items: flex-start;
                justify-content: space-between;
                gap: 8px;
            }
            .st-top .order-no {
                margin: 0;
                flex: 1;
                min-width: 0;
            }
            .st-chips {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 6px;
                margin: 8px 0 6px;
            }
            .st-chip {
                display: inline-flex;
                align-items: center;
                height: 24px;
                padding: 0 9px;
                border-radius: 999px;
                font-size: 11px;
                font-weight: 700;
                line-height: 1;
                white-space: nowrap;
                color: #fff;
                letter-spacing: 0.01em;
            }
            .st-chip--paid { background: #15803d; }
            .st-chip--partial { background: #d97706; }
            .st-chip--unpaid { background: #dc2626; }
            .st-chip--zero { background: #0f766e; }
            .st-chip--muted { background: #6b7280; }
            .st-chip--hold { background: #b91c1c; }
            .st-chip--warn { background: #ea580c; }
            .st-chip--info { background: #1d4ed8; }
            .st-chip--term { background: #334155; }
            .st-chip--delivered { background: #059669; }
            #orders-container {
                display: flex;
                flex-wrap: wrap;
            }
            #orders-container > .order-detail {
                float: none;
                display: flex;
            }
            #orders-container > .order-detail > .panel {
                width: 100%;
                display: flex;
                flex-direction: column;
                margin-bottom: 15px;
            }

            #orders-container.is-loading {
                min-height: 280px;
                position: relative;
            }
            .st-ajax-loader {
                width: 100%;
                padding: 64px 16px;
                text-align: center;
                color: #475569;
            }
            .st-ajax-loader .fa {
                font-size: 28px;
                margin-bottom: 10px;
                color: #0f766e;
            }
            .st-ajax-loader p {
                margin: 0;
                font-size: 14px;
                font-weight: 600;
            }

 
        </style>
        <div class="page-content browse container-fluid">
            <div class="row" style="display:flex; align-items: center;">
                <div class="col-md-4">
                    <input id="customSearch" placeholder="Search By Order No, Customer Name, Company Name" type="text"
                           class="form-control"
                           style="font-size: 17px;height: 45px;" oninput="handelAllItems()">
                </div>

                <div class="col-md-2">
                    <select id="status" class="form-control" style="margin-left:20px;font-size: 15px;height: 45px;"
                            onchange="handelAllItems()">
                        <option value="all">All</option>
                        <option style="color: green" value="1">Confirmed</option>
                        <option style="color: red" value="0">Not Confirmed</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select id="order_date" class="form-control" onchange="loadFilteredData()"
                            style="margin-left:20px;font-size: 15px;height: 45px;">
                        <option value="today" {{isset($dateFilter) && $dateFilter == 'today' ? 'selected' : ''}}>Today</option>
                        <option value="this_week" {{isset($dateFilter) && $dateFilter == 'this_week' ? 'selected' : ''}}>This Week</option>
                        <option value="last_week" {{isset($dateFilter) && $dateFilter == 'last_week' ? 'selected' : ''}}>Last Week</option>
                        <option value="this_month" {{isset($dateFilter) && $dateFilter == 'this_month' ? 'selected' : ''}}>This Month</option>
                        <option value="last_month" {{isset($dateFilter) && $dateFilter == 'last_month' ? 'selected' : ''}}>Last Month</option>
                        <option value="last_3_months" {{(!isset($dateFilter) || $dateFilter == 'last_3_months') ? 'selected' : ''}}>Last 3 Months</option>
                        <option value="last_6_months" {{isset($dateFilter) && $dateFilter == 'last_6_months' ? 'selected' : ''}}>Last 6 Months</option>
                        <option value="this_year" {{isset($dateFilter) && $dateFilter == 'this_year' ? 'selected' : ''}}>This Year</option>
                        <option value="last_year" {{isset($dateFilter) && $dateFilter == 'last_year' ? 'selected' : ''}}>Last Year</option>
                        <option value="all" {{isset($dateFilter) && $dateFilter == 'all' ? 'selected' : ''}}>All</option>
                    </select>
                </div>
                <div class="col-md-6" style="text-align: right">
                    <h4>Showing <span id="showingOrders">0</span> of <span id="totalOrders">0</span> Orders</h4>
                </div>
            </div>
            <div class="row is-loading" id="orders-container"
                 data-browse-url="{{ url('admin/shipment-tags/browse-data') }}"
                 data-version="v2"
                 data-date-filter="{{ $dateFilter ?? 'last_3_months' }}">
                <div class="st-ajax-loader">
                    <div><i class="fa fa-spinner fa-spin"></i></div>
                    <p>Loading shipment tags…</p>
                </div>
            </div>
            <input type="hidden" id="order_date1">
            <input type="hidden" id="order_date2">
            @stop
            @else
                @include('vendor.voyager.errors.authenticate_error')
            @endcan
            @section('javascript')
                <script>
                    const showingOrders = document.getElementById("showingOrders");

                    function handelAllItems() {
                        const searchText = document.getElementById("customSearch").value.toLowerCase();
                        const filteredDate = document.getElementById("order_date").value;
                        const status = document.getElementById("status").value;
                        
                        // Clear cache when filter changes
                        if (cachedFilterType !== filteredDate) {
                            cachedDateRanges = null;
                            cachedFilterType = null;
                        }
                        
                        // Get all order containers once (more efficient)
                        const orderContainers = document.querySelectorAll(".order-detail");
                        let count = 0;
                        
                        // Batch DOM updates for better performance
                        orderContainers.forEach(function (container) {
                            const orderNoElement = container.querySelector(".order-no");
                            console.log(orderNoElement.textContent,"orderNoElement");
                            if (!orderNoElement) return;
                            
                            const isVisible = handelItemVisibility(orderNoElement, searchText, status, filteredDate, container);
                            console.log(orderNoElement.textContent,isVisible,"isVisible");

                            
                            if (isVisible) {
                                count++;
                                container.style.display = 'flex';
                            } else {
                                container.style.display = 'none';
                            }
                        });
                        
                        showingOrders.textContent = count.toString();
                    }


                    function isVisibleForText(item, searchText) {
                        // Fast path: if no search text, show all
                        if (!searchText || searchText.trim() === '') return true;
                        
                        // Cache text content to avoid repeated DOM queries
                        const container = item.closest(".order-detail");
                        if (!container) return false;
                        
                        const nameElement = container.querySelector(".name");
                        const shipmentNameElement = container.querySelector(".shipment-name");
                        
                        // Check order number first (most specific)
                        const itemText = item.textContent.toLowerCase();
                        if (itemText.includes(searchText)) return true;
                        
                        // Then check name
                        if (nameElement) {
                            const nameText = nameElement.textContent.toLowerCase();
                            if (nameText.includes(searchText)) return true;
                        }
                        
                        // Finally check shipment name
                        if (shipmentNameElement) {
                            const shipmentNameText = shipmentNameElement.textContent.toLowerCase();
                            if (shipmentNameText.includes(searchText)) return true;
                        }
                        
                        return false;
                    }


                    function handelItemVisibility(item, searchText, status, filteredDate = null, container = null) {
                        // Use provided container or find it (avoid multiple DOM queries)
                        const currenttItemDiv = container || item.closest(".order-detail");
                        if (!currenttItemDiv) return false;
                        
                        const shipmentAddressEl = currenttItemDiv.querySelector(".shipmentAddress");
                        const orderDateEl = currenttItemDiv.querySelector(".order-date");
                        
                        if (!shipmentAddressEl || !orderDateEl) return false;
                        
                        const shipmentAddress = shipmentAddressEl.value;
                        const orderDate = orderDateEl.value;
                        
                        // Fast path: if date doesn't match, skip text search
                        const isDateMatched = filteredDate === "all" ? true : setOrderDate(orderDate,item.textContent);
                        if (!isDateMatched) return false;
                        
                        // Fast path: if status doesn't match, skip text search
                        const isVisibleForStatus = status === 'all' || shipmentAddress === status;
                        if (!isVisibleForStatus) return false;
                        
                        // Only do text search if date and status match
                        return isVisibleForText(item, searchText);
                    }


                    // Optimized date filtering with cached date ranges
                    let cachedDateRanges = null;
                    let cachedFilterType = null;

                    // Parse date string to timestamp (optimized)
                    function parseDateToTimestamp(dateStr) {
                        if (!dateStr) return null;
                        // Handle YYYY-MM-DD or YYYY-MM-DD HH:MM:SS format
                        const datePart = dateStr.split(' ')[0];
                        const parts = datePart.split('-');
                        if (parts.length !== 3) return null;
                        // Create date at midnight UTC to avoid timezone issues
                        const timestamp = Date.UTC(parseInt(parts[0]), parseInt(parts[1]) - 1, parseInt(parts[2]));
                        return isNaN(timestamp) ? null : timestamp;
                    }

                    // Get today's date as YYYY-MM-DD (optimized)
                    function getTodayYMD() {
                        const now = new Date();
                        const year = now.getFullYear();
                        const month = String(now.getMonth() + 1).padStart(2, '0');
                        const day = String(now.getDate()).padStart(2, '0');
                        return `${year}-${month}-${day}`;
                    }

                    // Calculate and cache date ranges once per filter change
                    function getDateRange(filterType) {
                        // Return cached ranges if filter hasn't changed
                        if (cachedDateRanges && cachedFilterType === filterType) {
                            return cachedDateRanges;
                        }

                        const now = new Date();
                        const nowTime = now.getTime();
                        let startTime, endTime;

                        switch (filterType) {
                            case "today": {
                                const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
                                startTime = today.getTime();
                                endTime = today.getTime() + 86400000 - 1; // End of day
                                break;
                            }
                            case "this_week": {
                                // Week starts on Sunday (0)
                                const dayOfWeek = now.getDay();
                                const startOfWeek = new Date(now);
                                startOfWeek.setDate(now.getDate() - dayOfWeek);
                                startOfWeek.setHours(0, 0, 0, 0);
                                startTime = startOfWeek.getTime();
                                
                                const endOfWeek = new Date(startOfWeek);
                                endOfWeek.setDate(startOfWeek.getDate() + 6);
                                endOfWeek.setHours(23, 59, 59, 999);
                                endTime = endOfWeek.getTime();
                                break;
                            }
                            case "last_week": {
                                const dayOfWeek = now.getDay();
                                const endOfLastWeek = new Date(now);
                                endOfLastWeek.setDate(now.getDate() - dayOfWeek - 1);
                                endOfLastWeek.setHours(23, 59, 59, 999);
                                endTime = endOfLastWeek.getTime();
                                
                                const startOfLastWeek = new Date(endOfLastWeek);
                                startOfLastWeek.setDate(endOfLastWeek.getDate() - 6);
                                startOfLastWeek.setHours(0, 0, 0, 0);
                                startTime = startOfLastWeek.getTime();
                                break;
                            }
                            case "this_month": {
                                const startOfMonth = new Date(now.getFullYear(), now.getMonth(), 1);
                                startOfMonth.setHours(0, 0, 0, 0);
                                startTime = startOfMonth.getTime();
                                
                                const endOfMonth = new Date(now.getFullYear(), now.getMonth() + 1, 0);
                                endOfMonth.setHours(23, 59, 59, 999);
                                endTime = endOfMonth.getTime();
                                break;
                            }
                            case "last_month": {
                                const startOfLastMonth = new Date(now.getFullYear(), now.getMonth() - 1, 1);
                                startOfLastMonth.setHours(0, 0, 0, 0);
                                startTime = startOfLastMonth.getTime();
                                
                                const endOfLastMonth = new Date(now.getFullYear(), now.getMonth(), 0);
                                endOfLastMonth.setHours(23, 59, 59, 999);
                                endTime = endOfLastMonth.getTime();
                                break;
                            }
                            case "last_3_months": {
                                const startOfPeriod = new Date(now.getFullYear(), now.getMonth() - 3, 1);
                                startOfPeriod.setHours(0, 0, 0, 0);
                                startTime = startOfPeriod.getTime();
                                endTime = nowTime;
                                break;
                            }
                            case "last_6_months": {
                                const startOfPeriod = new Date(now.getFullYear(), now.getMonth() - 6, 1);
                                startOfPeriod.setHours(0, 0, 0, 0);
                                startTime = startOfPeriod.getTime();
                                endTime = nowTime;
                                break;
                            }
                            case "this_year": {
                                const startOfYear = new Date(now.getFullYear(), 0, 1);
                                startOfYear.setHours(0, 0, 0, 0);
                                startTime = startOfYear.getTime();
                                
                                const endOfYear = new Date(now.getFullYear(), 11, 31);
                                endOfYear.setHours(23, 59, 59, 999);
                                endTime = endOfYear.getTime();
                                break;
                            }
                            case "last_year": {
                                const startOfLastYear = new Date(now.getFullYear() - 1, 0, 1);
                                startOfLastYear.setHours(0, 0, 0, 0);
                                startTime = startOfLastYear.getTime();
                                
                                const endOfLastYear = new Date(now.getFullYear() - 1, 11, 31);
                                endOfLastYear.setHours(23, 59, 59, 999);
                                endTime = endOfLastYear.getTime();
                                break;
                            }
                            default:
                                return null;
                        }

                        cachedDateRanges = { startTime, endTime };
                        cachedFilterType = filterType;
                        return cachedDateRanges;
                    }

                    // Optimized date check using cached ranges and timestamp comparison
                    function setOrderDate(orderDate,itemText) {
                        console.log(itemText,"itemText");
                        const selectedDate = document.getElementById("order_date").value;
                        
                        if (!orderDate || selectedDate === "all") {
                            return selectedDate === "all";
                        }

                        // Special case for "today" - use string comparison (fastest)
                        if (selectedDate === "today") {
                            const normalizedDate = orderDate.split(' ')[0];
                            return getTodayYMD() === normalizedDate;
                        }
                        return true;

                        // Get cached date range
                        // const dateRange = getDateRange(selectedDate);
                        // if (!dateRange) return false;

                        // // Parse order date to timestamp (optimized)
                        // const orderTimestamp = parseDateToTimestamp(orderDate);
                        // if (orderTimestamp === null) return false;

                        // // Fast timestamp comparison
                        // return orderTimestamp >= dateRange.startTime && orderTimestamp <= dateRange.endTime;
                    }


                    let shipmentTagsXhr = null;
                    let shipmentTagsRequestId = 0;

                    function showShipmentTagsLoader(message) {
                        const container = document.getElementById('orders-container');
                        if (!container) {
                            return;
                        }
                        container.classList.add('is-loading');
                        container.innerHTML =
                            '<div class="st-ajax-loader">' +
                                '<div><i class="fa fa-spinner fa-spin"></i></div>' +
                                '<p>' + (message || 'Loading shipment tags…') + '</p>' +
                            '</div>';
                        document.getElementById('showingOrders').textContent = '0';
                        document.getElementById('totalOrders').textContent = '0';
                    }

                    function loadFilteredData() {
                        const container = document.getElementById('orders-container');
                        const dateFilter = document.getElementById('order_date').value;
                        const browseUrl = container.getAttribute('data-browse-url');
                        const version = container.getAttribute('data-version') || 'v2';
                        const requestId = ++shipmentTagsRequestId;

                        if (shipmentTagsXhr && shipmentTagsXhr.readyState !== 4) {
                            shipmentTagsXhr.abort();
                        }

                        showShipmentTagsLoader('Loading shipment tags…');

                        try {
                            const url = new URL(window.location.href);
                            url.searchParams.set('date_filter', dateFilter);
                            window.history.replaceState({}, '', url.toString());
                        } catch (e) {}

                        shipmentTagsXhr = $.ajax({
                            url: browseUrl,
                            method: 'GET',
                            dataType: 'json',
                            timeout: 120000,
                            data: {
                                date_filter: dateFilter,
                                version: version,
                                ajax: 1
                            },
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            },
                            success: function (response) {
                                if (requestId !== shipmentTagsRequestId) {
                                    return;
                                }
                                container.classList.remove('is-loading');
                                container.innerHTML = (response && response.html) ? response.html : '';
                                const total = (response && response.total_count != null) ? response.total_count : 0;
                                document.getElementById('totalOrders').textContent = String(total);
                                handelAllItems();
                            },
                            error: function (xhr, status) {
                                if (status === 'abort' || requestId !== shipmentTagsRequestId) {
                                    return;
                                }
                                container.classList.remove('is-loading');
                                container.innerHTML =
                                    '<div class="col-md-12" style="text-align:center;padding:48px 12px;">' +
                                        '<h3 style="color:#b91c1c;margin:0 0 8px;">Failed to load shipment tags</h3>' +
                                        '<button type="button" class="btn btn-primary" id="st-retry-load">Retry</button>' +
                                    '</div>';
                                document.getElementById('showingOrders').textContent = '0';
                                document.getElementById('totalOrders').textContent = '0';
                                if (typeof toastr !== 'undefined') {
                                    toastr.error('Could not load shipment tags. Please try again.');
                                }
                            }
                        });
                    }

                    $(document).on('click', '#st-retry-load', function () {
                        loadFilteredData();
                    });

                    $(document).ready(function () {
                        loadFilteredData();
                    });

                    $(document).on('click', '.copy-address-btn', function(e) {
                        e.preventDefault();
                        e.stopPropagation();

                        const addressBlock = $(this).closest('.shipment-address-block');
                        const panelBody = $(this).closest('.panel-body');
                        const scope = addressBlock.length ? addressBlock : panelBody;
                        const address = (scope.find('.shipment-address-text').first().val() || scope.find('.shipment-address').first().text() || '').trim();

                        if (!address) {
                            if (typeof toastr !== 'undefined') {
                                toastr.warning('No address to copy.');
                            }
                            return;
                        }

                        function showCopied() {
                            if (typeof toastr !== 'undefined') {
                                toastr.success('Address copied to clipboard');
                            }
                        }

                        if (navigator.clipboard && navigator.clipboard.writeText) {
                            navigator.clipboard.writeText(address).then(showCopied).catch(function() {
                                const temp = document.createElement('textarea');
                                temp.value = address;
                                document.body.appendChild(temp);
                                temp.select();
                                document.execCommand('copy');
                                document.body.removeChild(temp);
                                showCopied();
                            });
                            return;
                        }

                        const temp = document.createElement('textarea');
                        temp.value = address;
                        document.body.appendChild(temp);
                        temp.select();
                        document.execCommand('copy');
                        document.body.removeChild(temp);
                        showCopied();
                    });


                </script>
    @stop
