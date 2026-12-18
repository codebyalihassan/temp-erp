<div class="col-md-12" style="margin: 16px 0; padding: 12px 14px; background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 4px;">
    <div class="checkbox" style="margin: 0;">
        <label for="ack_special_requirements_read" style="font-weight: 600; cursor: pointer; display: flex; align-items: flex-start; gap: 8px;">
            <input type="checkbox" id="ack_special_requirements_read" name="ack_special_requirements_read" @if($order_taking->read_check == 1) checked @endif
                style="margin-top: 3px; transform: scale(1.15);">
            <span>I have read the special requirement(s).</span>
        </label>
    </div>
</div>
