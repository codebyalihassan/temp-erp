@if (!empty($showLinkedQuotes))
    <div class="project-linked-quotes-pricing"
         style="width: 420px; max-width: 100%; min-width: 280px; padding: 0 20px 16px 0;">
        @include('vendor.voyager.us_customer_order_leatest.include.linked-qty-mismatch-alert')
        @include('vendor.voyager.us_customer_order_leatest.create.linked-quote-select', [
            'selectedLinkedItems' => \App\Models\UsCustomerOrderLatestDetails::linkedChildSelections($order_detail),
            'currentDetailId' => $order_detail->id,
            'currentLinkedParentId' => $order_detail->linked_query_detail_id,
            'currentLinkedParent' => $order_detail->linkedParentDetail,
            'currentQuoteRef' => $order_taking->order_ref,
            'currentProjectLabel' => 'P' . ($key11 + 1) . ' - ' . (trim((string) $order_detail->job_name) ?: 'Project line #' . $order_detail->id),
            'linkedProjectIndex' => $key11,
            'linkableQuoteGroups' => $linkableQuoteGroups ?? [],
        ])
        @include('vendor.voyager.us_customer_order_leatest.include.set-price-display')
    </div>
@endif
