@if($isBoxes)
    @php include(base_path('resources/views/vendor/voyager/us_customer_order_leatest/calculation-of-boxes.php')); @endphp
@else
    @php include(base_path('resources/views/vendor/voyager/us_customer_order_leatest/calculation.php')); @endphp
@endif
@if($isBoxes)
    <div class="plansArea">
        @php $calculationOfPlan = $totalQty = []; @endphp
        @for($i = 1; $i <= 3; $i++)
            <div class="single-tier-plan tier-{{$i}}">
                <select class="plan plan-{{$i}}" name="" data-tier="{{$i}}" @if($disable) disabled @endif>
                    @foreach($allPlanNames as $planNameSingle)
                        <option value="{{$planNameSingle}}"
                                @if($planNameSingle == $planNames[$i-1]) selected @endif
                        >
                            {{$planNameSingle}}</option>
                    @endforeach
                    <option class="hide move" value="best">Moving To Best</option>
                </select>
                <div class="planLink">
                    <a target="_blank"
                       href="{{url("admin/show_plan/$planId")}}"><i
                            class="voyager-eye"></i></a>
                </div>
            </div>
        @endfor
    </div>
@endif
<div class="relativeForScrolling">
    <div class="tiers-heading static-tiers-heading">
        @for($i = 1; $i <= 3; $i++)
            <div class="single-tier tier-{{$i}}"><input style="color: white"
                                                        value="Tier {{$i}}" readonly type="text"
                                                        placeholder="Tier {{$i}}"></div>
        @endfor
    </div>
    <div class="contentForScrolling">
        @foreach($detail->sku_all as $keySku => $sku)
            <div class="singleSkuDetail">
                <div class="skuCount">{{$keySku + 1}}</div>
                <div class="skuNameAndQuantity">
                    <div class="skuName">{{$sku->name}}</div>
                    <div class="skuQuantity">
                        @for($i = 1; $i <= 3; $i++)
                            <div class="single-tier tier-{{$i}}"><input
                                    readonly
                                    type="text"
                                    placeholder="Tier {{$i}}"
                                    value="{{$sku["tier".$i]}}">
                            </div>
                        @endfor
                    </div>
                </div>
            </div>
        @endforeach
        <div class="singleSkuDetail">
            <div class="skuCount">Total</div>
            <div class="skuNameAndQuantity">
                <div class="skuQuantity">
                    @for($i = 1; $i <= 3; $i++)
                        <div class="single-tier tier-{{$i}}">
                            <input readonly
                                   value="{{$detail->sku_all->sum("tier".$i)}}"
                                   type="text"
                                   class="total_qty total_qty{{$i}}"
                                   placeholder="Tier {{$i}}">
                        </div>
                    @endfor
                </div>
            </div>
        </div>
        <div class="@if($isBoxes) shipmentArea @endif boxArea">
            <div class="title">
                @if($isBoxes)
                    Shipment&nbsp;Cost
                @endif
            </div>
            <div class="boxAreaCalculation">
                <div class="skuNameAndQuantity">
                    <div class="skuName">Single Unit Weight / Gram</div>
                    <div class="skuQuantity">
                        <div class="shipment-weight">
                            <input style="text-align: center;color: black;" readonly
                                   value="{{round($detail->weight,3)}}"
                                   type="text"
                                   class="weight" name="wight"
                                   placeholder="Single Unit Weight / Gram">
                        </div>
                    </div>
                </div>
                @if(!$isBoxes)
                    <div class="skuNameAndQuantity">
                        <div class="skuName">Startup charger</div>
                        <div class="skuQuantity">
                            @for($i = 1; $i <= 3; $i++)
                                <div class="single-tier tier-{{$i}}"><input
                                        readonly data-tier="{{$i}}"
                                        value="{{$startUpCharges[$i]}}"
                                        type="text"
                                        class="startUp startUp{{$i}}"
                                        placeholder="Tier {{$i}}">
                                </div>
                            @endfor
                        </div>
                    </div>
                @endif
                <div class="skuNameAndQuantity">
                    <div class="skuName">Weight/Shipment</div>
                    <div class="skuQuantity">
                        @for($i = 1; $i <= 3; $i++)
                            <div class="single-tier tier-{{$i}}"><input
                                    readonly data-tier="{{$i}}"
                                    value="{{$wps[$i]}}"
                                    type="text" name="wps[]"
                                    class="wps wps{{$i}}"
                                    placeholder="Tier {{$i}}">
                            </div>
                        @endfor
                    </div>
                </div>
                <div class="skuNameAndQuantity">
                    <div class="skuName"> @if(!$isBoxes)
                            Shipment
                        @endif Cost / Unit
                    </div>
                    <div class="skuQuantity">
                        @for($i = 1; $i <= 3; $i++)
                            <div class="single-tier tier-{{$i}}">
                                <input value="{{$shipmentCostUnit[$i]}}"
                                       readonly data-tier="{{$i}}"
                                       type="text"
                                       class="shipment_cost_unit"
                                       placeholder="Tier {{$i}}">
                            </div>
                        @endfor
                    </div>
                </div>
                @if($isBoxes)
                    <div class="skuNameAndQuantity">
                        <div class="skuName">Shipment Cost / KG</div>
                        <div class="skuQuantity">
                            @for($i = 1; $i <= 3; $i++)
                                <div class="single-tier tier-{{$i}}">
                                    <input value="{{$shipmentCostKG[$i]}}"
                                           readonly data-tier="{{$i}}"
                                           type="text"
                                           class="shipment_cost_per_kg"
                                           placeholder="Tier {{$i}}">
                                </div>
                            @endfor
                        </div>
                    </div>

                    <div class="skuNameAndQuantity">
                        <div class="skuName">Total Shipment Cost</div>
                        <div class="skuQuantity">
                            @for($i = 1; $i <= 3; $i++)
                                <div class="single-tier tier-{{$i}}">
                                    <input value="{{$totalShipmentCost[$i]}}"
                                           readonly data-tier="{{$i}}"
                                           type="text"
                                           class="total_shipment_cost"
                                           placeholder="Tier {{$i}}">
                                </div>
                            @endfor
                        </div>
                    </div>
                @endif
            </div>


        </div>
        <div class="@if($isBoxes) productArea @endif boxArea">
            <div class="title">
                @if($isBoxes)
                    Product&nbsp;Cost
                @endif
            </div>
            <div class="boxAreaCalculation">
{{--                @foreach(range(0,19) as $aaaa)--}}
                <div class="skuNameAndQuantity">
                    <div class="skuName">@if(!$isBoxes)
                            Product
                        @endif Cost / Unit
                    </div>
                    <div class="skuQuantity">
                        @for($i = 1; $i <= 3; $i++)
                            <div class="single-tier tier-{{$i}}">
                                <input value="{{$productCostUnit[$i]}}"
                                       readonly data-tier="{{$i}}"
                                       type="text"
                                       class="product_cost_new"
                                       placeholder="Tier {{$i}}">
                            </div>
                        @endfor
                    </div>
                </div>
{{--                @endforeach--}}
                @if($isBoxes)
                    <div class="skuNameAndQuantity">
                        <div class="skuName">Cost / KG</div>
                        <div class="skuQuantity">
                            @for($i = 1; $i <= 3; $i++)
                                <div class="single-tier tier-{{$i}}">
                                    <input value="{{$productCostKG[$i]}}"
                                           readonly data-tier="{{$i}}"
                                           type="text"
                                           class="product_cost_per_kg"
                                           placeholder="Tier {{$i}}">
                                </div>
                            @endfor
                        </div>
                    </div>
                    <div class="skuNameAndQuantity">
                        <div class="skuName">Total Cost</div>
                        <div class="skuQuantity">
                            @for($i = 1; $i <= 3; $i++)
                                <div class="single-tier tier-{{$i}}">
                                    <input value="{{$totalProductCost[$i]}}"
                                           readonly data-tier="{{$i}}"
                                           type="text"
                                           class="total_product_cost"
                                           placeholder="Tier {{$i}}">
                                </div>
                            @endfor
                        </div>
                    </div>
                    <div class="skuNameAndQuantity">
                        <div class="skuName">Total Unit Price</div>
                        <div class="skuQuantity">
                            @for($i = 1; $i <= 3; $i++)
                                <div class="single-tier tier-{{$i}}">
                                    <input value="{{$totalUnitPrice[$i]}}"
                                           readonly data-tier="{{$i}}"
                                           type="text"
                                           class="total_unit_price"
                                           placeholder="Tier {{$i}}">
                                </div>
                            @endfor
                        </div>
                    </div>
                    @if($extraPrices)
                        <div class="skuNameAndQuantity">
                            <div class="skuName">Extra Prices</div>
                            <div class="skuQuantity">
                                @for($i = 1; $i <= 3; $i++)
                                    <div class="single-tier tier-{{$i}}">
                                        <input value="{{$extraPrices[$i]}}"
                                               data-tier="{{$i}}"
                                               @if($isQuoteCreated) disabled @else
                                                   oninput="handelExtraPriceChange(this)" @endif
                                               type="number" step="any" min="0"
                                               class="extra_prices extra_prices{{$i}}"
                                               data-old_extra_price="{{$extraPrices[$i]}}"
                                               placeholder="Tier {{$i}}"
                                        >
                                    </div>
                                @endfor
                            </div>
                        </div>
                    @endif
                @endif
            </div>
        </div>
        <div class="@if($isBoxes) estimationArea @endif boxArea">
            <div class="title">
                @if($isBoxes)
                    Estimation&nbsp;Cost
                @endif
            </div>
            <div class="boxAreaCalculation">
                @if($isBoxes)
                    <div class="skuNameAndQuantity">
                        <div class="skuName">Premium Percentage</div>
                        <div class="skuQuantity">
                            @for($i = 1; $i <= 3; $i++)
                                <div class="single-tier tier-{{$i}}">
                                    <input value="{{$premiumPercentage[$i]}}"
                                           readonly data-tier="{{$i}}"
                                           type="text"
                                           class="premium_percentage"
                                           placeholder="Tier {{$i}}">
                                </div>
                            @endfor
                        </div>
                    </div>
                    <div class="skuNameAndQuantity">
                        <div class="skuName">Premium Amount</div>
                        <div class="skuQuantity">
                            @for($i = 1; $i <= 3; $i++)
                                <div class="single-tier tier-{{$i}}">
                                    <input value="{{$premiumAmount[$i]}}"
                                           readonly data-tier="{{$i}}"
                                           type="text"
                                           class="premium_amount"
                                           placeholder="Tier {{$i}}">
                                </div>
                            @endfor
                        </div>
                    </div>
                @endif


                <div class="skuNameAndQuantity">
                    <div class="skuName">Calculated Unit Price</div>
                    <div class="skuQuantity">
                        @for($i = 1; $i <= 3; $i++)
                            <div class="single-tier tier-{{$i}} @if($isQuoteReversed) toolTipArea @endif">
                                @if($isQuoteReversed)
                                <div class="tooltip">{{@$calculatedPriceOfLastQuote[$i]}}</div>
                                @endif
                                <input value="{{$calculatedUnitPrice[$i]}}" readonly
                                       type="text"
                                       data-actualCalculated="{{$calculatedUnitPrice[$i]}}"
                                       class="calculated_price calculated_price{{$i}}" data-tier="{{$i}}"
                                       style="color: {{$colorsOfCalculatedPrice[$i]}}; @if($isQuoteReversed) font-weight: bold; @endif"
                                       placeholder="Tier {{$i}}">
                            </div>
                        @endfor
                    </div>
                </div>
                <div class="skuNameAndQuantity">
                    <div class="skuName" onclick="hideSuggestions(this)">Suggested Unit Price</div>
                    <div class="skuQuantity">
                        @for($i = 1; $i <= 3; $i++)
                            <div class="single-tier tier-{{$i}}">
                                <input value="{{$suggestedUnitPrice[$i]}}"
                                       @if($isQuoteCreated) readonly @else required
                                       oninput="handleSuggestedPrice(this)" @endif min="0"
                                       class="suggested_price suggested_price{{$i}}"
                                       type="number" step="any" style="background-color: aquamarine"
                                       placeholder="Tier {{$i}}" data-tier="{{$i}}"></div>
                        @endfor
                    </div>
                </div>

                <div class="skuNameAndQuantity">
                    <div class="skuQuantity suggestion hide">
                        @foreach(["Weight","Price Per KG","Unit Price"] as $suggestion_heading)
                            <div class="single-tier tier-{{$i}}">
                                <input value="{{$suggestion_heading}}" disabled
                                       class="suggestions" style="font-weight: bold; border-bottom: none"
                                       type="text">
                            </div>
                        @endforeach
                    </div>
                </div>
                @for($i = 1; $i <= 3; $i++)
                    @foreach($suggestions[$i] as $keySug => $sug)
                        <div class="skuNameAndQuantity suggestion suggestion-{{$i}} hide">


                            <div class="skuQuantity "
                                 @if($keySug == array_key_last($suggestions[$i]))
                                     style="border-bottom: 1px solid;"
                                @endif
                            >
                                @foreach(["weight","price","unit_price"] as $sug_head)
                                    <div class="single-tier tier-{{$i}}">
                                        <input value="{{$sug[$sug_head]}}" readonly
                                               style="background-color: {{$sug["color"]}}; @if($sug_head == "unit_price") border-right: 1px solid; cursor: pointer; @endif"
                                               class="{{$sug_head}}_from_suggestion"
                                               type="number" step="any"
                                               data-tier="{{$i}}"
                                               placeholder="Tier {{$i}}"></div>
                                @endforeach

                            </div>
                        </div>
                    @endforeach
                @endfor
                <div class="skuNameAndQuantity">
                    <div class="skuName">Final Cost / KG</div>
                    <div class="skuQuantity">
                        @for($i = 1; $i <= 3; $i++)
                            <div class="single-tier tier-{{$i}}">
                                <input value="{{$finalCost[$i]}}"
                                       readonly data-tier="{{$i}}"
                                       type="text"
                                       class="final_cost final_cost{{$i}}"
                                       placeholder="Tier {{$i}}">
                            </div>
                        @endfor
                    </div>
                </div>
                <div class="skuNameAndQuantity">
                    <div class="skuName">Total Price</div>
                    <div class="skuQuantity">
                        @for($i = 1; $i <= 3; $i++)
                            <div class="single-tier tier-{{$i}}">
                                <input value="{{$totalPrice[$i]}}"
                                       readonly data-tier="{{$i}}"
                                       type="text"
                                       class="total_price total_price{{$i}}"
                                       placeholder="Tier {{$i}}">
                            </div>
                        @endfor
                    </div>
                </div>
            </div>


        </div>
        @if($isBoxes)
            <div class="oldArea boxArea">
                <div class="title">
                    Old&nbsp;Cost
                </div>
                <div class="boxAreaCalculation">
                    <div class="skuNameAndQuantity">
                        <div class="skuName">Suggested Unit Price</div>
                        <div class="skuQuantity">
                            @for($i = 1; $i <= 3; $i++)
                                <div class="single-tier tier-{{$i}}">
                                    <input value="{{$oldSuggestedPrice[$i]}}"
                                           readonly style="background-color: #e5d34f;"
                                           type="text" data-tier="{{$i}}"
                                           class="old_suggested_price old_suggested_price{{$i}}"
                                           placeholder="Tier {{$i}}">
                                </div>
                            @endfor
                        </div>
                    </div>
                    <div class="skuNameAndQuantity">
                        <div class="skuName">Final Cost</div>
                        <div class="skuQuantity">
                            @for($i = 1; $i <= 3; $i++)
                                <div class="single-tier tier-{{$i}}">
                                    <input value="{{$oldFinalCost[$i]}}"
                                           readonly data-tier="{{$i}}"
                                           type="text"
                                           class="old_final_cost old_final_cost{{$i}}"
                                           placeholder="Tier {{$i}}">
                                </div>
                            @endfor
                        </div>
                    </div>
                    <div class="skuNameAndQuantity">
                        <div class="skuName">Total Price</div>
                        <div class="skuQuantity">
                            @for($i = 1; $i <= 3; $i++)
                                <div class="single-tier tier-{{$i}}">
                                    <input value="{{$oldTotalPrice[$i]}}"
                                           readonly type="text" data-tier="{{$i}}"
                                           class="old_total_price old_total_price{{$i}}"
                                           placeholder="Tier {{$i}}">
                                </div>
                            @endfor
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
<div class="singleContainer">
    <div class="finishes-material-heading">
        <div class="heading">

            <h3>Finishes & Material</h3>
            <div class="collapse-icons">
                <i class="fa-solid fa-chevron-right collapse-open collapse-icon"
                ></i>
                <i class="fa-solid fa-chevron-down collapse-close collapse-icon" style="display: none"></i>
            </div>
        </div>
        <div class="hideShortDetails finishesAndMaterialDetails">
            <span>{{$detail->material->product_name}}, {{implode(", ",$detail->all_finishing_name->pluck("name")->toArray())}}</span>
        </div>
        @php
            $changedMaterial = $detail->changed_material;
                $changedFinishes = $detail->finishes_changed;
                $finishes = $detail->usOrderdelImg->options;
                if(!$finishes->count()){
                    $finishes = $detail->category->options;
                }
                $finishes = $finishes->where("finishing_attribute","!=",null)->where("finishing_attribute","!=",1)->where("pricing", 0)->where('p_finish_id', null);

                $finishesAttributes = $finishes->groupBy("finishing_attribute");
                $finishes_Arr = [];
                foreach($finishesAttributes as $attrKey => $finish){
                    $data_Fin = [];
                    foreach($finish as $fin){
                        $children = [];
                        foreach($fin->children as $child){
                            $children[] = ["id"=>$child->id,"name"=>$child->name];
                        }
                        $data_Fin[] = ["id"=>$fin->id,"name"=>$fin->name,"children"=>$children];
                    }
                    $finishes_Arr[$attributeNames[$attrKey]] = $data_Fin;
                }
                $selectedFinishesIds = $detail->all_finishing_name->pluck("id")->toArray();
        @endphp
        <div class="collapse-area finishesAndMaterial" style="display: none">
            <div class="material">
                <div class="card">
                    @if($changedMaterial["is_changed"])
                        <label>Material: <span style="color:green;">{{$detail->material->product_name}}</span></label>
                        <label>Old: <span style="color:red">{{$changedMaterial["name"]}}</span></label>
                    @else
                        <label>Material: <span>{{$detail->material->product_name}}</span></label>
                    @endif
                </div>
            </div>

            @foreach($finishes_Arr as $key => $finishes)
                <div class="finishes">
                    <div class="card">
                        <div class="attribute-heading">
                            <label>{{$key}}</label>
                        </div>
                        @foreach($finishes as $finish)
                            @php
                                $isHide = $isChild = false;
                                $singleFinish = $finish;
                            @endphp
                            @include("vendor.voyager.us_customer_order_leatest.calculate-price-finishes")
                            @if(count($finish["children"]))
                                @php $isHide = empty(array_intersect(array_column($finish["children"],"id"), $selectedFinishesIds)); @endphp
                                @foreach($finish["children"] as $child)
                                    @php $singleFinish = $child; $isChild = true; @endphp
                                    @include("vendor.voyager.us_customer_order_leatest.calculate-price-finishes")
                                @endforeach
                            @endif
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>

</div>
