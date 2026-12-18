@if ($project->count() > 0)
    <div class="search-item" data-module="Project" style="font-weight: 800;width: 10px">
        <i class="voyager-boat" style="margin-right: 8px;"></i>
        Project
    </div>

    @foreach ($project as $singleproject)
        <div class="search-item project" data-module="Project" data-id="{{ $singleproject->serial }}">
            <span><span>{{ $singleproject->project_no }}</span>
                <span> ||&nbsp;</span> <span>{{ $singleproject->project_name }}</span></span>
            <span>Project</span>
        </div>
    @endforeach
@endif
@if ($query->count() > 0)
    <div class="search-item" data-module="Quote" style="font-weight: 800;width: 10px">
        <i class="voyager-boat" style="margin-right: 8px;"></i>
        Quote
    </div>

    @foreach ($query as $singlequery)
        <div class="search-item" data-module="Quote" data-id="{{ $singlequery->id }}">
            <div style="display: flex;">
                <a class="query-modal-button" href="javascript:void(0);"
                    onclick="openModalWithID({{ $singlequery->id }});" style="text-decoration: none; cursor: pointer;">
                    <p class="query-ref" style="font-weight: bold; width: 122px;margin-top: 5px">
                        {{ @$singlequery->order_ref }}
                    </p>
                </a>
                <div class="search-item quote" data-module="Quote" data-id="{{ $singlequery->id }}">
                    <span> ||&nbsp;</span> <span>{{ $singlequery->order_Detail[0]->job_name ?? '' }}</span>
                    <span> ||&nbsp;</span> <span
                        style="color:#0f766e;">{{ @$singlequery->customer->company_name }}</span>
                </div>
            </div>
            <span>
                <a target="_blank" style="margin-right: 18px; color: black;"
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
@endif
@if ($estimate->count() > 0)
    <div class="search-item" data-module="Estimate" style="font-weight: 800;width: 10px">
        <i class="voyager-boat" style="margin-right: 8px;"></i>
        Estimate
    </div>
    @foreach ($estimate as $singleestimate)
        <div class="search-item estimate" data-module="Estimate" data-id="{{ @$singleestimate->id }}">
            <span><span>{{ @$singleestimate->id }}</span>
                <span> ||&nbsp;</span> <span>{{ @$singleestimate->estimate_detail[0]->heading }}</span>
                <span> ||&nbsp;</span> <span
                    style="color:#0f766e;">{{ @$singleestimate->customer->company_name }}</span></span>
                    <span>
            <a style="
    margin-right: 18px;
    color: black;
" target="_blank"
                href="https://erp.print247.us/admin/us-customer-order-latests/calculate_price/web/{{ $singleestimate->po_num }}/edit">Calculate
                Price</a>

            <a target="_blank"
                href="https://erp.print247.us/admin/rfq-reports?type=ref&record_id={{ $singleestimate->id }}&module=2">Estimate</a></span>
        </div>
    @endforeach
@endif
@if ($invoice->count() > 0)
    <div class="search-item" data-module="Invoice" style="font-weight: 800;width: 10px">
        <i class="voyager-boat" style="margin-right: 8px;"></i>
        Invoice
    </div>
    @foreach ($invoice as $singleinvoice)
        <div class="search-item invoice" data-module="Invoice" data-id="{{ $singleinvoice->id }}">
            <span><span>{{ @$singleinvoice->id }}</span>
                <span> ||&nbsp;</span> <span>{{ @$singleinvoice->estimate_detail[0]->heading }}</span>
                <span> ||&nbsp;</span> <span
                    style="color:#0f766e;">{{ @$singleinvoice->customer->company_name }}</span></span>
            <span><a target="_blank"
                    href="https://erp.print247.us/admin/rfq-reports?type=ref&record_id={{ $singleinvoice->id }}&module=3">Invoice</a></span>
        </div>
    @endforeach
@endif
@if ($order->count() > 0)
    <div class="search-item" data-module="Order" style="font-weight: 800;width: 10px">
        <i class="voyager-boat" style="margin-right: 8px;"></i>
        Order
    </div>
    @foreach ($order as $singleorder)
        <div class="search-item order" data-module="Order" data-id="{{ $singleorder->id }}">
            <span>
                <span>{{ @$singleorder->ref_order_id }}</span>
                <span> ||&nbsp;</span> <span>{{ @$singleorder->order_takingDetail[0]->job_name }}</span>
                <span> ||&nbsp;</span> <span style="color:#0f766e;">{{ @$singleorder->customer->company_name }}</span>
                <span> ||&nbsp;</span>
                <span>{{ number_format(array_sum(json_decode($singleorder->customer_qty, true))) }}</span>
            </span>
            <span>
            <a style="
    margin-right: 18px;
    color: black;
" target="_blank"
                href="https://erp.print247.us/admin/us-customer-order-latests/calculate_price/web/{{ @$singleorder->inv_detail->invoice_main->po_num }}/edit">Calculate
                Price</a>

            <a target="_blank"
                href="https://erp.print247.us/admin/rfq-reports?type=id&record_id={{ $singleorder->id }}&module=5">Order</a></span>
        </div>
    @endforeach
@endif
@if ($paking_list->count() > 0)
    <div class="search-item" data-module="Packing List" style="font-weight: 800;width: 120px !important;">
        <i class="voyager-boat" style="margin-right: 8px;"></i>
        Packing List
    </div>
    @foreach ($paking_list as $singlepacking)
        <div class="search-item packing" data-module="Packing List" data-id="{{ $singlepacking->id }}">
            <span><span>{{ @$singlepacking->ref_no }}</span>
                <span> ||&nbsp;</span> <span
                    style="color:#0f766e;">{{ @$singlepacking->customer->company_name }}</span></span>
            <span>Packing List</span>
        </div>
    @endforeach
@endif
@if ($pdfs->count() > 0)
    <div class="search-item" data-module="Share & Approve" style="font-weight: 800;width: 155px !important;">
        <i class="voyager-boat" style="margin-right: 8px;"></i>
        Share & Approve
    </div>
    @foreach ($pdfs as $singlepdfs)
        <div class="search-item pdfs" data-module="Share & Approve" data-id="{{ $singlepdfs->serial }}">
            <span><span>{{ @$singlepdfs->serial }}</span>
                <span> ||&nbsp;</span> <span>{{ @$singlepdfs->name }}</span>
                <span> ||&nbsp;</span> <span
                    style="color:#0f766e;">{{ @$singlepdfs->customer->company_name }}</span></span>
            <span>Share & Approve</span>
        </div>
    @endforeach
@endif
<!-- Modal Structure -->
