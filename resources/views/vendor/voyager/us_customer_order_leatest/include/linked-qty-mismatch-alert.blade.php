@php
    $detailsById = isset($order_taking) ? $order_taking->order_Detail->keyBy('id') : collect();
    if (isset($order_taking->kit_priced_by_id) && is_iterable($order_taking->kit_priced_by_id)) {
        foreach ($order_taking->kit_priced_by_id as $pricedId => $pricedDetail) {
            $detailsById[(int) $pricedId] = $pricedDetail;
        }
    }
    $linkedQtyMismatchAlerts = $order_detail->getLinkedQtyMismatchAlerts($detailsById);
@endphp

<div class="linked-qty-mismatch-alert"
     data-detail-id="{{ $order_detail->id }}"
     @if ($linkedQtyMismatchAlerts) style="margin: 0 0 12px;" @else style="display:none;margin:0 0 12px;" @endif>
    @if ($linkedQtyMismatchAlerts)
        <div class="alert alert-warning" style="margin-bottom: 0; border: 1px solid #f0ad4e;">
            <strong style="display:block;margin-bottom:6px;">
                <i class="voyager-warning" aria-hidden="true"></i>
                Linked quantity alert
            </strong>
            <ul style="margin: 0; padding-left: 18px;">
                @foreach ($linkedQtyMismatchAlerts as $alert)
                    <li>{{ $alert['message'] }}</li>
                @endforeach
            </ul>
            <small style="display:block;margin-top:6px;opacity:.9;">
                Expected rule: child qty = parent qty × link count (per tier). Please align quantities for sales and pricing.
            </small>
        </div>
    @endif
</div>
