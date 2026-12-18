@php
    $companyId = @$order_taking->customer->company_id ?? 1;
    $businessCompany = \App\Models\BusinessCompany::find($companyId);
    $logoImagePath = @$businessCompany->logo
        ? Storage::disk('public')->url($businessCompany->logo)
        : asset('./images/newlogo.jpeg');
    $usaMemberLogoImagePath = @$businessCompany->usa_member_logo
        ? Storage::disk('public')->url($businessCompany->usa_member_logo)
        : null;
    $bbbMemberLogoImagePath = @$businessCompany->bbb_member_logo
        ? Storage::disk('public')->url($businessCompany->bbb_member_logo)
        : null;
@endphp
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ @$order_taking->order_ref ?? 'ColorWing - USA Style Quotation' }} (Version
        {{ $order_taking->version ?? 1 }})</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap');

        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8f9fa;
            color: #000000;
        }

        .print-container {
            width: 210mm;
            height: 297mm;
            padding: 8mm;
            margin: 20px auto;
            background: white;
            box-shadow: 0 0 40px rgba(0, 0, 0, 0.05);
            position: relative;
            border: 1px solid #e0e0e0;
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
        }

        @media print {
            body {
                background: white;
            }

            .print-container {
                margin: 0;
                box-shadow: none;
                padding: 8mm;
                border: none;
                width: 210mm;
                height: 297mm;
                page-break-after: avoid;
            }

            .no-print {
                display: none;
            }

            @page {
                margin: 0;
                size: A4 portrait;
                padding: 0;
            }
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
        }

        .table-header {
            background-color: #000000;
            color: #ffffff;
            font-weight: 800;
            text-transform: uppercase;
            font-size: 15px;
            letter-spacing: 0.1em;
        }

        .table-header th {
            padding: 10px 12px;
            border: 1px solid #000000;
        }

        .table-cell {
            padding: 10px 12px;
            border: 1px solid #000000;
            font-size: 15px;
        }

        .spec-label {
            font-weight: 900;
            text-transform: uppercase;
            font-size: 13px;
            color: #000;
            width: 140px;
            border-bottom: 1px solid #eee;
            padding: 2px 0;
        }

        .spec-value {
            font-weight: 600;
            font-size: 14px;
            border-bottom: 1px solid #eee;
            padding: 2px 0;
        }

        .divider {
            border-top: 4px solid #000000;
            margin: 8px 0;
        }

        [contenteditable="true"]:hover {
            background-color: #fcfcfc;
            outline: 1px dashed #ccc;
        }

        ul.disclimer-ul p {
            line-height: 1.7 !important;
            word-spacing: 4px !important;
            /* spacing between words */

        }
    </style>
</head>

<body>

    @foreach ($order_taking->order_Detail as $key => $detail)
        <div class="print-container">
            <!-- Top Section: Logo & Quote Info -->
            <div class="flex justify-between items-start mb-2 flex-shrink-0">
                <div>
                    @if ($logoImagePath)
                        <img src="{{ $logoImagePath }}" alt="Company Logo" class="h-16 w-auto object-contain mb-1"
                            style="max-width: 180px;">
                    @else
                        <img src="{{ asset('./images/newlogo.jpeg') }}" alt="ColorWing Logo"
                            class="h-16 w-auto object-contain mb-1">
                    @endif
                </div>
                <div class="text-right">
                    {{-- @if ($usaMemberLogoImagePath || $bbbMemberLogoImagePath)
                        <div class="flex justify-end items-center gap-2 mb-1">
                            @if ($usaMemberLogoImagePath)
                                <img src="{{ $usaMemberLogoImagePath }}" alt="USA Member Logo" style="width: 36px; height: auto;">
                            @endif
                            @if ($bbbMemberLogoImagePath)
                                <br>
                                <img src="{{ $bbbMemberLogoImagePath }}" alt="BBB Member Logo" style="width: 36px; height: auto;">
                            @endif
                        </div>
                    @endif --}}
                    <h2 class="text-6xl font-black text-black mb-1 italic">QUOTE</h2>
                    <div class="grid grid-cols-2 gap-x-4 text-right">
                        <div class="text-xs font-black uppercase text-gray-400">Quote #</div>
                        <div class="text-sm font-black">CL-{{ @$order_taking->order_ref."-".@$order_taking->version ?? '' }}</div>
                        <div class="text-xs font-black uppercase text-gray-400">Date</div>
                        <div class="text-sm font-black">
                            {{ $order_taking->job_date ? date('M d, Y', strtotime($order_taking->job_date)) : date('M d, Y') }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="divider"></div>

            @php
                $firstDetail = $detail;
                $jobName = $firstDetail->job_name ?? 'N/A';
                $customerName = $order_taking->customer->company_name ?? 'N/A';
                $customerEmail = $order_taking->customer->email ?? '';
                $processName = $firstDetail->category_type->name ?? 'N/A';
            @endphp
            <!-- Billing Info -->
            <div class="grid grid-cols-2 gap-3 mb-2 flex-shrink-0">
                <div>
                    <h3 class="text-sm font-black uppercase mb-1 bg-black text-white px-2 py-0.5 w-fit">Client Details
                    </h3>
                    <div class="text-xl font-black mb-0.5">{{ $customerName }}</div>
                    @if ($customerEmail)
                        <div class="text-sm font-medium leading-tight text-gray-600">
                            {{ $customerEmail }}
                        </div>
                    @endif
                </div>
                <div class="bg-gray-50 p-2 border border-gray-200">
                    <h4 class="text-xs font-black uppercase mb-1 tracking-widest text-gray-500 underline">Summary</h4>
                    <p class="text-sm italic font-bold leading-tight">
                        "Comprehensive quote for {{ $processName }}. Specifications remain consistent across all
                        tiers."
                    </p>
                </div>
            </div>

            @php
                $firstDetail = $detail;
                $noOfSkus = $firstDetail->no_of_qty ?? 1;
                $materialName = $firstDetail->material->product_name ?? 'N/A';
                $accountManager = $order_taking->sale_represent->name ?? 'N/A';
                $processName = $firstDetail->category_type->name ?? 'N/A';

                // Get finished size from dimension
                $sizeText = '';
                if ($firstDetail->dimension) {
                    $dimensionData = json_decode($firstDetail->dimension);
                    if (is_array($dimensionData) && count($dimensionData) > 0) {
                        $sizeParts = [];
                        foreach ($dimensionData as $key1 => $dt) {
                            $sizeParts[] = round($dt, 4) . '"';
                            if (count($dimensionData) - 1 > $key1) {
                                $sizeParts[] = ' x ';
                            }
                        }
                        $sizeText = implode('', $sizeParts);
                    }
                }

                $finishingData = $firstDetail->finishes_data ?? '';
                $extraFinishingData = $firstDetail->extra_finishes_data ?? '';
                $allFinishing = trim($finishingData . ($extraFinishingData ? ' + ' . $extraFinishingData : ''));
            @endphp
            <!-- Specifications Grid (Top Section) -->
            <div class="mb-2 flex-shrink-0">
                <h3 class="text-sm font-black uppercase mb-1 border-b-2 border-black w-full pb-0.5">Technical
                    Specifications</h3>
                <div class="grid  gap-x-4 gap-y-1">
                    <div class="flex justify-between items-center"><span class="spec-label">Customer:</span><span
                            class="spec-value flex-grow ml-3">{{ $customerName }}</span></div>
                    <div class="flex justify-between items-center"><span class="spec-label">Query No:</span><span
                            class="spec-value flex-grow ml-3">
                            {{ @$order_taking->order_ref }} / {{ $key + 1 }}
                            {!! payStatus($order_taking->id, 'quote') !!}
                            {!! generateTagLabelsForQuote($order_taking->tag_names) !!}
                        </span></div>
                    <div class="flex justify-between items-center"><span class="spec-label">Job Name:</span><span
                            class="spec-value flex-grow ml-3">{{ $jobName }}</span></div>
                    <div class="flex justify-between items-center"><span class="spec-label">Process:</span><span
                            class="spec-value flex-grow ml-3 font-black text-indigo-700">{{ $processName }}</span>
                    </div>
                    <div class="flex justify-between items-center"><span class="spec-label">Size:</span><span
                            class="spec-value flex-grow ml-3 font-bold">{{ $sizeText ? $sizeText . ' (Standard)' : 'N/A' }}</span>
                    </div>
                    <div class="flex justify-between items-center"><span class="spec-label">No of SKU's:</span><span
                            class="spec-value flex-grow ml-3">{{ $noOfSkus }} Variants</span></div>
                    <div class="flex justify-between items-center"><span class="spec-label">Stock:</span><span
                            class="spec-value flex-grow ml-3 font-black">{{ $materialName }}</span></div>
                    <div class="flex justify-between items-center"><span class="spec-label">Finishing:</span><span
                            class="spec-value flex-grow ml-3">{{ $allFinishing ?: 'N/A' }}</span></div>
                    <div class="flex justify-between items-center"><span class="spec-label">Shipping :</span><span
                            class="spec-value flex-grow ml-3">
                            @if (@$detail->ups_service == 5 || @$detail->ups_service == 10)
                                @php
                                    $shipmentService = \App\UpsShipmentService::find(@$detail->ups_service);
                                @endphp

                                <p>{{ @$shipmentService->service }}</p>
                            @elseif(@$detail->shipping == 'FREE SHIPPING (Your order is eligible for free shipping)')
                                <p>DAP (Delivered At Place)</p>
                            @else
                                <p>DAP (Delivered At Place)</p>
                            @endif
                        </span></div>

                    <div class="flex justify-between items-center"><span class="spec-label">{{ quoteTurnaroundTimeLabel(@$detail->ups_service) }}:</span><span
                            class="spec-value flex-grow ml-3">{{ @$detail->time }}</span></div>
                    <div class="flex justify-between items-center"><span class="spec-label">Representative:</span><span
                            class="spec-value flex-grow ml-3">{{ $accountManager }}</span></div>
                </div>
            </div>

            @php
                $firstDetail = $detail;
                $selectedTier = json_decode($firstDetail->selected_tier ?? '[1,2,3]');

                // Get quantities for each tier
                $tier1Qty = 0;
                $tier2Qty = 0;
                $tier3Qty = 0;

                if (in_array(1, $selectedTier)) {
                    $skuQty1 = json_decode($firstDetail->sku_qty1 ?? '[]');
                    $tier1Qty = is_array($skuQty1) ? array_sum($skuQty1) : 0;
                }
                if (in_array(2, $selectedTier)) {
                    $skuQty2 = json_decode($firstDetail->sku_qty2 ?? '[]');
                    $tier2Qty = is_array($skuQty2) ? array_sum($skuQty2) : 0;
                }
                if (in_array(3, $selectedTier)) {
                    $skuQty3 = json_decode($firstDetail->sku_qty3 ?? '[]');
                    $tier3Qty = is_array($skuQty3) ? array_sum($skuQty3) : 0;
                }

                // Get unit prices
                $tier1UnitPrice = $firstDetail->final_unit_price1 ?? 0;
                $tier2UnitPrice = $firstDetail->final_unit_price2 ?? 0;
                $tier3UnitPrice = $firstDetail->final_unit_price3 ?? 0;

                // Use final_price columns for total investment
                $tier1Total = $firstDetail->final_price1 ?? 0;
                $tier2Total = $firstDetail->final_price2 ?? 0;
                $tier3Total = $firstDetail->final_price3 ?? 0;

                // Format numbers
                $formatQty = function ($qty) {
                    return number_format($qty, 0, '.', ',');
                };
                $formatPrice = function ($price) {
                    return number_format($price, 3, '.', ',');
                };
                $formatTotal = function ($total) {
                    return "$ ".number_format($total, 0, '.', ',');
                };

                $costData = [];
                if (in_array(1, $selectedTier)) {
                    $costData[] = [
                        'qty' => $formatQty($tier1Qty),
                        'price' => $formatPrice($tier1UnitPrice),
                        'total' => $formatTotal($tier1Total),
                    ];
                }
                if (in_array(2, $selectedTier)) {
                    $costData[] = [
                        'qty' => $formatQty($tier2Qty),
                        'price' => $formatPrice($tier2UnitPrice),
                        'total' => $formatTotal($tier2Total),
                    ];
                }
                if (in_array(3, $selectedTier)) {
                    $costData[] = [
                        'qty' => $formatQty($tier3Qty),
                        'price' => $formatPrice($tier3UnitPrice),
                        'total' => $formatTotal($tier3Total),
                    ];
                }

                // ddWithUserId(43, $selectedTier,$tier1Qty, $tier2Qty, $tier3Qty);

            @endphp
            <!-- Pricing Tiers -->
            <table class="mb-2 flex-shrink-0">
                <thead>
{{--                    <tr>--}}
{{--                        <th colspan="{{ count($costData) + 1 }}" class="table-cell font-black bg-gray-50 uppercase text-sm text-black">Cost--}}
{{--                            Parameters</th>--}}
{{--                    </tr>--}}
                    @if (count($costData) > 1)
                        <tr class="table-header">
                            <th class="table-cell font-black bg-gray-50 uppercase text-sm text-black"></th>
                            @foreach ($costData as $key => $data)
                                <th class="table-cell font-black bg-gray-50 uppercase text-sm  text-black">
                                    Tier {{ $key + 1 }}</th>
                            @endforeach
                        </tr>
                    @endif
                </thead>
                <tbody>
                    <tr>
                        <td class="table-cell font-black bg-gray-50 uppercase text-sm">Quantity</td>
                        @foreach ($costData as $key => $data)
                            <td class="table-cell text-center font-bold italic">{{ $data['qty'] }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <td class="table-cell font-black bg-gray-50 uppercase text-sm">Unit Cost</td>
                        @foreach ($costData as $key => $data)
                            <td class="table-cell text-center font-bold italic">{{ $data['price'] }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <td class="table-cell font-black bg-gray-50 uppercase text-sm">Estimate Total
                        </td>
                        @foreach ($costData as $key => $data)
                            <td class="table-cell text-center font-bold italic">{{ $data['total'] }}</td>
                        @endforeach

                    </tr>
                </tbody>
            </table>

            <!-- Terms & Signature -->
            <div class="grid  gap-5 mt-2 flex-shrink-0">
                <div>
                    <h5 class="text-sm font-black uppercase border-b-2 border-black mb-1">Standard Terms</h5>
                    <ul class="text-xs font-bold space-y-0.5 text-gray-500 list-disc pl-4 disclimer-ul">
                        <p><b>Disclaimer:</b>
                            We want to emphasize that our estimate is comprehensive, encompassing all essential
                            operations and materials in line with industry standards. If you have any queries, please
                            don't hesitate to reach out. The estimate remains valid for 30 days from the specified date,
                            and pricing adjustments may occur after a final artwork inspection. The countdown for
                            delivery initiation starts upon design file approval and payment receipt. We value your
                            business and eagerly anticipate the opportunity to serve you in the future. Feel free to
                            contact us for any further information or clarification you may need.Any additional tariff,
                            duty, and taxes on goods at the time of arrival, if applicable, shall be paid by the
                            receiver/customer.
                        </p>

                    </ul>
                </div>
                <div class="text-right">
                    <p class="text-xs font-black uppercase mb-1 text-gray-400">Authorized Signature</p>
                    <div class="text-2xl font-black italic mb-1 tracking-tighter">
                        @if (@$audit->user_id == 1)
                            <div style=" width: 93%;font-family: Brush Script MT;">
                                {{ 'H.E' }}</div>
                        @else
                            <div style="width: 93%;font-family: Brush Script MT;">
                                {{ 'S M.' }}</div>
                        @endif
                    </div>
                    <div class="border-t-2 border-black w-40 ml-auto pt-0.5 font-black text-sm uppercase">
                        Authorized By
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</body>

</html>
