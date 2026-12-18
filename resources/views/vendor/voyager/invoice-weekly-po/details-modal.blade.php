<div class="weekly-po-details">
    <div class="row mb-3">
        <div class="col-md-12">
            <h5>
                <strong>Week {{ $weeklyPo->week_number }}</strong> - 
                {{ date('M d, Y', strtotime($weeklyPo->week_start_date)) }} to 
                {{ date('M d, Y', strtotime($weeklyPo->week_end_date)) }}
            </h5>
            <p class="text-muted">Date: {{ date('M d, Y', strtotime($weeklyPo->date)) }}</p>
        </div>
    </div>

    @if($groupedDetails->isEmpty())
        <div class="alert alert-info">No details found for this weekly PO.</div>
    @else
        @foreach($groupedDetails as $invoiceId => $details)
            <div class="invoice-group mb-4" style="border: 1px solid #e0e0e0; border-radius: 5px; padding: 15px; background-color: #f9f9f9;">
                <h6 class="mb-3" style="color: #6366f1; font-weight: bold; border-bottom: 2px solid #6366f1; padding-bottom: 8px;">
                    <i class="voyager-file-text"></i> 
                    @if($invoiceId && $invoiceId != '')
                        Invoice ID: {{ $details->first()->invoice->inv_ref ?? 'N/A' }}
                    @else
                        <span class="text-muted">No Invoice Assigned</span>
                    @endif
                </h6>

                <div class="table-responsive">
                    <table class="table table-sm table-bordered table-hover">
                        <thead style="background-color: #f5f5f5;">
                            <tr>
                                <th>Detail</th>
                                <th>Unit Cost</th>
                                <th>Qty</th>
                                <th>Line Total</th>
                                <th>Type</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($details as $detail)
                                <tr>
                                    <td>
                                        {{ $detail->detail ?? 'N/A' }}
                                        @if($detail->invoiceDetail)
                                            <br><small class="text-muted">Detail ID: {{ $detail->detail_id }}</small>
                                        @endif
                                    </td>
                                    <td>${{ number_format($detail->unit_cost ?? 0, 2) }}</td>
                                    <td>{{ $detail->qty ?? 0 }}</td>
                                    <td><strong>${{ number_format($detail->line_total ?? 0, 2) }}</strong></td>
                                    <td>
                                        @if($detail->type)
                                            <span class="badge badge-info" @if(@$typeColors[$detail->type]) style="background-color: {{ $typeColors[$detail->type] }}; color: white;" @endif>{{ $detail->type }}</span>
                                        @else
                                            <span class="badge badge-secondary">N/A</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            <tr style="background-color: #f0f0f0; font-weight: bold;">
                                <td colspan="4" class="text-right">Subtotal for Invoice:</td>
                                <td colspan="2">
                                    <strong>${{ number_format($details->sum('line_total'), 2) }}</strong>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach

        <div class="grand-total mt-4 pt-4" style="border-top: 3px solid #333; padding-top: 15px;">
            <div class="row">
                <div class="col-md-12 text-right">
                    <h4>
                        <strong>Grand Total: 
                        ${{ number_format($weeklyPo->details->sum('line_total'), 2) }}</strong>
                    </h4>
                </div>
            </div>
        </div>
    @endif
</div>

<style>
    .weekly-po-details {
        max-height: 70vh;
        overflow-y: auto;
        padding: 10px;
    }
    
    .invoice-group {
        animation: fadeIn 0.3s ease-in;
    }
    
    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    .table-sm th,
    .table-sm td {
        padding: 8px;
        font-size: 13px;
    }
</style>

