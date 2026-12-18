@include('vendor.voyager.query_pricing.include.sku')

<div class="col-md-12">

    <table class="asad" style="width: 100%">
        <thead>
        <tr>
            <th>
                <div class="col-md-12">
                    <div class="row ">

                        <div class="col-md-6 col-xs-6 col-sm-6">
                        </div>
                        @php
                            $keynumber=$order_detail->id;
                        @endphp
                        @php $machineused = json_decode($order_detail->machineused); @endphp

                        @php $plans = json_decode($order_detail->plans);
 @endphp
                        @for($i = 1; $i <= 3; $i++)
                            @php
                                $keynew=$i-1;
                            @endphp
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <select name="plan" class="form-control plan plan{{$i}}" data-tier="{{$i}}">
                                    @foreach($machineused as $key => $machine)
                                        <option
                                            @if(isset($plans[$keynew]) && $plans[$keynew] == $machine)
                                                selected
                                            @elseif( isset($order_taking['best_plans'][$keynumber][$keynew][0]) && ($order_taking['best_plans'][$keynumber][$keynew][0] == $machine) && (!isset($plans[$keynew]) || !$plans[$keynew]) )
                                                selected
                                            @endif
                                            data-mainval="{{ json_encode(@$order_taking['pricing_data'][$keynumber][$machine]) }}"
                                            value="{{ $machine }}">
                                            {{ $machine }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endfor
                    </div>
                </div>

            </th>

        </tr>

        <tr>
            <th>
                <div class="col-md-12">
                    <div class="row ">

                        <div class="col-md-6 col-xs-6 col-sm-6">
                            <label>Sku Name</label>
                        </div>

                        @for($i = 1; $i<=3;$i++)
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <label>Tier {{$i}}
                                    <a style="text-decoration: none;height: 25px;margin-left: 10px;background-color: grey;margin-top: -6px;"
                                       target="_blank" class="btn btn-success plan-link{{$i}}"><i
                                            class="voyager-eye"></i></a>
                                </label>
                            </div>
                        @endfor

                    </div>
                </div>

            </th>

        </tr>

        </thead>
        <tbody class="appendsku">
        @php
            $sku1=json_decode($order_detail->sku_qty1);
            $sku2=json_decode($order_detail->sku_qty2);
            $sku3=json_decode($order_detail->sku_qty3);
            $sku_name=json_decode($order_detail->sku_name);
        @endphp
        @foreach($sku_name as $keysku=>$dt)
            <tr @if($keysku!=0) class="countsku" @endif>
                <td>
                    <div class="col-md-12">
                        <div class="row">
                            <div class="col-md-6 col-xs-6 col-sm-6">
                                <input type="text" class="form-control sku_name" value="{{$sku_name[$keysku]}}"
                                       placeholder="Sku Name" @if($enable==1)  @else disabled @endif>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control sku_qty1" value="{{$sku1[$keysku]}}"
                                       placeholder="Tier 1" @if($enable==1)  @else disabled @endif>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control sku_qty2" value="{{$sku2[$keysku]}}"
                                       placeholder="Tier 2" @if($enable==1)  @else disabled @endif>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control sku_qty3" value="{{$sku3[$keysku]}}"
                                       placeholder="Tier 3" @if($enable==1)  @else disabled @endif>
                            </div>
                        </div>

                    </div>
                </td>
            </tr>
        @endforeach
        @php
                $total1=$order_detail->change_qty()[0];
                $total2=$order_detail->change_qty()[1];
                $total3=$order_detail->change_qty()[2];
        @endphp
        </tbody>
        <hr>
        <tr class="price_calculate_tr_border">
            <td class="price_calculate_td">
                <div class="col-md-12">
                    <div class="row">
                        <div class="col-md-6-xs-6 col-sm-6">
                            <h3 class="title_price_heading">Total Qty:</h3>
                        </div>
                        <div class="col-md-2 col-xs-2 col-sm-2">
                            <input type="text" class="form-control qty1_main qty1 qty-main-refrel"
                                   style="color:{{color_change($total1 ?? 0,array_sum($sku1)  ?? 0)}}"
                                   @if($total1>array_sum($sku1)) style="color: red !important;font-weight: bolder"
                                   @elseif($total1<array_sum($sku1)) style="color: green !important;font-weight: bolder"
                                   @else @endif   title="Qty: {{$total1}}" data-placement="right"
                                   value="{{array_sum($sku1)}}" placeholder="Tier 1 "
                                   @if($enable==1)  @else disabled @endif>
                        </div>
                        <div class="col-md-2 col-xs-2 col-sm-2">
                            <input type="text" class="form-control qty2_main qty2 qty-main-refrel"
                                   style="color:{{color_change($total2 ?? 0,array_sum($sku2)  ?? 0)}}"
                                   @if($total2>array_sum($sku2)) style="color: red !important;font-weight: bolder"
                                   @elseif($total2<array_sum($sku2)) style="color: green !important;font-weight: bolder"
                                   @else @endif title="Qty: {{$total2}}" data-placement="top"
                                   value="{{array_sum($sku2)}}" placeholder="Tier 2"
                                   @if($enable==1)  @else disabled @endif>
                        </div>
                        <div class="col-md-2 col-xs-2 col-sm-2">
                            <input type="text" class="form-control qty3_main qty3 qty-main-refrel"
                                   style="color:{{color_change($total3 ?? 0,array_sum($sku3)  ?? 0)}}"
                                   @if($total3>array_sum($sku3)) style="color: red !important;font-weight: bolder"
                                   @elseif($total3<array_sum($sku3)) style="color: green !important;font-weight: bolder"
                                   @else @endif title="Qty: {{$total3}}" data-placement="top"
                                   value="{{array_sum($sku3)}}" placeholder="Tier 3"
                                   @if($enable==1)  @else disabled @endif>
                        </div>
                    </div>
                </div>
            </td>
        </tr>
        @if(Auth::user()->hasRole('admin'))
            <tr class="price_calculate_tr_border shipmentArea">
                <td class="price_calculate_td">
                    <div class="col-md-12">
                        <div class="row">
                            <div class="col-md-6 col-xs-6 col-sm-6">
                                <h3 class="title_price_heading">Single Unit Weight / Gram:</h3>
                            </div>
                            <div class="col-md-6 col-xs-6 col-sm-6">
                                <input type="text" class="form-control weight_single" name="weight[{{$key11}}][]"
                                       value="{{ round($order_detail->weight, 3) }}" placeholder="Tier 1" readonly
                                       style=" @if($order_detail->type == 4) @if(@$order_detail->weight > $order_detail->vol_weight) background: lightblue !important; @endif @endif">
                            </div>
                        </div>
                    </div>
                </td>
            </tr>
            <tr class="price_calculate_tr_border shipmentArea">
                <td class="price_calculate_td">
                    <div class="col-md-12">
                        <div class="row">

                            <div class="col-md-6-xs-6 col-sm-6">

                                <h3 class="title_price_heading">Weight / Shipment:</h3>
                            </div>
                            @for($i = 0; $i<3;$i++)
                                <div class="col-md-2 col-xs-2 col-sm-2">
                                    <input type="text"
                                           class="form-control shipment_weight_per_kg{{$i+1}} shipment_weight"
                                           name="wps[{{$key11}}][]"
                                           value="{{round(@$order_detail->wps[$i],3)}}" placeholder="Tier {{$i+1}}"
                                           readonly>
                                </div>
                            @endfor
                        </div>
                    </div>
                </td>
            </tr>
            @php
                                        $shipment_cost_per_unit=json_decode($order_detail->shipment_cost_unit);
                                        $shipment_cost_per_kg=json_decode($order_detail->shipment_cost_per_kg);
                                        $total_shipment_cost=json_decode($order_detail->total_shipment_cost);
                                        $product_cost_per_unit=json_decode($order_detail->product_cost);
                                        $product_cost_per_kg=json_decode($order_detail->product_cost_per_kg);
                                        $total_product_cost=json_decode($order_detail->total_product_cost);
                                        $total_unit_price=json_decode($order_detail->total_unit_price);
                                        $premium_percentage=json_decode($order_detail->premium_percentage);
                                        $premium_amount=json_decode($order_detail->premium_amount);
                                        $final_cost=json_decode($order_detail->final_cost);

                $oldSuggested = $order_detail->unit_price;
                $qty = [array_sum($sku1),array_sum($sku2),array_sum($sku3)];
                $wps = $order_detail->wps;
            @endphp
            <tr class="price_calculate_tr_border shipmentArea">
                <td>
                    <div class="col-md-12">
                        <div class="row">
                            <div class="col-md-6-xs-6 col-sm-6">
                                <h3 class="title_price_heading">Shipment Cost / Unit:</h3>
                            </div>

                            @for($i = 1; $i<=3;$i++)
                                <div class="col-md-2 col-xs-2 col-sm-2">
                                    <input type="text"
                                           class="form-control shipment_cost_per_unit{{$i}} shipment-cost-unit"
                                           value="{{round(@$shipment_cost_per_unit[$i-1],3)}}"
                                           placeholder="Tier {{$i}}"
                                           readonly>
                                </div>
                            @endfor
                        </div>
                    </div>
                </td>
            </tr>
            <tr class="price_calculate_tr_border shipmentArea">
                <td>
                    <div class="col-md-12">
                        <div class="row">
                            <div class="col-md-6-xs-6 col-sm-6">
                                <h3 class="title_price_heading">Shipment Cost / KG:</h3>
                            </div>

                            @for($i = 1; $i<=3;$i++)
                                <div class="col-md-2 col-xs-2 col-sm-2">
                                    <input type="text"
                                           class="form-control shipment_cost_per_kg{{$i}} shipment_cost_per_kg"
                                           value="{{round(@$shipment_cost_per_kg[$i-1],3)}}"
                                           placeholder="Tier {{$i}}"
                                           readonly>
                                </div>
                            @endfor
                        </div>
                    </div>
                </td>
            </tr>
            <tr class="price_calculate_tr_border shipmentArea">
                <td>
                    <div class="col-md-12">
                        <div class="row">
                            <div class="col-md-6-xs-6 col-sm-6">
                                <h3 class="title_price_heading">Total Shipment Cost:</h3>
                            </div>

                            @for($i = 1; $i<=3;$i++)
                                <div class="col-md-2 col-xs-2 col-sm-2">
                                    <input type="text"
                                           class="form-control total_shipment_cost{{$i}} total_shipment_cost"
                                           value="{{round(@$total_shipment_cost[$i-1],3)}}"
                                           placeholder="Tier {{$i}}"
                                           readonly>
                                </div>
                            @endfor
                        </div>
                    </div>
                </td>
            </tr>
            <tr class="price_calculate_tr_border productArea">
                <td class="price_calculate_td">
                    <div class="col-md-12">
                        <div class="row">
                            <div class="col-md-6-xs-6 col-sm-6">
                                <h3 class="title_price_heading">Product Cost / Unit:</h3>
                            </div>
                            @for($i = 1;$i<=3;$i++)
                                <div class="col-md-2 col-xs-2 col-sm-2">
                                    <input type="text" class="form-control product_cost_per_unit{{$i}}  product_cost_per_unit "
                                           value="{{round(@$product_cost_per_unit[$i-1],3)}}"
                                           placeholder="Tier 1" readonly>
                                </div>
                            @endfor
                        </div>
                    </div>
                </td>
            </tr>
            <tr class="price_calculate_tr_border productArea">
                <td class="price_calculate_td">
                    <div class="col-md-12">
                        <div class="row">
                            <div class="col-md-6-xs-6 col-sm-6">
                                <h3 class="title_price_heading">Product Cost / KG:</h3>
                            </div>
                            @for($i = 1;$i<=3;$i++)
                                <div class="col-md-2 col-xs-2 col-sm-2">
                                    <input type="text" class="form-control product_cost_per_kg{{$i}}  product_cost_per_kg "
                                           value="{{round(@$product_cost_per_kg[$i-1],3)}}"
                                           placeholder="Tier 1" readonly>
                                </div>
                            @endfor
                        </div>
                    </div>
                </td>
            </tr>
            <tr class="price_calculate_tr_border productArea">
                <td class="price_calculate_td">
                    <div class="col-md-12">
                        <div class="row">
                            <div class="col-md-6-xs-6 col-sm-6">
                                <h3 class="title_price_heading">Total Product Cost:</h3>
                            </div>
                            @for($i = 1;$i<=3;$i++)
                                <div class="col-md-2 col-xs-2 col-sm-2">
                                    <input type="text" class="form-control total_product_cost{{$i}}  total_product_cost "
                                           value="{{round(@$total_product_cost[$i-1],3)}}"
                                           placeholder="Tier 1" readonly>
                                </div>
                            @endfor
                        </div>
                    </div>
                </td>
            </tr>
            <tr class="price_calculate_tr_border productArea">
                <td class="price_calculate_td">
                    <div class="col-md-12">
                        <div class="row">
                            <div class="col-md-6-xs-6 col-sm-6">
                                <h3 class="title_price_heading">Total Unit Price:</h3>
                            </div>
                            @for($i = 1;$i<=3;$i++)
                                <div class="col-md-2 col-xs-2 col-sm-2">
                                    <input type="text" class="form-control total_unit_price{{$i}}  total_unit_price "
                                           value="{{round(@$total_unit_price[$i-1],3)}}"
                                           placeholder="Tier 1" readonly>
                                </div>
                            @endfor
                        </div>
                    </div>
                </td>
            </tr>
            @include('vendor.voyager.query_pricing.include.suggested_price')
            <tr class="price_calculate_tr_border pricingArea">
                <td class="price_calculate_td">
                    <div class="col-md-12">
                        <div class="row">
                            <div class="col-md-6-xs-6 col-sm-6">
                                <h3 class="title_price_heading">Premium Percentage :</h3>
                            </div>
                            @for($i = 1;$i<=3; $i++)
                                <div class="col-md-2 col-xs-2 col-sm-2">
                                    <input type="text" class="form-control premium_percentage{{$i}}  premium_percentage "
                                           value="{{@$premium_percentage[$i-1]}}"
                                           placeholder="Tier {{$i}}" readonly>
                                </div>
                            @endfor
                        </div>
                    </div>
                </td>
            </tr>
            <tr class="price_calculate_tr_border pricingArea">
                <td class="price_calculate_td">
                    <div class="col-md-12">
                        <div class="row">
                            <div class="col-md-6-xs-6 col-sm-6">
                                <h3 class="title_price_heading">Premium Amount :</h3>
                            </div>
                            @for($i = 1;$i<=3; $i++)
                                <div class="col-md-2 col-xs-2 col-sm-2">
                                    <input type="number" step="any" class="form-control premium_amount{{$i}}  premium_amount "
                                           value="{{@$premium_amount[$i-1]}}"
                                           placeholder="Tier {{$i}}" readonly>
                                </div>
                            @endfor
                        </div>
                    </div>
                </td>
            </tr>
            <tr class="price_calculate_tr_border pricingArea">
                <td class="price_calculate_td">
                    <div class="col-md-12">
                        <div class="row">
                            <div class="col-md-6-xs-6 col-sm-6">
                                <h3 class="title_price_heading">Calculated Unit Price :</h3>
                            </div>
                            @for($i = 0;$i<3; $i++)
                                @php $i_NO = $i+1; @endphp
                                <div class="col-md-2 col-xs-2 col-sm-2 calculated-main-div">
                                <span
                                    style="background-color: black;z-index: 333333333;opacity: 0.8;top: -18px;left: 31%;padding: 0 5px;border-radius: 5px;color: white;"
                                    class="tooltip hide">{{@$order_detail->change_actual_price()[$i]}}</span>

                                    <input type="text" class="form-control calculated_unit_price total_sku{{$i_NO}} calculated_unit_price{{$i_NO}}"
                                           value="{{round(@$order_detail->actual_cost[$i],3)}}"
                                           placeholder="Tier {{$i_NO}}"
                                           style="color: {{color_change(round(@$order_detail->unit_price[$i],3) ?? 0,round($order_detail->change_actual_price()[$i],3) ?? 0)}}"
                                           name="actual_cost{{$i_NO}}[]" @if($enable==1)  @else readonly
                                           @endif  data-toggle="tooltip"
                                           title="{{@$order_detail->change_actual_price()[$i]}}">
                                </div>
                            @endfor
                        </div>
                    </div>
                </td>
            </tr>
            <tr class="pricingArea">
                <td>
                    <div class="col-md-12">
                        <div class="row">
                            <div class="col-md-6 col-xs-6 col-sm-6 removeshowdiv">
                                <h3 style="display: flex; justify-content: end; font-size: 20px;">Suggested Unit
                                    Price: </h3>
                            </div>
                            @php
                                $oldSuggestedPrices = json_decode($order_detail->old_suggested_price ?? '[]');
                                $singleUnitWeight = round($order_detail->weight, 3);
                                $suggestedUnitPrice = [];
                            @endphp

                            @for($i = 1; $i <= 3; $i++)
                                @php
                                    $unitPriceKey = "unit_cost".$i;
                                    $value = @$order_detail->$unitPriceKey ? round($order_detail->$unitPriceKey,3) : "";
                                    $suggestedUnitPrice[] = $value;
                                    $comparison["color"] = "yellow";
                                    $comparison["icon"] = "=";
                                    $comparison = getComparisonAttributes($oldSuggested[$i-1],$value);
                                    @endphp

                                <div class="parentSingle col-md-2 col-xs-2 col-sm-2"
                                     style="display: flex;flex-direction:column;align-items: center">
                                    <div style="display: flex;align-items: center;">
                                        <span class="comparison comparison{{$i}}" style="font-size: 15px; color: {{$comparison["color"]}};">{!! $comparison["icon"] !!}</span>
                                        @if($order_detail->ups_service == 5)
                                            <span style="color: black;font-weight: bold">Ex Work</span>
                                        @endif
                                        @if($order_taking->tags == 1)
                                            <span style="color: black;font-weight: bold">Reprint</span>
                                        @endif
                                        <input type="number" step="any" min="0"
                                               class="form-control unit_cost{{$i}} suggested_unit_price suggested_unit_price{{$i}} sugested-main-price"
                                               data-tier="{{$i}}" required=""
                                               style="background-color: aquamarine !important;"
                                               placeholder="Tier {{$i}}"
                                               value="{{$value}}"
                                               @if(@$order_detail->old_detail_id!=null)
                                               data-toggle="tooltip"
                                               title="Old Quote Price: {{@$old_query_suggested_price[$i-1]}}"
                                               @endif
                                               name="unit_cost{{$i}}[]">
                                    </div>
                                    <div class="hide showdiv{{$i}}" style="margin-top: 5px">
                                        <table class="table table-bordered" id="acc_table">
                                            <thead>
                                            <th>Weight</th>
                                            <th>Price per kg</th>
                                            <th>Unit Price</th>
                                            </thead>
                                            <tbody>


                                            @if(@$suggestRates)
                                                @foreach($suggestRates as $keyPriceCheck=>$priceCheck)
                                                    @if($keyPriceCheck>0)
                                                        <tr>
                                                            <td style="background-color: {{@$suggestRatesForColors[$keyPriceCheck]}} !important;"> {{$keyPriceCheck}}</td>
                                                            <td> {{$priceCheck}}</td>
                                                            @if(@$order_detail->weight && @$priceCheck)
                                                                <td class="new_rate{{$i}}">{{round(($priceCheck/1000)*$single_unit_weight,3)}}</td>
                                                            @else
                                                                <td></td>
                                                            @endif </tr>
                                                    @endif
                                                @endforeach
                                            @endif
                                            </tbody>
                                        </table>
                                    </div>

                                </div>

                            @endfor
                        </div>
                    </div>
                </td>
            </tr>


            <tr class="pricingArea">
                <td>
                    <div class="col-md-12">
                        <div class="row">

                            <div class="col-md-6-xs-6 col-sm-6">

                                <h3 style="display: flex;justify-content: end;font-size: 20px">Final Cost / KG:</h3>
                            </div>
                            @for($i = 1; $i<=3;$i++)
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="number" step="any" class="form-control shipment_cost{{$i}} final_cost final_cost{{$i}}"
                                       value="{{round(($suggestedUnitPrice[$i-1]/$order_detail->weight) * 1000,3)}}"
                                       placeholder="Tier {{$i}}" @if($enable==1)  @else   @endif>
                            </div>
                            @endfor
                        </div>
                    </div>
                </td>
            </tr>
            <tr class="pricingArea">
                <td>
                    <div class="col-md-12">
                        <div class="row">


                            <div class="col-md-6-xs-6 col-sm-6">

                                <h3 style="display: flex;justify-content: end;font-size: 20px">Total Price:</h3>
                            </div>
                            @for($i = 1; $i<=3;$i++)
                                @php $columnKey = "price$i"; @endphp
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control price{{$i}}_main total_price total_price{{$i}}" name="price{{$i}}[]"
                                       value="{{round($suggestedUnitPrice[$i-1] * $qty[$i-1],2)}}" placeholder="Tier {{$i}}"
                                       @if($enable==1)  @else readonly @endif>
                            </div>
                            @endfor
                        </div>
                    </div>
                </td>
            </tr>
                <tr class="oldArea" style="border-top: 1px solid black !important;">
                    <td>
                        <div class="col-md-12">
                            <div class="row">
                                <div class="col-md-6-xs-6 col-sm-6">
                                    <h3 style="display: flex;justify-content: end;font-size: 20px">Old Suggested Unit
                                        Price:
                                    </h3>
                                </div>
                                @for($i = 0;$i<3; $i++)
                                    @php $i_NO = $i+1; @endphp
                                    <div class="col-md-2 col-xs-2 col-sm-2">
                                        <input type="text" class="form-control old_suggested old_suggested{{$i_NO}}"
                                               value="{{round(@$oldSuggested[$i],3)}}" placeholder="Tier {{$i_NO}}"
                                               name="old_suggested[{{$order_detail->id}}][]"
                                               @if($enable==1)  @else readonly @endif>
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </td>
                </tr>
                <tr class="oldArea"  style="border-top: 1px solid black !important;">
                    <td>
                        <div class="col-md-12">
                            <div class="row">
                                <div class="col-md-6-xs-6 col-sm-6">
                                    <h3 style="display: flex;justify-content: end;font-size: 20px">Old Final Cost:
                                    </h3>
                                </div>
                                @for($i = 0;$i<3; $i++)
                                    @php $i_NO = $i+1; @endphp
                                    <div class="col-md-2 col-xs-2 col-sm-2">
                                        <input type="text" class="form-control old_final_cost old_final_cost{{$i_NO}}"
                                               value="{{ceil(($oldSuggested[$i] * $qty[$i]) / $wps[$i])}}"
                                               placeholder="Tier {{$i_NO}}"
                                               name="old_final_cost[{{$order_detail->id}}][]"
                                               @if($enable==1)  @else readonly @endif>
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </td>
                </tr>
                <tr class="oldArea"  style="border-top: 1px solid black !important;">
                    <td>
                        <div class="col-md-12">
                            <div class="row">
                                <div class="col-md-6-xs-6 col-sm-6">
                                    <h3 style="display: flex;justify-content: end;font-size: 20px">Old Total Price:
                                    </h3>
                                </div>
                                @for($i = 0;$i<3; $i++)
                                    @php $i_NO = $i+1; @endphp
                                    <div class="col-md-2 col-xs-2 col-sm-2">
                                        <input type="text" class="form-control old_total old_total{{$i_NO}}"
                                               value="{{round(round($oldSuggested[$i],3) * $qty[$i],2)}}"
                                               placeholder="Tier {{$i_NO}}"
                                               name="old_total[{{$order_detail->id}}][]"
                                               @if($enable==1)  @else readonly @endif>
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </td>
                </tr>
            @include('vendor.voyager.us_customer_order_leatest.referral')
        @endif
    </table>
</div>
<script>
    $(document).ready(function () {
        $(".removeshowdiv").click(function () {
            // alert('test');
            $(this).closest('tr').find('.showdiv1').addClass('hide');
            $(this).closest('tr').find('.showdiv2').addClass('hide');
            $(this).closest('tr').find('.showdiv3').addClass('hide');
        });
        @if(in_array(auth()->user()->id,[17,43,54]))

        $(".unit_cost1").dblclick(function () {
            // alert('as');
            $(this).closest('tr').find('.showdiv1').removeClass('hide');
        });
        $(".unit_cost2").dblclick(function () {
            $(this).closest('tr').find('.showdiv2').removeClass('hide');
        });
        $(".unit_cost3").dblclick(function () {
            $(this).closest('tr').find('.showdiv3').removeClass('hide');
        });
        @endif

    })


    $('.new_rate1').click(function () {
        console.log("222")
        var cost = parseFloat($(this).text());
        var weight = $(this).closest('table.asad').find('.weight_single').val();
        var price = $(this).closest('table.asad').find('.qty1_main').val();
        console.log(cost);
        $(this).closest('table.asad').find('.unit_cost1').val((cost).toFixed(3));
        $(this).closest('table.asad').find('.price1_main').val((cost * price).toFixed(3));
        $(this).closest('table.asad').find('.shipment_cost1').val(((cost / weight) * 1000).toFixed(0));

    });
    $('.new_rate2').click(function () {
        console.log("222")
        var cost = parseFloat($(this).text());
        var weight = $(this).closest('table.asad').find('.weight_single').val();
        var price = $(this).closest('table.asad').find('.qty2_main').val();
        console.log(cost);
        $(this).closest('table.asad').find('.unit_cost2').val((cost).toFixed(3));
        $(this).closest('table.asad').find('.price2_main').val((cost * price).toFixed(3));
        $(this).closest('table.asad').find('.shipment_cost2').val(((cost / weight) * 1000).toFixed(0));

    });
    $('.new_rate3').click(function () {
        console.log("222")
        var cost = parseFloat($(this).text());
        var weight = $(this).closest('table.asad').find('.weight_single').val();
        var price = $(this).closest('table.asad').find('.qty3_main').val();
        console.log(cost);
        $(this).closest('table.asad').find('.unit_cost3').val((cost).toFixed(3));
        $(this).closest('table.asad').find('.price3_main').val((cost * price).toFixed(3));
        $(this).closest('table.asad').find('.shipment_cost3').val(((cost / weight) * 1000).toFixed(0));

    });
</script>

