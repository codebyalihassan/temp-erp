@php
    /**
     * Build once per query: [order_detail_id][tier 1-3] => summary payload for modal.
     * Approved invoice discounts only (status = 2). Invoice canceled/approved status ignored.
     */
    if (!isset($discountFoundByDetailTier) || !is_array($discountFoundByDetailTier)) {
        $discountFoundByDetailTier = [];

        try {
            $queryIdForDiscount = @$order_taking->id;
            if ($queryIdForDiscount) {
                $discountInvoices = \App\Models\Invoice::query()
                    ->with([
                        'invoiceDiscounts' => function ($q) {
                            $q->where('status', 2)->orderByDesc('id');
                        },
                        'estimate_detail',
                    ])
                    ->where('po_num', $queryIdForDiscount)
                    ->whereHas('invoiceDiscounts', function ($q) {
                        $q->where('status', 2);
                    })
                    ->orderByDesc('id')
                    ->get();

                foreach ($discountInvoices as $discountInvoice) {
                    $approvedDiscount = $discountInvoice->invoiceDiscounts->first();
                    if (!$approvedDiscount) {
                        continue;
                    }

                    $subTotal = (float) ($discountInvoice->sub_total ?? 0);
                    $shipping = (float) ($discountInvoice->shipping ?? 0);
                    $tax = (float) ($discountInvoice->tax ?? 0);
                    $discountAmount = (float) ($approvedDiscount->discount_amount ?? $discountInvoice->discount_amount ?? 0);
                    $preDiscountTotal = (float) ($approvedDiscount->total ?? ($subTotal + $tax + $shipping));
                    $finalTotal = (float) ($approvedDiscount->remaining ?? max(0, $preDiscountTotal - $discountAmount));

                    $summary = [
                        'invoice_id' => $discountInvoice->id,
                        'inv_ref' => $discountInvoice->inv_ref,
                        'invoice_total' => round($subTotal, 2),
                        'shipping' => round($shipping, 2),
                        'tax' => round($tax, 2),
                        'discount' => round($discountAmount, 2),
                        'total' => round($finalTotal, 2),
                        'status' => (int) ($discountInvoice->status ?? 0),
                    ];

                    foreach ($discountInvoice->estimate_detail as $line) {
                        $detailId = $line->query_detail_id ?? null;
                        if (!$detailId) {
                            $json = json_decode($line->json, true);
                            $detailId = is_array($json) ? ($json['id'] ?? null) : null;
                        }
                        if (!$detailId) {
                            continue;
                        }

                        $tier = (int) ($line->selectedtier ?? 0);
                        if ($tier < 1 || $tier > 3) {
                            continue;
                        }

                        // Keep first (latest invoice) per detail+tier
                        if (!isset($discountFoundByDetailTier[$detailId][$tier])) {
                            $discountFoundByDetailTier[$detailId][$tier] = $summary;
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            $discountFoundByDetailTier = [];
        }

        // Persist across sibling includes / later projects in the same render
        view()->share('discountFoundByDetailTier', $discountFoundByDetailTier);
    }

    $discountFoundTiers = $discountFoundByDetailTier[@$order_detail->id] ?? [];
@endphp

@include('vendor.voyager.us_customer_order_leatest.include.discount-found.row', [
    'discountFoundTiers' => $discountFoundTiers,
])

@if (!empty($discountFoundByDetailTier))
    @include('vendor.voyager.us_customer_order_leatest.include.discount-found.assets')
@endif
