@if(!$new && @$order)
        <?php
        $printingOptions = json_decode($order->printing_option_check);
        $productData = get_object_vars(json_decode($order->product_data));
        $qtyOptions = get_object_vars($productData["qty"]);
        asort($qtyOptions);
        $skuQty = json_decode($order->sku_qty);
        $upsOptions = json_decode($order->ups_options);
        ?>
@endif


<div class="MuiBox-root css-1opm0co"
     style="margin: 40px 0px; cursor: pointer; padding-left: 50px; background-color: rgb(222, 222, 222);">
    <div class="MuiBox-root css-70qvj9" style="height: 50px;">
        <h5 class="MuiTypography-root MuiTypography-h5 css-6zoulh-MuiTypography-root">
            Project Details, Material & Finishing Details</h5></div>
</div>
<div class="col-md-6 col-xs-6 col-sm-6">
    <label>Shipping Address</label>
    <select class="form-control ship_tos" name="shipping_id[]" required @if(@$read) disabled @endif >
        <option value="">--Please Select--</option>
        @if(!$new && @$order)
            @if($commercial_order->customer->customer_ship_to)
                @foreach($commercial_order->customer->customer_ship_to as $ship_to)
                    <option value="{{$ship_to->id}}" data-state="{{$ship_to->state}}"
                            data-zipcode="{{$ship_to->zipcode}}"
                            @if($ship_to->id == $order->shipping_id) selected @endif >{{"{$ship_to->company_name} ({$ship_to->address} , {$ship_to->street} , {$ship_to->city}, {$ship_to->state}, {$ship_to->zipcode})"}}</option>
                @endforeach
            @endif
        @endif
        @if(@$project)
            @foreach($project->customer->customer_ship_to as $ship_to)
                <option value="{{$ship_to->id}}" data-state="{{$ship_to->state}}"
                        data-zipcode="{{$ship_to->zipcode}}">
                    {{"{$ship_to->company_name} ({$ship_to->address} , {$ship_to->street} , {$ship_to->city}, {$ship_to->state}, {$ship_to->zipcode})"}}</option>
            @endforeach
        @endif
    </select>
</div>

<div class="col-md-6 col-xs-6 col-sm-6">
    <label>Project Name</label>
    <input type="text" class="form-control project_name"
           value="{{!$new && @$order->project_name ? @$order->project_name : ""}}" required
           name="job_name[]" @if(@$read) disabled @endif>

</div>
<div class="col-md-12" style="margin-top: 20px">
    <div class="row">
        <div class="form-group" style="display: flex">

            <div class="col-md-6 col-xs-6 col-sm-12 all_append">

                @if(!$new && @$order)
                    @foreach($productData as $productKey =>$product)
                            <?php $product = get_object_vars($product); ?>
                        @if($productKey != "qty")
                            <div class="form-group" style="display: flex">
                                <div>
                                    <h4 style="text-transform: capitalize;background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0; border-radius: 10px;">{{str_replace("_"," ",$productKey)}}</h4>
                                </div>
                                <select name="printing_option[]"
                                        class="form-control printing_option_check {{$productKey}}" required
                                        style="margin-left: 10px" @if(@$read) disabled @endif>
                                    @foreach($product as $optionKey => $optionVal)
                                                    <option value="{{$optionKey}}"
                                                            @if(in_array($optionKey, $printingOptions)) selected @endif >{{$optionVal}}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                    @endforeach
                @endif
                @if(!@$calculate_price && !@$new && @$order)
                    <div class="form-group" style="display: flex">
                        <div>
                            <h4 style="text-transform: capitalize;background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0; border-radius: 10px;">Shipment Options</h4>
                        </div>
                        @php($selectedUpsOption = @$order->ups_option)
                        <select class="form-control ups_option ups_option" name="ups_option[]">
                            <option value="">Please Select</option>
                            @foreach(["standard","expedited","saver"] as  $upsOption )
                                <option value="{{$upsOption}}"
                                        @if(@$upsOption == $selectedUpsOption) selected @endif>
                                    UPS {{ucfirst($upsOption)}}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
<div class="col-md-12">
    <div class="row">
        <div class="col-md-3 col-xs-3 col-sm-3"></div>
        @for($i = 1; $i <= 3; $i++)
            <div class="col-md-3 col-xs-3 col-sm-3">
                <label>Tier {{$i}}</label>
            </div>
        @endfor
    </div>
</div>
<div class="sku-table">
    <div class="col-md-12">
        <table style="width: 100%">
            <tbody class="appendsku2">
            <tr>
                <td>
                    <div class="row">
                        <div class="col-md-3 col-xs-3 col-sm-3"></div>
                        @for($i = 1; $i <= 3;$i++)
                            <div class="col-md-3 col-xs-3 col-sm-3">
                                <select class="qty form-control sku_qty{{$i}} sku_qty_a" required
                                        name="sku_qty{{$i}}[]"
                                        @if(@$read) disabled @endif>
                                    @if(!$new && @$order)
                                        @foreach($qtyOptions as $optionKey => $optionVal)
                                                <?php $selected = $skuQty[$i - 1] == $optionKey; ?>
                                            @if(@$read)
                                                @if($selected)
                                                    <option>{{$optionVal}}</option>
                                                @endif
                                            @else
                                                <option value="{{$optionKey}}"
                                                        @if($selected) selected @endif >{{$optionVal}}</option>
                                            @endif
                                        @endforeach
                                    @endif
                                </select>
                            </div>
                        @endfor
                    </div>
                </td>
            </tr>
{{--            @if(!@$calculate_price)--}}
{{--                <tr>--}}
{{--                    <td>--}}
{{--                        <div class="row">--}}
{{--                            <div class="col-md-3 col-xs-3 col-sm-3" style="text-align: right;font-size: 20px">--}}
{{--                                Shipment Options:--}}
{{--                            </div>--}}
{{--                            @php($upsOptions = @$order ? json_decode($order->ups_options) :[])--}}
{{--                            @for($i = 1; $i <= 3;$i++)--}}
{{--                                <div class="col-md-3 col-xs-3 col-sm-3">--}}
{{--                                    <select type="text" class="form-control ups_options ups_options{{$i}}"--}}
{{--                                            name="ups_options[]">--}}
{{--                                        <option value="">Please Select</option>--}}
{{--                                        @foreach(["standard","expedited","saver"] as  $upsOption )--}}
{{--                                            <option value="{{$upsOption}}"--}}
{{--                                                    @if(@$upsOptions[$i-1] == $upsOption) selected @endif>--}}
{{--                                                UPS {{ucfirst($upsOption)}}</option>--}}
{{--                                        @endforeach--}}
{{--                                    </select>--}}
{{--                                </div>--}}
{{--                            @endfor--}}
{{--                        </div>--}}
{{--                    </td>--}}
{{--                </tr>--}}
{{--            @endif--}}
            @if(@$calculate_price)
                @include("vendor.voyager.commercial-orders.calculate_price",compact("order"))
            @endif
            </tbody>

        </table>
    </div>
</div>


