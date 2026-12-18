@foreach ($orders as $singleorder)
    <div class="search-item order" data-module="Order" data-id="{{ $singleorder->id }}">
        <span><span>{{ @$singleorder->ref_order_id }}</span>
        <span> ||&nbsp;</span> <span>{{ @$singleorder->order_takingDetail[0]->job_name }}</span>
        <span> ||&nbsp;</span> <span style="color:#0f766e;">{{ @$singleorder->customer->company_name }}</span>
        <span> ||&nbsp;</span> <span>{{ number_format(array_sum(json_decode($singleorder->customer_qty, true))) }}</span></span>
        <span>
            <a style="margin-right: 18px; color: black;" target="_blank"
                href="https://erp.print247.us/admin/us-customer-order-latests/calculate_price/web/{{ @$singleorder->inv_detail->invoice_main->po_num }}/edit">Calculate Price</a>
            <a target="_blank"
                href="https://erp.print247.us/admin/rfq-reports?type=id&record_id={{ $singleorder->id }}&module=5">Order</a>
        </span>
    </div>
@endforeach
