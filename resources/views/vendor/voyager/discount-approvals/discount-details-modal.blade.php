<div class="discount-details-container">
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
                <i class="voyager-dollar"></i> Discount Information
            </h5>
            <table class="table table-bordered" style="font-size: 13px;">
                <tr>
                    <td style="font-weight: bold; width: 40%;">Requested By:</td>
                    <td>{{ $invoiceDiscount->createdBy->name ?? 'N/A' }}</td>
                </tr>
                <tr>
                    <td style="font-weight: bold;">Request Date:</td>
                    <td>{{ $invoiceDiscount->created_at ? date('M d, Y', strtotime($invoiceDiscount->created_at)) : 'N/A' }}</td>
                </tr>
                <tr>
                    <td style="font-weight: bold;">Comments:</td>
                    <td>{{ $invoiceDiscount->comments ?? 'N/A' }}</td>
                </tr>
                <tr>
                    <td style="font-weight: bold;">Attachment:</td>
                    <td>
                        @if(!empty($invoiceDiscount->attachment))
                            <a href="{{ $invoiceDiscount->attachment }}" target="_blank" class="btn btn-xs btn-info">
                                <i class="voyager-eye"></i> View Attachment
                            </a>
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
                            $discountStatus = $invoiceDiscount->status ?? 0;
                        @endphp
                        <span style="background-color: {{ $discountStatusColors[$discountStatus] ?? '#95a5a6' }}; color: white; padding: 3px 8px; border-radius: 3px;">
                            {{ $discountStatusMap[$discountStatus] ?? 'Unknown' }}
                        </span>
                    </td>
                </tr>
            </table>
        </div>
    </div>

    <div class="row" style="margin-top: 20px;">
        <div class="col-md-12">
            <h5 style="font-weight: bold; margin-bottom: 15px; color: #333; border-bottom: 2px solid #17a2b8; padding-bottom: 8px;">
                <i class="voyager-list"></i> Amount Summary
            </h5>
            <table class="table table-bordered" style="font-size: 14px;">
                <tr style="background-color: #ecf0f1;">
                    <td style="font-weight: bold; width: 50%;">Invoice Total Amount:</td>
                    <td style="text-align: right; font-weight: bold;">
                        ${{ number_format($invoiceTotal, 2) }}
                    </td>
                </tr>
                <tr style="background-color: #ffe6e6;">
                    <td style="font-weight: bold;">Discount Amount:</td>
                    <td style="text-align: right;">
                        @if($invoiceDiscount->status == 0)
                            <input type="number" id="discountAmountInput" class="form-control" style="text-align: right; font-weight: bold; color: #e74c3c;" value="{{ $discountAmount }}" step="any" min="0" max="{{ $invoiceTotal }}">
                        @else
                            <span style="font-weight: bold; color: #e74c3c;">-${{ number_format($discountAmount, 2) }}</span>
                        @endif
                    </td>
                </tr>
                <tr style="background-color: #e8f8f5;">
                    <td style="font-weight: bold; font-size: 15px;">Total After Discount:</td>
                    <td style="text-align: right;">
                        @if($invoiceDiscount->status == 0)
                            <span id="totalAfterDiscountDisplay" style="font-weight: bold; font-size: 15px; color: #27ae60;">
                                ${{ number_format($totalAfterDiscount, 2) }}
                            </span>
                        @else
                            <span style="font-weight: bold; font-size: 15px; color: #27ae60;">
                                ${{ number_format($totalAfterDiscount, 2) }}
                            </span>
                        @endif
                    </td>
                </tr>
            </table>
        </div>
    </div>

    <div class="row" style="margin-top: 20px;">
        <div class="col-md-12">
            <h5 style="font-weight: bold; margin-bottom: 15px; color: #333; border-bottom: 2px solid #ff6b6b; padding-bottom: 8px;">
                <i class="voyager-book"></i> Pricing Information
            </h5>
            <div style="max-height: 400px; overflow-y: auto;">
                <table class="table table-bordered table-striped" style="font-size: 12px; margin-bottom: 10px;">
                    <thead style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; position: sticky; top: 0; z-index: 10;">
                        <tr>
                            <th style="padding: 10px; text-align: center; font-weight: 600;"></th>
                            @php
                                $pricingData = [];
                                $discountAmount = $invoiceDiscount->discount_amount ?? 0;
                                $invoiceTotalAmount = $invoice->sub_total + ($invoice->shipping ?? 0);
                                foreach($invoice->estimate_detail as $index => $detail){
                                    $projectCost = $detail->line_total ?? 0;
                                    $projectSharePercent = ($projectCost / $invoiceTotalAmount) * 100;
                                    $projectDiscountAmount = ($projectSharePercent / 100) * $discountAmount;
                                    $dicountForProject = $projectCost - $projectDiscountAmount;
                                    $qty = $detail->unit_quantity;
                                    $discountedUnitPrice = round(($dicountForProject / $qty),3);


                                    $json = json_decode($detail->json, true);
                                    $singleData = [
                                        "project_cost" => $projectCost,
                                        "project_sharing" => $projectSharePercent,
                                        "qty" => $qty
                                    ];


                                    $queryDetail = DB::table('us_customer_order_latest_details')->where('id', $json["id"])->first();
                                    $productCost = json_decode($json["total_unit_price"], true) ?? [0,0,0];
                                    $tier = $detail->selectedtier ?? 1;
                                    $singleData["calculated_cost"] = $json["actual_cost".$tier] ?? 0;
                                    if($queryDetail->type == 1){
                                        $singleData["product_cost"] = $productCost[$detail->selectedtier - 1] ?? 0;
                                    }else{
                                        $singleData["product_cost"] = $singleData["calculated_cost"];
                                    }
                                    $singleData["suggested_cost"] = $json["unit_cost".$tier] ?? 0;
                                    if($invoice->referral_percentage > 0){
                                        $singleData["unit_price_after_ref"] = $json["final_unit_price".$tier];
                                    }
                                    $singleData["discounted_unit_price"] = $discountedUnitPrice;
                                    $pricingData[$detail->id] = $singleData;
                                    // ddWithUserId(43, "Pricing Data", $pricingData,$queryDetail,$detail);
                                }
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
                        @if(@$pricingData[$detail->id]["unit_price_after_ref"])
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
                                <i class="voyager-calculator" style="color: #667eea;"></i> Discounted Cost
                            </td>
                            @foreach($invoice->estimate_detail as $index => $detail)
                                <td class="discounted-cost" data-details="{{ json_encode(@$pricingData[$detail->id]) ?? '' }}" style="padding: 8px; text-align: center; color: #27ae60;font-weight: 700;">
                                    {{ @$pricingData[$detail->id]["discounted_unit_price"] ?? '' }}
                                </td>
                            @endforeach
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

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

    @if($invoiceDiscount->status == 2)
        <div class="row" style="margin-top: 15px;">
            <div class="col-md-12">
                <h5 style="font-weight: bold; margin-bottom: 10px; color: #333; border-bottom: 2px solid #28a745; padding-bottom: 8px;">
                    <i class="voyager-check"></i> Approval Information
                </h5>
                <table class="table table-bordered" style="font-size: 13px;">
                    <tr>
                        <td style="font-weight: bold; width: 40%;">Approved By:</td>
                        <td>{{ $invoiceDiscount->approvedBy->name ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight: bold;">Approval Date:</td>
                        <td>{{ $invoiceDiscount->updated_at ? date('M d, Y H:i A', strtotime($invoiceDiscount->updated_at)) : 'N/A' }}</td>
                    </tr>
                </table>
            </div>
        </div>
    @elseif($invoiceDiscount->status == 1)
        <div class="row" style="margin-top: 15px;">
            <div class="col-md-12">
                <h5 style="font-weight: bold; margin-bottom: 10px; color: #333; border-bottom: 2px solid #dc3545; padding-bottom: 8px;">
                    <i class="voyager-x"></i> Rejection Information
                </h5>
                <table class="table table-bordered" style="font-size: 13px;">
                    <tr>
                        <td style="font-weight: bold; width: 40%;">Rejected By:</td>
                        <td>{{ $invoiceDiscount->approvedBy->name ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight: bold;">Rejection Date:</td>
                        <td>{{ $invoiceDiscount->updated_at ? date('M d, Y H:i A', strtotime($invoiceDiscount->updated_at)) : 'N/A' }}</td>
                    </tr>
                </table>
            </div>
        </div>
    @else
        <div class="row" style="margin-top: 20px;">
            <div class="col-md-12">
                <div style="text-align: center; padding: 15px; background-color: #f8f9fa; border-radius: 5px;">
                    <p style="margin-bottom: 15px; font-weight: bold; color: #333;">This discount request is pending approval. Please review and take action:</p>
                    <button class="btn btn-success approveDiscountFromModal" data-id="{{ $invoiceDiscount->id }}" style="margin-right: 10px;">
                        <i class="fa fa-check"></i> Approve
                    </button>
                    <button class="btn btn-danger rejectDiscountFromModal" data-id="{{ $invoiceDiscount->id }}">
                        <i class="fa fa-times"></i> Reject
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>

<style>
    .discount-details-container {
        padding: 10px;
    }
    
    .discount-details-container .table {
        margin-bottom: 0;
    }
    
    .discount-details-container .table td {
        padding: 8px 10px;
        vertical-align: middle;
    }
</style>
