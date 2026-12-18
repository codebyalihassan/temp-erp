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
    $kitShortFormulas = [];
    if ($kitSetPrices) {
        $childMap = [];
        foreach ($kitSetPrices as $tier => $tierData) {
            $parentBaseUnits[$tier] = $tierData['parent_unit'];
            $bits = [number_format($tierData['parent_unit'], 3, '.', '')];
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
                $bits[] = number_format($part['unit'], 3, '.', '') . '*' . $part['count'];
            }
            $kitShortFormulas[$tier] = implode(' + ', $bits);
        }
        $kitChildrenMeta = array_values($childMap);
    }
@endphp
@if ($kitSetPrices)
    <tr class="set-price-row hide-on-collapse"
        data-parent-detail-id="{{ $order_detail->id }}"
        data-children='@json($kitChildrenMeta)'
        data-base-units='@json($parentBaseUnits)'>
        <td>
            <div class="col-md-12">
                <div class="row">
                    <div class="col-md-6 col-xs-6 col-sm-6">
                        <h3 style="display: flex; justify-content: end; align-items: center; font-size: 20px; color: #166534;">
                            Set Price:
                        </h3>
                    </div>
                    @for ($tier = 1; $tier <= 3; $tier++)
                        <div class="col-md-2 col-xs-2 col-sm-2">
                            <input type="text"
                                   class="form-control set-price-input set-price-unit-{{ $tier }}"
                                   data-tier="{{ $tier }}"
                                   data-role="set-unit"
                                   value="{{ number_format($kitSetPrices[$tier]['set_unit'], 3, '.', '') }}"
                                   readonly
                                   tabindex="-1"
                                   style="background-color: #e8f5e9 !important; cursor: default; pointer-events: none;">
                            <small class="set-price-short-formula text-muted"
                                   data-role="set-formula"
                                   data-tier="{{ $tier }}"
                                   style="display:block;margin-top:3px;font-size:11px;color:#3f6212;">
                                {{ $kitShortFormulas[$tier] ?? '' }}
                            </small>
                            <small class="text-muted" style="display:block;margin-top:2px;">
                                Total:
                                <strong class="set-price-total-{{ $tier }}" data-role="set-total">
                                    {{ number_format($kitSetPrices[$tier]['set_total'], 3, '.', '') }}
                                </strong>
                            </small>
                        </div>
                    @endfor
                </div>
            </div>
        </td>
    </tr>
@endif
