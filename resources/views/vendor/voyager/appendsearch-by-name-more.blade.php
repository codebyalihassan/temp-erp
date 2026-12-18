@if ($module === 'quotes')
    <div class="js-more-rows">
        @include('vendor.voyager.partials.search-name-quote-rows', ['quotes' => $quotes])
    </div>
    @if ($hasMore)
        <div class="name-search-more-wrap" id="nameSearchQuotesMore">
            <button type="button" class="btn btn-default btn-sm name-search-view-more"
                data-module="quotes" data-type="{{ $type }}" data-id="{{ $id }}"
                data-offset="{{ $nextOffset }}">
                View More Quotes
            </button>
        </div>
    @endif
@elseif ($module === 'invoices')
    <div class="js-more-rows">
        @include('vendor.voyager.partials.search-name-invoice-rows', ['invoices' => $invoices])
    </div>
    @if ($hasMore)
        <div class="name-search-more-wrap" id="nameSearchInvoicesMore">
            <button type="button" class="btn btn-default btn-sm name-search-view-more"
                data-module="invoices" data-type="{{ $type }}" data-id="{{ $id }}"
                data-offset="{{ $nextOffset }}">
                View More Invoices
            </button>
        </div>
    @endif
@elseif ($module === 'orders')
    <div class="js-more-rows">
        @include('vendor.voyager.partials.search-name-order-rows', ['orders' => $orders])
    </div>
    @if ($hasMore)
        <div class="name-search-more-wrap" id="nameSearchOrdersMore">
            <button type="button" class="btn btn-default btn-sm name-search-view-more"
                data-module="orders" data-type="{{ $type }}" data-id="{{ $id }}"
                data-offset="{{ $nextOffset }}">
                View More Orders
            </button>
        </div>
    @endif
@elseif ($module === 'packing')
    <div class="js-more-rows">
        @include('vendor.voyager.partials.search-name-packing-rows', ['packingLists' => $packingLists])
    </div>
    @if ($hasMore)
        <div class="name-search-more-wrap" id="nameSearchPackingMore">
            <button type="button" class="btn btn-default btn-sm name-search-view-more"
                data-module="packing" data-type="{{ $type }}" data-id="{{ $id }}"
                data-offset="{{ $nextOffset }}">
                View More Packing Lists
            </button>
        </div>
    @endif
@endif
