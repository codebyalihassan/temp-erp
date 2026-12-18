@php
$user = Auth::user();
    $usQueryToQuotationURL =
        strpos(request()->url(), 'us-query-to-quotation') !== false ||
        (strpos(request()->url(), 'us-customer-order-latests') !== false &&
            strpos(request()->url(), 'quote') !== false);

            $marginTop = $user ? "-100px" : "-50px";
 $returnButtonShow = $usQueryToQuotationURL && @$_REQUEST["type"] !== "report"; @endphp
@if ($usQueryToQuotationURL)
    <link rel="stylesheet" href="{{ voyager_asset('css/app.css') }}">
    <script type="text/javascript" src="{{ voyager_asset('js/app.js') }}"></script>
    <div class="col-md-12 as" style="margin-top:{{$marginTop}}">
        @if ($user && $returnButtonShow)
            <h1 class="page-title" id="page-title1">
                <a href="/admin/us-customer-order-latests" id="butn" class="btn btn-warning customBtn">
                    <span class="voyager-list"></span>&nbsp;
                    {{ __('voyager::generic.return_to_list') }}
                </a>
            </h1>
        @endif
        <button class="btn btn-success" id="butna1" onclick="window.print()">Print</button>
        @if(checkUserRoles("developer"))
        <button class="btn btn-primary" id="downloadBtn" data-toggle="modal" data-target="#downloadModal">Download</button>
        @endif
    </div>
@endif


@php
$companyId = @$order_taking->customer->company_id ?? 1;
$businessCompany = \App\Models\BusinessCompany::find($companyId);
$logoImagePath = @$businessCompany->logo ? Storage::disk('public')->url($businessCompany->logo) : null;
$usaMemberLogoImagePath = @$businessCompany->usa_member_logo ? Storage::disk('public')->url($businessCompany->usa_member_logo) : null;
$bbbMemberLogoImagePath = @$businessCompany->bbb_member_logo ? Storage::disk('public')->url($businessCompany->bbb_member_logo) : null;
@endphp
<head>
    <title>{{ @$order_taking->order_ref }} (Version {{ $order_taking->version }})</title>
</head>


    @if (@$_REQUEST['iframe'] == 1)

<style>

        img {
            width: 110px !important;
        }

        h2 {
            margin-left: 85px !important;
        }

        h1 {
            font-size: 80px !important;
            margin-left: -68px !important;
        }

        .headlink {
            width: 10px !important;
        }
        </style>

    @endif


<style>
    * {
        /*padding: 0px;*/
        margin: 0px;
        box-sizing: border-box;

    }

    .form {
        width: 235mm;
        margin: auto;
        height: 297mm;
        color: black;
    }

    .headlink {
        display: flex;
        justify-content: space-between;

    }

    .header h1 {
        transform: rotate(-90deg);
        float: left;
        margin-top: -671px;
        margin-left: -147px;
        font-size: 130px;


    }

    .para {
        margin-left: 37px;
        text-align: justify;
        font-size: larger;
        color: #000000;

    }

    .line {
        border-bottom: 1px solid black;
        width: 80%;
        font-weight: bold;
        margin-top: 15px;

    }

    .info {
        display: flex;
        font-size: larger;
        line-height: 8px
    }

    .paras p {
        padding-left: 10px;
        padding-top: 10px;
    }

    .tables {
        width: 670px;
        margin-top: 15px;
        margin-left: 67px;
        font-size: larger;
        font-weight: bold;

    }

    .line-a {
        display: flex;
        width: 636px;
        justify-content: space-between;
        margin-top: 15px;
    }

    @media print {
        body {
            width: 210mm;
            /*margin-top: -20px;*/
        }

        @page :blank {
            display: none;
        }
    }

    td,
    th {
        padding: 3px;
    }

    .pay-status {
        padding: 6px 10px;
        margin: 0px 0px 4px 5px;
        line-height: 1;
        font-size: 12px;
        border-radius: 10px;
        color: white;
    }

    .pay-status.paid {
        background-color: #28a745;
    }

    .pay-status.partially-paid {
        background-color: #ffc107;
    }

    /* Modal Styles */
    .modal-header {
        background-color: #f8f9fa;
        border-bottom: 1px solid #dee2e6;
    }

    .modal-body {
        padding: 20px;
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .modal-body .row {
        display: flex;
        gap: 20px;
    }

    .service-section, .download-section, .quote-summary-section {
        flex: 1;
        padding: 15px;
        border: 1px solid #dee2e6;
        border-radius: 5px;
    }

    .quote-summary-section {
        background-color: #f8f9fa;
        margin-bottom: 20px;
    }

    .summary-content p {
        margin-bottom: 8px;
        font-size: 14px;
        line-height: 1.4;
    }

    .summary-content strong {
        color: #495057;
        font-weight: 600;
    }

    .service-section h5, .download-section h5 {
        margin-bottom: 15px;
        color: #495057;
        font-weight: 600;
    }

    .price-options {
        margin-top: 15px;
        padding: 15px;
        background-color: #f8f9fa;
        border-radius: 5px;
        border: 1px solid #dee2e6;
    }

    .price-options h6 {
        margin-bottom: 10px;
        color: #495057;
        font-weight: 600;
    }

    .form-check {
        margin-bottom: 10px;
    }

    .form-check-input {
        margin-right: 8px;
    }

    .form-check-label {
        font-weight: 500;
    }

    .tier-options {
        margin-top: 15px;
        padding-left: 20px;
        border-left: 3px solid #007bff;
        background-color: #f8f9fa;
        padding: 10px;
        border-radius: 3px;
    }

    .tier-options.hidden {
        display: none;
    }

    .btn-send {
        background-color: #28a745;
        border-color: #28a745;
        color: white;
        padding: 10px 30px;
        font-weight: 600;
    }

    .btn-send:hover {
        background-color: #218838;
        border-color: #1e7e34;
    }

    /* Responsive design for smaller screens */
    @media (max-width: 768px) {
        .modal-body {
            flex-direction: column;
        }

        .service-section, .download-section {
            margin-bottom: 15px;
        }
    }
    span.quote-tag-label{
        font-size: 12px;
        font-weight: bold;
        color: white;
        padding: 2px 6px;
        border-radius: 4px;
        margin-left: 5px;
    }
</style>
@if($user && checkUserRoles("developer"))
<!-- Download Modal -->
<div class="modal fade" id="downloadModal" tabindex="-1" role="dialog" aria-labelledby="downloadModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="downloadModalLabel">Download Quote</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <!-- Service Selection Section -->
                    <div class="service-section">
                        <h5>Select Service (Select One or More)</h5>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="services[]" id="whatsapp" value="whatsapp">
                            <label class="form-check-label" for="whatsapp">
                                WhatsApp
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="services[]" id="zoho" value="zoho">
                            <label class="form-check-label" for="zoho">
                                Zoho Cliq
                            </label>
                        </div>
                    </div>

                    <!-- Download Settings Section -->
                    <div class="download-section">
                        <h5>Download Settings</h5>

                    <!-- Price Options Section -->
                    <div class="price-options">
                        <h6>Price Options</h6>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="priceOption" id="priceWithTotal" value="withTotal" checked>
                            <label class="form-check-label" for="priceWithTotal">
                                With Total
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="priceOption" id="priceWithoutTotal" value="withoutTotal">
                            <label class="form-check-label" for="priceWithoutTotal">
                                Without Total
                            </label>
                        </div>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="downloadType" id="pdf" value="pdf">
                        <label class="form-check-label" for="pdf">
                            PDF
                        </label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="downloadType" id="text" value="text">
                        <label class="form-check-label" for="text">
                            Text
                        </label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="downloadType" id="both" value="both">
                        <label class="form-check-label" for="both">
                            Both
                        </label>
                    </div>


                    <div class="tier-options hidden" id="tierOptions">
                        <h6>Select Tier for Download:</h6>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="tier" id="tier1" value="tier1">
                            <label class="form-check-label" for="tier1">
                                Tier 1
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="tier" id="tier2" value="tier2">
                            <label class="form-check-label" for="tier2">
                                Tier 2
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="tier" id="tier3" value="tier3">
                            <label class="form-check-label" for="tier3">
                                Tier 3
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="tier" id="allTiers" value="all">
                            <label class="form-check-label" for="allTiers">
                                All
                            </label>
                        </div>
                    </div>
                </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-send" id="sendBtn">Send</button>
            </div>
        </div>
    </div>
</div>
@endif

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Show/hide tier options based on download type selection
    const downloadTypeRadios = document.querySelectorAll('input[name="downloadType"]');
    const tierOptions = document.getElementById('tierOptions');

    downloadTypeRadios.forEach(radio => {
        radio.addEventListener('change', function() {
            if (this.value === 'text' || this.value === 'both') {
                tierOptions.classList.remove('hidden');
            } else {
                tierOptions.classList.add('hidden');
            }
        });
    });

    // Handle send button click
    document.getElementById('sendBtn').addEventListener('click', function() {
        const selectedServices = document.querySelectorAll('input[name="services[]"]:checked');
        const selectedDownloadType = document.querySelector('input[name="downloadType"]:checked');
        const selectedPriceOption = document.querySelector('input[name="priceOption"]:checked');
        const selectedTier = document.querySelector('input[name="tier"]:checked');

        // Validation
        if (selectedServices.length === 0) {
            toastr.error('Please select at least one service (WhatsApp or Zoho Cliq)');
            return;
        }

        if (!selectedDownloadType) {
            toastr.error('Please select a download type (PDF, Text, or Both)');
            return;
        }

        if (!selectedPriceOption) {
            toastr.error('Please select a price option (With Total or Without Total)');
            return;
        }

        if ((selectedDownloadType.value === 'text' || selectedDownloadType.value === 'both') && !selectedTier) {
            toastr.error('Please select a tier for download');
            return;
        }

        // Prepare data for sending
        const serviceValues = Array.from(selectedServices).map(service => service.value);
        const downloadData = {
            services: serviceValues,
            downloadType: selectedDownloadType.value,
            priceOption: selectedPriceOption.value,
            tier: (selectedDownloadType.value === 'text' || selectedDownloadType.value === 'both') ? selectedTier.value : null,
            _token: '{{ csrf_token() }}'
        };

        // Show loading state
        const sendBtn = document.getElementById('sendBtn');
        const originalText = sendBtn.textContent;
        sendBtn.textContent = 'Sending...';
        sendBtn.disabled = true;

        // Send AJAX request
        fetch('/admin/us-customer-order-latests/{{ $order_taking->id }}/send-quote', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify(downloadData)
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                const servicesText = serviceValues.join(' and ');
                toastr.success(`Quote sent successfully to ${servicesText}!`);
                $('#downloadModal').modal('hide');
            } else {
                toastr.error('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            toastr.error('An error occurred while sending the quote. Please try again.');
        })
        .finally(() => {
            // Reset button state
            sendBtn.textContent = originalText;
            sendBtn.disabled = false;
        });
    });
});

$(document).on('click', '.copy-detail', function() {
    const tier = $(this).data('tier');
    const copyText = $(this).closest('.quotenew').find('.tier-messages').find('.tier-'+tier).find('p').text();

    // Copy to clipboard using modern clipboard API
    navigator.clipboard.writeText(copyText).then(function() {
        toastr.success('Copied Successfully');
    }).catch(function(err) {
        console.error('Could not copy text: ', err);
        // Fallback for older browsers
        const textArea = document.createElement('textarea');
        textArea.value = copyText;
        document.body.appendChild(textArea);
        textArea.select();
        try {
            document.execCommand('copy');
            toastr.success('Copied Successfully');
        } catch (err) {
            toastr.error('Failed to copy text');
        }
        document.body.removeChild(textArea);
    });
});
</script>



@foreach ($order_taking->order_Detail as $key => $detail)

    <div class="page-content read container-fluid quotenew" data-id="{{ $detail->id }}"
        style="margin-top: 80px;@if ($key != 0) page-break-before: always; @endif @if(@$businessCompany->id == 2) background-color: #eaeaea !important; @endif">

        <div class="tier-messages" style="display: none">


        @for($i = 1; $i <= 3; $i++)
        <div class="tier-{{ $i }}">
            <p>{{ generateTextMessageForQuoteDetail($detail->id, true, $i) }}</p>
        </div>

        @endfor
    </div>
        <div class="form">
            <div class="print-container">
                <button class="btn" style="background-color: transparent"></button>
            </div>
            <div class="headlink">
                <img src="{{ $logoImagePath }}"
                    style="width: 182px;margin-top: -0px;margin-left: 5px;position: absolute">
                <h2 style="margin-left: 170px"></h2>
                <div>
                    <b style="font-size: 20px;margin-left: 36px;font-weight: 600"> Disclaimer:</b>
                    <p class="para" style="color: black;font-size: 16px">
                        We want to emphasize that our estimate is comprehensive, encompassing all essential operations
                        and materials in line with industry standards. If you have any queries, please don't hesitate to
                        reach out. The estimate remains valid for 30 days from the specified date, and pricing
                        adjustments may occur after a final artwork inspection. The countdown for delivery initiation
                        starts upon design file approval and payment receipt. We value your business and eagerly
                        anticipate the opportunity to serve you in the future. Feel free to contact us for any further
                        information or clarification you may need.Any additional tariff, duty, and taxes on goods at the
                        time of arrival, if applicable, shall be paid by the receiver/customer.


                    </p>
                    <div class="info paras">
                        <p style="margin-top: 16px; margin-left: 22px;width: 161px">Query No:</p>
                        <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">
                            <p> {{ @$order_taking->order_ref }} / {{ $key + 1 }} (Version
                                {{ $order_taking->version }})
                                {!! payStatus($order_taking->id, 'quote') !!}
                                {!! generateTagLabelsForQuote($order_taking->tag_names) !!}
                            </p>
                        </div>
                    </div>
                    <div class="info paras">
                        <p style="margin-top: 16px; margin-left: 22px;width: 161px">Customer:</p>
                        <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">
                            <p> {{ @$order_taking->customer->company_name }}
                            </p>
                        </div>
                    </div>
                    <div class="info paras">
                        <p style="margin-top: 16px; margin-left: 22px;width: 161px">Job Name::</p>
                        <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">
                            <p> @php print_r(@$detail->job_name) @endphp
                                @if (@$isNfc)
                                    <span style="color:blue;">(Nfc Embedded)</span>
                                @endif
                            </p>
                        </div>
                    </div>
                    <div class="info paras">
                        <p style="margin-top: 16px; margin-left: 22px;width: 161px">No of Sku's:</p>
                        <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">
                            <p>{{ @$detail->no_of_qty ?? 1 }}
                            </p>
                        </div>
                    </div>
                    <div class="info paras">
                        <p style="margin-top: 16px; margin-left: 22px;width: 161px">{{ quoteTurnaroundTimeLabel(@$detail->ups_service) }}:</p>
                        <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">
                            <p>{{ $detail->time }} (*T&C Applies)
                            </p>
                        </div>
                    </div>
                    <div class="info paras">
                        <p style="margin-top: 16px; margin-left: 22px;width: 161px">Shipping :</p>
                        <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">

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
                        </div>
                    </div>
                    <div class="info paras">
                        <p style="margin-top: 16px; margin-left: 22px;width: 161px">Stock:</p>
                        <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">
                            <p> {{ @$detail->material->product_name }}
                            </p>
                        </div>
                    </div>
                    <div class="info paras">
                        <p style="margin-top: 16px; margin-left: 22px;width: 161px">Finished Size:</p>

                        @php
                            $data = json_decode($detail->dimension);
                        @endphp

                        <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">
                            @if ($data)
                                <p>
                                    @foreach ($data as $key1 => $dt)
                                        {{ round($dt, 4) . ' Inch' }} @if (count($data) - 1 > $key1)
                                            ×
                                        @endif
                                    @endforeach
                                </p>
                            @else
                                <p></p>
                            @endif
                        </div>
                    </div>


                    <div class="info paras" style="line-height: 20px !important;">
                        <p style="margin-top: 16px; margin-left: 22px;width: 161px">Finishing:</p>
                        <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">
                            <p class="text-uppercase">
                                {{ $detail->finishes_data }}
                        </div>
                    </div>

                    <div class="info paras" style="line-height: 20px !important;">
                        <p style="margin-top: 16px; margin-left: 22px;width: 161px">Extra Finishes:</p>
                        <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">
                            <p class="text-uppercase">
                                {{ @$detail->extra_finishes_data }}
                        </div>
                    </div>
                    <div class="info paras">
                        <p style="margin-top: 16px; margin-left: 22px;width: 161px">Representative:</p>
                        <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">
                            <p> {{ @$order_taking->sale_represent->name }}
                            </p>
                        </div>
                    </div>
                    @php

                    $product_cost = json_decode($detail->product_cost_per_kg) ?? [0, 0, 0];
                    $selected_tier = json_decode($detail->selected_tier) ?? [1, 2, 3];
                    $calculatedUnitPrices = $suggestedUnitPrice = $finalUnitPrices = $estimateTotals = $quantities = $wps = $referralUniPrice = $creditUnitPrice = [];

                    foreach($selected_tier as $i) {
                        $columnActualCost = 'actual_cost'.$i;
                        $unitCostColumn = 'unit_cost'.$i;
                        $finalUnitPriceColumn = 'final_unit_price'.$i;
                        $finalPriceColumn = 'final_price'.$i;
                        $skuQtyColumn = 'sku_qty'.$i;

                        $calculatedUnitPrices[] = [
                            'current' => $detail->$columnActualCost,
                            'previous' => null,
                        ];
                        $suggestedUnitPrice[] = [
                            'current' => $detail->$unitCostColumn,
                            'previous' => null,
                        ];

                        $finalUnitPrices[] = [
                            'current' => $detail->$finalUnitPriceColumn,
                            'previous' => null,
                        ];
                        $estimateTotals[] = [
                            'current' => $detail->$finalPriceColumn,
                            'previous' => null,
                        ];
                        $quantities[] = [
                            'current' => array_sum(json_decode($detail->$skuQtyColumn)),
                            'previous' => null,
                        ];
                        $wps[] = [
                            'current' => $product_cost[$i-1] ? round($product_cost[$i-1], 2) : '',
                            'previous' => null,
                        ];
                        $referralUniPrice[] = [
                            'current' => 0,
                            'previous' => 0,
                        ];
                        $creditUnitPrice[] = [
                            'current' => 0,
                            'previous' => 0,
                        ];
                    }

                        if (@$_REQUEST['dubug'] == 'true') {
                            if ($referral) {
                                $current = $detail->referral_unitprice
                                    ? json_decode($detail->referral_unitprice)
                                    : null;
                                if ($current) {
                                    $referralUniPrice = [
                                        ['current' => $current[0], 'previous' => null],
                                        ['current' => $current[1], 'previous' => null],
                                        ['current' => $current[2], 'previous' => null],
                                    ];
                                }
                            }

                            if ($credit) {
                                $current = $detail->credit_unitprice
                                    ? json_decode($detail->credit_unitprice)
                                    : null;
                                if ($current) {
                                    $creditUnitPrice = [
                                        ['current' => $current[0], 'previous' => null],
                                        ['current' => $current[1], 'previous' => null],
                                        ['current' => $current[2], 'previous' => null],
                                    ];
                                }
                            }
                        }

                        // Get estimate tier for this detail if estimate exists
                        $estimateTierForDetail = null;
                        if (@$_REQUEST['version'] && checkUserRoles("admin")) {
                            $estimate = \App\Models\UsEstimateInvoice::with('estimate_detail')
                                ->where('po_num', $order_taking->id)
                                ->where('invoice_type', 0)
                                ->where('status', '!=', 1)
                                    ->orderBy('id', 'DESC')
                                ->first();
                            if ($estimate && $estimate->estimate_detail) {
                                $estimateDetail = $estimate->estimate_detail->where('query_detail_id', $detail->id)->first();
                                if ($estimateDetail && $estimateDetail->selectedtier) {
                                    $estimateTierForDetail = $estimateDetail->selectedtier;
                                }
                            }
                        }

                        $calculationData = [
                            'calculatedUnitPrices' => $calculatedUnitPrices,
                            'suggestedUnitPrice' => $suggestedUnitPrice,
                            'referralUniPrice' => $referralUniPrice,
                            'creditUnitPrice' => $creditUnitPrice,
                            'finalUnitPrices' => $finalUnitPrices,
                            'estimateTotals' => $estimateTotals,
                            'quantities' => $quantities,
                            'wps' => $wps,
                            'is_referral' => @$order_taking->referral_charge,
                            'is_credit' => @$order_taking->credit_charge,
                            'selected_tier' => json_decode($detail->selected_tier),
                            'estimate_tier' => $estimateTierForDetail,
                            'has_linked_quote' => (bool) $detail->has_linked_quote,
                        ];
                    @endphp
                    @include('vendor.voyager.query-to-quotation.calculation-table')
                    <div class="line-a " style="margin-top: 56px">
                        <div>
                            @php

                                $url =
                                    'https://erp.print247.us/admin/us-customer-order-latests/calculate_price/' .
                                    $order_taking->id;
                                $audit = App\Audit::where('auditable_type', 'App\Models\UsCustomerOrderLastest')
                                    ->where('auditable_id', $order_taking->id)
                                    ->where('url', $url)
                                    ->get()
                                    ->last();
                            @endphp
                            @if (@$audit->user_id == 1)
                                <div style="border-bottom: 2px solid black; width: 126%;font-family: Brush Script MT;">
                                    {{ 'H.E' }}</div>
                            @else
                                <div style="border-bottom: 2px solid black; width: 126%;font-family: Brush Script MT;">
                                    {{ 'S M.' }}</div>
                            @endif
                            <p>Authorized By</p>
                        </div>
                        <div>
                            <div style="border-bottom: 2px solid black; width: 136%;">
                                {{ date('m-d-Y', strtotime($order_taking->job_date)) }}</div>
                            <p>Date</p>
                        </div>
                    </div>


                </div>

            </div>
            <div class="header">
                <div>
                    <h1>QUOTE</h1>
                    @if($usaMemberLogoImagePath || $bbbMemberLogoImagePath)
                    <div style="position: absolute; margin-top: -280px; margin-left: 33px;">
                        @if($usaMemberLogoImagePath)
                        <img src="{{ $usaMemberLogoImagePath }}" style="width: 100px;">
                        @endif
                        @if($bbbMemberLogoImagePath)
                        <br>
                        <img src="{{ $bbbMemberLogoImagePath }}" style="width: 100px;">
                        @endif
                    </div>
                    @endif
                </div>
            </div>
            <div>

            </div>
        </div>
    </div>
@endforeach
