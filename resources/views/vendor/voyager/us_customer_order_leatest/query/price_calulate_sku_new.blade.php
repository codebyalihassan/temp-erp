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
//    $previousSuggested = $order_detail->unit_cost1 ? json_encode([$order_detail->unit_cost1,$order_detail->unit_cost2,$order_detail->unit_cost3]) : null;
//dd($order_detail->plans);
@endphp

<input type="hidden" class="id_of_order" value="{{$order_detail->id}}">
<input type="hidden" class="previous_suggested" value="{{$previousSuggested}}">
<div class="col-md-12 hide-on-collapse">
    <div class="row">
        <div class="col-md-3 col-xs-4 col-sm-4">
            <label>Select Service</label>

            <select class="form-control shipping_service_select " onchange="handleShipmentChange(this)" disabled
                    required
                    name="ups_service[]">
                <option value="">Please Select</option>

                @foreach(@$ups_shipment_services as $service)
                    @if(!($order_detail->type == 1) || in_array($service->id, [2, 5,8,9]))
                        <option value="{{@$service->id}}"
                                @if($service->id==$order_detail->ups_service) selected @endif
                                @if($service->id==7) class="displayShip" @endif
                                data-browse="{{@$service->time}}"
                        >{{@$service->service}}</option>
                    @endif
                @endforeach
            </select>
        </div>
        <div class="col-md-3 col-xs-4 col-sm-4">
            <label>Turnaround Time</label>
            <input type="text" readonly class="form-control turnaroundtime " value="{{$order_detail->time}}" required
                   name="time[]">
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
            <label>Number of Sku</label>
            @php
                $oldsku_qty=@$order_detail->noofsku();

            @endphp

            <input type="number" class="form-control no_of_sku" value="{{$order_detail->no_of_qty}}"
                   @if($enable==1)  @else disabled
                   @endif  style="font-weight:bolder;color:{{color_change($oldsku_qty,$order_detail->no_of_qty)}}"
                   title="{{$order_detail->noofsku()}}" data-placement="right">
        </div>

        <div class="col-md-3 col-xs-3 col-sm-3">
            <label>Area <br> @if($order_detail->type==1)
                    Snap area=<span
                        @if($order_detail->area >= $order_detail->area_calculate_check['sa'] * 0.95 && $order_detail->area <= $order_detail->area_calculate_check['sa'] * 1.05) @else style="color: red"@endif
>{{round($order_detail->area_calculate_check['sa'],3)}}</span>
                @endif<br>
                @if($order_detail->type==1)
                    Short Flap area=<span
                        @if($order_detail->area >= $order_detail->area_calculate_check['sas'] * 0.95 && $order_detail->area <= $order_detail->area_calculate_check['sas'] * 1.05) @else style="color: red"@endif>{{round($order_detail->area_calculate_check['sas'],3)}}</span>
                @endif</label>

            <input type="number" class="form-control no_of_sku" value="{{round($order_detail->area,3)}}"
                   title="Area: {{@$order_detail->change_area()}}" data-placement="right"
                   style="color:{{color_change($order_detail->area,$order_detail->change_area())}}"
                   @if($enable==1)  @else disabled @endif>
        </div>
        <div class="col-md-1 col-xs-1 col-sm-1">
            <label>View Image</label>

            {{--            <a href="" class="btn btn-success" id="#ok" data-toggle="modal" tabindex="-1"--}}
            {{--               data-target="#dieline" data-id="{{$order_detail->id}}" data-img="{{$order_detail}}">--}}
            {{--                <i class="voyager"></i> <span>View Dieline</span>--}}
            {{--            </a>--}}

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

                        <div class="col-md-6 col-xs-6 col-sm-6">
                        </div>
                        @php $detailPlans = json_decode($order_detail->plans); @endphp


                        {{--                        @dd($priceCalculation)--}}
                        @for($i = 1; $i <= 3; $i++)
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                @if(@$key11==0)
                                    <p class="plan_total_cost{{$i}}"></p>
                                @endif

                                <select name="plan" class="form-control plan plan{{$i}}" data-tier="{{$i}}">
                                    {{--                                    @if($isQuote)--}}
                                    {{--                                        <option>{{$detailPlans ? $detailPlans[$i-1] : "Best Plan"}}</option>--}}
                                    {{--                                    @else--}}
                                    @foreach(array_keys($priceCalculation) as $machine)
                                        @continue(!empty($machine29PlanMethods[$machine]))
                                        <option @if($detailPlans && $detailPlans[$i-1] == $machine) selected
                                                @endif value="{{$machine}}">{{$machine}}</option>
                                    @endforeach
                                    {{--                                    @endif--}}
                                </select>
                            </div>
                        @endfor
                        {{--                        @if(Auth::user()->id == 43)--}}
                        {{--                            $projectCalculations--}}
                        {{--                            @dd(array_key_first($priceCalculation))--}}
                        {{--                            @endif--}}

                        {{--                        <input type="hidden" class="plan_id_single" value="{{$priceCalculation[0]}}">--}}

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
        @if(Auth::user()->hasRole('admin'))
            <tr>
                <td style="padding-bottom:0">
                    <div class="col-md-12">
                        <div class="row">


                            <div class="col-md-6-xs-6 col-sm-6">

                                <h3 style="display: flex;justify-content: end;font-size: 20px">Total Qty:</h3>
                            </div>


                            @for($i = 1; $i <= 3; $i++)
                                <div class="col-md-2 col-xs-2 col-sm-2">
                                    <input type="number" step="any" min="1"
                                           class="form-control qty{{$i}}_main qty_main  qty_main{{$i}}"
                                           data-number="{{$i}}"
                                           style="font-weight: bolder;color: {{color_change($order_detail->change_qty()[$i-1],$qty[$i-1])}}"
                                           data-toggle="tooltip" title="Qty: {{$order_detail->change_qty()[$i-1]}}"
                                           data-placement="right"
                                           value="{{$qty[$i-1]}}" placeholder="Tier {{$i}}"
                                           @if($enable==1)  @else disabled @endif>
                                </div>
                            @endfor
                        </div>
                    </div>
                </td>
            </tr>
            @if(@$_REQUEST['pricecheck']==1)
                <tr class="hide-on-collapse">
                    <td>
                        <div class="col-md-12 ">
                            <div class="row">

                                <div class="col-md-6-xs-6 col-sm-6 removeShowDiv">

                                    <h3 style="display: flex;justify-content: end;font-size: 20px">Suggested Unit
                                        Price:</h3>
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
                                            if($order_detail->plans){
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
                <tr class="hide-on-collapse" style="background: #aef8ae;">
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
                                @php $premiumPercentage = json_decode($order_detail->premium_percentage); @endphp
                                @for($i=0; $i<3;$i++)
                                    <div class="col-md-2 col-xs-2 col-sm-2">
                                        <input type="text" class="form-control premium_percentage"
                                               value="{{$premiumPercentage && $isQuote ? round($premiumPercentage[$i],3) : ""}}"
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
                                @php $premiumAmount = json_decode($order_detail->premium_amount); @endphp
                                @for($i=0; $i<3;$i++)
                                    <div class="col-md-2 col-xs-2 col-sm-2">
                                        <input type="number" step="any" min="0" class="form-control premium_amount"
                                               placeholder="Tier {{$i+1}}"
                                               value="{{$premiumAmount && $isQuote ? round($premiumAmount[$i],3) : ""}}"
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

                                    <h3 style="display: flex;justify-content: end;font-size: 20px">Calculated Unit Price
                                        :</h3>
                                </div>
                                @for($i=0; $i<3;$i++)
                                    @php $columnKeyName = "actual_cost".($i+1); @endphp
                                    {{--                                @if(@$_REQUEST["id"] == 22)--}}
                                    {{--                                    @dd($columnKeyName);--}}
                                    {{--                                @endif--}}
                                    <div class="col-md-2 col-xs-2 col-sm-2 calculated-main-div">
                                        <span
                                            style="background-color: black;z-index: 333333333;opacity: 0.8;top: -18px;left: 31%;padding: 0 5px;border-radius: 5px;color: white;"
                                            class="tooltip hide">{{@$order_detail->change_actual_price()[$i]}}</span>

                                        <input type="number" step="any" min="0"
                                               class="form-control calculated-unit-price"
                                               placeholder="Tier {{$i}}"
                                               value="{{ $isQuote ? round($order_detail[$columnKeyName],3) : ""}}"
                                               @if($enable==1)  @else readonly @endif data-toggle="tooltip"
                                               title="{{@$order_detail->change_actual_price()[$i]}}">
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

                <tr class="hide-on-collapse" style="background: lightblue;">
                    <td>
                        <div class="col-md-12 ">
                            <div class="row">

                                <div class="col-md-6-xs-6 col-sm-6 removeShowDiv">

                                    <h3 class="removeShowDiv"
                                        style="display: flex;justify-content: end;font-size: 20px">Suggested Unit
                                        Price:</h3>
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
                                            if($order_detail->plans){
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
                                        $old_query_suggested_price=json_decode(@$order_detail->old_suggested_price);
                                    @endphp
                                    <div class="parentSingle col-md-2 col-xs-2 col-sm-2"
                                         style="display: flex;flex-direction:column;align-items: center">
                                        <div style="display: flex;align-items: center;">
                                    <span class="comparison comparison{{$i}}" style="font-size:20px;color: {{$color}}">
                                        {!! $textContent !!}
                                    </span>


                                            <div
                                                @if($order_detail->ups_service == 5) style="margin-top: -7px;@endif"> @if($order_detail->ups_service == 5)
                                                    <span style="color: black;font-weight: bold">Ex Work</span>
                                                @endif
                                                @if($order_taking->tags == 1)
                                                    <span style="color: black;font-weight: bold">Reprint</span>
                                                @endif
                                                <input type="number" step="any" min="0" @if($isQuote) disabled @endif
                                                class="form-control unit_cost{{$i}} suggested-unit-price "
                                                       data-number="{{$i}}" required
                                                       style="background-color: aquamarine !important;"
                                                       placeholder="Tier {{$i}}"
                                                       value="{{ $isQuote ? $suggestedNew : ""}}"
                                                       @if(@$order_detail->old_detail_id!=null) data-toggle="tooltip"
                                                       title="Old Quote Price: {{$old_query_suggested_price[$i-1]}}"
                                                       @endif
                                                       name="unit_cost{{$i}}[]">
                                            </div>
                                        </div>
                                        <div class="showDiv hide" style="margin-top: 5px">
                                            @if(in_array(Auth::user()->id,[17,43,54]))
                                                <table class="table table-bordered">
                                                    <thead>
                                                    <th>Weight</th>
                                                    <th>Price per kg</th>
                                                    <th>Unit Price</th>
                                                    </thead>
                                                    <tbody>
                                                    @php

                                                        $single_unit_weight=round($order_detail->weight,1);
                                                    @endphp


                                                    @if(count($order_detail->suggestions))
                                                        @php $suggestions = $order_detail->suggestions[$i-1]; @endphp
                                                        @foreach($suggestions as $suggestion)
                                                            <tr>
                                                                <td @if($order_taking->customer_id == $suggestion["customer_id"]) style="background-color: skyblue !important;" @endif>{{$suggestion["wps"]}}</td>
                                                                <td class="new_rate1">{{$suggestion["price_per_kg"]}}</td>
                                                                <td>{{$suggestion["unit_cost"]}}</td>
                                                            </tr>
                                                        @endforeach
                                                    @endif
                                                    </tbody>
                                                </table>
                                            @endif
                                        </div>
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
    <input type="hidden" value="{{@$order_detail->unit_cost1 ? "1" : "0"}}" class="checkedit">
</div>
