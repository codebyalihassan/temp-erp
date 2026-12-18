<div class="table-responsive">
    <h4>{{ $queryDetail->usOrderdelImg->img_name }}</h4>
    <div
        style="width:100%;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px 16px;">
        <div style="display:flex;gap:40px;align-items:center;flex-wrap:wrap;">
            @foreach ($allTypes as $type)
                <label style="cursor: pointer" for="by-{{ $type }}">
                    <input type="checkbox" id="by-{{ $type }}" class="product-data-type"
                        data-id="{{ $queryDetail->id }}" data-type="{{ $type }}"
                        @if ($type == $selectedType) checked @endif onchange="updateProductHistoryData(this)">
                    {{ ucfirst($type) }}
                </label>
            @endforeach
        </div>
        <div class="product-history-tier-row" style="display:flex;align-items:center;gap:6px;margin:0;padding:0;line-height:1;flex-shrink:0;">
            <span style="font-size:9px;color:#888;font-weight:600;letter-spacing:.04em;white-space:nowrap;"
                title="With Nearest checked: sort by distance to this tier’s quantity target">Tier</span>
            <div class="product-history-tier-group" role="group" aria-label="Nearest tier target"
                style="display:inline-flex;border:1px solid #cfd8dc;border-radius:4px;overflow:hidden;background:linear-gradient(180deg,#fafbfc 0%,#f0f3f5 100%);box-shadow:inset 0 1px 0 rgba(255,255,255,.9);">
                <label
                    style="cursor:pointer;margin:0;padding:2px 10px;font-size:10px;font-weight:600;color:#37474f;border-right:1px solid #cfd8dc;display:flex;align-items:center;gap:3px;user-select:none;">
                    <input type="radio" name="product-history-tier-{{ $queryDetail->id }}" value="1"
                        class="product-history-tier-radio" checked
                        style="margin:0;width:11px;height:11px;vertical-align:middle;flex-shrink:0;">
                    T1
                </label>
                <label
                    style="cursor:pointer;margin:0;padding:2px 10px;font-size:10px;font-weight:600;color:#37474f;border-right:1px solid #cfd8dc;display:flex;align-items:center;gap:3px;user-select:none;">
                    <input type="radio" name="product-history-tier-{{ $queryDetail->id }}" value="2"
                        class="product-history-tier-radio"
                        style="margin:0;width:11px;height:11px;vertical-align:middle;flex-shrink:0;">
                    T2
                </label>
                <label
                    style="cursor:pointer;margin:0;padding:2px 10px;font-size:10px;font-weight:600;color:#37474f;display:flex;align-items:center;gap:3px;user-select:none;">
                    <input type="radio" name="product-history-tier-{{ $queryDetail->id }}" value="3"
                        class="product-history-tier-radio"
                        style="margin:0;width:11px;height:11px;vertical-align:middle;flex-shrink:0;">
                    T3
                </label>
            </div>
        </div>
    </div>
</div>
<div class="table-responsive">
    <table class="table table-bordered">
        <tr>
            @foreach (['customers', 'e-com', 'nearest', 'approved', 'sale-rep'] as $__filter)
                <th>
                    <label style="cursor: pointer; font-size: 10px;" for="check-{{ $__filter }}">
                        <input type="checkbox" id="check-{{ $__filter }}" class="product-history-customer-check"
                            onchange="handleCustomerFilterForProductHistory(this)" data-id="{{ $queryDetail->id }}">
                        {{ ucwords(str_replace('-', ' ', $__filter)) }}
                    </label>
                </th>
            @endforeach
        </tr>
    </table>
</div>

<div class="table-responsive all-data">
    <table class="table table-bordered data-table table-{{ $queryDetail->id }}" data-id="{{ $queryDetail->id }}"
        data-targets="{{ json_encode($queryDetailQty) }}" data-saleRep="{{ $currentSaleRep }}"
        data-customer="{{ $customer_id }}" data-ecom="{{ json_encode($eComUsers) }}">
        <thead>
            <tr>
                <th>Customer</th>
                <th>Quote</th>
                <th>SKU</th>
                <th>Qty</th>
                <th>Price</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @php $multipleFound = array_filter($modifiedData, function($row) { return @$row["multiple"] != ''; }); @endphp
            @foreach ($modifiedData as $_key => $row)
                <tr class='@if (!empty($row['deleted_at'])) deleted-row @endif data-version-id="{{ @$row['version_id'] }}" data-tier="{{ @$row['tier'] }}"'
                    data-qty="{{ $row['qty'] }}"
                    data-customer="{{ $row['customer_id'] }}" data-sale="{{ $row['sal_rep'] }}"
                    data-approved="{{ $row['status'] }}">
                    <td class="text-black customer-name">
                        {{ $row['customer'] }}
                        @if ($row['sal_rep_name'] && strlen($row['sal_rep_name']) > 0)
                            ({{ $row['sal_rep_name'] }})
                            @endif @if ($queryDetail->type == 10)
                                {{ $row['dimension'] }}
                            @endif
                            <br>
                            <div class="matches">
                                <span title="Material Match" class="m">{{ $row["matches"]["m"] ?? '' }}</span>
                                <span title="UV Match" class="u">{{ $row["matches"]["u"] ?? '' }}</span>
                                <span title="Finishing Match" class="f">{{ $row["matches"]["f"] ?? '' }}</span>
                                <span title="Other Finishing Match" class="o">{{ $row["matches"]["o"] ?? '' }}</span>
                                <span title="Different Finishings" class="d">{{ $row["matches"]["d"] ?? '' }}</span>
                                @if($multipleFound)
                                <span title="{{@$row["multiple"] == 'G' ? 'Gang' : 'Multiple Projects' }}" class="g">{{ @$row["multiple"] }}</span>
                                @endif
                            </div>
                    </td>
                    <td class="quote-ref"><a class="query-modal-button"
                            onclick="openModalWithID('{{ $row['id'] }}');">{{ $row['ref_order_id'] }}
                        </a>
                    </td>
                    <td class="{{ $row['skuClass'] }} no-of-sku text-black">
                        {{ $row['no_of_sku'] }}
                        @if(checkUserRoles('admin') && !empty($row['versions']) && $row['versions'] > 1)
                        <br>
                        <div class="matches">
                            <span title="{{ $row['versions'] }} Versions — click to compare"
                                class="v quote-version-diff-btn"
                                data-query-detail-id="{{ $row['query_detail_id'] }}"
                                data-tier="{{ $row['tier'] }}"
                                style="cursor:pointer;">{{ $row['versions'] }}</span>
                        </div>
                        @endif
                    </td>

                    <td class="text-black">{{ $row['qty'] }}</td>
                    <td class="text-black">{{ $row['price'] }}</td>
                    <td class="status {{ $row['status'] }}"><a target="_blank"
                            href="{{ url('admin/us-customer-order-latests/calculate_price/web/' . $row['id'] . '/edit') }}">{{ $row['status'] }}</a>
                    </td>
                </tr>
            @endforeach
        </tbody>

    </table>
</div>
