@foreach ($packingLists as $singlepacking)
    <div class="search-item packing" data-module="Packing List" data-id="{{ $singlepacking->id }}">
        <span><span>{{ @$singlepacking->ref_no }}</span>
        <span> ||&nbsp;</span> <span style="color:#0f766e;">{{ @$singlepacking->customer->company_name }}</span></span>
        <span>Packing List</span>
    </div>
@endforeach
