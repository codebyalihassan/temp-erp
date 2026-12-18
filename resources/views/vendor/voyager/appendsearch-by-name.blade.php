@php
    $allMatches = $customerMatches->concat($userMatches);
    $hasResults = $allMatches->isNotEmpty();
@endphp

<style>
    .name-search-wrap {
        padding: 4px 2px 8px;
    }

    .name-search-wrap .search-history-title {
        margin-bottom: 12px;
    }

    .name-search-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 10px;
    }

    .name-search-card {
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        background: #fff;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06);
        overflow: hidden;
        cursor: pointer;
        transition: border-color 0.15s ease, box-shadow 0.15s ease, transform 0.15s ease;
    }

    .name-search-card:hover {
        border-color: #cbd5e1;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.1);
        transform: translateY(-1px);
    }

    .name-search-card.is-selected {
        border-color: #2563eb;
        box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.2);
    }

    .name-search-card__head {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 12px 14px;
        background: linear-gradient(180deg, #f8fafc 0%, #fff 100%);
    }

    .name-search-card__avatar {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #fff;
        font-size: 13px;
        font-weight: 700;
        flex-shrink: 0;
        letter-spacing: 0.02em;
    }

    .name-search-card__avatar.is-customer {
        background: #0f766e;
    }

    .name-search-card__avatar.is-user {
        background: #1d4ed8;
    }

    .name-search-card__meta {
        min-width: 0;
        flex: 1;
    }

    .name-search-card__title {
        margin: 0;
        font-size: 14px;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.3;
        word-break: break-word;
    }

    .name-search-card__subtitle {
        margin: 2px 0 0;
        font-size: 12px;
        color: #64748b;
    }

    .name-search-card__badge {
        flex-shrink: 0;
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 3px 8px;
        border-radius: 999px;
        background: #f1f5f9;
        color: #475569;
    }

    .name-search-card__badge.is-customer {
        background: #ccfbf1;
        color: #0f766e;
    }

    .name-search-card__badge.is-user {
        background: #dbeafe;
        color: #1d4ed8;
    }

    .name-search-hint-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-top: 10px;
        flex-wrap: wrap;
    }

    .name-search-hint {
        margin: 0;
        font-size: 12px;
        color: #94a3b8;
        flex: 1;
        min-width: 180px;
    }

    .name-search-modules {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .name-search-modules label {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        margin: 0;
        font-size: 12px;
        font-weight: 600;
        color: #334155;
        cursor: pointer;
        user-select: none;
        white-space: nowrap;
    }

    .name-search-modules input[type="checkbox"] {
        margin: 0;
        cursor: pointer;
    }

    .name-search-records {
        margin-top: 14px;
        display: none;
    }

    .name-search-records.is-visible {
        display: block;
    }

    .name-search-records__loading {
        padding: 16px;
        text-align: center;
        color: #64748b;
        font-size: 13px;
        border: 1px dashed #e2e8f0;
        border-radius: 10px;
        background: #f8fafc;
    }

    .name-search-records-panel {
        overflow: visible;
        padding-right: 0;
    }

    .name-search-section {
        margin-bottom: 8px;
    }

    .name-search-more-wrap {
        padding: 6px 0 10px;
        text-align: center;
    }

    .name-search-view-more {
        min-width: 160px;
    }

    .name-search-view-more.is-loading {
        opacity: 0.7;
        pointer-events: none;
    }
</style>

<div class="name-search-wrap">
    @if (!$hasResults)
        <div class="search-history-title">No customers or users found for "{{ $term }}"</div>
    @else
        <div class="search-history-title">
            @if ($allMatches->count() === 1)
                Showing results for "{{ $term }}"
            @else
                Select a match for "{{ $term }}"
            @endif
        </div>

        <div class="name-search-grid">
            @foreach ($allMatches as $match)
                @php
                    $isCustomer = $match->type === 'customer';
                    $initialParts = preg_split('/\s+/', trim($match->title));
                    $initials = '';
                    foreach (array_slice(array_filter($initialParts), 0, 2) as $part) {
                        $initials .= mb_strtoupper(mb_substr($part, 0, 1));
                    }
                @endphp

                <div class="name-search-card"
                    data-type="{{ $match->type }}"
                    data-id="{{ $match->id }}"
                    data-title="{{ $match->title }}">
                    <div class="name-search-card__head">
                        <div class="name-search-card__avatar {{ $isCustomer ? 'is-customer' : 'is-user' }}">
                            {{ $initials ?: '?' }}
                        </div>
                        <div class="name-search-card__meta">
                            <p class="name-search-card__title">{{ $match->title }}</p>
                        </div>
                        <span class="name-search-card__badge {{ $isCustomer ? 'is-customer' : 'is-user' }}">
                            {{ $isCustomer ? 'Customer' : 'Sales Rep' }}
                        </span>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="name-search-hint-row">
            <p class="name-search-hint">
                @if ($allMatches->count() === 1)
                    Loading selected modules…
                @else
                    Click a card to load selected modules.
                @endif
            </p>
            <div class="name-search-modules" id="nameSearchModules">
                <label>
                    <input type="checkbox" class="name-search-module-cb" value="quotes" checked>
                    Quote
                </label>
                <label>
                    <input type="checkbox" class="name-search-module-cb" value="invoices" checked>
                    Invoice
                </label>
                <label>
                    <input type="checkbox" class="name-search-module-cb" value="orders">
                    Order
                </label>
                <label>
                    <input type="checkbox" class="name-search-module-cb" value="packing">
                    Packing List
                </label>
            </div>
        </div>
        <div class="name-search-records" id="nameSearchRecords"></div>
    @endif
</div>

<script>
    (function() {
        var $wrap = $('.name-search-wrap');
        var $records = $wrap.find('#nameSearchRecords');
        var base = typeof baseURL !== 'undefined' ? baseURL : '';
        var selectedType = null;
        var selectedId = null;

        // Higher click time = section on top. Defaults keep Quote above Invoice.
        var moduleClickTime = {
            quotes: 2,
            invoices: 1,
            orders: 0,
            packing: 0
        };

        var moreLabels = {
            quotes: 'View More Quotes',
            invoices: 'View More Invoices',
            orders: 'View More Orders',
            packing: 'View More Packing Lists'
        };

        var listIds = {
            quotes: '#nameSearchQuotesList',
            invoices: '#nameSearchInvoicesList',
            orders: '#nameSearchOrdersList',
            packing: '#nameSearchPackingList'
        };

        function getCheckedModules() {
            var modules = [];
            $wrap.find('.name-search-module-cb:checked').each(function() {
                modules.push($(this).val());
            });
            return modules;
        }

        function loadSelectedRecords() {
            if (!selectedType || !selectedId) {
                return;
            }

            var modules = getCheckedModules();
            if (!modules.length) {
                $records
                    .addClass('is-visible')
                    .html('<div class="search-history-title">Select at least one module.</div>');
                return;
            }

            $records
                .addClass('is-visible')
                .html('<div class="name-search-records__loading">Loading selected modules…</div>');

            $.ajax({
                url: base + '/search/by-name/records',
                method: 'GET',
                data: {
                    type: selectedType,
                    id: selectedId,
                    modules: modules.join(','),
                    priority: JSON.stringify(moduleClickTime)
                },
                success: function(response) {
                    $records.html(response);
                    var $history = $('.search-history');
                    if ($history.length) {
                        $history.scrollTop(0);
                    }
                },
                error: function() {
                    $records.html(
                        '<div class="name-search-records__loading">Could not load records. Please try again.</div>'
                    );
                }
            });
        }

        $wrap.off('click.nameSearchCard').on('click.nameSearchCard', '.name-search-card', function() {
            var $card = $(this);
            selectedType = $card.data('type');
            selectedId = $card.data('id');

            $wrap.find('.name-search-card').removeClass('is-selected');
            $card.addClass('is-selected');
            loadSelectedRecords();
        });

        $wrap.off('change.nameSearchModule').on('change.nameSearchModule', '.name-search-module-cb', function() {
            var module = $(this).val();
            moduleClickTime[module] = Date.now();
            loadSelectedRecords();
        });

        $wrap.off('click.nameSearchMore').on('click.nameSearchMore', '.name-search-view-more', function(e) {
            e.preventDefault();
            e.stopPropagation();

            var $btn = $(this);
            if ($btn.hasClass('is-loading')) {
                return;
            }

            var module = $btn.data('module');
            var type = $btn.data('type');
            var id = $btn.data('id');
            var offset = $btn.data('offset');
            var $moreWrap = $btn.closest('.name-search-more-wrap');
            var $list = $records.find(listIds[module] || '#nameSearchQuotesList');

            $btn.addClass('is-loading').text('Loading…');

            $.ajax({
                url: base + '/search/by-name/more',
                method: 'GET',
                data: {
                    type: type,
                    id: id,
                    module: module,
                    offset: offset
                },
                success: function(response) {
                    var $parsed = $('<div>').append(response);
                    var $rows = $parsed.find('.js-more-rows').children();
                    var $newMore = $parsed.find('.name-search-more-wrap');

                    $list.append($rows);
                    if ($newMore.length) {
                        $moreWrap.replaceWith($newMore);
                    } else {
                        $moreWrap.remove();
                    }
                },
                error: function() {
                    $btn.removeClass('is-loading').text(moreLabels[module] || 'View More');
                }
            });
        });

        // If only one customer/user matched, auto-select and load their data
        var $cards = $wrap.find('.name-search-card');
        if ($cards.length === 1) {
            $cards.first().trigger('click');
        }
    })();
</script>
