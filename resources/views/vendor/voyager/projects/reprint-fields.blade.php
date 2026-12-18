<!-- Reprint Information Section (shown when Tags == 1) -->
@php
    $savedFaults = [];
    if (isset($order_taking) && $order_taking->reprint_faults) {
        $savedFaults = json_decode($order_taking->reprint_faults, true) ?? [];
    }
    $isCalculatePriceURL = request()->is('admin/us-customer-order-latests/calculate_price/*');
@endphp
<div class="row reprint-info-wrapper" style="
@if(@$order_taking->tags == 1)
@else
display: none; 
@endif
margin-top: 20px; padding: 20px; background-color: #f9f9f9; border-radius: 5px;">
    <div class="col-md-12">
        <div class="form-group">
            <label for="reprint_reason">Reason of Reprint <span style="color: red;">*</span></label>
            <textarea class="form-control" id="reprint_reason" name="reprint_reason" rows="4"
            @if($isCalculatePriceURL)
                disabled
            @endif
            placeholder="Please provide the reason for reprint..."
            >{{ isset($order_taking) && $order_taking->reprint_reason ? $order_taking->reprint_reason : '' }}</textarea>
        </div>
    </div>
    <div class="col-md-12">
        <div class="form-group">
            <label>Faults <span style="color: red;">*</span> <small>(Select at least one)</small></label>
            <div style="margin-top: 10px;">
                <div class="checkbox" style="margin: 10px 0;">
                    <label>
                        <input type="checkbox" name="reprint_faults[]" value="Sale Represent" class="reprint-fault-checkbox" {{ in_array('Sale Represent', $savedFaults) ? 'checked' : '' }}>
                        Sale Represent
                    </label>
                </div>
                <div class="checkbox" style="margin: 10px 0;">
                    <label>
                        <input type="checkbox" name="reprint_faults[]" value="DieLine" class="reprint-fault-checkbox" {{ in_array('DieLine', $savedFaults) ? 'checked' : '' }}>
                        DieLine
                    </label>
                </div>
                <div class="checkbox" style="margin: 10px 0;">
                    <label>
                        <input type="checkbox" name="reprint_faults[]" value="Designer" class="reprint-fault-checkbox" {{ in_array('Designer', $savedFaults) ? 'checked' : '' }}>
                        Designer
                    </label>
                </div>
                <div class="checkbox" style="margin: 10px 0;">
                    <label>
                        <input type="checkbox" name="reprint_faults[]" value="Production" class="reprint-fault-checkbox" {{ in_array('Production', $savedFaults) ? 'checked' : '' }}>
                        Production
                    </label>
                </div>
                <div class="checkbox" style="margin: 10px 0;">
                    <label>
                        <input type="checkbox" name="reprint_faults[]" value="Logistics" class="reprint-fault-checkbox" {{ in_array('Logistics', $savedFaults) ? 'checked' : '' }}>
                        Logistics
                    </label>
                </div>
                <div class="checkbox" style="margin: 10px 0;">
                    <label>
                        <input type="checkbox" name="reprint_faults[]" value="Shipping" class="reprint-fault-checkbox" {{ in_array('Shipping', $savedFaults) ? 'checked' : '' }}>
                        Shipping
                    </label>
                </div>
                <div class="checkbox" style="margin: 10px 0;">
                    <label>
                        <input type="checkbox" name="reprint_faults[]" value="Other" class="reprint-fault-checkbox" {{ in_array('Other', $savedFaults) ? 'checked' : '' }}>
                        Other
                    </label>
                </div>
            </div>
            <small class="text-danger" id="faults-error" style="display: none;">Please select at least one fault option</small>
        </div>
    </div>
</div>
<div class="row">
</div>