<div class="col-md-12">
    <h3 class=" " style="padding: 8px;border-radius: 7px;background-color: rgb(222, 222, 222)">Project Detail</h3>
</div>
<div class="col-md-12">
    <div class="row">
        <div class="col-md-6 col-xs-6 col-sm-6">
            <label>Select Service</label>
            <select class="form-control shipping_service_select" disabled name="ups_service[]">
                <option value="">Please Select</option>
                @foreach (@$ups_shipment_services as $service)
                    <option value="{{ @$service->id }}" @if ($service->id == $order_detail->ups_service) selected @endif
                        data-browse="{{ @$service->time }}">{{ @$service->service }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-6 col-xs-6 col-sm-6">
            <label>Turnaround Time</label>
            <input type="text" class="form-control turnaroundtime " value="{{ $order_detail->time }}" name="time[]"
                disabled>

        </div>
    </div>
</div>

<div class="col-md-12">
    <div class="row">

        <div class="col-md-6 col-xs-6 col-sm-6">
            <label>Project Name</label>
            <input type="text" class="form-control project_name" value="{{ $order_detail->job_name }}"
                @if ($enable == 1) @else disabled @endif>
        </div>
        <div class="col-md-2 col-xs-2 col-sm-2">
            @php
                $oldsku_qty = @$order_detail->noofsku();

            @endphp
            <label>Number of Sku</label>
            <input type="number" class="form-control no_of_sku" value="{{ $order_detail->no_of_qty }}"
                style="font-weight:bolder;" data-placement="right"
                @if ($enable == 1) @else disabled @endif>
        </div>
        <div class="col-md-3 col-xs-3 col-sm-3">
            <label>Area <br>
                @if ($order_detail->type == 1)
                    Snap area=<span
                        @if (
                            $order_detail->area >= $order_detail->area_calculate_check['sa'] * 0.95 &&
                                $order_detail->area <= $order_detail->area_calculate_check['sa'] * 1.05) @else style="color: red" @endif>{{ round($order_detail->area_calculate_check['sa'], 2) }}</span>
                @endif
                <br>
                @if ($order_detail->type == 1)
                    Short Flap area=<span
                        @if (
                            $order_detail->area >= $order_detail->area_calculate_check['sa'] * 0.95 &&
                                $order_detail->area <= $order_detail->area_calculate_check['sa'] * 1.05) @else style="color: red" @endif>{{ round($order_detail->area_calculate_check['sas'], 2) }}</span>
                @endif
            </label>
            <input type="number" class="form-control no_of_sku" value="{{ round($order_detail->area, 2) }}"
                title="Area: {{ @$order_detail->change_area() }}" data-placement="right"
                style="color:{{ color_change($order_detail->area, $order_detail->change_area()) }}"
                @if ($enable == 1) @else disabled @endif>
        </div>
        @if (checkUserRoles('admin'))
            <div class="col-md-1 col-xs-1 col-sm-1">
                <label>View Image</label>

                <a href="" class="btn btn-success" id="#ok" data-toggle="modal" tabindex="-1"
                    data-target="#dieline" data-id="{{ $order_detail->id }}" data-area="{{ $order_detail->area }}"
                    data-file="{{ $order_detail->file }}" data-job_name="{{ $order_detail->job_name }}">
                    <i class="voyager"></i> <span>View Dieline</span>
                </a>
            </div>
        @endif
        <input type="hidden" value="{{ $order_detail->id }}" name="editid[]">


    </div>
</div>

<div class="col-md-12">

    <table class="asad" style="width: 100%">
        <thead>
            <tr>
                <th>
                    <div class="col-md-12">
                        <div class="row ">

                            <div class="col-md-6 col-xs-6 col-sm-6">
                                <label>Sku Name</label>
                            </div>
                            @for ($i = 1; $i <= 3; $i++)
                                <div class="col-md-2 col-xs-2 col-sm-2">
                                    <label>Tier {{ $i }}</label>
                                </div>
                            @endfor

                        </div>
                    </div>

                </th>

            </tr>

        </thead>
        <tbody class="appendsku">
            @php
                $sku1 = json_decode($order_detail->sku_qty1);
                $sku2 = json_decode($order_detail->sku_qty2);
                $sku3 = json_decode($order_detail->sku_qty3);
                $qty = [array_sum($sku1), array_sum($sku2), array_sum($sku3)];
                $sku_name = json_decode($order_detail->sku_name);
            @endphp
            @foreach ($sku_name as $keysku => $dt)
                <tr @if ($keysku != 0) class="countsku" @endif>
                    <td>
                        <div class="col-md-12">

                            <div class="row">

                                <div class="col-md-6 col-xs-6 col-sm-6">
                                    <input type="text" class="form-control sku_name"
                                        value="{{ $sku_name[$keysku] }}" placeholder="Sku Name"
                                        @if ($enable == 1) @else disabled @endif>
                                </div>
                                <div class="col-md-2 col-xs-2 col-sm-2">
                                    <input type="text" class="form-control sku_qty1" value="{{ $sku1[$keysku] }}"
                                        placeholder="Tier 1" @if ($enable == 1) @else disabled @endif>
                                </div>
                                <div class="col-md-2 col-xs-2 col-sm-2">
                                    <input type="text" class="form-control sku_qty2" value="{{ $sku2[$keysku] }}"
                                        placeholder="Tier 2" @if ($enable == 1) @else disabled @endif>
                                </div>
                                <div class="col-md-2 col-xs-2 col-sm-2">
                                    <input type="text" class="form-control sku_qty3" value="{{ $sku3[$keysku] }}"
                                        placeholder="Tier 3" @if ($enable == 1) @else disabled @endif>
                                </div>
                            </div>

                        </div>
                    </td>
                </tr>
            @endforeach
            @php
                $total1 = $order_detail->change_qty()[0];
                $total2 = $order_detail->change_qty()[1];
                $total3 = $order_detail->change_qty()[2];
            @endphp


        </tbody>
        <hr>
        @if (Auth::user()->hasRole('admin') || Auth::user()->hasRole('show_price_account'))
            <tr style="border-top: 1px solid black !important;margin-top: 10px">
                <td style="padding-bottom:0px">
                    <div class="col-md-12">
                        <div class="row">


                            <div class="col-md-6-xs-6 col-sm-6">

                                <h3 style="display: flex;justify-content: end;font-size: 20px">Single Unit Weight /
                                    Gram:</h3>
                            </div>
                            <div class="col-md-6 col-xs-6 col-sm-6">
                                <input type="text" class="form-control weight_single"
                                    name="weight[{{ $key11 }}][]" value="{{ round($order_detail->weight, 3) }}"
                                    placeholder="Tier 1" @if ($enable == 1) @else readonly @endif>
                            </div>

                        </div>
                    </div>
                </td>
            </tr>

            @if (@$order_detail->type > 4)
                <tr style="border-top: 2px solid white !important;
              border-color: transparent !important;">
                    <td style="padding-bottom:0px">


                        <div class="col-md-12">
                            <div class="row">
                                <div class="col-md-6-xs-6 col-sm-6">

                                    <h3 style="display: flex;justify-content: end;font-size: 20px">Volumatic Weight /
                                        Gram:</h3>
                                </div>
                                <div class="col-md-2 col-xs-2 col-sm-2">
                                    <input type="text" class="form-control "
                                        style="@if ($order_detail->weight < $order_detail->vol_weight) background:lightblue !important; @endif "
                                        readonly value="{{ round($order_detail->vol_weight, 2) }}"
                                        placeholder="Tier 1">
                                </div>

                            </div>
                        </div>

                    </td>
                </tr>
            @endif

            <tr style="border-top: 2px solid white !important;
              border-color: transparent !important;">
                <td style="padding-bottom:0px">
                    <div class="col-md-12">
                        <div class="row">


                            <div class="col-md-6-xs-6 col-sm-6">

                                <h3 style="display: flex;justify-content: end;font-size: 20px">Total Qty:</h3>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control qty1_main  qty-main-refrel"
                                    style="color:{{ color_change($total1 ?? 0, array_sum($sku1) ?? 0) }}"
                                    @if ($total1 > array_sum($sku1)) style="color: red !important;font-weight: bolder"
                                   @elseif($total1 < array_sum($sku1)) style="color: green !important;font-weight: bolder"
                                   @else @endif
                                    title="Qty: {{ $total1 }}" data-placement="right"
                                    value="{{ array_sum($sku1) }}" placeholder="Tier 1"
                                    @if ($enable == 1) @else disabled @endif>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control qty2_main qty-main-refrel"
                                    style="color:{{ color_change($total2 ?? 0, array_sum($sku2) ?? 0) }}"
                                    @if ($total2 > array_sum($sku2)) style="color: red !important;font-weight: bolder"
                                   @elseif($total2 < array_sum($sku2)) style="color: green !important;font-weight: bolder"
                                   @else @endif
                                    title="Qty: {{ $total2 }}" data-placement="top"
                                    value="{{ array_sum($sku2) }}" placeholder="Tier 2"
                                    @if ($enable == 1) @else disabled @endif>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control qty3_main qty-main-refrel"
                                    style="color:{{ color_change($total3 ?? 0, array_sum($sku3) ?? 0) }}"
                                    @if ($total3 > array_sum($sku3)) style="color: red !important;font-weight: bolder"
                                   @elseif($total3 < array_sum($sku3)) style="color: green !important;font-weight: bolder"
                                   @else @endif
                                    title="Qty: {{ $total3 }}" data-placement="top"
                                    value="{{ array_sum($sku3) }}" placeholder="Tier 3"
                                    @if ($enable == 1) @else disabled @endif>
                            </div>
                        </div>
                    </div>
                </td>
            </tr>
            <tr>
                <td>
                    <div class="col-md-12 ">
                        <div class="row">


                            <div class="col-md-6-xs-6 col-sm-6 removeshowdiv">
                                <h3 style="display: flex;justify-content: end;font-size: 20px;">Product Cost:
                                </h3>
                            </div>
                            @php
                                $productCost = json_decode($order_detail->product_cost);
                                if(!is_array($productCost)) {
                                    $productCost = [0,0,0];
                                }
                            @endphp
                            @for ($i = 1; $i <= 3; $i++)
                                @php
                                    $productCostKey = $i-1;
                                @endphp
                                <div class="col-md-2 col-xs-2 col-sm-2">
                                    <div>
                                        <input type="number" step="any"
                                            @if ($order_taking->status_order > 3) disabled @endif
                                            class="form-control {{ 'product_cost_'.$i }} product_cost"
                                            value="{{ $productCost[$productCostKey] ?? '' }}" required
                                            style="background-color: #88b8e8 !important;"
                                            placeholder="Tier {{ $i }}"
                                            name="product_cost[{{ $order_detail->id }}][]">
                                    </div>

                                </div>
                            @endfor
                        </div>
                    </div>
                </td>
            </tr>
            <tr>
                <td>
                    <div class="col-md-12">
                        <div class="row">


                            <div class="col-md-6-xs-6 col-sm-6">

                                <h3 style="display: flex;justify-content: end;font-size: 20px">Total Price:</h3>
                            </div>
                            @for ($i = 1; $i <= 3; $i++)
                                @php
                                    $totalPrice = $productCost[$i-1] * $qty[$i - 1];
                                @endphp
                                <div class="col-md-2 col-xs-2 col-sm-2">
                                    <input type="text" class="form-control total-price price1_main"
                                        name="price1[]" value="{{ round($totalPrice, 2) }}" placeholder="Tier 1"
                                        @if ($enable == 1) @else readonly @endif>
                                </div>
                            @endfor
                        </div>
                    </div>
                </td>
            </tr>
        @endif


        </thead>


    </table>
</div>
