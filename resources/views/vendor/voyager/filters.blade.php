<style>
    /* Filter Panel Styles */
    .filters-panel .form-control:focus {
        border-color: #667eea;
        box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
    }

    .filters-panel label {
        font-family: inherit;
        text-shadow: none;
        white-space: nowrap;
    }

    .filters-panel i[class^="voyager-"],
    .filters-panel i[class*=" voyager-"] {
        font-family: voyager !important;
        font-style: normal;
        speak: none;
        margin-right: 4px;
    }

    #filtersContent {
        display: flex;
        flex-wrap: nowrap;
        align-items: flex-end;
    }

    .filters-fields {
        display: contents;
    }

    .filters-fields > div {
        flex: 0 0 210px;
        width: 210px;
        max-width: 210px;
        min-width: 0;
        padding: 0 6px;
        box-sizing: border-box;
    }

    .filters-fields .select2-container {
        width: 100% !important;
    }

    .filters-actions {
        display: flex;
        flex-wrap: nowrap;
        gap: 10px;
        align-items: flex-end;
        justify-content: flex-end;
        margin-top: 0;
        flex: 0 0 auto;
    }

    .filters-actions-buttons {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 10px;
        flex-wrap: nowrap;
        margin-left: 0;
    }

    /* Select2 Custom Styling */
    .select2-container--default .select2-selection--single {
        height: 34px !important;
        border-radius: 5px !important;
        border: none !important;
    }

    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 34px !important;
        padding-left: 12px !important;
    }

    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 32px !important;
    }

    /* Responsive adjustments */
    @media (max-width: 768px) {
        .filters-panel .col-sm-6 {
            margin-bottom: 10px !important;
        }

        .filters-panel h4 {
            font-size: 16px;
        }
    }

    /* Animation for filter toggle */
    #filtersContent {
        transition: all 0.3s ease;
    }

    /* Button hover effects */
    .filters-panel .btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        transition: all 0.2s ease;
    }

</style>



<style>
    .status-announcement {
        background: #f9fafb;
        border: 1px solid #e5e7eb;
        padding: 12px 16px;
        margin-bottom: 15px;
        border-radius: 6px;
        font-size: 14px;
    }

    .legend-row {
        display: flex;
        gap: 20px;
        margin-top: 10px;
        flex-wrap: wrap;
    }

    .legend-item {
        display: flex;
        align-items: center;
        gap: 8px;
    }
</style>

@php
    $childSaleRepIds = getChildSaleRepIds();
    $_filters_panel_background_color =
        request()->getHost() === 'erp.colorwing.com' ? '#d567a5' : 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)';
    $_filter_prefixes = [];
    if (checkUserRoles('developer','design-manager')) {
        $_filter_prefixes = [
            'us-customer-order-latests' => 'getTabData',
            'us-estimate-invoice' => 'refreshTable',
            'query-account' => 'refreshTable',
            'pdfs' => 'refreshTable',
            'productions' => 'refreshTable',
            'portal-complete-orders' => 'refreshTable',
            'customer-orders' => 'refreshTable',
            'combinations' => 'refreshTable',
            'us-customers' => 'refreshTable',
        ];
    }
@endphp
<!-- Advanced Filters Panel -->
<div class="filters-panel"
    style="background: {{ $_filters_panel_background_color }}; padding: 1px 15px 5px; border-radius: 8px; margin: 10px 0; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
    <div id="filtersContent" style="margin-top: 8px; margin-bottom: 4px;">
        <div class="filters-fields">
            @foreach ($_filter_prefixes as $prefix => $function)
                @if (request()->is('admin/' . $prefix))
                    <!-- Search with Ref No -->
                    <div>
                        <label
                            style="color: white; font-weight: 500; margin-bottom: 3px; display: block; font-size: 12px;">
                            Search with Ref No
                        </label>
                        <div class="ref-no-search-wrap" style="position: relative;">
                            <input data-cFunction="{{ $function }}" type="text" id="ref_no_search"
                                placeholder="Ref No" class="form-control filter-select"
                                style="background-color: white; border: none; border-radius: 4px; width: 100%; height: 32px; font-size: 13px; padding-right: 32px;">
                            <i class="voyager-search"
                                style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); color: #999; pointer-events: none;"></i>
                        </div>
                    </div>
                @endif
            @endforeach

            @if(checkUserRoles('developer') && !request()->is('admin/us-customer-order-latests'))
            <!-- Department Filter -->
            <div>
                <label style="color: white; font-weight: 500; margin-bottom: 3px; display: block; font-size: 12px;">
                    <i class="voyager-company"></i> Department
                </label>
                <select onchange="updateFilters()" id="department_filter"
                    class="form-control select2 filter-select"
                    style="background-color: white; border: none; border-radius: 4px; width: 100%; height: 32px; font-size: 13px;">
                    <option value="all" selected>All</option>
                    <option value="sales">Sales</option>
                    <option value="ecom">ECom</option>
                </select>
            </div>
            @endif

            <!-- Customer Filter (hidden on us-customers browse — already on that list) -->
            @unless (request()->is('admin/us-customers') || request()->is('admin/us-customers/*'))
            <div>
                <label style="color: white; font-weight: 500; margin-bottom: 3px; display: block; font-size: 12px;">
                    <i class="voyager-people"></i> Customer
                </label>
                <select onchange="updateFilters()" id="customer_filter" class="form-control select2 filter-select"
                    style="background-color: white; border: none; border-radius: 4px; width: 100%; height: 32px; font-size: 13px;">
                    <option value="all">All Customers</option>
                </select>
            </div>
            @endunless
            @php
                $isUsCustomersBrowse = request()->is('admin/us-customers') || request()->is('admin/us-customers/*');
                $showSaleRepFilter = $isUsCustomersBrowse
                    ? checkUserRoles('admin')
                    : (!checkUserRoles('sales') || checkUserRoles('sale-head'));
                if (
                    request()->is('admin/portal-complete-orders')
                    && checkUserRoles('bd')
                    && !checkUserRoles('sale-head', 'admin', 'supervisor', 'accountant', 'order_view')
                ) {
                    $showSaleRepFilter = false;
                }
                $showDateFilter = !$isUsCustomersBrowse || checkUserRoles('admin');
            @endphp
            @if ($showSaleRepFilter)
                <div>
                    <label style="color: white; font-weight: 500; margin-bottom: 3px; display: block; font-size: 12px;">
                        <i class="voyager-person"></i> Sales Representative
                    </label>
                    <select onchange="updateFilters()" id="representative_filter"
                        class="form-control select2 filter-select"
                        style="background-color: white; border: none; border-radius: 4px; width: 100%; height: 32px; font-size: 13px;">
                        <option value="all">All Representatives</option>
                    </select>
                </div>
            @endif

            @if (request()->is('admin/query-account'))
                <div>
                    <label style="color: white; font-weight: 500; margin-bottom: 3px; display: block; font-size: 12px;">
                        <i class="voyager-dollar"></i> Payment Status
                    </label>
                    <select onchange="updateFilters()" id="payment_status_filter"
                        class="form-control select2 filter-select"
                        style="background-color: white; border: none; border-radius: 4px; width: 100%; height: 32px; font-size: 13px;">
                        <option value="all">All</option>
                        <option value="not_paid">Not Paid</option>
                        <option value="partially_paid">Partially Paid</option>
                        <option value="fully_paid">Fully Paid</option>
                    </select>
                </div>
            @endif

            @if (checkUserRoles('developer') && ($__product_filter ?? true))
                <div>
                    <label style="color: white; font-weight: 500; margin-bottom: 3px; display: block; font-size: 12px;">
                        <i class="voyager-person"></i> Product
                    </label>
                    <select onchange="updateFilters()" id="products_filter"
                        class="form-control select2 filter-select"
                        style="background-color: white; border: none; border-radius: 4px; width: 100%; height: 32px; font-size: 13px;">
                        <option value="all">All Products</option>
                    </select>
                </div>
            @endif
            @if (
                checkUserRoles('developer')
                && (
                    request()->is('admin/us-customer-order-latests')
                    || request()->is('admin/us-customer-order-latests/*')
                    || request()->is('admin/query-account')
                    || request()->is('admin/query-account/*')
                    || request()->is('admin/portal-complete-orders')
                    || request()->is('admin/portal-complete-orders/*')
                    || request()->is('admin/pdfs')
                    || request()->is('admin/pdfs/*')
                    || request()->is('admin/productions')
                    || request()->is('admin/productions/*')
                )
            )
                <div>
                    <label style="color: white; font-weight: 500; margin-bottom: 3px; display: block; font-size: 12px;">
                        <i class="voyager-categories"></i> Type
                    </label>
                    <select onchange="updateFilters()" id="type_filter"
                        class="form-control select2 filter-select"
                        style="background-color: white; border: none; border-radius: 4px; width: 100%; height: 32px; font-size: 13px;">
                        <option value="all">All Types</option>
                        @foreach (\App\Models\FileType::query()->orderBy('id')->get(['id', 'name', 'type', 'alt_name']) as $fileTypeOption)
                            <option value="{{ $fileTypeOption->type }}">
                                {{ $fileTypeOption->name }}{{ $fileTypeOption->alt_name ? ' (' . $fileTypeOption->alt_name . ')' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif
            @if (request()->is('admin/portal-complete-orders'))
                <div>
                    <label style="color: white; font-weight: 500; margin-bottom: 3px; display: block; font-size: 12px;">
                        <i class="voyager-company"></i> Facility
                    </label>
                    <select onchange="updateFilters()" id="facility_filter"
                        class="form-control select2 filter-select"
                        style="background-color: white; border: none; border-radius: 4px; width: 100%; height: 32px; font-size: 13px;">
                        <option value="all">All</option>
                    </select>
                </div>
            @endif
            @if ((request()->is('admin/portal-complete-orders') || request()->is('admin/customer-orders')) && checkUserRoles('developer'))
                <div>
                    <label style="color: white; font-weight: 500; margin-bottom: 3px; display: block; font-size: 12px;">
                        <i class="voyager-world"></i> Country
                    </label>
                    <select onchange="updateFilters()" id="country_filter"
                        class="form-control select2 filter-select"
                        style="background-color: white; border: none; border-radius: 4px; width: 100%; height: 32px; font-size: 13px;">
                        <option value="all">All Countries</option>
                    </select>
                </div>
            @endif
            @if (request()->is('admin/pdfs') || request()->is('admin/pending-dielines') || request()->is('admin/productions'))
                <div>
                    <label style="color: white; font-weight: 500; margin-bottom: 3px; display: block; font-size: 12px;">
                        <i class="voyager-person"></i> Designer
                    </label>
                    <select onchange="updateFilters()" id="designer_filter"
                        class="form-control select2 filter-select"
                        style="background-color: white; border: none; border-radius: 4px; width: 100%; height: 32px; font-size: 13px;">
                        <option value="all">All Designers</option>
                    </select>
                </div>
            @endif
            @if (request()->is('admin/pdfs'))
                <div>
                    <label style="color: white; font-weight: 500; margin-bottom: 3px; display: block; font-size: 12px;">
                        <i class="voyager-brush"></i> Design Type
                    </label>
                    <select onchange="updateFilters()" id="design_type_filter"
                        class="form-control filter-select"
                        style="background-color: white; border: none; border-radius: 4px; width: 100%; height: 32px; font-size: 13px;">
                        <option value="all">All Design Types</option>
                        <option value="Design">Artwork</option>
                        <option value="Design_Manual">Design_Manual</option>
                    </select>
                </div>
            @endif
            @if (request()->is('admin/us-customer-order-latests*'))
                <div>
                    <label style="color: white; font-weight: 500; margin-bottom: 3px; display: block; font-size: 12px;">
                        <i class="voyager-tag"></i> Tag
                    </label>
                    <select onchange="updateFilters()" id="additional_tag_filter"
                        class="form-control select2 filter-select"
                        style="background-color: white; border: none; border-radius: 4px; width: 100%; height: 32px; font-size: 13px;">
                        <option value="all">All Tags</option>
                        @foreach (additionalTagsQuery() as $additionalTag)
                            <option value="{{ $additionalTag }}">{{ $additionalTag }}</option>
                        @endforeach
                    </select>
                </div>
                @if (checkUserRoles('it_department'))
                    <div>
                        <label style="color: white; font-weight: 500; margin-bottom: 3px; display: block; font-size: 12px;">
                            <i class="voyager-helm"></i> Lead Source
                        </label>
                        <select onchange="updateFilters()" id="lead_source_filter"
                            class="form-control select2 filter-select"
                            style="background-color: white; border: none; border-radius: 4px; width: 100%; height: 32px; font-size: 13px;">
                            <option value="all">All Lead Sources</option>
                            @foreach (\App\Models\ZohoLeadSource::query()->orderBy('sequence_number')->get(['id', 'display_value', 'actual_value']) as $leadSourceOption)
                                <option value="{{ $leadSourceOption->id }}">
                                    {{ $leadSourceOption->display_value ?: $leadSourceOption->actual_value }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif
            @endif
            @if ($showDateFilter)
            <!-- Date Filter -->
            <div>
                <label style="color: white; font-weight: 500; margin-bottom: 3px; display: block; font-size: 12px;">
                    <i class="voyager-calendar"></i> Date Range
                </label>
                <select onchange="updateFilters(); toggleCustomDateRange();" id="date_filter"
                    class="form-control filter-select"
                    style="background-color: white; border: none; border-radius: 4px; height: 32px; padding: 4px 8px; font-size: 13px;">
                    @php
                        $namedMonthKeys = array_keys(dateFilterNamedMonths());
                    @endphp
                    @foreach (array_keys(dateFilters()) as $filter)
                        @continue(in_array($filter, $namedMonthKeys, true))
                        <option value="{{ $filter }}" {{ request('date_filter') == $filter ? 'selected' : '' }}>
                            {{ ucwords(str_replace('_', ' ', $filter)) }}
                        </option>
                    @endforeach
                    <option value="custom" {{ request('date_filter') === 'custom' ? 'selected' : '' }}>Custom</option>
                    @foreach ($namedMonthKeys as $filter)
                        <option value="{{ $filter }}" {{ request('date_filter') == $filter ? 'selected' : '' }}>
                            {{ ucwords(str_replace('_', ' ', $filter)) }}
                        </option>
                    @endforeach
                </select>
            </div>
            @endif
        </div>
        <div class="filters-actions">
            @if ($showDateFilter)
            <!-- Custom Date Range (From / To with dynamic min-max) -->
            <div id="custom_date_range_wrap" style="display: none; min-width: 280px;">
                <label style="color: white; font-weight: 500; margin-bottom: 3px; display: block; font-size: 12px;">
                    <i class="voyager-calendar"></i> Custom Date Range
                </label>
                <div style="display: flex; gap: 8px; align-items: center;">
                    <input type="date" id="custom_from_date" class="form-control filter-select"
                        style="background-color: white; border: none; border-radius: 4px; height: 32px; padding: 4px 8px; font-size: 13px; min-width: 0;"
                        min="{{ date('Y-01-01', strtotime('-4 years')) }}" max="{{ date('Y-m-d') }}">
                    <span style="color: white; font-weight: 500;">–</span>
                    <input type="date" id="custom_to_date" class="form-control filter-select"
                        style="background-color: white; border: none; border-radius: 4px; height: 32px; padding: 4px 8px; font-size: 13px; min-width: 0;"
                        min="{{ date('Y-01-01', strtotime('-4 years')) }}" max="{{ date('Y-m-d') }}">
                </div>
            </div>
            @endif
            <div class="filters-actions-buttons">
                @if (checkUserRoles('it_department'))
                    <label for="hide_testing_filter"
                        style="display: inline-flex; align-items: center; gap: 4px; color: white; font-weight: 500; font-size: 11px; margin: 0; cursor: pointer; white-space: nowrap;">
                        <input type="checkbox" id="hide_testing_filter" onchange="updateFilters()"
                            style="margin: 0; width: 12px; height: 12px; cursor: pointer;">
                        Hide Testing
                    </label>
                @endif
                {{-- @if (false && request()->is('admin/us-customer-order-latests'))
                    <label for="date_check_created_at_filter"
                        style="display: inline-flex; align-items: center; gap: 4px; color: white; font-weight: 500; font-size: 11px; margin: 0; cursor: pointer; white-space: nowrap;"
                        title="When checked, Date Range filters on created_at instead of updated_at">
                        <input type="checkbox" id="date_check_created_at_filter" onchange="updateFilters()"
                            style="margin: 0; width: 12px; height: 12px; cursor: pointer;">
                        Date check with created at
                    </label>
                @endif --}}
                <button type="button" class="btn btn-warning btn-sm reset-filters"
                    style="margin-right: 0; padding: 5px 12px;">
                    <i class="voyager-refresh"></i> Reset
                </button>
                <button type="button" class="btn btn-success btn-sm apply-filters" style="padding: 5px 12px;">
                    <i class="voyager-check"></i> Apply
                </button>
                @if (request()->is('admin/portal-complete-orders') || request()->is('admin/customer-orders') && checkUserRoles('developer'))
                    <button type="button" class="btn btn-info btn-sm" onclick="exportPortalOrdersCsv(this)"
                        style="padding: 5px 12px;">
                        <i class="voyager-download"></i> Export CSV
                    </button>
                @endif
            </div>
        </div>
    </div>
</div>

<script>
    let __urlPrefix = window.location.href.match(/admin\/([^/]+)/);
    __urlPrefix = __urlPrefix ? __urlPrefix[1] : null;
    const activeTabKeyForFilters = __urlPrefix + '_tab';

    const __customerFilter = document.getElementById('customer_filter');
    const __representativeFilter = document.getElementById('representative_filter');
    const __departmentFilter = document.getElementById('department_filter');
    const __paymentStatusFilter = document.getElementById('payment_status_filter');
    const __dateFilter = document.getElementById('date_filter');
    const __customFromDate = document.getElementById('custom_from_date');
    const __customToDate = document.getElementById('custom_to_date');
    const __customDateRangeWrap = document.getElementById('custom_date_range_wrap');

    const __refNoSearch = document.getElementById('ref_no_search');
    const __productsFilter = document.getElementById('products_filter');
    const __typeFilter = document.getElementById('type_filter');
    const __facilityFilter = document.getElementById('facility_filter');
    const __countryFilter = document.getElementById('country_filter');
    const __designerFilter = document.getElementById('designer_filter');
    const __designTypeFilter = document.getElementById('design_type_filter');
    const __additionalTagFilter = document.getElementById('additional_tag_filter');
    const __leadSourceFilter = document.getElementById('lead_source_filter');
    const __hideTestingFilter = document.getElementById('hide_testing_filter');
    const __dateCheckCreatedAtFilter = document.getElementById('date_check_created_at_filter');
    const __includeProductsInFilters = !!__productsFilter;
    const __includeFacilitiesInFilters = window.location.href.includes('portal-complete-orders');
    const __includeDesignersInFilters = __urlPrefix === 'pdfs' || __urlPrefix === 'pending-dielines' || __urlPrefix === 'productions';

    function getStoredFilterArray(key) {
        var prefix = (typeof activeTabKey !== 'undefined' && activeTabKey)
            ? activeTabKey
            : (activeTabKeyForFilters || '');
        var raw = localStorage.getItem(prefix + key);
        if (!raw) {
            return [];
        }
        try {
            var parsed = JSON.parse(raw);
            if (Array.isArray(parsed)) {
                return parsed.filter(function(value) {
                    return value !== null && value !== undefined && value !== '' && value !== 'all';
                });
            }
        } catch (e) {}
        return [];
    }

    window.getStoredFilterArray = getStoredFilterArray;

    function toggleCustomDateRange() {
        if (!__customDateRangeWrap || !__dateFilter) return;
        __customDateRangeWrap.style.display = __dateFilter.value === 'custom' ? 'block' : 'none';
        if (__dateFilter.value === 'custom') {
            updateCustomDateLimits();
        }
    }

    function updateCustomDateLimits() {
        if (!__customFromDate || !__customToDate) return;
        var today = new Date().toISOString().slice(0, 10);
        var fromVal = __customFromDate.value;
        var toVal = __customToDate.value;
        __customFromDate.setAttribute('max', toVal || today);
        __customToDate.setAttribute('min', fromVal || '');
        __customToDate.setAttribute('max', today);
    }

    function doSearchWithRefNo(value) {
        const functionName = __refNoSearch?.getAttribute('data-cFunction');
        if (typeof window[functionName] === 'function') {
            window[functionName](value);
        }
    }


    let searchWithRefNoTimeout = null;

    document.addEventListener('DOMContentLoaded', function() {

        if (__refNoSearch) {
            __refNoSearch.addEventListener('keyup', function(e) {
                const searchValue = __refNoSearch.value.trim();

                // Clear previous timer
                clearTimeout(searchWithRefNoTimeout);

                // If Enter is pressed → search immediately
                if (searchValue.length > 0) {
                    if (e.key === 'Enter') {
                        doSearchWithRefNo(searchValue);
                        return;
                    }

                    // Otherwise, wait 2 seconds after typing stops
                    if (searchValue.length > 0) {
                        searchWithRefNoTimeout = setTimeout(() => {
                            doSearchWithRefNo(searchValue);
                        }, 2000);
                    }
                }
            });
        }


        // Destroy Select2 if already initialized to avoid conflicts (Select2 requires jQuery)
        if (__customerFilter && __customerFilter.classList.contains('select2-hidden-accessible')) {
            var $customerFilter = $(__customerFilter);
            $customerFilter.select2('destroy');
        }

        // Load customers using fetch API (vanilla JS)
        var filtersDataUrl = '{{ url('admin/get/filters-data') }}';
        if (__includeProductsInFilters) {
            filtersDataUrl += (filtersDataUrl.indexOf('?') === -1 ? '?' : '&') + 'include_products=1';
        }
        if (__includeFacilitiesInFilters) {
            filtersDataUrl += (filtersDataUrl.indexOf('?') === -1 ? '?' : '&') + 'include_facilities=1';
        }
        if (__includeDesignersInFilters) {
            filtersDataUrl += (filtersDataUrl.indexOf('?') === -1 ? '?' : '&') + 'include_designers=1';
            filtersDataUrl += '&designer_role=' + encodeURIComponent(__urlPrefix === 'pending-dielines' ? 'dieline' : 'designer');
        }
        fetch(filtersDataUrl, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(function(response) {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(function(data) {
                if (data.status === 'success') {
                    // Handle Customers (only if element exists — omitted on us-customers browse)
                    if (__customerFilter) {
                        __customerFilter.innerHTML = '';

                        if (data.customers && Array.isArray(data.customers)) {
                            window.customersData = data.customers;
                            var allCustomersOption = document.createElement('option');
                            allCustomersOption.value = 'all';
                            allCustomersOption.textContent = 'All Customers';
                            __customerFilter.appendChild(allCustomersOption);

                            data.customers.forEach(function(customer) {
                                var option = document.createElement('option');
                                option.value = customer.id;
                                option.textContent = customer.company_name;
                                __customerFilter.appendChild(option);
                            });

                            __customerFilter.value = localStorage.getItem(activeTabKeyForFilters +
                                'customer_filter') ?? 'all';
                        }

                        $(__customerFilter).select2({
                            placeholder: 'All Customers',
                            allowClear: false,
                            width: '100%'
                        });
                    }

                    // Handle Representatives (only if element exists)
                    if (__representativeFilter !== null && __representativeFilter !== undefined) {
                        // Clear existing options except the default one
                        __representativeFilter.innerHTML = '';

                        // Add default option if it doesn't exist
                        var allRepOption = document.createElement('option');
                        allRepOption.value = '';
                        allRepOption.textContent = 'All Representatives';
                        __representativeFilter.appendChild(allRepOption);

                        if (data.representatives && Array.isArray(data.representatives)) {
                            // Add representative options
                            data.representatives.forEach(function(rep) {
                                var option = document.createElement('option');
                                option.value = rep.id;
                                option.textContent = rep.name;
                                __representativeFilter.appendChild(option);
                            });
                        }

                        // Set initial value to empty
                        __representativeFilter.value = localStorage.getItem(activeTabKeyForFilters +
                            'representative_filter') ?? '';

                        // Initialize Select2 for representative filter if not already initialized
                        if (!$(__representativeFilter).hasClass('select2-hidden-accessible')) {
                            $(__representativeFilter).select2({
                                placeholder: 'All Representatives',
                                allowClear: false,
                                width: '100%'
                            });
                        }
                    }

                    // Handle Products (portal-complete-orders only)
                    if (__productsFilter !== null && __productsFilter !== undefined) {
                        __productsFilter.innerHTML = '';

                        var allProductsOption = document.createElement('option');
                        allProductsOption.value = 'all';
                        allProductsOption.textContent = 'All Products';
                        __productsFilter.appendChild(allProductsOption);

                        if (data.products && Array.isArray(data.products)) {
                            data.products.forEach(function(product) {
                                var option = document.createElement('option');
                                option.value = product.id;
                                option.textContent = product.name;
                                __productsFilter.appendChild(option);
                            });
                        }

                        var savedProduct = localStorage.getItem(activeTabKeyForFilters + 'products_filter') ?? 'all';
                        try {
                            var parsedProduct = JSON.parse(savedProduct);
                            if (Array.isArray(parsedProduct)) {
                                savedProduct = parsedProduct[0] || 'all';
                            }
                        } catch (e) {}
                        __productsFilter.value = savedProduct;

                        if (!$(__productsFilter).hasClass('select2-hidden-accessible')) {
                            $(__productsFilter).select2({
                                placeholder: 'All Products',
                                allowClear: false,
                                width: '100%'
                            });
                        }
                    }

                    if (__facilityFilter !== null && __facilityFilter !== undefined) {
                        __facilityFilter.innerHTML = '';

                        var allFacilitiesOption = document.createElement('option');
                        allFacilitiesOption.value = 'all';
                        allFacilitiesOption.textContent = 'All';
                        __facilityFilter.appendChild(allFacilitiesOption);

                        if (data.facilities && Array.isArray(data.facilities)) {
                            data.facilities.forEach(function(facility) {
                                var option = document.createElement('option');
                                option.value = facility.id;
                                option.textContent = facility.name;
                                __facilityFilter.appendChild(option);
                            });
                        }

                        var nonFacilityOption = document.createElement('option');
                        nonFacilityOption.value = 'none';
                        nonFacilityOption.textContent = 'Non Facility';
                        __facilityFilter.appendChild(nonFacilityOption);

                        __facilityFilter.value = localStorage.getItem(activeTabKeyForFilters + 'facility_filter') ?? 'all';

                        if (!$(__facilityFilter).hasClass('select2-hidden-accessible')) {
                            $(__facilityFilter).select2({
                                placeholder: 'All',
                                allowClear: false,
                                width: '100%'
                            });
                        }
                    }

                    if (__countryFilter && Array.isArray(data.countries)) {
                        __countryFilter.innerHTML = '<option value="all">All Countries</option>';
                        data.countries.forEach(function(country) {
                            var option = document.createElement('option');
                            option.value = country.id;
                            option.textContent = country.name;
                            __countryFilter.appendChild(option);
                        });
                        __countryFilter.value = localStorage.getItem(
                            activeTabKeyForFilters + 'country_filter'
                        ) || 'all';
                        $(__countryFilter).select2({
                            placeholder: 'All Countries',
                            allowClear: false,
                            width: '100%'
                        });
                    }

                    if (__designerFilter !== null && __designerFilter !== undefined) {
                        __designerFilter.innerHTML = '';

                        var allDesignersOption = document.createElement('option');
                        allDesignersOption.value = 'all';
                        allDesignersOption.textContent = 'All Designers';
                        __designerFilter.appendChild(allDesignersOption);

                        if (data.designers && Array.isArray(data.designers)) {
                            data.designers.forEach(function(designer) {
                                var option = document.createElement('option');
                                option.value = designer.id;
                                option.textContent = designer.name;
                                __designerFilter.appendChild(option);
                            });
                        }

                        __designerFilter.value = localStorage.getItem(activeTabKeyForFilters +
                            'designer_filter') ?? 'all';

                        if (!$(__designerFilter).hasClass('select2-hidden-accessible')) {
                            $(__designerFilter).select2({
                                placeholder: 'All Designers',
                                allowClear: false,
                                width: '100%'
                            });
                        }
                    }

                } else if (__customerFilter) {
                    var allCustomersOption = document.createElement('option');
                    allCustomersOption.value = 'all';
                    allCustomersOption.textContent = 'All Customers';
                    __customerFilter.appendChild(allCustomersOption);
                    __customerFilter.value = 'all';

                    $(__customerFilter).select2({
                        placeholder: 'Error loading customers',
                        allowClear: false,
                        width: '100%'
                    });
                }
            })
            .catch(function(error) {
                console.error('Error loading filters data:', error);

                if (__customerFilter) {
                    var allCustomersOption = document.createElement('option');
                    allCustomersOption.value = 'all';
                    allCustomersOption.textContent = 'All Customers';
                    __customerFilter.innerHTML = '';
                    __customerFilter.appendChild(allCustomersOption);
                    __customerFilter.value = 'all';

                    $(__customerFilter).select2({
                        placeholder: 'Error loading customers',
                        allowClear: false,
                        width: '100%'
                    });
                }

                // Handle representative filter on error (only if exists)
                if (__representativeFilter !== null && __representativeFilter !== undefined) {
                    var defaultRepOption = __representativeFilter.querySelector('option[value=""]');
                    if (!defaultRepOption) {
                        var allRepOption = document.createElement('option');
                        allRepOption.value = '';
                        allRepOption.textContent = 'All Representatives';
                        __representativeFilter.appendChild(allRepOption);
                    }
                }
            });
        if (__dateFilter) {
            __dateFilter.value = localStorage.getItem(activeTabKeyForFilters + 'date_filter') ?? 'last_30_days';
        }
        if (__departmentFilter) {
            __departmentFilter.value = localStorage.getItem(activeTabKeyForFilters + 'department_filter') || 'all';
            if (!$(__departmentFilter).hasClass('select2-hidden-accessible')) {
                $(__departmentFilter).select2({
                    placeholder: 'All',
                    allowClear: false,
                    width: '100%'
                });
            }
        }
        if (__paymentStatusFilter) {
            __paymentStatusFilter.value = localStorage.getItem(
                activeTabKeyForFilters + 'payment_status_filter'
            ) || 'all';
            if (!$(__paymentStatusFilter).hasClass('select2-hidden-accessible')) {
                $(__paymentStatusFilter).select2({
                    placeholder: 'All Payment Statuses',
                    allowClear: false,
                    width: '100%'
                });
            }
        }
        if (__designTypeFilter) {
            __designTypeFilter.value = localStorage.getItem(
                activeTabKeyForFilters + 'design_type_filter'
            ) || 'all';
        }
        if (__typeFilter) {
            if (__typeFilter.classList.contains('select2-hidden-accessible')) {
                $(__typeFilter).select2('destroy');
            }
            __typeFilter.value = localStorage.getItem(
                activeTabKeyForFilters + 'type_filter'
            ) || 'all';
            $(__typeFilter).select2({
                placeholder: 'All Types',
                allowClear: false,
                width: '100%'
            });
        }
        if (__additionalTagFilter) {
            if (__additionalTagFilter.classList.contains('select2-hidden-accessible')) {
                $(__additionalTagFilter).select2('destroy');
            }
            __additionalTagFilter.value = localStorage.getItem(
                activeTabKeyForFilters + 'additional_tag_filter'
            ) || 'all';
            $(__additionalTagFilter).select2({
                placeholder: 'All Tags',
                allowClear: false,
                width: '100%'
            });
        }
        if (__leadSourceFilter) {
            if (__leadSourceFilter.classList.contains('select2-hidden-accessible')) {
                $(__leadSourceFilter).select2('destroy');
            }
            __leadSourceFilter.value = localStorage.getItem(
                activeTabKeyForFilters + 'lead_source_filter'
            ) || 'all';
            $(__leadSourceFilter).select2({
                placeholder: 'All Lead Sources',
                allowClear: false,
                width: '100%'
            });
        }
        if (__hideTestingFilter) {
            __hideTestingFilter.checked = localStorage.getItem(activeTabKeyForFilters + 'hide_testing_filter') === '1';
        }
        if (__dateCheckCreatedAtFilter) {
            __dateCheckCreatedAtFilter.checked = localStorage.getItem(activeTabKeyForFilters + 'date_check_created_at_filter') === '1';
        }

        // Restore custom date range from localStorage
        if (__customFromDate && __customToDate) {
            var savedFrom = localStorage.getItem(activeTabKeyForFilters + 'custom_from_date');
            var savedTo = localStorage.getItem(activeTabKeyForFilters + 'custom_to_date');
            var today = new Date().toISOString().slice(0, 10);
            if (savedFrom) __customFromDate.value = savedFrom;
            else __customFromDate.value = new Date(Date.now() - 30 * 86400000).toISOString().slice(0, 10);
            if (savedTo) __customToDate.value = savedTo;
            else __customToDate.value = today;
            __customFromDate.addEventListener('change', function() {
                updateCustomDateLimits();
                if (__dateFilter && __dateFilter.value === 'custom') updateFilters();
            });
            __customToDate.addEventListener('change', function() {
                updateCustomDateLimits();
                if (__dateFilter && __dateFilter.value === 'custom') updateFilters();
            });
        }
        toggleCustomDateRange();
    });

    function updateFilters() {
        localStorage.setItem(
            activeTabKeyForFilters + 'customer_filter',
            __customerFilter ? (__customerFilter.value || 'all') : 'all'
        );
        localStorage.setItem(activeTabKeyForFilters + 'representative_filter', __representativeFilter?.value || '');
        if (__departmentFilter) {
            localStorage.setItem(activeTabKeyForFilters + 'department_filter', __departmentFilter.value || 'all');
        }
        if (__paymentStatusFilter) {
            localStorage.setItem(
                activeTabKeyForFilters + 'payment_status_filter',
                __paymentStatusFilter.value || 'all'
            );
        }
        if (__productsFilter) {
            localStorage.setItem(activeTabKeyForFilters + 'products_filter', __productsFilter.value || 'all');
        }
        if (__typeFilter) {
            localStorage.setItem(activeTabKeyForFilters + 'type_filter', __typeFilter.value || 'all');
        }
        if (__facilityFilter) {
            localStorage.setItem(activeTabKeyForFilters + 'facility_filter', __facilityFilter.value || 'all');
        }
        if (__countryFilter) {
            localStorage.setItem(
                activeTabKeyForFilters + 'country_filter',
                __countryFilter.value || 'all'
            );
        }
        if (__designerFilter) {
            localStorage.setItem(activeTabKeyForFilters + 'designer_filter', __designerFilter.value || 'all');
        }
        if (__designTypeFilter) {
            localStorage.setItem(activeTabKeyForFilters + 'design_type_filter', __designTypeFilter.value || 'all');
        }
        if (__additionalTagFilter) {
            localStorage.setItem(
                activeTabKeyForFilters + 'additional_tag_filter',
                __additionalTagFilter.value || 'all'
            );
        }
        if (__leadSourceFilter) {
            localStorage.setItem(
                activeTabKeyForFilters + 'lead_source_filter',
                __leadSourceFilter.value || 'all'
            );
        }
        if (__hideTestingFilter) {
            localStorage.setItem(activeTabKeyForFilters + 'hide_testing_filter', __hideTestingFilter.checked ? '1' : '0');
        }
        if (__dateCheckCreatedAtFilter) {
            localStorage.setItem(activeTabKeyForFilters + 'date_check_created_at_filter', __dateCheckCreatedAtFilter.checked ? '1' : '0');
        }
        if (__dateFilter) {
            localStorage.setItem(activeTabKeyForFilters + 'date_filter', __dateFilter.value || 'last_30_days');
        }
        if (__dateFilter && __dateFilter.value === 'custom' && __customFromDate && __customToDate) {
            localStorage.setItem(activeTabKeyForFilters + 'custom_from_date', __customFromDate.value || '');
            localStorage.setItem(activeTabKeyForFilters + 'custom_to_date', __customToDate.value || '');
        }
        if(__refNoSearch){
            __refNoSearch.value = '';
        }
        executeFunctionsOnChange();
    }

    function executeFunctionsOnChange() {
        console.log('executeFunctionsOnChange');

        // Get references to both filter buttons
        const resetButton = document.querySelector('.reset-filters');
        const applyButton = document.querySelector('.apply-filters');

        // Store original button states
        const resetButtonOriginalState = resetButton ? {
            disabled: resetButton.disabled,
            originalText: resetButton.textContent || resetButton.innerHTML
        } : null;
        const applyButtonOriginalState = applyButton ? {
            disabled: applyButton.disabled,
            originalText: applyButton.textContent || applyButton.innerHTML
        } : null;

        // Disable both buttons before executing functions
        if (resetButton) {
            resetButton.disabled = true;
        }
        if (applyButton) {
            applyButton.disabled = true;
        }

        const __functionsToExecute = ['refreshTab', 'refreshTable'];
        const promises = [];

        __functionsToExecute.forEach(function(fn) {
            if (typeof window[fn] === 'function') {
                try {
                    const result = window[fn]();
                    // If function returns a promise, wait for it
                    if (result && typeof result.then === 'function') {
                        promises.push(result);
                    }
                } catch (error) {
                    console.error(`Error executing ${fn}:`, error);
                }
            }
        });

        // Function to re-enable buttons
        const reEnableButtons = function() {
            if (resetButton && resetButtonOriginalState) {
                resetButton.disabled = resetButtonOriginalState.disabled;
            }
            if (applyButton && applyButtonOriginalState) {
                applyButton.disabled = applyButtonOriginalState.disabled;
            }
        };

        // If no promises were returned, return a resolved promise after a short delay
        // to allow DataTable/ajax operations to start
        if (promises.length === 0) {
            // Add a small delay before re-enabling buttons
            setTimeout(function() {
                reEnableButtons();
            }, 1000);
            return Promise.resolve();
        }

        // Wait for all promises to complete, then re-enable buttons
        return Promise.all(promises)
            .then(function() {
                // Add a small delay to ensure UI updates are visible
                return new Promise(function(resolve) {
                    setTimeout(resolve, 300);
                });
            })
            .then(function() {
                reEnableButtons();
            })
            .catch(function(error) {
                console.error('Error in executeFunctionsOnChange promises:', error);
                // Re-enable buttons even on error
                reEnableButtons();
                throw error;
            });
    }




    document.addEventListener('click', function(e) {
        if (e.target.matches('.reset-filters')) {
            if (__customerFilter && __customerFilter.classList.contains('select2-hidden-accessible')) {
                var $customerFilter = $(__customerFilter);
                $customerFilter.select2('destroy');
            }
            if (__representativeFilter && __representativeFilter.classList.contains(
                    'select2-hidden-accessible')) {
                var $representativeFilter = $(__representativeFilter);
                $representativeFilter.select2('destroy');
            }
            if (__productsFilter && __productsFilter.classList.contains('select2-hidden-accessible')) {
                $(__productsFilter).select2('destroy');
            }
            if (__typeFilter && __typeFilter.classList.contains('select2-hidden-accessible')) {
                $(__typeFilter).select2('destroy');
            }
            if (__facilityFilter && __facilityFilter.classList.contains('select2-hidden-accessible')) {
                $(__facilityFilter).select2('destroy');
            }
            if (__paymentStatusFilter && __paymentStatusFilter.classList.contains('select2-hidden-accessible')) {
                $(__paymentStatusFilter).select2('destroy');
            }
            if (__countryFilter && __countryFilter.classList.contains('select2-hidden-accessible')) {
                $(__countryFilter).select2('destroy');
            }
            if (__designerFilter && __designerFilter.classList.contains('select2-hidden-accessible')) {
                $(__designerFilter).select2('destroy');
            }
            if (__additionalTagFilter && __additionalTagFilter.classList.contains('select2-hidden-accessible')) {
                $(__additionalTagFilter).select2('destroy');
            }
            if (__leadSourceFilter && __leadSourceFilter.classList.contains('select2-hidden-accessible')) {
                $(__leadSourceFilter).select2('destroy');
            }
            if (__departmentFilter && $(__departmentFilter).hasClass('select2-hidden-accessible')) {
                $(__departmentFilter).select2('destroy');
            }
            if (__customerFilter) {
                __customerFilter.value = 'all';
            }
            if (__departmentFilter) {
                __departmentFilter.value = 'all';
                localStorage.setItem(activeTabKeyForFilters + 'department_filter', 'all');
            }
            if (__representativeFilter) {
                __representativeFilter.value = '';
            }
            if (__productsFilter) {
                __productsFilter.value = 'all';
            }
            if (__typeFilter) {
                __typeFilter.value = 'all';
                localStorage.setItem(activeTabKeyForFilters + 'type_filter', 'all');
            }
            if (__facilityFilter) {
                __facilityFilter.value = 'all';
                localStorage.setItem(activeTabKeyForFilters + 'facility_filter', 'all');
            }
            if (__paymentStatusFilter) {
                __paymentStatusFilter.value = 'all';
                localStorage.setItem(activeTabKeyForFilters + 'payment_status_filter', 'all');
            }
            if (__countryFilter) {
                __countryFilter.value = 'all';
            }
            if (__designerFilter) {
                __designerFilter.value = 'all';
            }
            if (__designTypeFilter) {
                __designTypeFilter.value = 'all';
                localStorage.setItem(activeTabKeyForFilters + 'design_type_filter', 'all');
            }
            if (__additionalTagFilter) {
                __additionalTagFilter.value = 'all';
            }
            if (__leadSourceFilter) {
                __leadSourceFilter.value = 'all';
                localStorage.setItem(activeTabKeyForFilters + 'lead_source_filter', 'all');
            }
            if (__hideTestingFilter) {
                __hideTestingFilter.checked = false;
                localStorage.setItem(activeTabKeyForFilters + 'hide_testing_filter', '0');
            }
            if (__dateCheckCreatedAtFilter) {
                __dateCheckCreatedAtFilter.checked = false;
                localStorage.setItem(activeTabKeyForFilters + 'date_check_created_at_filter', '0');
            }
            if (__dateFilter) {
                __dateFilter.value = 'last_30_days';
            }
            if (__customDateRangeWrap) __customDateRangeWrap.style.display = 'none';
            if (__customFromDate && __customToDate) {
                var today = new Date().toISOString().slice(0, 10);
                __customFromDate.value = new Date(Date.now() - 30 * 86400000).toISOString().slice(0, 10);
                __customToDate.value = today;
                localStorage.removeItem(activeTabKeyForFilters + 'custom_from_date');
                localStorage.removeItem(activeTabKeyForFilters + 'custom_to_date');
            }

            if (__customerFilter) {
                $(__customerFilter).select2({
                    placeholder: 'All Customers',
                    allowClear: false,
                    width: '100%'
                });
            }
            if (__departmentFilter) {
                $(__departmentFilter).select2({
                    placeholder: 'All',
                    allowClear: false,
                    width: '100%'
                });
            }
            if (__representativeFilter) {
                $(__representativeFilter).select2({
                    placeholder: 'All Representatives',
                    allowClear: false,
                    width: '100%'
                });
            }
            if (__productsFilter) {
                $(__productsFilter).select2({
                    placeholder: 'All Products',
                    allowClear: false,
                    width: '100%'
                });
            }
            if (__typeFilter) {
                $(__typeFilter).select2({
                    placeholder: 'All Types',
                    allowClear: false,
                    width: '100%'
                });
            }
            if (__facilityFilter) {
                $(__facilityFilter).select2({
                    placeholder: 'All',
                    allowClear: false,
                    width: '100%'
                });
            }
            if (__paymentStatusFilter) {
                $(__paymentStatusFilter).select2({
                    placeholder: 'All Payment Statuses',
                    allowClear: false,
                    width: '100%'
                });
            }
            if (__countryFilter) {
                $(__countryFilter).select2({
                    placeholder: 'All Countries',
                    allowClear: false,
                    width: '100%'
                });
            }
            if (__designerFilter) {
                $(__designerFilter).select2({
                    placeholder: 'All Designers',
                    allowClear: false,
                    width: '100%'
                });
            }
            if (__additionalTagFilter) {
                $(__additionalTagFilter).select2({
                    placeholder: 'All Tags',
                    allowClear: false,
                    width: '100%'
                });
            }
            if (__leadSourceFilter) {
                $(__leadSourceFilter).select2({
                    placeholder: 'All Lead Sources',
                    allowClear: false,
                    width: '100%'
                });
            }
            updateFilters();
        }
        if (e.target.classList.contains('company_name') && __customerFilter) {
            const customer_id = e.target.dataset.id;
            if (__customerFilter.value !== customer_id) {
                if (__customerFilter.classList.contains('select2-hidden-accessible')) {
                    var $customerFilter = $(__customerFilter);
                    $customerFilter.select2('destroy');
                }
                __customerFilter.value = customer_id;
                $(__customerFilter).select2({
                    placeholder: 'All Customers',
                    allowClear: false,
                    width: '100%'
                });
            }
        }
        if (e.target.classList.contains('agent-name')) {
            const agent_id = e.target.dataset.id;
            if (__representativeFilter.value !== agent_id) {
                if (__representativeFilter.classList.contains('select2-hidden-accessible')) {
                    var $representativeFilter = $(__representativeFilter);
                    $representativeFilter.select2('destroy');
                }
                __representativeFilter.value = agent_id;
                $(__representativeFilter).select2({
                    placeholder: 'All Representatives',
                    allowClear: false,
                    width: '100%'
                });
            }
        }
        if (e.target.matches(".apply-filters")) {
            updateFilters();
        }
    });
</script>
