@php
    $selectedFinishes = [];
                if (!empty($order_detail->id)) {
                    $selectedFinishes = \App\QueryDetailFinishing::where('query_detail_id', $order_detail->id)
                        ->pluck('value', 'finishing_id')
                        ->toArray();
                }
                if (!$selectedFinishes) {
                    $__finishes = @$order_detail->all_finishing;
                    if ($__finishes instanceof \Illuminate\Support\Collection) {
                        $selectedFinishes = $__finishes->pluck('value', 'finishing_id')->toArray();
                    } elseif (is_array($__finishes)) {
                        foreach ($__finishes as $item) {
                            $item = is_array($item) ? (object) $item : $item;
                            if (!is_object($item)) {
                                continue;
                            }
                            $finishId = $item->finishing_id ?? null;
                            if ($finishId) {
                                $selectedFinishes[$finishId] = $item->value ?? null;
                            }
                        }
                    }
                }
                $subcategory = \App\Models\UsCustomerOrderImg::find($order_detail->image);
                // Laravel * matches across slashes, so calculate_price/.../edit must be excluded
                // from material active-only filtering below.
                $isCalculatePricePage = request()->is('admin/us-customer-order-latests/calculate_price/*');
    //            dd($order_detail);
                if ($subcategory->options->count() > 0) {
                    $all_finishes = $subcategory->options->pluck('id')->toArray();
                } else {
                    $all_finishes = \App\FinishingOption::where('file_type', $subcategory->type)->pluck('id')->toArray();
                }
                // Do not filter status_active here — finishing_set shows inactive finishes when
                // selected (with Disabled / Enable dropdown) so edit can block save until replaced.
                $finishes = \App\FinishingOption::with('attribute','children')->where("pricing", 0)->where('p_finish_id',null)->wherein('id', $all_finishes);
                $finishes = $finishes->orderBy('order_no', 'asc')->get()->groupBy('finishing_attribute');
                $all = [];
                foreach ($finishes as $attribute) {
                    foreach ($attribute as $finishoption){
                        if(@$finishoption->children){
                          $option=$finishoption->children;
                        }else{
                      $option=\App\FinishingOption::where('p_finish_id',$finishoption->id)->get();
                        }
                        $finishoption->subdetail=$option;
                    }
                    if(!@$attribute[0]->attribute){
                        // ddWithUserId(43,"done",$attribute);
                    }
                    $all[$attribute[0]->attribute->name] = $attribute;
                }
                $type = $subcategory->type;
                $finishes = $all;
                //if url contains edit then check active 1 else don't check active
                $isEditURL = request()->is('admin/us-customer-order-latests/*/edit') && !$isCalculatePricePage;
                // ddWithUserId(43, $isEditURL);
                $isCreateRfqURL = request()->is('admin/projects/*/create/rfq');
                $isInvoiceeditUrl = request()->is('admin/us-estimate-invoice/*/edit');
                $isQuoteChangeRequestUrl = request()->is('admin/quote-change-requests/create/*') || !empty($quoteChangeRequestMode);
                $checkActive = $isEditURL || $isCreateRfqURL || $isInvoiceeditUrl || $isQuoteChangeRequestUrl;

                if($checkActive){
                    $material = \App\Models\UsOrderMaterial::where('active', 1)->where('type', $subcategory->type)->orderBy('product_name')->get();
                    if (@$order_detail->board_id) {
                        $currentMaterial = \App\Models\UsOrderMaterial::where('id', $order_detail->board_id)->first();
                        if ($currentMaterial && (int) $currentMaterial->active !== 1 && !$material->contains('id', $currentMaterial->id)) {
                            $material = $material->prepend($currentMaterial);
                        }
                    }
                }else{
                    $material = DB::table("us_order_materials")->where('type', $subcategory->type)->orderBy('product_name')->get();
                }

                // ddWithUserId(43, $material->where('active',0)->first(),$checkActive);

                $optionsSelectType = $subcategory->options_select_type;
                $disable = true;

    $__finishesChanged = @$order_detail->finishes_changed;
    if (is_object($__finishesChanged)) {
        $__finishesChanged = get_object_vars($__finishesChanged);
    }
    $__auditFinishesChanged = @$order_detail->changed_finishings;
    if (is_object($__auditFinishesChanged)) {
        $__auditFinishesChanged = get_object_vars($__auditFinishesChanged);
    }
    $__addFinishes = array_values(array_unique(array_merge(
        @$__finishesChanged['add'] ?? [],
        @$__auditFinishesChanged['add'] ?? []
    )));
    $__removeFinishes = array_values(array_unique(array_merge(
        @$__finishesChanged['remove'] ?? [],
        @$__auditFinishesChanged['remove'] ?? []
    )));
    $__changedMaterial = @$order_detail->changed_material;
    $__prevMaterial = (is_array($__changedMaterial) && !empty($__changedMaterial['is_changed']))
        ? ($__changedMaterial['name'] ?? '')
        : '';
    $__oldThickness = 0;
    if (@$order_detail && method_exists($order_detail, 'thickness')) {
        $__oldThickness = (int) @$order_detail->thickness();
    }
    $__currThickness = (int) (@$order_detail->thickness_micro ?? 0);
    $__mobileChangePayload = [
        'add' => $__addFinishes,
        'remove' => $__removeFinishes,
        'prev_material' => $__prevMaterial,
        'material_changed' => $__prevMaterial !== '',
        'old_thickness' => $__oldThickness,
        'curr_thickness' => $__currThickness,
        'thickness_changed' => ($__oldThickness > 0 && $__currThickness > 0 && $__oldThickness !== $__currThickness),
    ];
    $__showMobileChanges = !empty($__addFinishes)
        || !empty($__removeFinishes)
        || $__prevMaterial !== ''
        || !empty($__mobileChangePayload['thickness_changed']);
@endphp
<div class="processing_data_section"
     data-mobile-changes="{{ e(json_encode($__mobileChangePayload)) }}">
    @if($__showMobileChanges)
        <div class="mobile-finish-changes" aria-label="Changed finishings">
            @if($__prevMaterial !== '')
                <div class="mobile-finish-changes__row mobile-finish-changes__material">
                    <strong>Material changed</strong>
                    <span class="mobile-finish-changes__new">{{ @$order_detail->material->product_name ?? 'Current' }}</span>
                    <span class="mobile-finish-changes__old">(was {{ $__prevMaterial }})</span>
                </div>
            @endif
            @if(!empty($__mobileChangePayload['thickness_changed']))
                <div class="mobile-finish-changes__row mobile-finish-changes__thickness">
                    <strong>Thickness changed</strong>
                    <span class="mobile-finish-changes__new">{{ $__currThickness }} Micron</span>
                    <span class="mobile-finish-changes__old">(was {{ $__oldThickness }} Micron)</span>
                </div>
            @endif
            @if(!empty($__addFinishes))
                <div class="mobile-finish-changes__row mobile-finish-changes__added">
                    <strong>Added</strong>
                    <span>{{ implode(' + ', $__addFinishes) }}</span>
                </div>
            @endif
            @if(!empty($__removeFinishes))
                <div class="mobile-finish-changes__row mobile-finish-changes__removed">
                    <strong>Removed</strong>
                    <span>{{ implode(' + ', $__removeFinishes) }}</span>
                </div>
            @endif
        </div>
    @endif
@include("vendor.voyager.us_customer_order_leatest.query.finishing_set")
</div>
