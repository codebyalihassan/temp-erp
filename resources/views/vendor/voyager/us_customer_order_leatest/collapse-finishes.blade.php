<div class="processing-collapse-container" style="margin-top: 15px;">
    @php
        // Get Material Name and check if changed
        $materialName = @$order_detail->material ? @$order_detail->material->product_name : 'N/A';
        $changedMaterial = @$order_detail->changed_material;
        $isMaterialChanged = isset($changedMaterial['is_changed']) && $changedMaterial['is_changed'] === true;
        $oldMaterialName = $isMaterialChanged ? $changedMaterial['name'] ?? '' : '';

        $changesFinishes = @$order_detail->finishes_changed;

        $addFinishes = @$changesFinishes['add'] ?? [];
        $removeFinishes = @$changesFinishes['remove'] ?? [];

        $finishesList = @$order_detail->all_finishing_name->pluck('name')->toArray();

        $finishesList = array_values(array_diff($finishesList, $removeFinishes));
        $thickness = @$order_detail->thickness_micro;

        $oldThickness = @$order_detail->thickness();
    @endphp
    <div
        style="margin-bottom: 10px; padding: 10px; background-color: #f8f9fa; border-radius: 5px; display: flex; justify-content: space-between; align-items: center;">
        <div class="processing-summary"
            style="display: flex;flex-direction: column;justify-content: flex-start;text-align: justify;">
            <div style="margin-bottom: 5px;">
                <strong style="font-size: 19px;">Material:</strong>
                @if ($isMaterialChanged)
                    <span style="color: green;"><span style="font-size: 17px;">{{ $materialName }}</span></span>
                    <span style="color: red;"><span style="font-size: 17px;">({{ $oldMaterialName }})</span></span>
                @else
                    <span style="font-size: 17px;">{{ $materialName }}</span>
                @endif
            </div>
            <div style="margin-bottom: 5px;"><strong style="font-size: 19px;">Finishes:</strong> <span
                    style="font-size: 17px;">{{ implode(', ', $finishesList) }}</span></div>
            @if (!empty($addFinishes))
                <div style="margin-bottom: 5px;"><strong style="font-size: 19px;">Add:</strong> <span
                        style="font-size: 17px; color: green;">{{ implode(', ', $addFinishes) }}</span></div>
            @endif
            @if (!empty($removeFinishes))
                <div><strong style="font-size: 19px;">Remove:</strong> <span
                        style="font-size: 17px; color: red;    ">{{ implode(', ', $removeFinishes) }}</span></div>
            @endif
            @if ($order_detail->type == 2)
                <div style="margin-bottom: 5px;">
                    <strong style="font-size: 19px;">Thickness:</strong>
                    @if ($oldThickness)
                        <span style="color: green;"><span style="font-size: 17px;">{{ $thickness }}</span></span>
                        <span style="color: red;"><span style="font-size: 17px;">({{ $oldThickness }})</span></span>
                    @else
                        <span style="font-size: 17px;">{{ $thickness }}</span>
                    @endif
                </div>
            @endif
        </div>
        <button type="button" class="btn btn-sm btn-secondary processing-collapse-btn" data-toggle="collapse"
            data-target="#editProcessingCollapse{{ $order_detail->id }}" aria-expanded="false"
            aria-controls="editProcessingCollapse{{ $order_detail->id }}"
            style="margin-left: 15px; border-radius: 50%; width: 45px; height: 45px; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4); transition: all 0.3s ease; cursor: pointer;">
            <i class="voyager-angle-down collapse-icon-{{ $order_detail->id }}"
                style="color: white; font-size: 18px; transition: transform 0.3s ease;"></i>
        </button>
    </div>
    <div class="collapse" id="editProcessingCollapse{{ $order_detail->id }}">
        <div class="card card-body">
            @include('vendor.voyager.us_customer_order_leatest.query.edit_processing')
        </div>
    </div>
</div>
