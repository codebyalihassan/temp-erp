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
                @foreach(@$ups_shipment_services as $service)
                    @if(!($order_detail->type == 1) || in_array($service->id, [2, 5,8]))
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
            <input type="number" class="form-control no_of_sku" value="{{$order_detail->no_of_qty}}"
                   @if($enable==1)  @else disabled @endif>
        </div>

        <div class="col-md-3 col-xs-3 col-sm-3">
            <label>Area <br> @if($order_detail->type==1)
                    Snap area=<span
                        @if($order_detail->area >= $order_detail->area_calculate_check['sa'] * 0.95 && $order_detail->area <= $order_detail->area_calculate_check['sa'] * 1.05) @else style="color: red"@endif
>{{round($order_detail->area_calculate_check['sa'],2)}}</span>
                @endif<br>
                @if($order_detail->type==1)
                    Short Flap area=<span
                        @if($order_detail->area >= $order_detail->area_calculate_check['sa'] * 0.95 && $order_detail->area <= $order_detail->area_calculate_check['sa'] * 1.05) @else style="color: red"@endif>{{round($order_detail->area_calculate_check['sas'],2)}}</span>
                @endif</label>

            <input type="number" class="form-control no_of_sku" value="{{round($order_detail->area,2)}}"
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
                        @for($i = 1; $i <= 3; $i++)
                            <div class="col-md-2 col-xs-2 col-sm-2">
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
        @if(checkUserRoles('admin','supervisor'))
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
                                           style="color: green !important;font-weight: bolder"
                                           data-toggle="tooltip" title="Qty: {{$qty[$i-1]}}"
                                           data-placement="right"
                                           value="{{$qty[$i-1]}}" placeholder="Tier {{$i}}"
                                           @if($enable==1)  @else disabled @endif>
                                </div>
                            @endfor
                        </div>
                    </div>
                </td>
            </tr>
            @if(checkUserRoles("admin"))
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
                                           value="{{round($order_detail->weight,1)}}" placeholder="Weight"
                                           @if($enable==1)  @else readonly @endif>
                                </div>

                            </div>
                        </div>

                    </td>
                </tr>
            @else
                <input type="hidden" name="weight" class="weight_single"
                       value="{{round($order_detail->weight,1)}}">
            @endif
            @if(checkUserRoles("admin"))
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
                                               value="{{round(@$wps[$i],1)}}"
                                               placeholder="Tier {{$i+1}}"
                                               @if($enable==1)  @else readonly @endif>
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </td>
                </tr>
            @else
                @for($i = 0; $i < 3; $i++)
                    <input type="hidden" class="shipment_weight_per_kg{{$i}} shipment_weight"
                           name="wps[]" value="{{round(@$wps[$i],1)}}">
                @endfor
            @endif
            @php $shipmentCostUnit = json_decode($order_detail->shipment_cost_unit); @endphp
            @if(checkUserRoles("admin"))
                <tr class="hide-on-collapse" style="background: #ffff9c;">
                    <td>
                        <div class="col-md-12">
                            <div class="row">

                                <div class="col-md-6-xs-6 col-sm-6">

                                    <h3 style="display: flex;justify-content: end;font-size: 20px">Shipment Cost /
                                        Unit:</h3>
                                </div>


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
            @else
                @for($i = 0; $i < 3; $i++)
                    <input type="hidden" name="shipment_cost_unit[]"
                           class="shipment-cost-unit{{$i+1}} shipment-cost-unit"
                           value="{{@$shipmentCostUnit && $isQuote ? round($shipmentCostUnit[$i],3) : ""}}">
                @endfor
            @endif
            @php $shipmentCostPerKG = json_decode($order_detail->shipment_cost_per_kg); @endphp
            @if(checkUserRoles("admin"))
                <tr class="hide-on-collapse" style="background: #ffff9c;">
                    <td>
                        <div class="col-md-12">
                            <div class="row">

                                <div class="col-md-6-xs-6 col-sm-6">

                                    <h3 style="display: flex;justify-content: end;font-size: 20px">Shipment
                                        Cost /
                                        KG:</h3>
                                </div>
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
            @else
                @for($i = 0; $i < 3; $i++)
                    <input type="hidden" class="shipment-cost-per-kg shipment-cost-per-kg{{$i+1}}">
                @endfor
            @endif
            @php $totalShipmentCost = json_decode($order_detail->total_shipment_cost); @endphp
            @if(checkUserRoles("admin"))
                <tr style="background: #ffff9c;">
                    <td>
                        <div class="col-md-12">
                            <div class="row">

                                <div class="col-md-6-xs-6 col-sm-6">

                                    <h3 style="display: flex;justify-content: end;font-size: 20px">Total
                                        Shipment
                                        Cost </h3>
                                </div>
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
            @else

                @for($i = 0; $i < 3; $i++)
                    <input value="{{$totalShipmentCost && $isQuote ? round($totalShipmentCost[$i],3) : ""}}"
                           class=" total_shipment_cost total_shipment_cost{{$i+1}}" type="hidden">
                @endfor
            @endif
            @php $productCost = json_decode($order_detail->product_cost); @endphp
            @if(checkUserRoles("admin"))
                <tr class="hide-on-collapse" style="background: #aef8ae;">
                    <td>
                        <div class="col-md-12">
                            <div class="row">

                                <div class="col-md-6-xs-6 col-sm-6">

                                    <h3 style="display: flex;justify-content: end;font-size: 20px">Product
                                        Cost /
                                        Unit:</h3>
                                </div>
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
            @else

                @for($i = 1; $i <= 3; $i++)
                    <input value="{{$productCost && $isQuote ? round($productCost[$i-1],3) : ""}}"
                           class="product_cost_new product_cost_new{{$i}}" type="hidden">
                @endfor
            @endif
            @php $productCostPerKG = json_decode($order_detail->product_cost_per_kg); @endphp
            @if(checkUserRoles("admin"))
                <tr class="hide-on-collapse" style="background: #aef8ae;">
                    <td>
                        <div class="col-md-12">
                            <div class="row">

                                <div class="col-md-6-xs-6 col-sm-6">

                                    <h3 style="display: flex;justify-content: end;font-size: 20px">Product
                                        Cost /
                                        KG:</h3>
                                </div>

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
            @else
                @for($i = 1; $i <= 3; $i++)
                    <input value="{{$productCostPerKG && $isQuote ? round($productCostPerKG[$i-1],3) : ""}}"
                           class="product_cost_per_kg product_cost_per_kg{{$i}}" type="hidden">
                @endfor
            @endif
            @php $totalProductCost = json_decode($order_detail->total_product_cost); @endphp
            @if(checkUserRoles("admin"))
                <tr style="background: #aef8ae;">
                    <td>
                        <div class="col-md-12">
                            <div class="row">

                                <div class="col-md-6-xs-6 col-sm-6">

                                    <h3 style="display: flex;justify-content: end;font-size: 20px">Total
                                        Product
                                        Cost:</h3>
                                </div>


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
            @else
                @for($i = 0; $i < 3; $i++)
                    <input type="hidden" class="total_product_cost total_product_cost{{$i+1}}"
                           value="{{$totalProductCost && $isQuote ? round($totalProductCost[$i],3) : ""}}">
                @endfor
            @endif
            @php $totalUnitPrice = json_decode($order_detail->total_unit_price); @endphp
            @if(checkUserRoles("admin"))
                <tr class="hide-on-collapse" style="background: #aef8ae;">
                    <td>
                        <div class="col-md-12">
                            <div class="row">

                                <div class="col-md-6-xs-6 col-sm-6">

                                    <h3 style="display: flex;justify-content: end;font-size: 20px">Total
                                        Unit Price
                                        :</h3>
                                </div>

                                @for($i=0; $i<3;$i++)
                                    <div class="col-md-2 col-xs-2 col-sm-2">
                                        <input type="number" step="any" min="0"
                                               class="form-control total-unit-price"
                                               placeholder="Tier {{$i}}"
                                               value="{{$totalUnitPrice && $isQuote ? round($totalUnitPrice[$i],3) : ""}}"
                                               @if($enable==1)  @else readonly @endif>
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </td>
                </tr>
            @else
                @for($i=0; $i<3;$i++)
                    <input type="hidden" class="total-unit-price"
                           value="{{$totalUnitPrice && $isQuote ? round($totalUnitPrice[$i],3) : ""}}">
                @endfor
            @endif
            @php $extraPrices = json_decode($order_detail->extra_prices); @endphp
            @if(checkUserRoles("admin"))
                @if(@$isFoam || @$isBlister)
                    <tr class="hide-on-collapse"
                        style="border-top: 1px solid black !important;background: #aef8ae;">
                        <td>
                            <div class="col-md-12">
                                <div class="row">

                                    <div class="col-md-6-xs-6 col-sm-6">

                                        <h3 style="display: flex;justify-content: end;font-size: 20px">Extra
                                            Pricing
                                            :</h3>
                                    </div>

                                    @for($i=0; $i<3;$i++)
                                        <div class="col-md-2 col-xs-2 col-sm-2">
                                            <input type="number" step="any" min="0"
                                                   class="form-control extra_price extra_price{{$i+1}}"
                                                   value="{{$extraPrices && $isQuote ? round(@$extraPrices[$i],3) : ''}}"
                                                   placeholder="Tier {{$i+1}}"
                                                   name="extra_price[]" required>
                                        </div>
                                    @endfor
                                </div>
                            </div>
                        </td>
                    </tr>
                @endif
            @else
                @for($i=0; $i<3;$i++)
                    <input type="hidden" class="extra_price extra_price{{$i+1}}"
                           value="{{$extraPrices && $isQuote ? round(@$extraPrices[$i],3) : ''}}">
                @endfor
            @endif
            @php $premiumPercentage = json_decode($order_detail->premium_percentage); @endphp

            @if(checkUserRoles("admin"))
                <tr class="hide-on-collapse" style="background: lightblue;">
                    <td>
                        <div class="col-md-12">
                            <div class="row">
                                <div class="col-md-6-xs-6 col-sm-6">
                                    <h3 style="display: flex;justify-content: end;font-size: 20px">Premium
                                        Percentage:</h3>
                                </div>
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
            @else
                @for($i=0; $i<3;$i++)
                    <input type="hidden" class="premium_percentage"
                           value="{{$premiumPercentage && $isQuote ? round($premiumPercentage[$i],3) : ""}}">
                @endfor
            @endif
            @php $premiumAmount = json_decode($order_detail->premium_amount); @endphp
            @if(checkUserRoles("admin"))
                <tr class="hide-on-collapse" style="background: lightblue;">
                    <td>
                        <div class="col-md-12">
                            <div class="row">
                                <div class="col-md-6-xs-6 col-sm-6">
                                    <h3 style="display: flex;justify-content: end;font-size: 20px">Premium
                                        Amount:</h3>
                                </div>

                                @for($i=0; $i<3;$i++)
                                    <div class="col-md-2 col-xs-2 col-sm-2">
                                        <input type="number" step="any" min="0"
                                               class="form-control premium_amount"
                                               placeholder="Tier {{$i+1}}"
                                               value="{{$premiumAmount && $isQuote ? round($premiumAmount[$i],3) : ""}}"
                                               @if($enable==1)  @else readonly @endif>
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </td>
                </tr>
            @else
                @for($i=0; $i<3;$i++)
                    <input type="hidden" class="premium_amount"
                           value="{{$premiumAmount && $isQuote ? round($premiumAmount[$i],3) : ""}}">
                @endfor
            @endif
            <tr class="hide-on-collapse" style="background: lightblue;">
                <td>
                    <div class="col-md-12">
                        <div class="row">

                            <div class="col-md-6-xs-6 col-sm-6">

                                <h3 style="display: flex;justify-content: end;font-size: 20px">Calculated
                                    Unit Price
                                    :</h3>
                            </div>
                            @for($i=0; $i<3;$i++)
                                @php $columnKeyName = "actual_cost".($i+1); @endphp
                                <div class="col-md-2 col-xs-2 col-sm-2">
                                    <input type="number" step="any" min="0" data-number="{{$i+1}}"
                                           class="form-control calculated-unit-price calculated-unit-price{{$i+1}}"
                                           placeholder="Tier {{$i}}"
                                           value="{{ $isQuote ? round($order_detail[$columnKeyName],3) : ""}}"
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

                                <h3 style="display: flex;justify-content: end;font-size: 20px">Suggested
                                    Unit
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
                                <div class="col-md-2 col-xs-2 col-sm-2"
                                     style="@if(checkUserRoles("admin")) display: flex;align-items: center @endif">
                                    @if(checkUserRoles("admin"))
                                        <span class="comparison comparison{{$i}}"
                                              style="font-size:20px;color: {{$color}}">
                                                    {!! $textContent !!}
                                                </span>
                                    @endif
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
            @include('vendor.voyager.us_customer_order_leatest.include.set-price-row')
            @php $finalCost = json_decode($order_detail->final_cost);@endphp

            @if(checkUserRoles("admin"))
                <tr class="hide-on-collapse" style="background: lightblue;">
                    <td>
                        <div class="col-md-12">
                            <div class="row">

                                <div class="col-md-6-xs-6 col-sm-6">

                                    <h3 style="display: flex;justify-content: end;font-size: 20px">Final
                                        Cost / KG:</h3>
                                </div>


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
            @else
                @for($i=0; $i<3;$i++)
                    <input type="hidden"
                           class="shipment_cost{{$i+1}} final-cost"
                           data-number="{{$i+1}}"
                           name="final_cost[]"
                           value="{{$finalCost && $isQuote ? round($finalCost[$i],3) : ""}}">
                @endfor
            @endif
            <tr style="background: lightblue;">
                <td>
                    <div class="col-md-12">
                        <div class="row">
                            <div class="col-md-6-xs-6 col-sm-6">
                                <h3 style="display: flex;justify-content: end;font-size: 20px">Total
                                    Price:</h3>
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
            @if(checkUserRoles("admin"))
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

                                    <h3 style="display: flex;justify-content: end;font-size: 20px">Old
                                        Suggested Unit
                                        Price:</h3>
                                </div>
                                @for($i=1; $i<=3;$i++)
                                    <div class="col-md-2 col-xs-2 col-sm-2">
                                        <input type="number" step="any"
                                               @if(Auth::user()->hasRole('manager'))
                                                   min="{{(($order_detail->unit_price[0])/10)*9}}"
                                               @endif
                                               class="form-control old-suggested-unit-price old-suggested-unit-price{{$i}}"
                                               data-number="{{$i}}" required
                                               name="old_suggested_unit_price{{$i}}[]"
                                               style="background-color: #e5d34f !important;"
                                               placeholder="Tier {{$i}}"
                                               value="{{round($oldSuggestedPrice[$i-1],3)}}"
                                               @if($enable==1)  @else readonly @endif
                                        >
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </td>
                </tr>

            @else
                @for($i=1; $i<=3;$i++)
                    <input type="hidden"
                           class="old-suggested-unit-price old-suggested-unit-price{{$i}}"
                           data-number="{{$i}}"
                           name="old_suggested_unit_price{{$i}}[]"
                           value="{{round($oldSuggestedPrice[$i-1],3)}}">
                @endfor
            @endif
            @if(checkUserRoles("admin"))
                <tr class="hide-on-collapse old-price-row old-price-hidden" style="background: #E3BEC6;">
                    <td>
                        <div class="col-md-12 ">
                            <div class="row">

                                <div class="col-md-6-xs-6 col-sm-6 removeShowDiv">

                                    <h3 style="display: flex;justify-content: end;font-size: 20px">Old Final
                                        Cost / KG:</h3>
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

            @else
                @for($i=1; $i<=3;$i++)
                    <input type="hidden" class="old-final-cost old-final-cost{{$i}}"
                           data-number="{{$i}}"
                           value="{{round(@$oldFinalCosts[$i-1])}}"
                           name="old_final_cost{{$i}}[]">
                @endfor
            @endif

            @if(checkUserRoles("admin"))
                <tr class="hide-on-collapse old-price-row old-price-hidden" style="background: #E3BEC6;">
                    <td>
                        <div class="col-md-12 ">
                            <div class="row">

                                <div class="col-md-6-xs-6 col-sm-6 removeShowDiv">

                                    <h3 style="display: flex;justify-content: end;font-size: 20px">Old Total
                                        Price:</h3>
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

            @else
                @for($i=1; $i<=3;$i++)
                    <input type="hidden" class="old-total-price old-total-price{{$i}}"
                           data-number="{{$i}}"
                           value="{{round($oldTotalPrices[$i-1],3)}}"
                           name="old_total_price{{$i}}[]">
                @endfor
            @endif
        @endif
        </tbody>
    </table>
    <input type="hidden" value="{{@$order_detail->unit_cost1 ? "1" : "0"}}" class="checkedit">
</div>
