<div class="adjustment-details-container">
    <div class="row">
        <div class="col-md-12">
            <h5 style="font-weight: bold; margin-bottom: 15px; color: #333; border-bottom: 2px solid #007bff; padding-bottom: 8px;">
                <i class="voyager-file-text"></i> Invoice Information
            </h5>
            <table class="table table-bordered" style="font-size: 13px;">
                <tr>
                    <td style="font-weight: bold; width: 40%;">Invoice No:</td>
                    <td>
                        <a href="javascript:void(0);" 
                           class="load-invoice-preview" 
                           data-invoice-id="{{ $invoice->id }}" 
                           style="text-decoration: none; color: #007bff; font-weight: 600; cursor: pointer;"
                           title="Click to preview invoice">
                            <i class="voyager-eye"></i> {{ $invoice->inv_ref ?? 'N/A' }}
                        </a>
                        <a href="{{ url('admin/query-account/'.$invoice->id) }}" 
                           target="_blank" 
                           style="margin-left: 10px; text-decoration: none; color: #28a745;" 
                           title="Open in new tab">
                            <i class="voyager-external"></i>
                        </a>
                    </td>
                </tr>
                <tr>
                    <td style="font-weight: bold;">Company Name:</td>
                    <td>{{ $invoice->customer->company_name ?? 'N/A' }}</td>
                </tr>
                <tr>
                    <td style="font-weight: bold;">Invoice Date:</td>
                    <td>{{ $invoice->date ? date('M d, Y', strtotime($invoice->date)) : 'N/A' }}</td>
                </tr>
                <tr>
                    <td style="font-weight: bold;">Sale Representative:</td>
                    <td>{{ $invoice->sale_person_name->name ?? 'N/A' }}</td>
                </tr>
                {{-- <tr>
                    <td style="font-weight: bold;">Status:</td>
                    <td>
                        @php
                            $status = $invoice->status ?? 0;
                        @endphp
                        @if($status == 1)
                            <span style="background-color: #e74c3c; color: white; padding: 3px 8px; border-radius: 3px;">
                                Cancelled
                            </span>
                        @elseif($status == 2)
                            <span style="background-color: #27ae60; color: white; padding: 3px 8px; border-radius: 3px;">
                                Approved
                            </span>
                        @endif
                    </td>
                </tr> --}}
            </table>
        </div>
    </div>
    
    <div class="row" style="margin-top: 20px;">
        <div class="col-md-12">
            <h5 style="font-weight: bold; margin-bottom: 15px; color: #333; border-bottom: 2px solid #28a745; padding-bottom: 8px;">
                <i class="voyager-dollar"></i> Adjustment Information
            </h5>
            <table class="table table-bordered" style="font-size: 13px;">
                <tr>
                    <td style="font-weight: bold; width: 40%;">Requested By:</td>
                    <td>{{ $invoiceAdjustment->createdBy->name ?? 'N/A' }}</td>
                </tr>
                <tr>
                    <td style="font-weight: bold;">Request Date:</td>
                    <td>{{ $invoiceAdjustment->created_at ? date('M d, Y', strtotime($invoiceAdjustment->created_at)) : 'N/A' }}</td>
                </tr>
                <tr>
                    <td style="font-weight: bold;">Adjustment Type:</td>
                    <td>{{ $invoiceAdjustment->typeLabel() }}</td>
                </tr>
                <tr>
                    <td style="font-weight: bold;">Comments:</td>
                    <td>{{ $invoiceAdjustment->comments ?? 'N/A' }}</td>
                </tr>
                <tr>
                    <td style="font-weight: bold;">Attachment:</td>
                    <td>
                        @if(!empty($invoiceAdjustment->attachment))
                            <button type="button"
                                    class="btn btn-xs btn-info view-adjustment-attachment"
                                    data-url="{{ $invoiceAdjustment->attachment }}">
                                <i class="voyager-eye"></i> View Attachment
                            </button>
                        @else
                            N/A
                        @endif
                    </td>
                </tr>
                <tr>
                    <td style="font-weight: bold;">Status:</td>
                    <td>
                        @php
                            $discountStatusMap = [0 => 'Pending', 1 => 'Rejected', 2 => 'Approved'];
                            $discountStatusColors = [0 => '#f39c12', 1 => '#e74c3c', 2 => '#27ae60'];
                            $discountStatus = $invoiceAdjustment->status ?? 0;
                        @endphp
                        <span style="background-color: {{ $discountStatusColors[$discountStatus] ?? '#95a5a6' }}; color: white; padding: 3px 8px; border-radius: 3px;">
                            {{ $discountStatusMap[$discountStatus] ?? 'Unknown' }}
                        </span>
                    </td>
                </tr>
            </table>
        </div>
    </div>

    @php
        $discountAmount = (float) ($discountAmount ?? $invoiceAdjustment->discountAmount() ?? 0);
        $shipmentAmount = (float) ($shipmentAmount ?? $invoiceAdjustment->shipmentAmount() ?? 0);
        $invoiceExistingDiscount = (float) ($invoiceExistingDiscount ?? ($invoice->discount_amount ?? 0));
        $invoiceExistingShipping = (float) ($invoiceExistingShipping ?? ($invoice->shipping ?? 0));
        $invoiceSubtotal = (float) ($invoiceSubtotal ?? ($invoice->sub_total ?? 0));
        $invoiceCurrentTotal = (float) ($invoiceCurrentTotal ?? ($invoice->total ?? $invoiceTotal ?? 0));
        if ($invoiceSubtotal <= 0) {
            $invoiceSubtotal = max(0, $invoiceCurrentTotal + abs($invoiceExistingDiscount) - abs($invoiceExistingShipping));
        }
        $includesDiscount = $invoiceAdjustment->includesDiscount();
        $includesShipment = $invoiceAdjustment->includesShipment();
        $isDiscountAdjustment = (int) $invoiceAdjustment->adjustment_type === \App\InvoiceAdjustment::TYPE_DISCOUNT;
        $isShipmentAdjustment = (int) $invoiceAdjustment->adjustment_type === \App\InvoiceAdjustment::TYPE_EXPEDITE_SHIPMENT;
        // Accounts Manager can approve/reject, but amounts are view-only.
        $canEditAmounts = !empty($canAct)
            && (int) $invoiceAdjustment->status === 0
            && !checkUserRoles('accounts-manager');
    @endphp

    <div class="row" style="margin-top: 20px;">
        <div class="col-md-12">
            <h5 style="font-weight: bold; margin-bottom: 15px; color: #333; border-bottom: 2px solid #f39c12; padding-bottom: 8px;">
                <i class="voyager-wallet"></i> Current Invoice Totals
                <small style="font-weight: 500; color: #888; margin-left: 6px;">(before this request)</small>
            </h5>
            <table class="table table-bordered" style="font-size: 14px;">
                <tr style="background-color: #f8f9fa;">
                    <td style="font-weight: bold; width: 50%;">Subtotal:</td>
                    <td style="text-align: right; font-weight: bold;">
                        ${{ number_format($invoiceSubtotal, 2) }}
                    </td>
                </tr>
                @if($invoiceExistingDiscount > 0)
                <tr style="background-color: #fff8e6;">
                    <td style="font-weight: bold;">Previous Discount:</td>
                    <td style="text-align: right; font-weight: bold; color: #b45309;">
                        -${{ number_format($invoiceExistingDiscount, 2) }}
                    </td>
                </tr>
                @endif
                @if($invoiceExistingShipping > 0)
                <tr style="background-color: #fff8e6;">
                    <td style="font-weight: bold;">Previous Shipping:</td>
                    <td style="text-align: right; font-weight: bold; color: #b45309;">
                        +${{ number_format($invoiceExistingShipping, 2) }}
                    </td>
                </tr>
                @endif
                <tr style="background-color: #ecf0f1;">
                    <td style="font-weight: bold;">Total:</td>
                    <td style="text-align: right; font-weight: bold;">
                        ${{ number_format($invoiceCurrentTotal, 2) }}
                    </td>
                </tr>
            </table>
        </div>
    </div>

    <div class="row" style="margin-top: 20px;">
        <div class="col-md-12">
            <h5 style="font-weight: bold; margin-bottom: 15px; color: #333; border-bottom: 2px solid #17a2b8; padding-bottom: 8px;">
                <i class="voyager-list"></i> Amount Summary
                <small style="font-weight: 500; color: #888; margin-left: 6px;">(this request)</small>
            </h5>
            <table class="table table-bordered" style="font-size: 14px;">
                @if($includesDiscount)
                <tr style="background-color: #ffe6e6;">
                    <td style="font-weight: bold; width: 50%;">
                        Requested Discount:
                        @if($invoiceExistingDiscount > 0)
                            <small style="display:block;font-weight:400;color:#888;">
                                Adds to previous discount of ${{ number_format($invoiceExistingDiscount, 2) }}
                                → total discount ${{ number_format($invoiceExistingDiscount + $discountAmount, 2) }}
                            </small>
                        @endif
                    </td>
                    <td style="text-align: right;">
                        @if($canEditAmounts)
                            <input type="number" id="adjustmentDiscountAmountInput" class="form-control adjustment-amount-input" data-kind="discount" style="text-align: right; font-weight: bold; color: #e74c3c;" value="{{ $discountAmount }}" step="any" min="0" max="{{ $invoiceSubtotal + $invoiceExistingShipping }}">
                        @else
                            <span style="font-weight: bold; color: #e74c3c;">-${{ number_format($discountAmount, 2) }}</span>
                        @endif
                    </td>
                </tr>
                @endif
                @if($includesShipment)
                <tr style="background-color: #e8f5e9;">
                    <td style="font-weight: bold; width: 50%;">
                        Requested Expedite / Shipment:
                        @if($invoiceExistingShipping > 0)
                            <small style="display:block;font-weight:400;color:#888;">
                                Adds to previous shipping of ${{ number_format($invoiceExistingShipping, 2) }}
                                → total shipping ${{ number_format($invoiceExistingShipping + $shipmentAmount, 2) }}
                            </small>
                        @endif
                    </td>
                    <td style="text-align: right;">
                        @if($canEditAmounts)
                            <input type="number" id="adjustmentShipmentAmountInput" class="form-control adjustment-amount-input" data-kind="shipment" style="text-align: right; font-weight: bold; color: #27ae60;" value="{{ $shipmentAmount }}" step="any" min="0">
                        @else
                            <span style="font-weight: bold; color: #27ae60;">+${{ number_format($shipmentAmount, 2) }}</span>
                        @endif
                    </td>
                </tr>
                @endif
                @if(!$includesDiscount && !$includesShipment)
                <tr style="background-color: #ffe6e6;">
                    <td style="font-weight: bold; width: 50%;">Adjustment Amount:</td>
                    <td style="text-align: right;">
                        @php
                            $amountColor = $isDiscountAdjustment ? '#e74c3c' : '#27ae60';
                            $amountPrefix = $isDiscountAdjustment ? '-' : '+';
                        @endphp
                        @if($canEditAmounts)
                            <input type="number" id="adjustmentAmountInput" class="form-control" style="text-align: right; font-weight: bold; color: {{ $amountColor }};" value="{{ $adjustmentAmount }}" step="any" min="0" @if($isDiscountAdjustment) max="{{ $invoiceSubtotal + $invoiceExistingShipping }}" @endif>
                        @else
                            <span style="font-weight: bold; color: {{ $amountColor }};">{{ $amountPrefix }}${{ number_format($adjustmentAmount, 2) }}</span>
                        @endif
                    </td>
                </tr>
                @endif
                <tr style="background-color: #e8f8f5;">
                    <td style="font-weight: bold; font-size: 15px;">Total After Adjustment:</td>
                    <td style="text-align: right;">
                        @if($invoiceAdjustment->status == 0)
                            <span id="totalAfterAdjustmentDisplay" style="font-weight: bold; font-size: 15px; color: #27ae60;">
                                ${{ number_format($totalAfterAdjustment, 2) }}
                            </span>
                        @else
                            <span style="font-weight: bold; font-size: 15px; color: #27ae60;">
                                ${{ number_format($totalAfterAdjustment, 2) }}
                            </span>
                        @endif
                    </td>
                </tr>
            </table>
        </div>
    </div>

    @if(!empty($canViewPricing) && checkUserRoles('it_department') && in_array((int) $invoiceAdjustment->adjustment_type, [
        \App\InvoiceAdjustment::TYPE_DISCOUNT,
        \App\InvoiceAdjustment::TYPE_EXPEDITE_SHIPMENT,
        \App\InvoiceAdjustment::TYPE_BOTH,
    ], true))
    @php
        $pricingType = (int) $invoiceAdjustment->adjustment_type;
        $pricingDiscount = (float) ($discountAmount ?? $invoiceAdjustment->discountAmount());
        $pricingShipment = (float) ($shipmentAmount ?? $invoiceAdjustment->shipmentAmount());
        $pricingNet = $pricingShipment - $pricingDiscount; // + adds, - discounts
        $isBothPricing = $pricingType === \App\InvoiceAdjustment::TYPE_BOTH
            || ($pricingDiscount > 0 && $pricingShipment > 0);
        $isDiscountPricing = $isBothPricing
            ? ($pricingNet < 0)
            : ($pricingType === \App\InvoiceAdjustment::TYPE_DISCOUNT);
        $adjustedCostLabel = $isBothPricing
            ? 'Cost After Adjustments'
            : ($isDiscountPricing ? 'Discounted Cost' : 'Cost After Charge');
        $pricingTypeLabel = $isBothPricing
            ? 'Discount + Expedite / Shipment'
            : ($isDiscountPricing ? 'Discount' : 'Expedite / Shipment Charges');
    @endphp
    <div class="row" style="margin-top: 20px;">
        <div class="col-md-12">
            <h5 style="font-weight: bold; margin-bottom: 15px; color: #333; border-bottom: 2px solid #ff6b6b; padding-bottom: 8px;">
                <i class="voyager-book"></i> Pricing Information
                <small style="font-weight: 500; color: #6c757d; margin-left: 6px;">
                    ({{ $pricingTypeLabel }})
                </small>
            </h5>
            <div style="max-height: 400px; overflow-y: auto;">
                <table class="table table-bordered table-striped" style="font-size: 12px; margin-bottom: 10px;">
                    <thead style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; position: sticky; top: 0; z-index: 10;">
                        <tr>
                            <th style="padding: 10px; text-align: center; font-weight: 600;"></th>
                            @php
                                $pricingData = [];
                                $pricingAdjustmentAmount = $isBothPricing
                                    ? abs($pricingNet)
                                    : (float) ($adjustmentAmount ?? abs($pricingNet));
                                $invoiceTotalAmount = ($invoice->sub_total ?? 0) + ($invoice->shipping ?? 0);
                                if ($invoiceTotalAmount <= 0) {
                                    $invoiceTotalAmount = (float) ($invoice->total ?? 0) ?: 1;
                                }
                                foreach($invoice->estimate_detail as $index => $detail){
                                    $projectCost = $detail->line_total ?? 0;
                                    $projectSharePercent = ($projectCost / $invoiceTotalAmount) * 100;
                                    $projectShareAmount = ($projectSharePercent / 100) * $pricingAdjustmentAmount;
                                    $adjustedProjectCost = $isDiscountPricing
                                        ? ($projectCost - $projectShareAmount)
                                        : ($projectCost + $projectShareAmount);
                                    $qty = max(1, (float) ($detail->unit_quantity ?? 1));
                                    $adjustedUnitPrice = round(($adjustedProjectCost / $qty), 3);

                                    $json = json_decode($detail->json, true) ?: [];
                                    $singleData = [
                                        "project_cost" => $projectCost,
                                        "project_sharing" => $projectSharePercent,
                                        "qty" => $qty,
                                        "adjustment_sign" => $isDiscountPricing ? -1 : 1,
                                    ];

                                    $queryDetail = !empty($json['id'])
                                        ? DB::table('us_customer_order_latest_details')->where('id', $json['id'])->first()
                                        : null;
                                    $productCost = json_decode($json['total_unit_price'] ?? '[]', true) ?? [0,0,0];
                                    $tier = $detail->selectedtier ?? 1;
                                    $singleData['calculated_cost'] = $json['actual_cost'.$tier] ?? 0;
                                    if ($queryDetail && (int) $queryDetail->type === 1) {
                                        $singleData['product_cost'] = $productCost[$detail->selectedtier - 1] ?? 0;
                                    } else {
                                        $singleData['product_cost'] = $singleData['calculated_cost'];
                                    }
                                    $singleData['suggested_cost'] = $json['unit_cost'.$tier] ?? 0;
                                    if (($invoice->referral_percentage ?? 0) > 0) {
                                        $singleData['unit_price_after_ref'] = $json['final_unit_price'.$tier] ?? null;
                                    }
                                    $singleData['discounted_unit_price'] = $adjustedUnitPrice;
                                    $pricingData[$detail->id] = $singleData;
                                }
                                $showAfterRef = collect($pricingData)->contains(function ($row) {
                                    return !empty($row['unit_price_after_ref']);
                                });
                            @endphp

                            @foreach($invoice->estimate_detail as $index => $detail)
                            <th style="padding: 10px; text-align: center; font-weight: 600;">Project {{ $index + 1 }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td style="padding: 8px; font-weight: 600; color: #495057;">
                                <i class="voyager-box" style="color: #28a745;"></i> Product Cost
                            </td>
                            @foreach($invoice->estimate_detail as $index => $detail)
                                <td style="padding: 8px; text-align: center; color: #495057;">
                                    {{ @$pricingData[$detail->id]["product_cost"] ?? '' }}
                                </td>
                            @endforeach
                        </tr>
                        <tr>
                            <td style="padding: 8px; font-weight: 600; color: #495057;">
                                <i class="voyager-calculator" style="color: #667eea;"></i> Cal. Cost
                            </td>
                            @foreach($invoice->estimate_detail as $index => $detail)
                                <td style="padding: 8px; text-align: center; color: #495057;">
                                    {{ @$pricingData[$detail->id]["calculated_cost"] ?? '' }}
                                </td>
                            @endforeach
                        </tr>
                        <tr>
                            <td style="padding: 8px; font-weight: 600; color: #495057;">
                                <i class="voyager-calculator" style="color: #667eea;"></i> Sug. Cost
                            </td>
                            @foreach($invoice->estimate_detail as $index => $detail)
                                <td style="padding: 8px; text-align: center; color: #495057;">
                                    {{ @$pricingData[$detail->id]["suggested_cost"] ?? '' }}
                                </td>
                            @endforeach
                        </tr>
                        @if($showAfterRef)
                        <tr>
                            <td style="padding: 8px; font-weight: 600; color: #495057;">
                                <i class="voyager-calculator" style="color: #667eea;"></i> After Ref
                            </td>
                            @foreach($invoice->estimate_detail as $index => $detail)
                                <td style="padding: 8px; text-align: center; color: #495057;">
                                    {{ @$pricingData[$detail->id]["unit_price_after_ref"] ?? '' }}
                                </td>
                            @endforeach
                        </tr>
                        @endif
                        <tr style="background-color: #e8f8f5;">
                            <td style="padding: 8px; font-weight: 600; color: #495057;">
                                <i class="voyager-calculator" style="color: #667eea;"></i> {{ $adjustedCostLabel }}
                            </td>
                            @foreach($invoice->estimate_detail as $index => $detail)
                                <td class="discounted-cost" data-details="{{ json_encode(@$pricingData[$detail->id]) ?? '' }}" style="padding: 8px; text-align: center; color: {{ $isDiscountPricing ? '#27ae60' : '#0d6efd' }};font-weight: 700;">
                                    {{ @$pricingData[$detail->id]["discounted_unit_price"] ?? '' }}
                                </td>
                            @endforeach
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif

    <div class="row" style="margin-top: 20px;">
        <div class="col-md-12">
            <h5 style="font-weight: bold; margin-bottom: 15px; color: #333; border-bottom: 2px solid #6c757d; padding-bottom: 8px;">
                <i class="voyager-dollar"></i> Payment Information
            </h5>
            <table class="table table-bordered" style="font-size: 13px;">
                <tr>
                    <td style="font-weight: bold; width: 40%;">Payment Status:</td>
                    <td>
                        <span style="background-color: {{ $paymentStatusColor ?? '#95a5a6' }}; color: white; padding: 3px 8px; border-radius: 3px; font-weight: bold;">
                            {{ $paymentStatusText ?? 'Unknown' }}
                        </span>
                    </td>
                </tr>
                <tr>
                    <td style="font-weight: bold;">Amount Paid:</td>
                    <td style="text-align: right; font-weight: bold; color: #27ae60;">
                        ${{ number_format($amountPaid ?? 0, 2) }}
                    </td>
                </tr>
                <tr>
                    <td style="font-weight: bold;">Remaining Amount:</td>
                    <td style="text-align: right; font-weight: bold; color: {{ ($remainingAmount ?? 0) > 0 ? '#e74c3c' : '#27ae60' }};">
                        ${{ number_format($remainingAmount ?? 0, 2) }}
                    </td>
                </tr>
            </table>
        </div>
    </div>

    @if($invoiceAdjustment->status == 2)
        <div class="row" style="margin-top: 15px;">
            <div class="col-md-12">
                <h5 style="font-weight: bold; margin-bottom: 10px; color: #333; border-bottom: 2px solid #28a745; padding-bottom: 8px;">
                    <i class="voyager-check"></i> Approval Information
                </h5>
                <table class="table table-bordered" style="font-size: 13px;">
                    <tr>
                        <td style="font-weight: bold; width: 40%;">Final Approved By:</td>
                        <td>{{ $invoiceAdjustment->approvedBy->name ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight: bold;">Approval Date:</td>
                        <td>{{ $invoiceAdjustment->updated_at ? date('M d, Y H:i A', strtotime($invoiceAdjustment->updated_at)) : 'N/A' }}</td>
                    </tr>
                </table>
                @include('vendor.voyager.adjustment-approvals.partials.approval-timeline', ['invoiceAdjustment' => $invoiceAdjustment])
            </div>
        </div>
    @elseif($invoiceAdjustment->status == 1)
        <div class="row" style="margin-top: 15px;">
            <div class="col-md-12">
                <h5 style="font-weight: bold; margin-bottom: 10px; color: #333; border-bottom: 2px solid #dc3545; padding-bottom: 8px;">
                    <i class="voyager-x"></i> Rejection Information
                </h5>
                <table class="table table-bordered" style="font-size: 13px;">
                    <tr>
                        <td style="font-weight: bold; width: 40%;">Rejected By:</td>
                        <td>{{ $invoiceAdjustment->approvedBy->name ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight: bold;">Rejection Date:</td>
                        <td>{{ $invoiceAdjustment->updated_at ? date('M d, Y H:i A', strtotime($invoiceAdjustment->updated_at)) : 'N/A' }}</td>
                    </tr>
                </table>
                @include('vendor.voyager.adjustment-approvals.partials.approval-timeline', ['invoiceAdjustment' => $invoiceAdjustment])
            </div>
        </div>
    @else
        <div class="row" style="margin-top: 20px;">
            <div class="col-md-12">
                @include('vendor.voyager.adjustment-approvals.partials.approval-timeline', ['invoiceAdjustment' => $invoiceAdjustment])
                <div style="text-align: center; padding: 15px; background-color: #f8f9fa; border-radius: 5px; margin-top: 12px;">
                    <p style="margin-bottom: 8px; font-weight: bold; color: #333;">
                        Waiting on: <span style="color:#0d6efd;">{{ $invoiceAdjustment->currentRoleLabel() }}</span>
                    </p>
                    @if(!empty($canAct))
                        <p style="margin-bottom: 15px; color: #555;">Please review and take action:</p>
                        <button class="btn btn-success approveAdjustmentFromModal" data-id="{{ $invoiceAdjustment->id }}" style="margin-right: 10px;">
                            <i class="fa fa-check"></i> Approve
                        </button>
                        <button class="btn btn-danger rejectAdjustmentFromModal" data-id="{{ $invoiceAdjustment->id }}">
                            <i class="fa fa-times"></i> Reject
                        </button>
                    @else
                        <p style="margin-bottom: 0; color: #6c757d;">You cannot act on this step. It is waiting for {{ $invoiceAdjustment->currentRoleLabel() }}.</p>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>

<style>
    .adjustment-details-container {
        padding: 10px;
    }
    
    .adjustment-details-container .table {
        margin-bottom: 0;
    }
    
    .adjustment-details-container .table td {
        padding: 8px 10px;
        vertical-align: middle;
    }
</style>
