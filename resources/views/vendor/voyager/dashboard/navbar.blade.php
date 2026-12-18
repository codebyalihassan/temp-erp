<nav class="navbar navbar-default navbar-fixed-top navbar-top">
    <div class="container-fluid">
        <div class="navbar-header">
            <button class="hamburger btn-link">
                <span class="hamburger-inner"></span>
            </button>

            @section('breadcrumbs')
            <ol class="breadcrumb hidden-xs">
                @php
                $segments = array_filter(explode('/', str_replace(route('voyager.dashboard'), '', Request::url())));
                $url = route('voyager.dashboard');
                @endphp
                @if(count($segments) == 0)
                    <li class=""><i class="voyager-boat"></i> {{ __('voyager::generic.dashboard') }}</li>
                @else
                    <li class="">
                        <a href="{{ route('voyager.dashboard')}}"><i class="voyager-boat"></i> {{ __('voyager::generic.dashboard') }}</a>
                    </li>
                    @foreach ($segments as $segment)
                        @php
                        $url .= '/'.$segment;
                        @endphp
                        @if ($loop->last)
                            <li>{{ ucfirst(urldecode($segment)) }}</li>
                        @else
                            <li>
                                <a href="{{ $url }}">{{ ucfirst(urldecode($segment)) }}</a>
                            </li>
                        @endif
                    @endforeach
                @endif
            </ol>
            @show
        </div>
        <style>
            .notify_li:hover{
                background-color: #f1f1f1;
            }

            /* Browsing History Styles */
            .browsing-history-container {
                display: flex;
                align-items: center;
                gap: 8px;
                padding: 5px 10px;
                border-right: 1px solid #e0e0e0;
                margin-right: 10px;
            }
            
            @media (max-width: 760px) {
                .browsing-history-container {
                    display: none !important; /* Hide when screen width is less than 760px */
                }
            }

            .history-icon-item {
                position: relative;
                display: inline-block;
                cursor: pointer;
                padding: 5px 8px;
                border-radius: 4px;
                transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            }

            .history-icon-item:hover {
                background-color: #f1f1f1;
                transform: translateY(-2px);
            }

            .history-icon-item i {
                font-size: 18px;
                color: #555;
                transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            }

            .history-icon-item:hover i {
                color: #22A7F0;
                transform: scale(1.1);
            }

            .history-tooltip {
                position: absolute;
                top: calc(100% + 8px);
                left: 50%;
                transform: translateX(-50%) translateY(-10px) scale(0.9);
                padding: 8px 12px;
                background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
                color: #fff;
                font-size: 12px;
                white-space: nowrap;
                border-radius: 6px;
                opacity: 0;
                pointer-events: none;
                transition: all 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
                z-index: 1000;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
                min-width: 80px;
                text-align: center;
            }

            .history-tooltip::after {
                content: '';
                position: absolute;
                bottom: 100%;
                left: 50%;
                transform: translateX(-50%) scale(0.9);
                border: 6px solid transparent;
                border-bottom-color: #2c3e50;
                transition: all 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
            }

            .history-icon-item:hover .history-tooltip {
                opacity: 1;
                transform: translateX(-50%) translateY(0) scale(1);
                visibility: visible;
            }

            .history-icon-item:hover .history-tooltip::after {
                transform: translateX(-50%) scale(1);
            }

            .clear-history-btn {
                position: relative;
                display: inline-block;
                cursor: pointer;
                padding: 5px 8px;
                border-radius: 4px;
                transition: background-color 0.2s;
                color: #d9534f;
                font-size: 14px;
            }

            .clear-history-btn:hover {
                background-color: #f1f1f1;
                color: #c9302c;
            }

            .clear-history-btn i {
                font-size: 16px;
            }

            /* Pending Approvals Badge */
            .history-badge {
                position: absolute;
                top: -2px;
                right: -2px;
                background-color: #e74c3c;
                color: white;
                border-radius: 50%;
                width: 18px;
                height: 18px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 10px;
                font-weight: bold;
                border: 2px solid white;
                box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
                animation: pulse 2s infinite;
            }

            @keyframes pulse {
                0%, 100% {
                    transform: scale(1);
                    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
                }
                50% {
                    transform: scale(1.1);
                    box-shadow: 0 2px 8px rgba(231, 76, 60, 0.4);
                }
            }

            .history-icon-item.has-badge {
                position: relative;
            }

            .erp-timezone-clock {
                list-style: none;
                display: flex;
                align-items: center;
                margin-right: 8px;
                padding: 0 4px;
            }
            .erp-timezone-clock__inner {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                padding: 4px 10px;
                border-radius: 999px;
                background: #eef6ff;
                border: 1px solid #cfe3f8;
                color: #184a6b;
                line-height: 1.2;
                white-space: nowrap;
            }
            .erp-timezone-clock__label {
                font-size: 10px;
                font-weight: 700;
                letter-spacing: .04em;
                text-transform: uppercase;
                color: #1d4ed8;
            }
            .erp-timezone-clock__time {
                font-size: 12px;
                font-weight: 600;
                font-variant-numeric: tabular-nums;
            }
            @media (max-width: 767px) {
                .erp-timezone-clock__time { font-size: 11px; }
            }
        </style>
        <ul class="nav navbar-nav @if (__('voyager::generic.is_rtl') == 'true') navbar-left @else navbar-right @endif">
            <!-- Browsing History -->
            @if(!isMobileDevice())
                <li id="browsingHistoryContainer" class="browsing-history-container" style="display: none; list-style: none;">
                    <!-- History icons will be inserted here by JavaScript -->
                </li>
            @endif
            @include('vendor.voyager.includes.erp-timezone-clock')
            @if(in_array(auth()->user()->id,[18]) || checkUserRoles("it_department"))
            <li class="dropdown">
                <a href="#"  class="dropdown-toggle text-right search navbarSearch" data-toggle="dropdown" role="button"
                   aria-expanded="false"> <span
                        class="voyager-search"></span></a>
            </li>
            @endif
            <li class="dropdown " id="openNotification" style="cursor: pointer">
                <a  class="dropdown-toggle text-right" > <span
                        class="voyager-bell"></span></a>
            </li>
{{--            <li class="dropdown  notification">--}}

{{--                <a href="#" class="dropdown-toggle text-right" data-toggle="dropdown" role="button"--}}
{{--                   aria-expanded="false"> <span--}}
{{--                        class="voyager-bell"></span></a>--}}
{{--                <ul class="dropdown-menu dropdown-menu-animated" id="notificationUL" style="padding: 10px; width: 450px"></ul>--}}
{{--            </li>--}}
            <li class="dropdown profile">
                <a href="#" class="dropdown-toggle text-right" data-toggle="dropdown" role="button"
                   aria-expanded="false"><img src="{{ $user_avatar }}" class="profile-img"> <span
                        class="caret"></span></a>
                <ul class="dropdown-menu dropdown-menu-animated">
                    <li class="profile-img">
                        <img src="{{ $user_avatar }}" class="profile-img">
                        <div class="profile-body">
                            <h5>{{ Auth::user()->name }}</h5>
                            <h6>{{ Auth::user()->email }}</h6>
                        </div>
                    </li>
                    <li class="divider"></li>

                    @if(Auth::user()->hasRole("admin"))
                    <li><a style="cursor:pointer;" id="change-layout">
                            <i class="voyager-boat"></i>Change Layout
                        </a></li>
                    @endif
{{--                    <li>--}}
{{--                        <form action="{{url("admin/logout-from-other-devices")}}" method="post">--}}
{{--                            @csrf--}}
{{--                        <button style="cursor:pointer; border: none; background-color: transparent;">--}}
{{--                            <i class="voyager-boat"></i>Logout From Other Devices--}}
{{--                        </button>--}}
{{--                        </form>--}}
{{--                    </li>--}}
                    <?php $nav_items = config('voyager.dashboard.navbar_items'); ?>
                    @if(is_array($nav_items) && !empty($nav_items))
                        @foreach($nav_items as $name => $item)
                            <li {!! isset($item['classes']) && !empty($item['classes']) ? 'class="'.$item['classes'].'"' : '' !!}>
                                @if(isset($item['route']) && $item['route'] == 'voyager.logout')
                                    <form action="{{ route('voyager.logout') }}" method="POST">
                                        {{ csrf_field() }}
                                        <button type="submit" class="btn btn-danger btn-block">
                                            @if(isset($item['icon_class']) && !empty($item['icon_class']))
                                                <i class="{!! $item['icon_class'] !!}"></i>
                                            @endif
                                            {{__($name)}}
                                        </button>
                                    </form>
                                @else
                                    <a href="{{ isset($item['route']) && Route::has($item['route']) ? route($item['route']) : (isset($item['route']) ? $item['route'] : '#') }}" {!! isset($item['target_blank']) && $item['target_blank'] ? 'target="_blank"' : '' !!}>
                                        @if(isset($item['icon_class']) && !empty($item['icon_class']))
                                            <i class="{!! $item['icon_class'] !!}"></i>
                                        @endif
                                        {{__($name)}}
                                    </a>
                                @endif
                            </li>
                        @endforeach
                    @endif
                </ul>
            </li>

        </ul>
    </div>
</nav>

<script>
(function() {
    'use strict';

    const HISTORY_KEY = 'browsing_history';
    const MAX_HISTORY_ITEMS = 10;

    /**
     * Check if URL is a main index page (not edit/create/detail pages)
     */
    function isMainIndexPage(url) {
        // Remove query strings and hash
        let cleanUrl = url.split('?')[0].split('#')[0];
        
        //before /admin check remove domain name if present
        if (cleanUrl.startsWith('https://') || cleanUrl.startsWith('http://')) {
            cleanUrl = cleanUrl.substring(cleanUrl.indexOf('/admin'));
        }

        // Must start with /admin
        if (!cleanUrl.startsWith('/admin')) {
            return false;
        }

        // Dashboard is valid
        if (cleanUrl === '/admin' || cleanUrl === '/admin/') {
            return true;
        }

        // Patterns to exclude (edit, create, detail pages)
        const excludePatterns = [
            /\/create$/i,
            /\/\d+\/edit$/i,
            /\/\d+$/,
            /\/edit$/i,
            /\/show$/i,
            /\/view$/i,
            /\/\d+\/show$/i,
            /\/\d+\/view$/i,
            /\/\d+\/delete$/i,
            /\/\d+\/remove$/i
        ];

        // Check if URL matches any exclude pattern
        for (let pattern of excludePatterns) {
            if (pattern.test(cleanUrl)) {
                return false;
            }
        }

        // Check if last segment is a number (likely detail page like /admin/products/4)
        const segments = cleanUrl.split('/').filter(s => s);
        if (segments.length >= 3) {
            const lastSegment = segments[segments.length - 1];
            // If last segment is a number, it's likely a detail page
            if (/^\d+$/.test(lastSegment)) {
                return false;
            }
        }

        // Valid main index page: /admin/something (no numeric IDs, no action words)
        // Examples: /admin/customers, /admin/products, /admin/inwards
        return /^\/admin\/[^\/]+$/.test(cleanUrl);
    }

    /**
     * Get menu info for a URL - Extract directly from DOM or localStorage history
     */
    function getMenuInfo(url) {
        try {
            const urlObj = new URL(url, window.location.origin);
            const pathname = urlObj.pathname;
            
            // First, check if this URL exists in browsing history (localStorage)
            const history = getHistory();
            const existingItem = history.find(item => {
                try {
                    const itemUrl = new URL(item.url, window.location.origin);
                    return normalizeUrl(itemUrl.pathname) === normalizeUrl(pathname);
                } catch (e) {
                    return false;
                }
            });
            
            if (existingItem && existingItem.icon && existingItem.title) {
                return {
                    icon: existingItem.icon,
                    title: existingItem.title
                };
            }
            
            // Try to get from DOM (sidebar active menu item) - only if current page
            if (url === window.location.href || urlObj.pathname === window.location.pathname) {
                // Look for active menu item in sidebar - try multiple selectors
                const selectors = [
                    '#adminmenu li.active',
                    '.sidebar-menu li.active',
                    '.menu-item.active',
                    'nav li.active',
                    'li.active'
                ];
                
                let activeMenuItem = null;
                for (let selector of selectors) {
                    const found = document.querySelector(selector);
                    if (found) {
                        // Prefer the actual page item, not a parent: parent items have class "dropdown"
                        if (found.classList.contains('dropdown')) {
                            const leafActive = found.querySelector('li.active:not(.dropdown)');
                            activeMenuItem = leafActive || found;
                        } else {
                            activeMenuItem = found;
                        }
                        break;
                    }
                }
                if (activeMenuItem) {
                    // Try to find icon element
                    const iconSelectors = ['i[class*="voyager"]', 'i', '.icon'];
                    let iconElement = null;
                    for (let iconSel of iconSelectors) {
                        iconElement = activeMenuItem.querySelector(iconSel);
                        if (iconElement && iconElement.className.includes('voyager')) break;
                    }
                    
                    // Try to find title element
                    const titleElement = activeMenuItem.querySelector('span, a, .title, .menu-text') || activeMenuItem;
                    const titleText = titleElement ? titleElement.textContent.trim() : '';
                    
                    if (iconElement && titleText) {
                        const icon = iconElement.className.trim();
                        const title = titleText.replace(/\s+/g, ' ').substring(0, 50); // Limit title length
                        
                        if (icon && title) {
                            return {
                                icon: icon,
                                title: title
                            };
                        }
                    }
                }
                
                // Try breadcrumb
                const breadcrumbActive = document.querySelector('.breadcrumb li.active, ol.breadcrumb li.active');
                if (breadcrumbActive) {
                    const breadcrumbText = breadcrumbActive.textContent.trim();
                    if (breadcrumbText && breadcrumbText !== 'Dashboard' && !breadcrumbText.includes('voyager-boat')) {
                        return {
                            icon: 'voyager-documentation',
                            title: breadcrumbText
                        };
                    }
                }
                
                // Try page title
                const pageTitle = document.title;
                if (pageTitle && !pageTitle.includes('Dashboard')) {
                    const titleParts = pageTitle.split(' - ');
                    const cleanTitle = titleParts[0] || titleParts[titleParts.length - 1];
                    return {
                        icon: 'voyager-documentation',
                        title: cleanTitle.trim()
                    };
                }
            }
            
            // Fallback - extract page name from pathname
            const segments = pathname.split('/').filter(s => s);
            const pageName = segments.length > 1 ? segments[segments.length - 1] : (segments[0] || 'Dashboard');
            
            return {
                icon: 'voyager-documentation',
                title: pageName.charAt(0).toUpperCase() + pageName.slice(1).replace(/-/g, ' ')
            };
        } catch (e) {
            // Fallback if URL parsing fails
            return {
                icon: 'voyager-documentation',
                title: 'Page'
            };
        }
    }

    /**
     * Normalize URL for comparison (remove query params, hash, trailing slash)
     */
    function normalizeUrl(url) {
        try {
            const urlObj = new URL(url, window.location.origin);
            // Remove query string and hash
            let normalized = urlObj.pathname;
            // Remove trailing slash except for root
            if (normalized !== '/' && normalized.endsWith('/')) {
                normalized = normalized.slice(0, -1);
            }
            return normalized.toLowerCase();
        } catch (e) {
            // Fallback: simple string manipulation
            let normalized = url.split('?')[0].split('#')[0];
            if (normalized !== '/' && normalized.endsWith('/')) {
                normalized = normalized.slice(0, -1);
            }
            return normalized.toLowerCase();
        }
    }

    /**
     * Get browsing history from localStorage
     */
    function getHistory() {
        try {
            const history = localStorage.getItem(HISTORY_KEY);
            return history ? JSON.parse(history) : [];
        } catch (e) {
            return [];
        }
    }

    /**
     * Save browsing history to localStorage
     */
    function saveHistory(history) {
        try {
            // Remove duplicates before saving
            const uniqueHistory = [];
            const seenUrls = new Set();
            
            // Process in reverse to keep most recent if duplicates exist
            for (let i = history.length - 1; i >= 0; i--) {
                const item = history[i];
                const normalizedUrl = normalizeUrl(item.url);
                
                if (!seenUrls.has(normalizedUrl)) {
                    seenUrls.add(normalizedUrl);
                    uniqueHistory.unshift(item); // Add to beginning to maintain order
                }
            }
            
            // Keep only last MAX_HISTORY_ITEMS
            const limitedHistory = uniqueHistory.slice(-MAX_HISTORY_ITEMS);
            localStorage.setItem(HISTORY_KEY, JSON.stringify(limitedHistory));
        } catch (e) {
            console.error('Error saving history:', e);
        }
    }

    /**
     * Add current page to history
     */
    function addToHistory() {
        const currentUrl = window.location.href;
        
        if (!isMainIndexPage(currentUrl)) {
            return; // Don't add non-index pages
        }

        const history = getHistory();
        const menuInfo = getMenuInfo(currentUrl);
        const normalizedCurrentUrl = normalizeUrl(currentUrl);

        // Remove if already exists (to avoid duplicates) - compare normalized URLs
        const existingIndex = history.findIndex(item => normalizeUrl(item.url) === normalizedCurrentUrl);
        if (existingIndex !== -1) {
            history.splice(existingIndex, 1);
        }

        // Add to end
        history.push({
            url: currentUrl,
            icon: menuInfo.icon,
            title: menuInfo.title,
            timestamp: Date.now()
        });

        saveHistory(history);
        renderHistory();
    }

    /**
     * Get count type from URL
     */
    function getCountTypeFromUrl(url) {
        const normalizedUrl = normalizeUrl(url);
        
        // Define URL patterns and their corresponding types
        const countTypes = {
            'pending-approvals': '/admin/pending-approvals',
            'invoice-discounts': '/admin/invoice-discounts',
            'pending-requests': '/admin/pending-requests'
        };
        
        for (const [type, pattern] of Object.entries(countTypes)) {
            if (normalizedUrl.includes(pattern)) {
                return type;
            }
        }
        
        return null;
    }

    /**
     * Fetch count for a specific history item (generic handler)
     */
    function fetchHistoryCount(iconItem) {
        // Store the URL from the item for later use
        let itemUrl = null;
        const onclickAttr = iconItem.getAttribute('onclick');
        if (onclickAttr) {
            const match = onclickAttr.match(/window\.location\.href\s*=\s*['"]([^'"]+)['"]/);
            if (match && match[1]) {
                itemUrl = match[1];
            }
        }
        
        // If onclick is not set yet, get from the stored data
        if (!itemUrl && iconItem.dataset.url) {
            itemUrl = iconItem.dataset.url;
        }
        
        if (!itemUrl) {
            return;
        }

        // Get count type from URL
        const countType = getCountTypeFromUrl(itemUrl);
        
        // Only fetch if URL matches a supported count type
        if (!countType) {
            return;
        }

        // Make AJAX call to get count
        // fetch(`{{ url("admin/get-history-count") }}/${countType}`, {
        //     method: 'GET',
        //     headers: {
        //         'X-Requested-With': 'XMLHttpRequest',
        //         'Accept': 'application/json',
        //         'X-CSRF-TOKEN': '{{ csrf_token() }}'
        //     },
        //     credentials: 'same-origin'
        // })
        // .then(response => response.json())
        // .then(data => {
        //     // Remove existing badge if any
        //     const existingBadge = iconItem.querySelector('.history-badge');
        //     if (existingBadge) {
        //         existingBadge.remove();
        //     }

        //     // Only show badge if count is greater than 0
        //     if (data.status === 'success' && data.count > 0) {
        //         // Create and add badge
        //         const badge = document.createElement('span');
        //         badge.className = 'history-badge';
        //         badge.textContent = data.count > 99 ? '99+' : data.count;
                
        //         // Set appropriate title based on type
        //         const titles = {
        //             'pending-approvals': `pending approval${data.count !== 1 ? 's' : ''}`,
        //             'invoice-discounts': `pending discount${data.count !== 1 ? 's' : ''}`
        //         };
        //         badge.title = `${data.count} ${titles[countType] || 'pending items'}`;
                
        //         iconItem.appendChild(badge);
        //     }
        // })
        // .catch(error => {
        //     console.error('Error fetching history count:', error);
        // });
    }

    /**
     * Clear browsing history
     */
    function clearHistory() {
        if (confirm('Are you sure you want to clear all browsing history?')) {
            try {
                localStorage.removeItem(HISTORY_KEY);
                renderHistory();
            } catch (e) {
                console.error('Error clearing history:', e);
            }
        }
    }

    /**
     * Check if screen width is less than 760px
     */
    function isScreenTooSmall() {
        return window.innerWidth < 1000;
    }

    /**
     * Render history icons
     */
    function renderHistory() {
        const history = getHistory();
        const container = document.getElementById('browsingHistoryContainer');
        
        if (!container) return;

        // Hide if screen is too small
        if (isScreenTooSmall()) {
            container.style.display = 'none';
            return;
        }

        if (history.length === 0) {
            container.style.display = 'none';
            return;
        }

        container.style.display = 'flex';
        container.innerHTML = '';

        // Remove duplicates before rendering (safety check)
        const uniqueHistory = [];
        const seenUrls = new Set();
        
        // Process in reverse to keep most recent if duplicates exist
        for (let i = history.length - 1; i >= 0; i--) {
            const item = history[i];
            const normalizedUrl = normalizeUrl(item.url);
            
            if (!seenUrls.has(normalizedUrl)) {
                seenUrls.add(normalizedUrl);
                uniqueHistory.unshift(item); // Add to beginning to maintain order
            }
        }

        // Show most recent first (reverse order)
        const reversedHistory = [...uniqueHistory].reverse();

        reversedHistory.forEach(item => {
            const iconItem = document.createElement('div');
            iconItem.className = 'history-icon-item';
            iconItem.dataset.url = item.url; // Store URL in dataset for easy access
            
            // Check if this URL needs a count badge
            const countType = getCountTypeFromUrl(item.url);
            
            if (countType) {
                iconItem.classList.add('has-badge');
            }
            
            iconItem.onclick = function() {
                window.location.href = item.url;
            };

            iconItem.innerHTML = `
                <i class="${item.icon}"></i>
                <span class="history-tooltip">${item.title}</span>
            `;

            container.appendChild(iconItem);

            // If URL matches a supported count type, fetch and display count
            if (countType) {
                fetchHistoryCount(iconItem);
            }
        });

        // Add clear history button
        const clearBtn = document.createElement('div');
        clearBtn.className = 'clear-history-btn';
        clearBtn.title = 'Clear History';
        clearBtn.onclick = function(e) {
            e.stopPropagation();
            clearHistory();
        };
        clearBtn.innerHTML = '<i class="voyager-trash"></i>';
        container.appendChild(clearBtn);
    }

    /**
     * Auto-update counters for history items every 30 seconds
     */
    function autoUpdateCounters() {
        const container = document.getElementById('browsingHistoryContainer');
        if (!container) return;

        // Find all history items that have badges (items with count types)
        const historyItems = container.querySelectorAll('.history-icon-item.has-badge');
        
        historyItems.forEach(iconItem => {
            // Get the URL from dataset
            const itemUrl = iconItem.dataset.url;
            if (!itemUrl) return;

            // Get count type from URL
            const countType = getCountTypeFromUrl(itemUrl);
            if (!countType) return;

            // Fetch and update count
            fetchHistoryCount(iconItem);
        });
    }

    /**
     * Initialize history tracking
     */
    function initHistoryTracking() {
        // Render existing history first
        renderHistory();
        
        // Add current page to history on load - wait a bit for sidebar Vue component to render
        function addToHistoryDelayed() {
            // Wait a bit for sidebar Vue component to fully render
            setTimeout(() => {
                addToHistory();
                renderHistory(); // Re-render after adding to history
            }, 300); // 300ms delay for sidebar to render
        }
        
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', addToHistoryDelayed);
        } else {
            addToHistoryDelayed();
        }

        // Track navigation (for SPA-like navigation if any)
        let lastUrl = window.location.href;
        // setInterval(() => {
        //     if (window.location.href !== lastUrl) {
        //         lastUrl = window.location.href;
        //         addToHistory();
        //     }
        // }, 1000);

        // Auto-update counters every 30 seconds
        // setInterval(() => {
        //     autoUpdateCounters();
        // }, 30000); // 30 seconds

        // Handle window resize to show/hide history container
        let resizeTimeout;
        window.addEventListener('resize', function() {
            clearTimeout(resizeTimeout);
            resizeTimeout = setTimeout(function() {
                renderHistory();
            }, 250); // Debounce resize events
        });

        // Also update counters when history is rendered (initial load)
        // This is handled in renderHistory() already
    }

    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initHistoryTracking);
    } else {
        initHistoryTracking();
    }
})();
</script>
