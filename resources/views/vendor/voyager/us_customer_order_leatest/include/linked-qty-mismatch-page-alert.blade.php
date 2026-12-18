@php
    $pageLinkedQtyAlerts = [];
    if (!empty($showLinkedQuotes) && isset($order_taking) && $order_taking->order_Detail) {
        $detailsById = $order_taking->order_Detail->keyBy('id');
        if (isset($order_taking->kit_priced_by_id) && is_iterable($order_taking->kit_priced_by_id)) {
            foreach ($order_taking->kit_priced_by_id as $pricedId => $pricedDetail) {
                $detailsById[(int) $pricedId] = $pricedDetail;
            }
        }
        foreach ($order_taking->order_Detail as $detail) {
            foreach ($detail->getLinkedQtyMismatchAlerts($detailsById) as $alert) {
                $pageLinkedQtyAlerts[$alert['message']] = $alert['message'];
            }
        }
    }
@endphp

@if (!empty($pageLinkedQtyAlerts))
    <div class="alert alert-warning linked-qty-mismatch-page-alert"
         style="margin: 12px 20px; border: 1px solid #f0ad4e;">
        <strong style="display:block;margin-bottom:6px;">
            <i class="voyager-warning" aria-hidden="true"></i>
            Linked quantity alert (sales / pricing)
        </strong>
        <ul style="margin: 0; padding-left: 18px;">
            @foreach ($pageLinkedQtyAlerts as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
        <small style="display:block;margin-top:6px;opacity:.9;">
            Expected rule: child qty = parent qty × link count (per tier).
        </small>
    </div>
@endif
