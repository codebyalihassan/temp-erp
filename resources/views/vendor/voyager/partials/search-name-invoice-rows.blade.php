@foreach ($invoices as $singleinvoice)
    <div class="search-item invoice" data-module="Invoice" data-id="{{ $singleinvoice->id }}">
        <span>
        <span>{{ @$singleinvoice->id }}</span>
        <span> ||&nbsp;</span> <span>{{ @$singleinvoice->estimate_detail[0]->heading }}</span>
        <span> ||&nbsp;</span> <span style="color:#0f766e;">{{ @$singleinvoice->customer->company_name }}</span></span>
        <span><a target="_blank" href="https://erp.print247.us/admin/rfq-reports?type=ref&record_id={{ $singleinvoice->id }}&module=3">Invoice</a></span>
    </div>
@endforeach
