@php
    $detailsById = isset($order_taking) ? $order_taking->order_Detail->keyBy('id') : collect();
    if (isset($order_taking->kit_priced_by_id) && is_iterable($order_taking->kit_priced_by_id)) {
        foreach ($order_taking->kit_priced_by_id as $pricedId => $pricedDetail) {
            $detailsById[(int) $pricedId] = $pricedDetail;
        }
    }
    $kitSetPrices = $order_detail->kitSetPrices($detailsById);
    $kitChildrenMeta = [];
    $parentBaseUnits = [];
    if ($kitSetPrices) {
        $childMap = [];
        foreach ($kitSetPrices as $tier => $tierData) {
            $parentBaseUnits[$tier] = $tierData['parent_unit'];
            foreach ($tierData['children'] as $part) {
                $id = (int) $part['id'];
                if (!isset($childMap[$id])) {
                    $childMap[$id] = [
                        'id' => $id,
                        'count' => $part['count'],
                        'label' => $part['label'],
                        'units' => [],
                    ];
                }
                $childMap[$id]['units'][$tier] = $part['unit'];
            }
        }
        $kitChildrenMeta = array_values($childMap);
    }
@endphp

@if ($kitSetPrices)
    <div class="rfq-set-price" style="display: none;">
         data-parent-detail-id="{{ $order_detail->id }}"
         data-children='@json($kitChildrenMeta)'
         data-base-units='@json($parentBaseUnits)'>
        <div class="rfq-set-price__head">
            <strong>Set Price</strong>
        </div>
        <div class="rfq-set-price__tiers">
            @for ($tier = 1; $tier <= 3; $tier++)
                @php $tierData = $kitSetPrices[$tier]; @endphp
                <div class="rfq-set-price__tier" data-tier="{{ $tier }}">
                    <span class="rfq-set-price__label">T{{ $tier }}</span>
                    <span class="rfq-set-price__unit" data-role="set-unit">{{ number_format($tierData['set_unit'], 3) }}</span>
                    <span class="rfq-set-price__sep">unit</span>
                    <span class="rfq-set-price__total" data-role="set-total">{{ number_format($tierData['set_total'], 3) }}</span>
                    <span class="rfq-set-price__sep">total</span>
                </div>
            @endfor
        </div>
    </div>
@endif

@once
    <style>
        .rfq-set-price {
            margin-top: 10px;
            padding: 10px 12px;
            border: 1px solid #bbf7d0;
            border-left: 3px solid #16a34a;
            border-radius: 8px;
            background: #f0fdf4;
        }
        .rfq-set-price__head {
            display: flex;
            align-items: baseline;
            gap: 8px;
            margin-bottom: 8px;
        }
        .rfq-set-price__head strong {
            font-size: 13px;
            color: #166534;
        }
        .rfq-set-price__tiers {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .rfq-set-price__tier {
            display: flex;
            align-items: center;
            gap: 5px;
            padding: 4px 8px;
            background: #fff;
            border: 1px solid #bbf7d0;
            border-radius: 6px;
            font-size: 12px;
        }
        .rfq-set-price__label {
            font-weight: 700;
            color: #15803d;
        }
        .rfq-set-price__unit,
        .rfq-set-price__total {
            font-weight: 700;
            color: #14532d;
            font-variant-numeric: tabular-nums;
        }
        .rfq-set-price__sep {
            color: #86efac;
            font-size: 10px;
            text-transform: uppercase;
        }
        tr.set-price-row td {
            background: #f0fdf4 !important;
        }
        .set-price-row .set-price-input {
            font-weight: 700;
            color: #14532d;
            background: #fff;
            border: 1px solid #86efac;
        }
    </style>
@endonce
