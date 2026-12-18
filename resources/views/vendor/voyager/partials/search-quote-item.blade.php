<div class="search-item" data-module="Quote" data-id="{{ $singlequery->id }}">
    <div style="display: flex;">
        <a class="query-modal-button" href="javascript:void(0);"
           onclick="openModalWithID({{ $singlequery->id }});"
           style="text-decoration: none; cursor: pointer;">
            <p class="query-ref" style="font-weight: bold; width: 122px;margin-top: 5px">
                {{ @$singlequery->order_ref }}
            </p>
        </a>
        <div class="search-item quote" data-module="Quote" data-id="{{ $singlequery->id }}">
            || {{ $singlequery->order_Detail[0]->job_name ?? '' }}
            || {{ @$singlequery->customer->company_name }}
            @if (!empty($singlequery->sale_represent->name))
                || {{ $singlequery->sale_represent->name }}
            @endif
        </div>
    </div>
    <span>
        <a target="_blank"
           style="margin-right: 18px; color: black;"
           href="{{ url('/admin/us-customer-order-latests/calculate_price/web/' . $singlequery->id . '/edit') }}">
           Calculate Price
        </a>
        <a target="_blank"
           href="{{ url('/admin/rfq-reports?type=id&record_id=' . $singlequery->id . '&module=1') }}">
           Quote
        </a>
    </span>
</div>
