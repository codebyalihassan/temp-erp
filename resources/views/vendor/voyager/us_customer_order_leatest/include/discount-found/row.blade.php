@if (!empty($discountFoundTiers))
    <tr class="discount-found-row">
        <td>
            <div class="col-md-12">
                <div class="row" style="align-items: center;">
                    <div class="col-md-6 col-xs-6 col-sm-6">
                        <h3 class="discount-found-label">Discount Found:</h3>
                    </div>
                    @for ($i = 1; $i <= 3; $i++)
                        <div class="col-md-2 col-xs-2 col-sm-2" style="text-align: center;">
                            @if (!empty($discountFoundTiers[$i]))
                                @php $df = $discountFoundTiers[$i]; @endphp
                                <button type="button"
                                    class="discount-found-btn"
                                    title="View discount summary — {{ $df['inv_ref'] ?? '' }}"
                                    data-invoice-id="{{ $df['invoice_id'] }}"
                                    data-inv-ref="{{ $df['inv_ref'] }}"
                                    data-invoice-total="{{ $df['invoice_total'] }}"
                                    data-shipping="{{ $df['shipping'] }}"
                                    data-tax="{{ $df['tax'] }}"
                                    data-discount="{{ $df['discount'] }}"
                                    data-total="{{ $df['total'] }}">
                                    <i class="voyager-tag"></i>
                                    <span>Discount Found</span>
                                </button>
                            @else
                                <span class="discount-found-empty">—</span>
                            @endif
                        </div>
                    @endfor
                </div>
            </div>
        </td>
    </tr>
@endif
