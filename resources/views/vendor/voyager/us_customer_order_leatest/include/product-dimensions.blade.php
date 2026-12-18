@php
    $productDimensions = $order_detail->type != 5 ? json_decode(@$order_detail->dimension, true) : null;
    $productDimensions = is_array($productDimensions)
        ? array_filter($productDimensions, function ($dim) {
            return $dim !== null && $dim !== '';
        })
        : [];
@endphp
@if (count($productDimensions))
    @once
        <style>
            .product-dimension-label {
                display: flex;
                justify-content: flex-end;
                margin-top: 2px;
            }

            .product-dimension-label .pd-pill {
                display: inline-flex;
                align-items: baseline;
                gap: 6px;
                padding: 3px 12px;
                border-radius: 999px;
                background: #ffffff;
                border: 1px solid #d5dde3;
                box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08);
                color: #333333;
                font-size: 13px;
                line-height: 1.4;
                white-space: nowrap;
            }

            .product-dimension-label .pd-int {
                font-size: 15px;
                font-weight: 700;
                color: #222222;
            }

            .product-dimension-label .pd-dec {
                font-weight: 600;
                color: #555555;
            }

            .product-dimension-label .pd-sep {
                font-size: 12px;
                color: #888888;
            }

            .product-dimension-label .pd-unit {
                font-size: 10px;
                font-weight: 600;
                color: #777777;
                text-transform: uppercase;
                letter-spacing: 0.5px;
            }
        </style>
    @endonce
    <div class="product-dimension-label">
        <span class="pd-pill" title="Product dimensions (inch)">
            {{-- <i class="fa-solid fa-ruler-combined pd-icon"></i> --}}
            @foreach (array_values($productDimensions) as $dimIndex => $dim)
                @php $dimParts = explode('.', (string) $dim, 2); @endphp
                @if ($dimIndex > 0)
                    <span class="pd-sep">&times;</span>
                @endif
                <span><span class="pd-int">{{ $dimParts[0] }}</span>
                    @if (isset($dimParts[1]))
                        <span class="pd-dec">.{{ $dimParts[1] }}</span>
                    @endif
                </span>
            @endforeach
            <span class="pd-unit">in</span>
        </span>
    </div>
@endif
