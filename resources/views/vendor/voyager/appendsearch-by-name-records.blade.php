@php
    $empty = true;
@endphp

<div class="name-search-records-panel">
    @foreach ($moduleOrder as $moduleKey)
        @if ($moduleKey === 'quotes')
            @php $empty = false; @endphp
            <div class="name-search-section" id="nameSearchQuotesSection" data-module-key="quotes">
                <div class="search-item" data-module="Quote" style="font-weight: 800;width: 10px">
                    <i class="voyager-boat" style="margin-right: 8px;"></i>
                    Quote
                </div>

                <div class="name-search-list" id="nameSearchQuotesList">
                    @if ($quotes->count() > 0)
                        @include('vendor.voyager.partials.search-name-quote-rows', ['quotes' => $quotes])
                    @else
                        <div class="search-history-title" style="font-weight:400;margin:4px 0;">No quotes found</div>
                    @endif
                </div>

                @if ($hasMoreQuotes)
                    <div class="name-search-more-wrap" id="nameSearchQuotesMore">
                        <button type="button" class="btn btn-default btn-sm name-search-view-more"
                            data-module="quotes" data-type="{{ $type }}" data-id="{{ $id }}"
                            data-offset="{{ $quotes->count() }}">
                            View More Quotes
                        </button>
                    </div>
                @endif
            </div>
        @elseif ($moduleKey === 'invoices')
            @php $empty = false; @endphp
            <div class="name-search-section" id="nameSearchInvoicesSection" data-module-key="invoices">
                <div class="search-item" data-module="Invoice" style="font-weight: 800;width: 10px">
                    <i class="voyager-boat" style="margin-right: 8px;"></i>
                    Invoice
                </div>

                <div class="name-search-list" id="nameSearchInvoicesList">
                    @if ($invoices->count() > 0)
                        @include('vendor.voyager.partials.search-name-invoice-rows', ['invoices' => $invoices])
                    @else
                        <div class="search-history-title" style="font-weight:400;margin:4px 0;">No invoices found</div>
                    @endif
                </div>

                @if ($hasMoreInvoices)
                    <div class="name-search-more-wrap" id="nameSearchInvoicesMore">
                        <button type="button" class="btn btn-default btn-sm name-search-view-more"
                            data-module="invoices" data-type="{{ $type }}" data-id="{{ $id }}"
                            data-offset="{{ $invoices->count() }}">
                            View More Invoices
                        </button>
                    </div>
                @endif
            </div>
        @elseif ($moduleKey === 'orders')
            @php $empty = false; @endphp
            <div class="name-search-section" id="nameSearchOrdersSection" data-module-key="orders">
                <div class="search-item" data-module="Order" style="font-weight: 800;width: 10px">
                    <i class="voyager-boat" style="margin-right: 8px;"></i>
                    Order
                </div>

                <div class="name-search-list" id="nameSearchOrdersList">
                    @if ($orders->count() > 0)
                        @include('vendor.voyager.partials.search-name-order-rows', ['orders' => $orders])
                    @else
                        <div class="search-history-title" style="font-weight:400;margin:4px 0;">No orders found</div>
                    @endif
                </div>

                @if ($hasMoreOrders)
                    <div class="name-search-more-wrap" id="nameSearchOrdersMore">
                        <button type="button" class="btn btn-default btn-sm name-search-view-more"
                            data-module="orders" data-type="{{ $type }}" data-id="{{ $id }}"
                            data-offset="{{ $orders->count() }}">
                            View More Orders
                        </button>
                    </div>
                @endif
            </div>
        @elseif ($moduleKey === 'packing')
            @php $empty = false; @endphp
            <div class="name-search-section" id="nameSearchPackingSection" data-module-key="packing">
                <div class="search-item" data-module="Packing List" style="font-weight: 800;width: 120px !important;">
                    <i class="voyager-boat" style="margin-right: 8px;"></i>
                    Packing List
                </div>

                <div class="name-search-list" id="nameSearchPackingList">
                    @if ($packingLists->count() > 0)
                        @include('vendor.voyager.partials.search-name-packing-rows', ['packingLists' => $packingLists])
                    @else
                        <div class="search-history-title" style="font-weight:400;margin:4px 0;">No packing lists found</div>
                    @endif
                </div>

                @if ($hasMorePacking)
                    <div class="name-search-more-wrap" id="nameSearchPackingMore">
                        <button type="button" class="btn btn-default btn-sm name-search-view-more"
                            data-module="packing" data-type="{{ $type }}" data-id="{{ $id }}"
                            data-offset="{{ $packingLists->count() }}">
                            View More Packing Lists
                        </button>
                    </div>
                @endif
            </div>
        @endif
    @endforeach

    @if ($empty)
        <div class="search-history-title">No modules selected for {{ $title }}</div>
    @endif
</div>
