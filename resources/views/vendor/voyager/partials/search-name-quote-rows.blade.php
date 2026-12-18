@foreach ($quotes as $singlequery)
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
                <span>||&nbsp;</span> <span>{{ $singlequery->order_Detail[0]->job_name ?? '' }}</span>
                <span>||&nbsp;</span> <span style="color:#0f766e;">{{ @$singlequery->customer->company_name }}</span>
            </div>
        </div>
        <span>
    <a target="_blank"
       style="margin-right: 18px; color: black;"
       href="https://erp.print247.us/admin/us-customer-order-latests/calculate_price/web/{{ $singlequery->id }}/edit">
       Calculate Price
    </a>
    <a target="_blank"
       href="https://erp.print247.us/admin/rfq-reports?type=id&record_id={{ $singlequery->id }}&module=1">
       Quote
    </a>
</span>
    </div>
@endforeach
