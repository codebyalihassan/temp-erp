<style>
    .new_rate1 {
        cursor: pointer;
    }

    .new_rate2 {
        cursor: pointer;
    }

    .new_rate3 {
        cursor: pointer;
    }
</style>
<div class="col-md-12 hide-on-collapse">
    <h3 class=" " style="padding: 8px;border-radius: 7px;background-color: rgb(222, 222, 222)">Project Detail</h3>
</div>

@php
    $isLinkedChild = !empty($order_detail->linked_query_detail_id);
    if ($isLinkedChild) {
        $order_detail->unit_cost1 = 0;
        $order_detail->unit_cost2 = 0;
        $order_detail->unit_cost3 = 0;
    }
    $allSkus = $order_detail->sku_all;
    $wps = @$order_detail->wps ?? [0,0,0];
    $qty = [$allSkus->sum("tier1"),$allSkus->sum("tier2"),$allSkus->sum("tier3")];

    $finishes = $order_detail->all_finishing_name->pluck("name")->toArray();
    $finishes = array_map('strtolower', $finishes);

    $isFoam = array_filter($finishes, function ($item){
        return strpos($item, "foam") !== false;
    });
    $isBlister = array_filter($finishes, function ($item){
        return strpos($item, "blister") !== false;
    });
    $previousSuggested = $order_detail->plans ? json_encode([$order_detail->unit_cost1,$order_detail->unit_cost2,$order_detail->unit_cost3]) : null;

    $qtyMatched = @$order_detail->same_qty_found ? json_decode($order_detail->same_qty_found) : [];
    $selected_tier = json_decode($order_detail->selected_tier) ?? [1, 2, 3];
//    $previousSuggested = $order_detail->unit_cost1 ? json_encode([$order_detail->unit_cost1,$order_detail->unit_cost2,$order_detail->unit_cost3]) : null;
//dd($order_detail->plans);
@endphp

<input type="hidden" class="id_of_order" value="{{$order_detail->id}}">
<input type="hidden" class="previous_suggested" value="{{$previousSuggested}}">
<div class="col-md-12 hide-on-collapse">
    <div class="row">
        <div class="col-md-3 col-xs-4 col-sm-4">
            @php
                $prevUpsId = $order_detail->previous_ups_service;
                $prevShipmentLabel = null;
                if ($prevUpsId !== null && !empty($ups_shipment_services)) {
                    $prevShipmentLabel = collect($ups_shipment_services)->firstWhere('id', $prevUpsId);
                    $prevShipmentLabel = $prevShipmentLabel ? $prevShipmentLabel->service : ('#'.$prevUpsId);
                }
            @endphp
            <label @if($prevShipmentLabel !== null) style="color:#c0392b;font-weight:600;" @endif>Select Service</label>

            <select data-type="{{$order_detail->type}}" class="form-control shipping_service_select "
                    required
                    @if(in_array($order_detail->ups_service,[2,9]))
                        style="background-color: {{$order_detail->ups_service == 2 ? '#22A7F0' : '#2ecc71'}} !important;color: white"
                    @endif
                    name="ups_service[]" @if($order_taking->status_order > 3) disabled @endif>
                <option value="">Please Select</option>

                @foreach(@$ups_shipment_services as $service)
                    @if(!($order_detail->type == 1) || in_array($service->id, [2, 5,8,9,10]))
                        <option value="{{@$service->id}}"
                                @if($service->id==$order_detail->ups_service) selected @endif
                                @if($service->id==7) class="displayShip" @endif
                                data-browse="{{@$service->time}}" data-time2="{{@$service->time2}}"
                        >{{@$service->service}}</option>
                    @endif
                @endforeach
            </select>

            @if($prevShipmentLabel !== null)
                <div style="margin-top:8px;font-size:14px;line-height:1.35;font-weight:500;color:#c0392b;">Previous shipment: <span style="text-decoration:line-through">{{ $prevShipmentLabel }}</span></div>
            @endif
        </div>
        <div class="col-md-3 col-xs-4 col-sm-4">
            <label>Turnaround Time</label>
            @include('vendor.voyager.us_customer_order_leatest.include.turnaround-time-select')
        </div>
        <div class="col-md-2 col-xs-2 col-sm-2">
            <label>Snap area</label>
            <input class="form-control" value=" {{round($order_detail->area_calculate_check['sa'],3)}}"  @if($order_detail->area >= $order_detail->area_calculate_check['sa'] * 0.95 && $order_detail->area <= $order_detail->area_calculate_check['sa'] * 1.05) @else style="color: red"@endif readonly>
        </div>
        <div class="col-md-2 col-xs-2 col-sm-2">
            <label>Short Flap area</label>
            <input class="form-control" value=" {{round($order_detail->area_calculate_check['sas'],3)}}"   @if($order_detail->area >= $order_detail->area_calculate_check['sas'] * 0.95 && $order_detail->area <= $order_detail->area_calculate_check['sas'] * 1.05) @else style="color: red"@endif readonly>
        </div>
        </div>
</div>
<div class="col-md-12 hide-on-collapse">
    <div class="row">

        <div class="col-md-6 col-xs-6 col-sm-6">
            <label>Project Name</label>
            <input type="text" class="form-control project_name" value="{{$order_detail->job_name}}"
                   @if($enable==1)  @else disabled @endif >
        </div>
        <div class="col-md-2 col-xs-2 col-sm-2">
            <label class="mobile-tooltip-trigger" data-tooltip-group="number-of-sku" style="cursor: pointer;">Number of Sku</label>
            @php
                $oldsku_qty=@$order_detail->noofsku();

            @endphp

            <div class="mobile-tooltip-wrapper" data-tooltip-group="number-of-sku">
                <input type="number" class="form-control no_of_sku" value="{{$order_detail->no_of_qty}}"
                       @if($enable==1)  @else disabled
                       @endif  style="font-weight:bolder;color:{{color_change($oldsku_qty,$order_detail->no_of_qty)}}"
                        data-placement="right">
                <div class="mobile-tooltip">{{$order_detail->noofsku()}}</div>
            </div>
        </div>
{{--        @dd($order_detail->change_area())--}}

        <div class="col-md-2 col-xs-2 col-sm-2">
            <label class="mobile-tooltip-trigger" data-tooltip-group="area" style="cursor: pointer;">Area
                @php
        $area = isset($order_detail->area) ? (int) $order_detail->area : 0;
        $min = isset($order_detail->area_layout_final) ? (int) ($order_detail->area_layout_final * 0.95) : 0;
        $max = isset($order_detail->area_layout_final) ? (int) ($order_detail->area_layout_final * 1.05) : 0;
//        if(auth()->user()->id==54){
//            dump($area,$min,$max);
//        }
                @endphp
                @if($area >= $min && $area <= $max)

                    @else
                    <span class="blinknew">Check Area</span>
                    <style>
                        .blinknew {
                            color: red;
                            font-weight: bold;
                            animation: blinker 1s linear infinite;
                        }

                        @keyframes blinker {
                            50% {
                                opacity: 0;
                            }
                        }
                    </style>
                @endif
            </label>

            <div class="mobile-tooltip-wrapper" data-tooltip-group="area">
                <input type="number" class="form-control no_of_sku" value="{{round($order_detail->area,3)}}"
                      data-placement="right"
                       style="color:{{color_change($order_detail->area,$order_detail->change_area())}}"
                       @if($enable==1)  @else disabled @endif>
                <div class="mobile-tooltip">Area: {{@$order_detail->change_area()}}</div>
            </div>
        </div>
        <div class="col-md-2 col-xs-2 col-sm-2">
            <label>View CAD</label>
            @if($order_detail->pdf_id!=null)
            <a href="{{asset('/admin/pending-dielines/'.$order_detail->pdf_id.'?dieline=1')}}" target="_blank" class="btn btn-success">View Cad</a>
            @endif
        </div>

        <input type="hidden" class="editid" value="{{$order_detail->id}}" name="editid[]">


    </div>
</div>
<div class="col-md-12 hide-on-collapse">

    <table class="asad" style="width: 100%">
        <thead>
        <tr>
            <th>
                <div class="col-md-12">
                    <div class="row ">

                        <div class="col-md-6 col-xs-6 col-sm-6" style="display: flex; align-items: flex-start; justify-content: flex-end; padding-top: 4px;">
                            @if(@$key11==0)
                                <button type="button"
                                        class="btn btn-sm btn-default share-pricing-totals-modal-btn"
                                        data-toggle="modal"
                                        data-target="#sharePricingTotalsModal"
                                        title="View tier &amp; project breakdown"
                                        style="border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,.12);">
                                    <i class="voyager-eye"></i>
                                </button>
                            @endif
                        </div>
                        @php $detailPlans = json_decode($order_detail->plans);@endphp


                        @for($i = 1; $i <= 3; $i++)
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                @if(@$key11==0)
                                    <p class="text-black project_product_cost{{$i}}"></p>
                                    <p class="text-black project_calculated_cost{{$i}}"></p>
                                    <p class="text-black project_suggested_cost{{$i}}"></p>
                                    <p style="border-top: 1px #ddd;" class="text-black plan_total_cost{{$i}}"></p>
                                @endif

                                <select name="plan" class="form-control plan plan{{$i}}" data-tier="{{$i}}">
                                    @foreach(array_keys($priceCalculation) as $machine)
                                        @continue(!empty($machine29PlanMethods[$machine]))
                                        <option @if($detailPlans && $detailPlans[$i-1] == $machine) selected
                                                @endif value="{{$machine}}">{{$machine}}</option>
                                    @endforeach
                                </select>

                            </div>
                        @endfor

                    </div>
                </div>

            </th>

        </tr>
        <tr class="hide-on-collapse">
            <th>
                <div class="col-md-12">
                    <div class="row ">

                        <div class="col-md-6 col-xs-6 col-sm-6">
                            <label style="display: flex">Sku Name</label>
                        </div>
                        @for($i=1; $i<=3;$i++)
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <label>Tier {{$i}}</label>
                                <a style="text-decoration: none;height: 25px;margin-left: 10px;background-color: grey;margin-top: -6px;"
                                   target="_blank" class="btn btn-success plan-link{{$i}}"
                                   @if($isQuote && $detailPlans)
                                       href="{{url("admin/show_plan")}}/{{$priceCalculation[$detailPlans[$i-1]][$i]["id"]}}"
                                    @endif
                                >
                                    <i class="voyager-eye"></i>
                                </a>
                            </div>
                        @endfor

                    </div>
                </div>

            </th>

        </tr>

        </thead>
        <tbody class="appendsku">

        @foreach($allSkus as $keySku=>$singleSku)
            <tr class="@if($keySku!=0) countsku @endif hide-on-collapse">
                <td>
                    <div class="col-md-12">
                        <div class="row">
                            <div class="col-md-6 col-xs-6 col-sm-6">
                                <input type="text" class="form-control sku_name" value="{{$singleSku->name}}"
                                       placeholder="Sku Name" required @if(@$enable==1)  @else disabled @endif>
                            </div>

                            @for($i = 1; $i <= 3; $i++)
                                @php $tier = "tier$i"; @endphp
                                <div class="col-md-2 col-xs-2 col-sm-2">
                                    <input type="number" step="any" min="1" class="form-control sku_qty{{$i}}" required
                                           value="{{$singleSku[$tier]}}"
                                           placeholder="Tier {{$i}}" @if($enable==1)  @else disabled @endif>
                                </div>
                            @endfor
                        </div>

                    </div>
                </td>
            </tr>
        @endforeach
        <hr>
        @php
            $prevVersionQtyMatch = [1 => [], 2 => [], 3 => []];

    if(sameQtyIndication()==true){
        $versions = $order_detail->versions()->orderBy('id', 'asc')->get(['id','query_detail_id','no_of_qty','sku_qty1','sku_qty2','sku_qty3']);

        $currentQtys = [
            1 => array_sum($sku1),
            2 => array_sum($sku2),
            3 => array_sum($sku3),
        ];

        $lastVersion = $versions->last();
        $lastQtys = is_object($lastVersion) ? [
            1 => array_sum(json_decode($lastVersion->sku_qty1 ?? '[]', true) ?? []),
            2 => array_sum(json_decode($lastVersion->sku_qty2 ?? '[]', true) ?? []),
            3 => array_sum(json_decode($lastVersion->sku_qty3 ?? '[]', true) ?? []),
        ] : [1=>0,2=>0,3=>0];

        // If last version == current → show nothing
        if ($lastQtys != $currentQtys) {
            $seen = [];

            foreach ($versions as $versionIndex => $ver) {
                if (!is_object($ver)) continue;

                $versionQtys = [
                    1 => array_sum(json_decode($ver->sku_qty1 ?? '[]', true) ?? []),
                    2 => array_sum(json_decode($ver->sku_qty2 ?? '[]', true) ?? []),
                    3 => array_sum(json_decode($ver->sku_qty3 ?? '[]', true) ?? []),
                ];

                // Skip duplicates
                $hash = md5(json_encode($versionQtys));
                if (isset($seen[$hash])) continue;
                $seen[$hash] = true;

                // Skip if exact same as current
                if ($versionQtys == $currentQtys) continue;

                foreach ([1, 2, 3] as $t) {
                    $currentQty = $currentQtys[$t];
                    foreach ([1, 2, 3] as $verTier) {
                        $verQty = $versionQtys[$verTier];
                        $tolerance = $currentQty * 0.10;
                        if ($verQty > 0 && abs($verQty - $currentQty) <= $tolerance) {
                            $prevVersionQtyMatch[$t][] = [
                                'qty'             => $verQty,
                                'query_detail_id' => $ver->id ?? null,
                                'version_index'   => $versionIndex,
                            ];
                        }
                    }
                }
            }
        }
    }
        @endphp


        @if(Auth::user()->hasRole('admin'))


            <tr>
                <td style="padding-bottom:0">
                    <div class="col-md-12">
                        <div class="row">


                            <div class="col-md-6-xs-6 col-sm-6">

                                <h3 class="mobile-tooltip-trigger" data-tooltip-group="total-qty" style="display: flex;justify-content: end;font-size: 20px;cursor: pointer;">Total Qty:</h3>
                            </div>


                            @for($i = 1; $i <= 3; $i++)
                                <div class="col-md-2 col-xs-2 col-sm-2">
                                    <div class="mobile-tooltip-wrapper" data-tooltip-group="total-qty">
                                        <div class="mobile-tooltip">Qty: {{$order_detail->change_qty()[$i-1]}}</div>
                                        <input type="number" step="any" min="1"
                                               class="form-control qty{{$i}}_main qty_main  qty_main{{$i}} qty-main-refrel @if(in_array($qty[$i-1],$qtyMatched)) fade-highlight @endif"
                                               data-number="{{$i}}"
                                               style="font-weight: bolder;color: {{color_change($order_detail->change_qty()[$i-1],$qty[$i-1])}}"
                                               data-toggle="tooltip"
                                               data-placement="right"
                                               value="{{$qty[$i-1]}}" placeholder="Tier {{$i}}"
                                               readonly>
                                        @if(!empty(@$prevVersionQtyMatch[$tier_number]) && sameQtyIndication()==true)
                                            @php
                                                $currentTierQty = $qty["sku_total"];
                                                $closestMatch = collect($prevVersionQtyMatch[$tier_number])
                                                    ->sortBy(fn($m) => abs($m['qty'] - $currentTierQty))
                                                    ->first();
                                            @endphp
                                            <div style="margin-top:4px;font-size:12px;color:#555;display:flex;align-items:center;gap:6px;">
                                                <span>Prev: <strong>{{$closestMatch['qty']}}</strong></span>
                                                <a onclick="showDetails(this)"
                                                   data-action="https://erp.print247.us/admin/quote-version/{{$closestMatch['query_detail_id']}}?versioncheck={{$closestMatch['version_index']}}"
                                                   class="btn btn-info btn-sm"
                                                   style="font-size:11px;padding:2px 6px;background:#b7b7b7;border:none;">
                                                    <span class="voyager-eye"></span>
                                                </a>
                                            </div>
                                        @endif

                                    </div>
                                </div>

                            @endfor
                        </div>
                    </div>
                </td>
            </tr>
            @if(@$_REQUEST['pricecheck']==1)
                <tr class="suggested hide-on-collapse">
                    <td>
                        <div class="col-md-12 ">
                            <div class="row">

                                <div class="col-md-6-xs-6 col-sm-6 removeShowDiv">

                                    <h3 style="display: flex;justify-content: end;align-items: center;font-size: 20px;">Suggested Unit
                                        Price: @include('vendor.voyager.query_pricing.appendimportantfinish')
                                            @include('vendor.voyager.us_customer_order_leatest.include.ai-pricing-suggestion', ['selected_tier' => $selected_tier])
                                            @if ((int) ($order_detail->image ?? 0) !== 166 && (int) ($order_detail->type ?? 0) < 4)
                                                @include('vendor.voyager.us_customer_order_leatest.include.estimation-ai-suggestion')
                                            @endif
                                            @if (checkUserRoles('developer'))
                                                <button type="button"
                                                        class="btn btn-xs sqty-btn"
                                                        data-detail-id="{{ $order_detail->id }}"
                                                        onclick="return window.openSuggestQtyModal(this);"
                                                        title="Suggest minimum qty for a target unit price">
                                                    Suggest Qty
                                                </button>
                                            @endif
                                    </h3>
                                </div>

                                @php
                                    $oldTotalPrices = [];
                                    $oldFinalCosts = [];
                                    $oldSuggestedPrice = [];
                                    $oldSuggested = json_decode($order_detail->old_suggested);
                                @endphp
                                @for($i=1; $i<=3;$i++)
                                    @php
                                        $columnKeyName = "unit_cost$i";
                                        if($isQuote){
                                            $suggestedOld = $oldSuggested ? $oldSuggested[$i-1] : 0;
                                        }else{
                                            if($order_detail->plans->count()>0){
                                                $suggestedOld = $oldSuggested ? $oldSuggested[$i-1] : 0;
                                            }else{
                                                $suggestedOld = @$order_detail["unit_cost$i"] ?? (@$order_detail["unit_price$i"] ?? 0);
                                            }
                                        }
                                        $total = $suggestedOld * $qty[$i-1];

                                        $oldSuggestedPrice[] = $suggestedOld;
                                        $oldTotalPrices[] = $total;
                                        $oldFinalCosts[] = $total / $wps[$i-1];
                                        $color = "yellow";
                                        $textContent = "=";

                                        if($isQuote){
                                            $suggestedNew = round($order_detail[$columnKeyName],3);
                                            $suggestedOld = round($suggestedOld,2);
                                            if($suggestedNew !== $suggestedOld){
                                                if($suggestedNew > $suggestedOld){
                                                    $textContent = '<i class="fa-solid fa-arrow-up"></i>';
                                                    $color = "green";
                                                }else{
                                                    $textContent = '<i class="fa-solid fa-arrow-down"></i>';
                                                    $color = "red";
                                                }
                                            }
                                        }


                                    @endphp
                                    <div class="col-md-2 col-xs-2 col-sm-2" style="display: flex;align-items: center">
                                    <span class="comparison comparison{{$i}}" style="font-size:20px;color: {{$color}}">
                                        {!! $textContent !!}
                                    </span>
                                        <input type="number" step="any" min="0" @if($isQuote) disabled @endif
                                        class="form-control unit_cost{{$i}} suggested-unit-price"
                                               data-number="{{$i}}" required
                                               style="background-color: aquamarine !important;"
                                               placeholder="Tier {{$i}}"
                                               value="{{ $isQuote ? $suggestedNew : ""}}"
                                               name="unit_cost{{$i}}[]">
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </td>
                </tr>

            @else

                <tr class="hide-on-collapse"
                    style="border-top: 1px solid black !important;background: #ffff9c;margin-top: 10px">
                    <td style="padding-bottom:0">
                        <div class="col-md-12">
                            <div class="row">
                                <div class="col-md-6-xs-6 col-sm-6">

                                    <h3 style="display: flex;justify-content: end;font-size: 20px">
                                        Single Unit Weight / Gram:</h3>
                                </div>
                                <div class="col-md-6 col-xs-6 col-sm-6">
                                    <input type="number" step="any" min="0" name="weight"
                                           class="form-control weight_single"
                                           style="@if($order_detail->type==4) @if(@$order_detail->weight>$order_detail->vol_weight) background:lightblue !important; @endif @endif"
                                           value="{{round($order_detail->weight,3)}}" placeholder="Weight"
                                           @if($enable==1)  @else readonly @endif>
                                </div>

                            </div>
                        </div>

                    </td>
                </tr>
                <tr class="hide-on-collapse" style="background: #ffff9c;">
                    <td style="padding-bottom:0">
                        <div class="col-md-12">
                            <div class="row">
                                <div class="col-md-6-xs-6 col-sm-6">

                                    <h3 style="display: flex;justify-content: end;font-size: 20px">Weight/Shipment:</h3>
                                </div>

                                @for($i = 0; $i < 3; $i++)
                                    <div class="col-md-2 col-xs-2 col-sm-2">
                                        <input type="number" step="any" min="0"
                                               class="form-control shipment_weight_per_kg{{$i}} shipment_weight"
                                               name="wps[]"
                                               value="{{round(@$wps[$i],3)}}"
                                               placeholder="Tier {{$i+1}}"
                                               @if($enable==1)  @else readonly @endif>
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </td>
                </tr>
                {{--            @if(Auth::user()->id == 43)--}}
                {{--                @dd($isQuote,$order_detail->shipment_cost_unit)--}}
                {{--                @endif--}}
                <tr class="hide-on-collapse" style="background: #ffff9c;">
                    <td>
                        <div class="col-md-12">
                            <div class="row">

                                <div class="col-md-6-xs-6 col-sm-6">

                                    <h3 style="display: flex;justify-content: end;font-size: 20px">Shipment Cost /
                                        Unit:</h3>
                                </div>

                                @php $shipmentCostUnit = json_decode($order_detail->shipment_cost_unit); @endphp

                                @for($i = 0; $i < 3; $i++)
                                    <div class="col-md-2 col-xs-2 col-sm-2">
                                        <input type="number" step="any" min="0"
                                               class="form-control shipment-cost-unit{{$i+1}} shipment-cost-unit"
                                               name="shipment_cost_unit[]"
                                               value="{{@$shipmentCostUnit && $isQuote ? round($shipmentCostUnit[$i],3) : ""}}"
                                               placeholder="Tier {{$i+1}}"
                                               @if($enable==1)  @else readonly @endif>
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </td>
                </tr>
                <tr class="hide-on-collapse" style="background: #ffff9c;">
                    <td>
                        <div class="col-md-12">
                            <div class="row">

                                <div class="col-md-6-xs-6 col-sm-6">

                                    <h3 style="display: flex;justify-content: end;font-size: 20px">Shipment Cost /
                                        KG:</h3>
                                </div>
                                @php $shipmentCostPerKG = json_decode($order_detail->shipment_cost_per_kg); @endphp
                                @for($i = 0; $i < 3; $i++)
                                    <div class="col-md-2 col-xs-2 col-sm-2">
                                        <input type="number" step="any" min="0"
                                               value=""
                                               class="form-control shipment-cost-per-kg shipment-cost-per-kg{{$i+1}}"
                                               @if($enable==1)  @else readonly @endif>
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </td>
                </tr>
                <tr style="background: #ffff9c;">
                    <td>
                        <div class="col-md-12">
                            <div class="row">

                                <div class="col-md-6-xs-6 col-sm-6">

                                    <h3 style="display: flex;justify-content: end;font-size: 20px">Total Shipment
                                        Cost </h3>
                                </div>
                                @php $totalShipmentCost = json_decode($order_detail->total_shipment_cost); @endphp
                                @for($i = 0; $i < 3; $i++)
                                    <div class="col-md-2 col-xs-2 col-sm-2">
                                        <input type="number" step="any" min="0"
                                               class="form-control total_shipment_cost total_shipment_cost{{$i+1}}"
                                               placeholder="Tier {{$i+1}}"
                                               value="{{$totalShipmentCost && $isQuote ? round($totalShipmentCost[$i],3) : ""}}"
                                               @if($enable==1)  @else readonly @endif>
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </td>
                </tr>
                <tr class="product-cost-row hide-on-collapse" style="background: #aef8ae;">
                    <td>
                        <div class="col-md-12">
                            <div class="row">

                                <div class="col-md-6-xs-6 col-sm-6">

                                    <h3 style="display: flex;justify-content: end;font-size: 20px">Product Cost /
                                        Unit:</h3>
                                </div>
                                @php $productCost = json_decode($order_detail->product_cost); @endphp
                                @for($i = 1; $i <= 3; $i++)
                                    <div class="col-md-2 col-xs-2 col-sm-2">
                                        <input type="number" step="any" min="0"
                                               class="form-control product_cost_new product_cost_new{{$i}}"
                                               placeholder="Tier {{$i}}"
                                               value="{{$productCost && $isQuote ? round($productCost[$i-1],3) : ""}}"
                                               @if($enable==1)  @else readonly @endif>
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </td>
                </tr>
                <tr class="hide-on-collapse" style="background: #aef8ae;">
                    <td>
                        <div class="col-md-12">
                            <div class="row">

                                <div class="col-md-6-xs-6 col-sm-6">

                                    <h3 style="display: flex;justify-content: end;font-size: 20px">Product Cost /
                                        KG:</h3>
                                </div>
                                @php $productCostPerKG = json_decode($order_detail->product_cost_per_kg); @endphp
                                @for($i = 1; $i <= 3; $i++)
                                    <div class="col-md-2 col-xs-2 col-sm-2">
                                        <input type="number" step="any" min="0"
                                               class="form-control  product_cost_per_kg product_cost_per_kg{{$i}}"
                                               value="{{$productCostPerKG && $isQuote ? round($productCostPerKG[$i-1],3) : ""}}"
                                               @if($enable==1)  @else readonly @endif>
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </td>
                </tr>
                <tr style="background: #aef8ae;">
                    <td>
                        <div class="col-md-12">
                            <div class="row">

                                <div class="col-md-6-xs-6 col-sm-6">

                                    <h3 style="display: flex;justify-content: end;font-size: 20px">Total Product
                                        Cost:</h3>
                                </div>

                                @php $totalProductCost = json_decode($order_detail->total_product_cost); @endphp
                                @for($i = 0; $i < 3; $i++)
                                    <div class="col-md-2 col-xs-2 col-sm-2">
                                        <input type="number" step="any" min="0"
                                               class="form-control total_product_cost total_product_cost{{$i+1}}"
                                               placeholder="Tier {{$i+1}}"
                                               value="{{$totalProductCost && $isQuote ? round($totalProductCost[$i],3) : ""}}"
                                               @if($enable==1)  @else readonly @endif>
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </td>
                </tr>
                <tr class="hide-on-collapse" style="background: #aef8ae;">
                    <td>
                        <div class="col-md-12">
                            <div class="row">

                                <div class="col-md-6-xs-6 col-sm-6">

                                    <h3 style="display: flex;justify-content: end;font-size: 20px">Total Unit Price
                                        :</h3>
                                </div>

                                @php $totalUnitPrice = json_decode($order_detail->total_unit_price); @endphp
                                @for($i=0; $i<3;$i++)
                                    <div class="col-md-2 col-xs-2 col-sm-2">
                                        <input type="number" step="any" min="0" class="form-control total-unit-price"
                                               placeholder="Tier {{$i}}"
                                               value="{{$totalUnitPrice && $isQuote ? round($totalUnitPrice[$i],3) : ""}}"
                                               @if($enable==1)  @else readonly @endif>
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </td>
                </tr>
                @if(@$isFoam || @$isBlister)
                    <tr class="hide-on-collapse" style="border-top: 1px solid black !important;background: #aef8ae;">
                        <td>
                            <div class="col-md-12">
                                <div class="row">

                                    <div class="col-md-6-xs-6 col-sm-6">

                                        <h3 style="display: flex;justify-content: end;font-size: 20px">Extra Pricing
                                            :</h3>
                                    </div>

                                    @php $extraPrices = json_decode($order_detail->extra_prices); @endphp
                                    @for($i=0; $i<3;$i++)
                                        @php $extraPriceValue = $extraPrices && $isQuote ? round(@$extraPrices[$i],3) : 0; @endphp
                                        <div class="col-md-2 col-xs-2 col-sm-2">
                                            <input type="number" step="any" min="0"
                                                   class="form-control extra_price extra_price{{$i+1}}"
                                                   value="{{$extraPriceValue}}"
                                                   placeholder="Tier {{$i+1}}" data-number="{{$i+1}}"
                                                   data-old_extra_price="{{$extraPriceValue}}"
                                                   name="extra_price[]" required>
                                        </div>
                                    @endfor
                                </div>
                            </div>
                        </td>
                    </tr>
                @endif
                <tr class="hide-on-collapse" style="background: lightblue;">
                    <td>
                        <div class="col-md-12">
                            <div class="row">
                                <div class="col-md-6-xs-6 col-sm-6">
                                    <h3 style="display: flex;justify-content: end;font-size: 20px">Premium
                                        Percentage:</h3>
                                </div>
                                @php
                                    $premiumPercentage = json_decode($order_detail->premium_percentage, true);
                                    $premiumPercentage = is_array($premiumPercentage) ? $premiumPercentage : [];
                                @endphp
                                @for($i=0; $i<3;$i++)
                                @php $percentage = $isQuote ? trim(str_replace('%', '', $premiumPercentage[$i])) : ''; @endphp
                                    <div class="col-md-2 col-xs-2 col-sm-2">
                                        <input type="text" class="form-control premium_percentage"
                                               value="{{ $isQuote && isset($percentage) && is_numeric($percentage) ? round((float) $percentage, 3) : '' }} %"
                                               placeholder="Tier {{$i+1}}"
                                               @if($enable==1)  @else readonly @endif>
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </td>
                </tr>
                <tr class="hide-on-collapse" style="background: lightblue;">
                    <td>
                        <div class="col-md-12">
                            <div class="row">
                                <div class="col-md-6-xs-6 col-sm-6">
                                    <h3 style="display: flex;justify-content: end;font-size: 20px">Premium Amount:</h3>
                                </div>
                                @php
                                    $premiumAmount = json_decode($order_detail->premium_amount, true);
                                    $premiumAmount = is_array($premiumAmount) ? $premiumAmount : [];
                                @endphp
                                @for($i=0; $i<3;$i++)
                                    <div class="col-md-2 col-xs-2 col-sm-2">
                                        <input type="number" step="any" min="0" class="form-control premium_amount"
                                               placeholder="Tier {{$i+1}}"
                                               value="{{ $isQuote && isset($premiumAmount[$i]) && is_numeric($premiumAmount[$i]) ? round((float) $premiumAmount[$i], 3) : '' }}"
                                               @if($enable==1)  @else readonly @endif>
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </td>
                </tr>
                <tr class="hide-on-collapse" style="background: lightblue;">
                    <td>
                        <div class="col-md-12">
                            <div class="row">

                                <div class="col-md-6-xs-6 col-sm-6">

                                    <h3 class="mobile-tooltip-trigger" data-tooltip-group="calculated-price" style="display: flex;justify-content: end;font-size: 20px;cursor: pointer;">Calculated Unit Price
                                        :</h3>
                                </div>
                                @php $calculatedUnitPrice = []; @endphp
                                @for($i=0; $i<3;$i++)
                                    @php $columnKeyName = "actual_cost".($i+1); $calculatedUnitPrice[$i+1] = round(@$order_detail[$columnKeyName],3);@endphp
                                    <div class="col-md-2 col-xs-2 col-sm-2 calculated-main-div">
                                        <div class="mobile-tooltip-wrapper" data-tooltip-group="calculated-price">
                                            <div class="mobile-tooltip">{{@$order_detail->change_actual_price()[$i]}}</div>
                                            <span style="background-color: black;z-index: 333333333;opacity: 0.8;top: -18px;left: 31%;padding: 0 5px;border-radius: 5px;color: white;" class="tooltip hide">{{@$order_detail->change_actual_price()[$i]}}</span>
                                            <input type="number" step="any" min="0"
                                                   class="form-control calculated-unit-price @if($isBlur) blur-input @endif" data-res="{{$calculatedUnitPrice[$i+1]}}"
                                                   placeholder="Tier {{$i}}" data-number="{{$i+1}}"
                                                   value="{{ $isQuote ? $calculatedUnitPrice[$i+1] : ""}}" title="{{@$order_detail->change_actual_price()[$i]}}"
                                                   @if($enable==1)  @else readonly @endif >
                                        </div>
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </td>
                </tr>
                <tr class="suggested hide-on-collapse" style="background: lightblue;">
                    <td>
                        <div class="col-md-12 ">
                            <div class="row">

                                <div class="col-md-6-xs-6 col-sm-6 removeShowDiv">

                                    <h3 class="removeShowDiv mobile-tooltip-trigger" data-tooltip-group="suggested-price"
                                        style="display: flex;justify-content: end;align-items: center;font-size: 20px;cursor: pointer;">Suggested Unit
                                        Price: @include('vendor.voyager.query_pricing.appendimportantfinish')
                                        @include('vendor.voyager.us_customer_order_leatest.include.ai-pricing-suggestion', ['selected_tier' => $selected_tier])
                                        @if ((int) ($order_detail->image ?? 0) !== 166 && (int) ($order_detail->type ?? 0) < 4)
                                            @include('vendor.voyager.us_customer_order_leatest.include.estimation-ai-suggestion')
                                        @endif
                                        @if (checkUserRoles('developer'))
                                            <button type="button"
                                                    class="btn btn-xs sqty-btn"
                                                    data-detail-id="{{ $order_detail->id }}"
                                                    onclick="return window.openSuggestQtyModal(this);"
                                                    title="Suggest minimum qty for a target unit price">
                                                Suggest Qty
                                            </button>
                                        @endif
                                    </h3>
                                    @include('vendor.voyager.us_customer_order_leatest.include.product-dimensions')
                                </div>
                                @php
                                    $oldTotalPrices = [];
                                    $oldFinalCosts = [];
                                    $oldSuggestedPrice = [];
                                    $oldSuggested = json_decode($order_detail->old_suggested);
                                    $secondaryFacilities = json_decode($order_detail->secondary_facilities ?? '', true);
                                    if (!is_array($secondaryFacilities)) {
                                        $secondaryFacilities = ['', '', ''];
                                    }
                                @endphp

                            @for($i=1; $i<=3;$i++)
                                    @php
                                        $columnKeyName = "unit_cost$i";
                                        if($isQuote){
                                            $suggestedOld = $oldSuggested ? $oldSuggested[$i-1] : 0;
                                        }else{

                                            if($order_detail->plans){
                                                $suggestedOld = $oldSuggested ? $oldSuggested[$i-1] : 0;
                                            }else{
                                                $suggestedOld = @$order_detail["unit_cost$i"] ?? (@$order_detail["unit_price$i"] ?? 0);
                                            }
                                                                                            $suggestedOld = @$order_detail["unit_price"][$i-1] ?? (@$order_detail["unit_price"][$i-1] ?? 0);

                                        }
                                        $total = $suggestedOld * $qty[$i-1];

                                        $oldSuggestedPrice[] = $suggestedOld;
                                        $oldTotalPrices[] = $total;
                                        $singleWPS = $wps[$i-1];
                                        $oldFinalCosts[] = $wps[$i-1] != 0 ? $total / $wps[$i-1] : $total;
                                        $color = "yellow";
                                        $textContent = "=";

                                        if($isQuote){
                                            $suggestedNew = round($order_detail[$columnKeyName],4);
                                            $suggestedOld = round($suggestedOld,2);
                                            if($suggestedNew !== $suggestedOld){
                                                if($suggestedNew > $suggestedOld){
                                                    $textContent = '<i class="fa-solid fa-arrow-up"></i>';
                                                    $color = "green";
                                                }else{
                                                    $textContent = '<i class="fa-solid fa-arrow-down"></i>';
                                                    $color = "red";
                                                }
                                            }
                                        }

                                        $old_query_suggested_price=json_decode(@$order_detail->old_suggested_price);
                                        $tooltipText = @$order_detail->old_detail_id!=null ? "Old Quote Price: {$old_query_suggested_price[$i-1]}" : "";
                                    @endphp
                                    <div class="parentSingle col-md-2 col-xs-2 col-sm-2 suggested-parent-div"
                                         data-detail-id="{{ $order_detail->id }}"
                                         data-tier="{{ $i }}"
                                         data-secondary="{{ $secondaryFacilities[$i - 1] ?? '' }}"
                                         style="display: flex;flex-direction:column;align-items: center;margin-bottom: 0px;">
                                        @if(checkUserRoles('admin'))
                                        <input type="hidden" class="secondary-facility-input" name="secondary_facility[{{ $order_detail->id }}][]" value="{{ ($secondaryFacilities[$i - 1] ?? '') === 'colorwing' ? 'colorwing' : '' }}">
                                        @endif
                                        <div class="mobile-tooltip-wrapper" data-tooltip-group="suggested-price" style="width: 100%;">
                                            @if($tooltipText)
                                                <div class="mobile-tooltip">{{$tooltipText}}</div>
                                            @endif
                                            <div style="display: flex;align-items: center;">
                                                <span class="comparison comparison{{$i}}" style="font-size:20px;color: {{$color}}">
                                                    {!! $textContent !!}
                                                </span>


                                                <div
                                                    @if($order_detail->ups_service == 5 || $order_detail->ups_service == 10) style="margin-top: -7px;@endif"> @if($order_detail->ups_service == 5 || $order_detail->ups_service == 10)
                                                        <span style="color: black;font-weight: bold">Ex Work</span>
                                                    @endif
                                                    @if($order_taking->tags == 1)
                                                        <span style="color: black;font-weight: bold">Reprint</span>
                                                    @elseif($order_taking->tags == 2)
                                                        <span style="color: black;font-weight: bold">Damage</span>
                                                    @elseif($order_taking->tags == 3)
                                                        <span style="color: black;font-weight: bold">Short Qty</span>
                                                    @endif
                                                    <input type="number" step="any" min="0" 
                                                    {{-- @if($isQuote && !(checkUserRoles('it_department') && @$_REQUEST['update_quote'] == 2)) disabled @endif --}}

                                                        data-suggested="{{@$order_detail->samedata[$i-1]}}"
                                                    class="form-control unit_cost{{$i}} suggested-unit-price @if($isBlur && @$suggestedNew == @$calculatedUnitPrice[$i]) blur-input @endif sugested-main-price"
                                                        data-number="{{$i}}" required
                                                        style="background-color: aquamarine !important;"
                                                        placeholder="Tier {{$i}}"
                                                        value="{{ $isQuote ? $suggestedNew : ""}}"
                                                        name="unit_cost{{$i}}[]"  ok="{{@$suggestedNew}}">
                                                </div>
                                            </div>
                                        </div>
                                        @unless(request()->routeIs('us-customer-order-latests-mobile.*') || (($device ?? null) === 'mobile') || request()->boolean('mobile_app'))
                                        <div class="showDiv hide" style="margin-top: 5px">
                                            @if(in_array(Auth::user()->id,[17,43,54]))
                                                <table class="table table-bordered">
                                                    <thead>
                                                    <th>Quote No</th>
                                                    <th>Unit Price</th>
                                                    </thead>
                                                    <tbody>
                                                    @if(@$order_detail->samedata && count($order_detail->samedata)>0)
                                                        @foreach($order_detail->samedata as $keysibling=>$sibling)
                                                            <td><a target="_blank" style="text-decoration: none" href="{{url("admin/us-customer-order-latests/calculate_price/web/$keysibling/edit?ref=1")}}"><b style="font-weight: 900">{{@$keysibling}}</b></a></td>
                                                            <td><b style="font-weight: 900">{{@$sibling[$i]}}</b></td>
                                                        @endforeach
                                                    @endif
                                                    </tbody>
                                                </table>
                                            @endif
                                        </div>
                                        @endunless
                                            @php
                                            $planNameForFlag = @$detailPlans[$i-1];
                                            $country = getCountryFromMachineName($planNameForFlag);
                                            $isColorWingPlan = is_string($planNameForFlag) && stripos($planNameForFlag, 'ColorWing') !== false;
                                            $canSetSecondary = in_array($country, ['china', 'usa'], true);
                                            @endphp
                                            @if(@$country)
                                            <div class="plan-flag" style="display:flex;align-items:center;gap:4px;margin-top:2px;">
                                                <img class="{{$country}}" src="{{url("images/$country.png")}}"
                                                     alt="{{strtoupper($country)}}"
                                                     @if($canSetSecondary && checkUserRoles('admin')) title="Double-click to set ColorWing" @endif
                                                     style="width:28px;height:18px;object-fit:cover;@if($canSetSecondary && checkUserRoles('admin'))cursor:pointer;@endif">
                                                @if($canSetSecondary && ($secondaryFacilities[$i - 1] ?? '') === 'colorwing')
                                                    <span class="secondary-facility-label" style="font-size:10px;font-weight:700;color:#0f766e;line-height:1;">ColorWing</span>
                                                @endif
                                                @if($isColorWingPlan)
                                                    <span class="colorwing-flag-label" style="font-size:10px;font-weight:700;color:#0f766e;line-height:1;">ColorWing</span>
                                                @endif
                                            </div>
                                            @endif
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </td>
                </tr>
                @include('vendor.voyager.us_customer_order_leatest.include.set-price-row')
        <tr class="hide-on-collapse">
            <td style="padding-bottom: 0px !important;">
                <div class="col-md-12">
                    <div class="row">
                        <div class="col-md-6-xs-6 col-sm-6">
                            <h3 style="display: flex;justify-content: end;font-size: 20px">Selected Tiers</h3>
                        </div>
                        @for($i = 1; $i <= 3; $i++)
                            <div class="col-md-2 col-xs-2 col-sm-2 tier-checkbox-wrapper">
                                <label class="tier-checkbox-container">
                                    <input type="checkbox"
                                    class="tier-checkbox-cascade"
                                    name="selected_tier[{{$order_detail->id}}][]"
                                    value="{{$i}}"
                                    data-tier="{{$i}}"
                                    data-order-detail-id="{{$order_detail->id}}"
                                    @if(in_array($i,$selected_tier)) checked @endif>

                                    <span class="tier-checkbox-label">
                                        <span class="tier-checkbox-label-text">Tier {{$i}}</span>
                                    </span>
                                    {{-- @php
                                    $country = getCountryFromMachineName(@$detailPlans[$i-1]);
                                    @endphp

                                    @if(@$country)
                                    <img src="{{url("images/$country.png")}}"
                                                                 alt="{{strtoupper($country)}}">
                                    @endif --}}
                                </label>
                            </div>
                        @endfor
                    </div>
                </div>
            </td>
        </tr>

                <tr class="hide-on-collapse" style="background: lightblue;">
                    <td>
                        <div class="col-md-12">
                            <div class="row">

                                <div class="col-md-6-xs-6 col-sm-6">

                                    <h3 style="display: flex;justify-content: end;font-size: 20px">Final Cost / KG:</h3>
                                </div>

                                @php $finalCost = json_decode($order_detail->final_cost);@endphp
                                @for($i=0; $i<3;$i++)
                                    <div class="col-md-2 col-xs-2 col-sm-2">
                                        <input type="number" step="any" min="0"
                                               class="form-control shipment_cost{{$i+1}} final-cost"
                                               data-number="{{$i+1}}"
                                               name="final_cost[]"
                                               value="{{$finalCost && $isQuote ? round($finalCost[$i],3) : ""}}"
                                               placeholder="Tier {{$i}}" @if($enable==1)  @else   @endif>
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </td>
                </tr>
                <tr style="background: lightblue;">
                    <td>
                        <div class="col-md-12">
                            <div class="row">
                                <div class="col-md-6-xs-6 col-sm-6">
                                    <h3 style="display: flex;justify-content: end;font-size: 20px">Total Price:</h3>
                                </div>
                                @for($i=1; $i<=3;$i++)
                                    @php $columnKeyName = "price$i"; @endphp
                                    <div class="col-md-2 col-xs-2 col-sm-2">
                                        <input type="number" step="any" min="1"
                                               class="form-control price{{$i}}_main total-price"
                                               data-number="{{$i}}"
                                               name="price{{$i}}[]"
                                               placeholder="Tier {{$i}}"
                                               value="{{ $isQuote ? round($order_detail[$columnKeyName],3) : ""}}"
                                               @if($enable==1)  @else readonly @endif>
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </td>
                </tr>
                @include('vendor.voyager.us_customer_order_leatest.query.machine29-price-rows')
                @include('vendor.voyager.us_customer_order_leatest.referral')
                @include('vendor.voyager.us_customer_order_leatest.discount-found')

                <tr class="hide-on-collapse" style="background: #E3BEC6;">
                    <td>
                        <div class="col-md-12">
                            <div class="row">
                                <div class="col-md-6 col-xs-6 col-sm-6" style="display: flex; justify-content: flex-end; align-items: center;">
                                    <button type="button" class="old-price-toggle"
                                            style="background: none; border: none; font-size: 18px; font-weight: 700; padding: 4px 0;">
                                        <i class="fa fa-chevron-down old-price-icon" style="margin-right: 8px;"></i>
                                        Old Prices
                                    </button>
                                </div>
                            </div>
                        </div>
                    </td>
                </tr>
                <tr class="hide-on-collapse old-price-row old-price-hidden" style="background: #E3BEC6;">
                    <td>
                        <div class="col-md-12 ">
                            <div class="row">

                                <div class="col-md-6-xs-6 col-sm-6 removeShowDiv">

                                    <h3 style="display: flex;justify-content: end;font-size: 20px">Old Suggested Unit
                                        Price:</h3>
                                </div>
                                @for($i=1; $i<=3;$i++)
                                    <div class="col-md-2 col-xs-2 col-sm-2">
                                        <input type="number" step="any"
                                               @if(Auth::user()->hasRole('manager'))
                                                   min="{{(($order_detail->unit_price[0])/10)*9}}"
                                               @endif
                                               class="form-control old-suggested-unit-price old-suggested-unit-price{{$i}}"
                                               data-number="{{$i}}" required name="old_suggested_unit_price{{$i}}[]"
                                               style="background-color: #e5d34f !important;" placeholder="Tier {{$i}}"
                                               value="{{round($oldSuggestedPrice[$i-1],3)}}"
                                               @if($enable==1)  @else readonly @endif
                                        >
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </td>
                </tr>
                <tr class="hide-on-collapse old-price-row old-price-hidden" style="background: #E3BEC6;">
                    <td>
                        <div class="col-md-12 ">
                            <div class="row">

                                <div class="col-md-6-xs-6 col-sm-6 removeShowDiv">

                                    <h3 style="display: flex;justify-content: end;font-size: 20px">Old Final Cost /
                                        KG:</h3>
                                </div>
                                @for($i=1; $i<=3;$i++)
                                    <div class="col-md-2 col-xs-2 col-sm-2">
                                        <input type="number" step="any" min="1"
                                               class="form-control old-final-cost old-final-cost{{$i}}"
                                               data-number="{{$i}}"
                                               required
                                               value="{{round(@$oldFinalCosts[$i-1])}}"
                                               placeholder="Tier {{$i}}"
                                               name="old_final_cost{{$i}}[]"
                                               @if($enable==1)  @else readonly @endif
                                        >
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </td>
                </tr>
                <tr class="hide-on-collapse old-price-row old-price-hidden" style="background: #E3BEC6;">
                    <td>
                        <div class="col-md-12 ">
                            <div class="row">

                                <div class="col-md-6-xs-6 col-sm-6 removeShowDiv">

                                    <h3 style="display: flex;justify-content: end;font-size: 20px">Old Total Price:</h3>
                                </div>
                                @for($i=1; $i<=3;$i++)
                                    <div class="col-md-2 col-xs-2 col-sm-2">
                                        <input type="number" step="any" min="1"
                                               class="form-control old-total-price old-total-price{{$i}}"
                                               data-number="{{$i}}"
                                               required
                                               value="{{round($oldTotalPrices[$i-1],3)}}"
                                               placeholder="Tier {{$i}}"
                                               name="old_total_price{{$i}}[]"
                                               @if($enable==1)  @else readonly @endif
                                        >
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </td>
                </tr>
            @endif
        @endif

        </tbody>
    </table>
    @if(@$key11==0)
        <div class="modal fade" id="sharePricingTotalsModal" tabindex="-1" role="dialog" aria-labelledby="sharePricingTotalsModalLabel">
            <div class="modal-dialog modal-lg" role="document" style="position: absolute !important;left: 50% !important;transform: translateX(-50%);width: 45%">
                <div class="modal-content" style="border-radius: 12px; overflow: hidden; border: none; box-shadow: 0 12px 40px rgba(15,23,42,.18);">
                    <div class="modal-header" style="background: linear-gradient(135deg, #0f766e 0%, #059669 100%); color: #fff; border: none;">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color: #fff; opacity: .9;">
                            <span aria-hidden="true">&times;</span>
                        </button>
                        <h4 class="modal-title" id="sharePricingTotalsModalLabel" style="font-weight: 700;">
                            <i class="voyager-eye"></i> Price breakdown (all projects)
                        </h4>
                        <p class="small" style="margin: 6px 0 0; opacity: .9;">Totals by tier. <strong>C</strong> = China plan, <strong>U</strong> = USA plan.</p>
                    </div>
                    <div class="modal-body" style="padding: 0; background: #f8fafc;">
                        <div id="sharePricingTotalsModalBody" style="padding: 16px 18px;display: flex">
                            <p class="text-muted" style="margin: 0;">Run pricing or change plans to load data.</p>
                        </div>
                    </div>
                    <div class="modal-footer" style="background: #f1f5f9; border-top: 1px solid #e2e8f0;">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
    <input type="hidden" value="{{@$order_detail->unit_cost1 ? "1" : "0"}}" class="checkedit">
</div>
