
<?php
$productData = get_object_vars(json_decode($order->product_data));
$qtyOptions = get_object_vars($productData["qty"]);
arsort($qtyOptions);

$skuQty = json_decode($order->sku_qty);
$selectedQuantities = [];
foreach($skuQty as $skuQtyKey){
    $selectedQuantities[] = $qtyOptions[$skuQtyKey];
}
$productCost = json_decode($order->product_cost);
$shipmentOptions = json_decode($order->shipment_options);
$shipmentCost = json_decode($order->shipment_cost);
$suggestedPrice = $order->suggested_price ? json_decode($order->suggested_price) : null;
$markups = $order->markup ? json_decode($order->markup) : [80,70,60];
?>

<tr>
    <td>
        <div class="row">
            <div class="col-md-3 col-xs-3 col-sm-3" style="text-align: right;font-size: 20px">
                Product Cost:
            </div>
            @for($i = 1; $i <= 3;$i++)
                <div class="col-md-3 col-xs-3 col-sm-3">
                    <input type="text" class="form-control product_cost product_cost{{$i}}"
                           name="product_cost{{$i}}[]"
                           value="{{$productCost[$i-1]}}" disabled>
                </div>
            @endfor
        </div>
    </td>
</tr>

<tr>
    <td>
        <div class="row">
            <div class="col-md-3 col-xs-3 col-sm-3" style="text-align: right;font-size: 20px">
                Shipment Cost / Unit:
            </div>
            @php($shipmentPrices = [])
            @php($upsOption = $order->ups_option)
            @for($i = 1; $i <= 3;$i++)
                <div class="col-md-3 col-xs-3 col-sm-3">
                    <select class="qty form-control shipment_cost shipment_cost{{$i}}" required
                            name="shipment_cost{{$i}}[]" @if(@$view_prices) disabled @endif>
                            @php($ship_Options = @$shipmentOptions[$i - 1] ? get_object_vars($shipmentOptions[$i - 1]) : [])
                            @php($shipmentPrices[] = @array_keys($ship_Options)[0])

                        @foreach($ship_Options as $optionKey => $optionVal)
                            @if(@$view_prices)
                                @if(@$shipmentCost[$i - 1] == $optionKey)
                                    <option>{{$optionVal}}</option>
                                @endif
                                @else
                                <option value="{{$optionKey}}"
                                        @if(@$shipmentCost[$i - 1] == $optionKey) selected @elseif(strstr(strtolower($optionVal),@$upsOption)) selected @endif >{{$optionVal}}</option>
                            @endif

                        @endforeach
                    </select>
                </div>
            @endfor
        </div>
    </td>
</tr>

<tr>
    <td>
        <div class="row">
            <div class="col-md-3 col-xs-3 col-sm-3" style="text-align: right;font-size: 20px">
                Unit Price:
            </div>
            <?php $unitPrices = [];$shipmentCost = $shipmentCost ?? $shipmentPrices; ?>

            @for($i = 1; $i <= 3;$i++)
                    <?php $unitPrice = (@$shipmentCost[$i - 1] + $productCost[$i - 1]) / $selectedQuantities[$i - 1];
                    $unitPrices[] = $unitPrice; ?>
                <div class="col-md-3 col-xs-3 col-sm-3">
                    <input type="text" class="form-control unit_price unit_price{{$i}}"
                           name="unit_price{{$i}}[]"
                           value="{{@$unitPrice ? round($unitPrice,3) : "" }}" disabled>
                </div>
            @endfor
        </div>
    </td>
</tr>
{{--<tr>--}}
{{--    <td>--}}
{{--        <div class="row">--}}
{{--            <div class="col-md-3 col-xs-3 col-sm-3" style="text-align: right;font-size: 20px">--}}
{{--                Suggested Price:--}}
{{--            </div>--}}
{{--            @if(!$new && @$order)--}}
{{--                    <?php $suggestedPrice = $suggestedPrice ?? $unitPrices; ?>--}}
{{--            @endif--}}

{{--            @for($i = 1; $i <= 3;$i++)--}}
{{--                <div class="col-md-3 col-xs-3 col-sm-3">--}}
{{--                    <input type="text" class="form-control suggested_price suggested_price{{$i}}"--}}
{{--                           value="{{(!$new && @$order) ? $suggestedPrice[$i-1] : "" }}"--}}
{{--                           name="suggested_price{{$i}}[]">--}}
{{--                </div>--}}
{{--            @endfor--}}
{{--        </div>--}}
{{--    </td>--}}
{{--</tr>--}}
<tr>
    <td>
        <div class="row">
            <div class="col-md-3 col-xs-3 col-sm-3" style="text-align: right;font-size: 20px">
                Total Price:
            </div>
            @for($i = 1; $i <= 3;$i++)
                    <?php $totalPrice = $productCost[$i - 1] + $shipmentCost[$i - 1]; ?>
                <div class="col-md-3 col-xs-3 col-sm-3">
                    <input type="text" class="form-control total_price total_price{{$i}}"
                           name="total_price{{$i}}[]"
                           value="{{@$totalPrice ? $totalPrice : ""}}" disabled>
                </div>
            @endfor
        </div>
    </td>
</tr>

<tr>
    <td>
        <div class="row">
            <div class="col-md-3 col-xs-3 col-sm-3" style="text-align: right;font-size: 20px">
                Mark Up in (%):
            </div>
            <?php $totalPrices = [];?>
            @for($i = 1; $i <= 3;$i++)
                    <?php
                    $totalPrice = $productCost[$i - 1] + $shipmentCost[$i - 1];
                    $totalPrices[] = $totalPrice;
                    ?>
                <div class="col-md-3 col-xs-3 col-sm-3">
                    <input type="number" class="form-control markup markup{{$i}}"
                           name="markup{{$i}}[]" min="1" step="any"
                           value="{{$markups[$i-1]}}"  @if(@$view_prices) disabled @endif>
                </div>
            @endfor
        </div>
    </td>
</tr>
<tr>
    <td>
        <div class="row">
            <div class="col-md-3 col-xs-3 col-sm-3" style="text-align: right;font-size: 20px">
                Total Price After Mark Up:
            </div>
            <?php $totalPriceAfterMarkUp = [];?>
            @for($i = 1; $i <= 3;$i++)
                    <?php
                        $pr = $totalPrices[$i - 1];
                        $mk = $markups[$i - 1];
                        $pr_A = (($pr * $mk) / 100) + $pr;
                    ?>
                <div class="col-md-3 col-xs-3 col-sm-3">
                    <input type="text" class="form-control total_price_after_markup total_price_after_markup{{$i}}"
                           name="total_price_after_markup{{$i}}[]"
                           value="{{round($pr_A,3)}}" disabled>
                </div>
            @endfor
        </div>
    </td>
</tr>
