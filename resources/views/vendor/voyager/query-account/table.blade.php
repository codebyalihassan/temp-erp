@php $excludeInvoices = []; @endphp
@foreach($invoices as $invoice)
    @if(!in_array($invoice->id,$excludeInvoices))
        @php
            $isParent = $invoice->children_count;
            $hasParent = $invoice->parent;
        @endphp
        {{-- @dd($invoice,$isParent); --}}
        @if($hasParent && !in_array($tab, ['pending_odoo', 'cancelled_invoices', 'all'], true))
            @php
                $allChildren = $invoices->where("p_id",$invoice->p_id);
                $invoice = $parentInvoices->where("id",$invoice->p_id)->first();
                $isParent = $invoice ? ($invoice->children_count ?? 0) : 0;
                $hasParent = null;
            @endphp
            @if($invoice)
                @include("vendor.voyager.query-account.tr",compact("isParent","hasParent"))
            @endif
            @php
                $isParent = 0;
                $hasParent = $invoice;
            @endphp
            @foreach($allChildren as $invoice)
                @include("vendor.voyager.query-account.tr",compact("isParent","hasParent"))
            @endforeach
            @php
            $excludeInvoices = array_merge($excludeInvoices, $allChildren->pluck("id")->toArray());
            @endphp
        @else
            @include("vendor.voyager.query-account.tr",compact("isParent","hasParent"))
        @endif
    @endif
@endforeach


