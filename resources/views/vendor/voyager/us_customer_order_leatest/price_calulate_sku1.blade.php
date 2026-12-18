
@php
    $selected_tier = json_decode($order_detail->selected_tier) ?? [1,2,3];
@endphp
<div class="col-md-12">
    <h3 class=" " style="padding: 8px;border-radius: 7px;background-color: rgb(222, 222, 222)">Project Detail</h3>
</div>
<div class="col-md-12">
    <div class="row">

{{--                @php ddWithUserId(43,$order_detail); @endphp--}}

        <div class="col-md-6 col-xs-6 col-sm-6">
            <label>Select Service</label>
            <select class="form-control shipping_service_select" @if($order_taking->status_order > 3) disabled @endif required name="ups_service[]">
                <option value="">Please Select</option>
                @foreach(@$ups_shipment_services as $service)
                    <option value="{{@$service->id}}" @if($service->id==$order_detail->ups_service) selected
                            @endif  data-browse="{{@$service->time}}">{{@$service->service}}</option>
                @endforeach
            </select>

        </div>
        <div class="col-md-6 col-xs-6 col-sm-6">
            <label>Turnaround Time</label>
            <input type="text" class="form-control turnaroundtime " value="{{$order_detail->time}}"
                   name="time[]">

        </div>
    </div>
</div>

<div class="col-md-12">
    <div class="row">

        <div class="col-md-6 col-xs-6 col-sm-6">
            <label>Project Name</label>
            <input type="text" class="form-control project_name" value="{{$order_detail->job_name}}"
                   @if($enable==1)  @else disabled @endif >
        </div>
        <div class="col-md-2 col-xs-2 col-sm-2">
            @php
                $oldsku_qty=@$order_detail->noofsku();

            @endphp
            <label>Number of Sku</label>
            <input type="number" class="form-control no_of_sku" value="{{$order_detail->no_of_qty}}"
                   style="font-weight:bolder;color:{{color_change($oldsku_qty,$order_detail->no_of_qty)}}"
                   title="{{$order_detail->noofsku()}}" data-placement="right"
                   @if($enable==1)  @else disabled @endif>
        </div>

        {{--        @dd($base_area,$area,$tuckflap,$side_flap)--}}





        {{--        @dd($order_detail->area_calculate_check)--}}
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
                   title="Area: {{@$order_detail->change_area()}}" data-placement="right"
                   style="color:{{color_change($order_detail->area,$order_detail->change_area())}}"
                   @if($enable==1)  @else disabled @endif>
        </div>

        {{--        <div class="col-md-1 col-xs-1 col-sm-1">--}}
        {{--            <label>Snap Area</label>--}}
        {{--            <input type="number" class="form-control no_of_sku" value="{{$order_detail->area}}" @if($enable==1)  @else disabled  @endif>--}}
        {{--        </div>--}}
        <div class="col-md-1 col-xs-1 col-sm-1">
            <label>View Image</label>


            <a href="" class="btn btn-success" id="#ok" data-toggle="modal" tabindex="-1"
               data-target="#dieline"
               data-id="{{$order_detail->id}}"
               data-area="{{$order_detail->area}}"
               data-file="{{$order_detail->file}}"
               data-job_name="{{$order_detail->job_name}}"
            >
                <i class="voyager"></i> <span>View Dieline</span>
            </a>
        </div>
        <input type="hidden" value="{{$order_detail->id}}" name="editid[]">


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
                        @for($i = 1; $i <= 3; $i++)
                        <div class="col-md-2 col-xs-2 col-sm-2">
                            <label>Tier {{$i}}</label>
                            @if($order_detail->type == 2 && checkUserRoles("it_department") && (is_mylor_plan_product($order_detail, 'Cw - Digital') || @$order_detail->usOrderdelImg->material_name_chinese != null))
                            <a url="{{url("admin/us-customer-order-latests/best-price/{$order_detail->id}/{$i}")}}" style="text-decoration: none;height: 25px;margin-left: 10px;background-color: grey;margin-top: -6px;"
                               target="_blank" class="btn btn-success" data-tier="{{$i}}"
                            ><i class="voyager-eye"></i></a>
                            @endif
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
            $all_qtys = [1=>array_sum($sku1), 2=>array_sum($sku2), 3=>array_sum($sku3)];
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
        @if(Auth::user()->hasRole('admin') || Auth::user()->hasRole('show_price_account'))
            <tr style="border-top: 1px solid black !important;margin-top: 10px">


                <td style="padding-bottom:0px">
                    <div class="col-md-12">
                        <div class="row">


                            <div class="col-md-6-xs-6 col-sm-6">

                                <h3 style="display: flex;justify-content: end;font-size: 20px">Single Unit Weight /
                                    Gram:</h3>
                            </div>
                            <div class="col-md-6 col-xs-6 col-sm-6">
                                <input type="text" class="form-control weight_single" name="weight[{{$key11}}][]"
                                       style="@if($order_detail->type==4) @if(@$order_detail->weight>$order_detail->vol_weight) background:lightblue !important; @endif @endif"
                                       value="{{round($order_detail->weight,3)}}" placeholder="Tier 1"
                                       @if($enable==1)  @else readonly @endif>
                            </div>

                        </div>
                    </div>
                    @if($order_detail->type==4)</td>
            </tr>

            <tr style="border-top: 2px solid white !important;
              border-color: transparent !important;">
                <td style="padding-bottom:0px">


                    <div class="col-md-12">
                        <div class="row">
                            @php
                                $previousLengthWidthHeight = json_decode($order_detail->previous_length_width_height);
                                $previousLength = @$previousLengthWidthHeight[0] ?? 0;
                                $previousWidth = @$previousLengthWidthHeight[1] ?? 0;
                                $previousHeight = @$previousLengthWidthHeight[2] ?? 0;
                                $previous_vol_weight = (((($previousLength / 10) * ($previousWidth / 10) * ($previousHeight / 10)) / 5000) * 1.10) * 1000;
                            @endphp


                            <div class="col-md-6-xs-6 col-sm-6">

                                <h3 style="display: flex;justify-content: end;font-size: 20px">Volumatic Weight /
                                    Gram:</h3>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control "
                                       style="@if($order_detail->weight<$order_detail->vol_weight) background:lightblue !important; @endif "
                                       value="{{round($order_detail->vol_weight,2)}}" placeholder="Tier 1"
                                       @if($enable==1)  @else disabled @endif title="{{round($previous_vol_weight,3)}}">
                            </div>
                            <div class="col-md-1 col-xs-1 col-sm-1">
                                <h3 style="display: flex;justify-content: end;font-size: 20px">Vol. Dims:</h3>
                            </div>
                            <div class="col-md-1 col-xs-1 col-sm-1">
                                <input type="text" class="form-control " value="{{$order_detail->lenght}}"
                                       @if($enable==1)  @else disabled
                                       @endif  @if($previousLength) title="{{$previousLength}}" @endif>
                            </div>
                            <div class="col-md-1 col-xs-1 col-sm-1">
                                <input type="text" class="form-control " value="{{$order_detail->width}}"
                                       @if($enable==1)  @else disabled
                                       @endif  @if($previousWidth) title="{{$previousWidth}}" @endif>
                            </div>
                            <div class="col-md-1 col-xs-1 col-sm-1">
                                <input type="text" class="form-control " value="{{$order_detail->height}}"
                                       @if($enable==1)  @else disabled
                                       @endif  @if($previousHeight) title="{{$previousHeight}}" @endif>
                            </div>

                        </div>
                    </div>

                </td>
            </tr>
        @elseif(@$order_detail->type>4)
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
                                       style="@if($order_detail->weight<$order_detail->vol_weight) background:lightblue !important; @endif "
                                       readonly
                                       value="{{round($order_detail->vol_weight,2)}}" placeholder="Tier 1"
                                >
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

                            <h3 class="mobile-tooltip-trigger" data-tooltip-group="total-qty" style="display: flex;justify-content: end;font-size: 20px;cursor: pointer;">Total Qty:</h3>
                        </div>
                        <div class="col-md-2 col-xs-2 col-sm-2">
                            <div class="mobile-tooltip-wrapper" data-tooltip-group="total-qty">
                                <div class="mobile-tooltip">Qty: {{$total1}}</div>
                                <input type="text" class="form-control qty1_main  qty-main-refrel"
                                       style="color:{{color_change($total1 ?? 0,array_sum($sku1)  ?? 0)}}"
                                       @if($total1>array_sum($sku1)) style="color: red !important;font-weight: bolder"
                                       @elseif($total1<array_sum($sku1)) style="color: green !important;font-weight: bolder"
                                       @else @endif   title="Qty: {{$total1}}" data-placement="right"
                                       value="{{array_sum($sku1)}}" placeholder="Tier 1"
                                       @if($enable==1)  @else disabled @endif>
                            </div>
                        </div>
                        <div class="col-md-2 col-xs-2 col-sm-2">
                            <div class="mobile-tooltip-wrapper" data-tooltip-group="total-qty">
                                <div class="mobile-tooltip">Qty: {{$total2}}</div>
                                <input type="text" class="form-control qty2_main qty-main-refrel"
                                       style="color:{{color_change($total2 ?? 0,array_sum($sku2)  ?? 0)}}"
                                       @if($total2>array_sum($sku2)) style="color: red !important;font-weight: bolder"
                                       @elseif($total2<array_sum($sku2)) style="color: green !important;font-weight: bolder"
                                       @else @endif title="Qty: {{$total2}}" data-placement="top"
                                       value="{{array_sum($sku2)}}" placeholder="Tier 2"
                                       @if($enable==1)  @else disabled @endif>
                            </div>
                        </div>
                        <div class="col-md-2 col-xs-2 col-sm-2">
                            <div class="mobile-tooltip-wrapper" data-tooltip-group="total-qty">
                                <div class="mobile-tooltip">Qty: {{$total3}}</div>
                                <input type="text" class="form-control qty3_main qty-main-refrel"
                                       style="color:{{color_change($total3 ?? 0,array_sum($sku3)  ?? 0)}}"
                                       @if($total3>array_sum($sku3)) style="color: red !important;font-weight: bolder"
                                       @elseif($total3<array_sum($sku3)) style="color: green !important;font-weight: bolder"
                                       @else @endif title="Qty: {{$total3}}" data-placement="top"
                                       value="{{array_sum($sku3)}}" placeholder="Tier 3"
                                       @if($enable==1)  @else disabled @endif>
                            </div>
                        </div>
                    </div>
                </div>
            </td>
        </tr>
        {{--        @dd('as')--}}
        <tr style="border-top: 2px solid white !important;
              border-color: transparent !important;">
            <td style="padding-bottom:0px">
                <div class="col-md-12">
                    <div class="row">

                        <div class="col-md-6-xs-6 col-sm-6">

                            <h3 style="display: flex;justify-content: end;font-size: 20px">Shipment Weight / KG:</h3>
                        </div>
                        <div class="col-md-2 col-xs-2 col-sm-2">
                            <input type="text" class="form-control shipment_weight_per_kg1 shipment_weight"
                                   name="wps[{{$key11}}][]"
                                   value="{{round(@$order_detail->wps[0],3)}}" placeholder="Tier 1"
                                   @if($enable==1)  @else readonly @endif>
                        </div>
                        <div class="col-md-2 col-xs-2 col-sm-2">
                            <input type="text" class="form-control shipment_weight_per_kg2 shipment_weight"
                                   name="wps[{{$key11}}][]"
                                   value="{{round(@$order_detail->wps[1],3)}}" placeholder="Tier 2"
                                   @if($enable==1)  @else readonly @endif>
                        </div>
                        <div class="col-md-2 col-xs-2 col-sm-2">
                            <input type="text" class="form-control shipment_weight_per_kg3 shipment_weight"
                                   name="wps[{{$key11}}][]"
                                   value="{{round(@$order_detail->wps[2],3)}}" placeholder="Tier 3"
                                   @if($enable==1)  @else readonly @endif>
                        </div>
                    </div>
                </div>
            </td>
        </tr>

        @if($order_detail->type == 2 && checkUserRoles("it_department"))
            @php $digitalLimit = 100000; $print_machines = json_decode($order_detail->print_machine);@endphp
            {{--        @dd('as')--}}
            <tr style="border-top: 2px solid white !important;
              border-color: transparent !important;">
                <td style="padding-bottom:0px">
                    <div class="col-md-12">
                        <div class="row">
                            <div class="col-md-6-xs-6 col-sm-6">
                                <h3 style="display: flex;justify-content: end;font-size: 20px">Printing Machine:</h3>
                            </div>
                            @for($i = 1; $i <= 3; $i++)
                                @php
                                    $clm = "sku_qty$i";
                                    $skus = json_decode($order_detail->$clm);
                                    $mchOp = "gravure";
                                    foreach($skus as $sku){
                                        if(($sku * $order_detail->weight) < $digitalLimit){
                                            $mchOp = "digital";
                                        }
                                    }
                                    $selectedOption = @$print_machines[$i-1] ?? "digital";
                                @endphp



                                <div class="col-md-2 col-xs-2 col-sm-2" style="position: relative">
                                    @if($mchOp == "gravure")
                                    <div class="g-blinking">G</div>
                                    @endif
                                    <select class="form-control"
                                            name="print_machine[{{$key11}}][]"
                                            @if($order_taking->status_order > 3) readonly @endif>
                                        @foreach(["digital","gravure"] as $mch)
                                            <option value="{{$mch}}" @if($selectedOption == $mch) selected @endif>{{ucfirst($mch)}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endfor
                        </div>
                    </div>
                </td>
            </tr>
        @endif
        @if($order_detail->usOrderdelImg->id==156)
            <tr style="border-top: 2px solid white !important;
              border-color: transparent !important;">
                <td style="padding-bottom:0px">
                    <div class="col-md-12">
                        <div class="row">

                            <div class="col-md-6-xs-6 col-sm-6">

                                <h3 style="display: flex;justify-content: end;font-size: 20px">Product Weight / KG:</h3>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control"
                                       value="{{round(@$order_detail->wps2[0],1)}}" placeholder="Tier 1"
                                       @if($enable==1)  @else disabled @endif>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control "
                                       value="{{round(@$order_detail->wps2[1],1)}}" placeholder="Tier 2"
                                       @if($enable==1)  @else disabled @endif>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control "
                                       value="{{round(@$order_detail->wps2[2],1)}}" placeholder="Tier 3"
                                       @if($enable==1)  @else disabled @endif>
                            </div>
                        </div>
                    </div>
                </td>
            </tr>
        @endif
        <tr style="border-top: 1px solid black !important">
            <td>
                <div class="col-md-12">
                    <div class="row">

                        <div class="col-md-6-xs-6 col-sm-6">

                            <h3 style="display: flex;justify-content: end;font-size: 20px">Startup Charges / Unit:</h3>
                        </div>
                        <div class="col-md-2 col-xs-2 col-sm-2">
                            <input type="text" class="form-control "
                                   value="{{round(@$order_detail->startup_charges[0],3)}}" placeholder="Tier 1"
                                   @if($enable==1)  @else disabled @endif>
                        </div>
                        <div class="col-md-2 col-xs-2 col-sm-2">
                            <input type="text" class="form-control "
                                   value="{{round(@$order_detail->startup_charges[1],3)}}" placeholder="Tier 2"
                                   @if($enable==1)  @else disabled @endif>
                        </div>
                        <div class="col-md-2 col-xs-2 col-sm-2">
                            <input type="text" class="form-control "
                                   value="{{round(@$order_detail->startup_charges[2],3)}}" placeholder="Tier 3"
                                   @if($enable==1)  @else disabled @endif>
                        </div>
                    </div>
                </div>
            </td>
        </tr>

            <tr class="shipment-cost-unit-tr" style="border-top: 2px solid black !important;border-color: transparent !important; @if(!@$order_detail->ship_cost[0]) display: none; @endif">
                <td>
                    <div class="col-md-12">
                        <div class="row">

                            <div class="col-md-6-xs-6 col-sm-6">

                                <h3 style="display: flex;justify-content: end;font-size: 20px">Shipment Cost /
                                    Unit:</h3>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control shipment-cost shipment-per-unit-1"
                                       value="{{round(@$order_detail->ship_cost[0],3)}}" placeholder="Tier 1"
                                       @if($enable==1)  @else disabled @endif>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control shipment-cost shipment-per-unit-2"
                                       value="{{round(@$order_detail->ship_cost[1],3)}}" placeholder="Tier 2"
                                       @if($enable==1)  @else disabled @endif>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control shipment-cost     shipment-per-unit-3"
                                       value="{{round(@$order_detail->ship_cost[2],3)}}" placeholder="Tier 3"
                                       @if($enable==1)  @else disabled @endif>
                            </div>
                        </div>
                    </div>
                </td>
            </tr>
        <tr style="border-top: 2px solid black !important;border-color: transparent !important;">
            <td>
                <div class="col-md-12">
                    <div class="row">

                        <div class="col-md-6-xs-6 col-sm-6">

                            <h3 style="display: flex;justify-content: end;font-size: 20px">Product Cost / Unit:</h3>
                        </div>
                        <div class="col-md-2 col-xs-2 col-sm-2">
                            <input type="text" class="form-control "
                                   value="{{round(@$order_detail->unit_price[0]-@$order_detail->ship_cost[0]-@$order_detail->startup_charges[0],3)}}"
                                   placeholder="Tier 1" @if($enable==1)  @else disabled @endif>
                        </div>
                        <div class="col-md-2 col-xs-2 col-sm-2">
                            <input type="text" class="form-control "
                                   value="{{round(@$order_detail->unit_price[1]-@$order_detail->ship_cost[1]-@$order_detail->startup_charges[1],3)}}"
                                   placeholder="Tier 2" @if($enable==1)  @else disabled @endif>
                        </div>
                        <div class="col-md-2 col-xs-2 col-sm-2">
                            <input type="text" class="form-control "
                                   value="{{round(@$order_detail->unit_price[2]-@$order_detail->ship_cost[2]-@$order_detail->startup_charges[2],3)}}"
                                   placeholder="Tier 3" @if($enable==1)  @else disabled @endif>
                        </div>
                    </div>
                </div>
            </td>
        </tr>


        {{--        <tr><td><div class="col-md-12">--}}
        {{--                    <div class="row">--}}

        {{--                        <div class="col-md-6-xs-6 col-sm-6" >--}}

        {{--                            <h3 style="display: flex;justify-content: end;font-size: 20px">Total Cost / KG:</h3>--}}
        {{--                        </div>--}}
        {{--                        <div class="col-md-2 col-xs-2 col-sm-2">--}}
        {{--                            <input type="text"  class="form-control " value="{{@$order_detail->shipment_cost[0]}}" placeholder="Tier 1" @if($enable==1)  @else disabled  @endif>--}}
        {{--                        </div>--}}
        {{--                        <div class="col-md-2 col-xs-2 col-sm-2">--}}
        {{--                            <input type="text"  class="form-control " value="{{@$order_detail->shipment_cost[1]}}" placeholder="Tier 2" @if($enable==1)  @else disabled  @endif>--}}
        {{--                        </div>--}}
        {{--                        <div class="col-md-2 col-xs-2 col-sm-2">--}}
        {{--                            <input type="text"  class="form-control " value="{{@$order_detail->shipment_cost[2]}}" placeholder="Tier 3" @if($enable==1)  @else disabled  @endif>--}}
        {{--                        </div>--}}
        {{--                    </div>--}}
        {{--                </div></td>--}}
        {{--        </tr>--}}
        @if($order_detail->type == 6 || $order_detail->type == 7 || $order_detail->type == 8 || $order_detail->type == 9|| $order_detail->type == 10)
        @else
            @php
                $wps_check1=\App\Models\BasePrice::where('base_price_name', 'shipment_cost')->where('type',$order_detail->type)->where('from', '<=', $order_detail->wps[0])->where('to', '>=', $order_detail->wps[0])->first();
                $wps_check2=\App\Models\BasePrice::where('base_price_name', 'shipment_cost')->where('type',$order_detail->type)->where('from', '<=', $order_detail->wps[1])->where('to', '>=', $order_detail->wps[1])->first();
                $wps_check3=\App\Models\BasePrice::where('base_price_name', 'shipment_cost')->where('type',$order_detail->type)->where('from', '<=', $order_detail->wps[2])->where('to', '>=', $order_detail->wps[2])->first();
      //dd($wps_check1,$wps_check2,$wps_check3,$rate_suggest);
      $suggest_rate1=[];
      $suggest_rate2=[];
      $suggest_rate3=[];
      $suggest_rate11=[];
      $suggest_rate12=[];
      $suggest_rate13=[];
      if(@$rate_suggest){
usort($rate_suggest, function($a, $b) {
    // First, compare by weight in descending order
    $weightComparison = $b['weight'] <=> $a['weight'];

    // If weights are equal, compare by price in descending order
    if ($weightComparison === 0) {
        return $b['price'] <=> $a['price'];
    }

    // Otherwise, return the weight comparison
    return $weightComparison;
});
//if(\Illuminate\Support\Facades\Auth::user()->id == 43)
//{
//    $type = $order_detail->type;
//    $rate_suggest = array_filter($rate_suggest, function($item) use ($type) {
//    return $item["query_id"] == 2269;
//});
//    dd($rate_suggest);
//}
      foreach ($rate_suggest as $key=>$rate_single){
          if($rate_single['type']==$order_detail->type){
      //dd($order_taking->customer_id);
              if($wps_check1->from<=$rate_single['weight'] && $wps_check1->to>=$rate_single['weight']){
                  $suggest_rate1[$rate_single['weight']]=round($rate_single['price'],3);
                 if(@$rate_single['customer_id']==@$order_taking->customer_id){
                     $suggest_rate11[$rate_single['weight']]="skyblue";
                 }

              }

              if($wps_check2->from<=$rate_single['weight'] && $wps_check2->to>=$rate_single['weight']){
                     if(@$rate_single['customer_id']==@$order_taking->customer_id){
                     $suggest_rate12[$rate_single['weight']]="skyblue";
                 }
                  $suggest_rate2[$rate_single['weight']]=round($rate_single['price'],3);
              }
              if($wps_check3->from<=$rate_single['weight'] && $wps_check3->to>=$rate_single['weight']){
                  if(@$rate_single['customer_id']==@$order_taking->customer_id){
                     $suggest_rate13[$rate_single['weight']]="skyblue";
                 }

                  $suggest_rate3[$rate_single['weight']]=round($rate_single['price'],3);
              }

          }




      }
      }
//      dd($suggest_rate1,json_encode($rate_suggest));
      //dd($rate_suggest);
      //dd($suggest_rate11,$suggest_rate12,$suggest_rate13);





            @endphp
        @endif

        {{--@dd($order_detail)--}}
        <tr style="border-top: 1px solid black !important;">
            <td>
                <div class="col-md-12">
                    <div class="row">

                        <div class="col-md-6-xs-6 col-sm-6">

                            <h3 class="mobile-tooltip-trigger" data-tooltip-group="calculated-price" style="display: flex;justify-content: end;font-size: 20px;cursor: pointer;">Calculated Unit Price :

                            </h3>
                        </div>
                        @for($i = 0;$i<3; $i++)
                            @php $i_NO = $i+1; @endphp

                            <div class="col-md-2 col-xs-2 col-sm-2 calculated-main-div">
                                <div class="mobile-tooltip-wrapper" data-tooltip-group="calculated-price">
                                    <div class="mobile-tooltip">{{@$order_detail->change_actual_price()[$i]}}</div>
                                <span
                                    style="background-color: black;z-index: 333333333;opacity: 0.8;top: -18px;left: 31%;padding: 0 5px;border-radius: 5px;color: white;"
                                    class="tooltip hide">{{@$order_detail->change_actual_price()[$i]}}</span>

                                <input type="text" class="form-control total_sku{{$i_NO}} calculated-unit-price"
                                       value="{{round(@$order_detail->unit_price[$i],3)}}" placeholder="Tier {{$i_NO}}"
                                       style="color: {{color_change(round(@$order_detail->unit_price[$i],3) ?? 0,round($order_detail->change_actual_price()[$i],3) ?? 0)}}"
                                       name="actual_cost{{$i_NO}}[]" @if($enable==1)  @else readonly
                                       @endif  data-toggle="tooltip"
                                       title="{{@$order_detail->change_actual_price()[$i]}}">
                                </div>
                            </div>
                        @endfor
                        {{--                        <div class="col-md-2 col-xs-2 col-sm-2">--}}
                        {{--                            <input type="text" class="form-control total_sku2"--}}
                        {{--                                   value="{{round(@$order_detail->unit_price[1],3)}}" placeholder="Tier 2"--}}
                        {{--                                   style="color: {{color_change(round(@$order_detail->unit_price[1],3) ?? 0,round($order_detail->change_actual_price()[1],3) ?? 0)}}"--}}
                        {{--                                   name="actual_cost2[]" @if($enable==1)  @else readonly @endif  data-toggle="tooltip"--}}
                        {{--                                   title="{{@$order_detail->change_actual_price()[1];}}">--}}
                        {{--                        </div>--}}
                        {{--                        <div class="col-md-2 col-xs-2 col-sm-2">--}}
                        {{--                            <input type="text" class="form-control total_sku3"--}}
                        {{--                                   value="{{round(@$order_detail->unit_price[2],3)}}" placeholder="Tier 3"--}}
                        {{--                                   style="color: {{color_change(round(@$order_detail->unit_price[2],3) ?? 0,round($order_detail->change_actual_price()[2],3) ?? 0)}}"--}}
                        {{--                                   name="actual_cost3[]" @if($enable==1)  @else readonly @endif  data-toggle="tooltip"--}}
                        {{--                                   title="{{@$order_detail->change_actual_price()[2];}}">--}}
                        {{--                        </div>--}}
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td>
                <div class="col-md-12 ">
                    <div class="row">


                        <div class="col-md-6-xs-6 col-sm-6 removeshowdiv">

                            <h3 class="mobile-tooltip-trigger" data-tooltip-group="suggested-price" style="display: flex;justify-content: end;font-size: 20px;cursor: pointer;">Suggested Unit
                                Price: @include('vendor.voyager.query_pricing.appendimportantfinish')</h3>
                        </div>
                        @php
                            $old_query_suggested_price=json_decode(@$order_detail->old_suggested_price);
                            $single_unit_weight=round($order_detail->weight,3);
                        @endphp
                        @for($i = 1; $i <= 3; $i++)
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                @php
                                    $unitPriceKey = "unit_cost".$i;
                                    $suggestRates = $i == 1 ? @$suggest_rate1 : ($i == 2 ? @$suggest_rate2 : @$suggest_rate3);
                                    $suggestRatesForColors = $i == 1 ? @$suggest_rate11 : ($i == 2 ? @$suggest_rate12 : @$suggest_rate13);
                                    $tooltipText = @$order_detail->old_detail_id!=null ? "Old Quote Price: {$old_query_suggested_price[$i-1]}" : "";
                                @endphp
                                <div class="mobile-tooltip-wrapper" data-tooltip-group="suggested-price">
                                    @if($tooltipText)
                                        <div class="mobile-tooltip">{{$tooltipText}}</div>
                                    @endif
                                <div
                                    @if($order_detail->ups_service == 5 || $order_detail->ups_service == 10) style="margin-top: -7px;@endif"> @if($order_detail->ups_service == 5 || $order_detail->ups_service == 10)
                                        <span style="color: black;font-weight: bold">Ex Work</span>
                                    @endif
                                    @if($order_taking->tags == 1)
                                        <span style="color: black;font-weight: bold">Reprint</span>
                                    @endif

                                    <input type="number" step="any" @if($order_taking->status_order > 3) disabled @endif
                                           class="form-control {{$unitPriceKey}}   sugested-main-price"
                                           data-qty="{{$all_qtys[$i]}}"
                                           data-tier="{{$i}}"
                                           data-suggested="{{@$order_detail->samedata[$i-1]}}"
                                           @if(Auth::user()->hasRole('manager')) min="{{(($order_detail->unit_price[$i-1])/10)*9}}"
                                           @endif
                                           value="{{$order_detail->$unitPriceKey!=null ? round(@$order_detail->$unitPriceKey,3) : round(@$order_detail->unit_price[$i-1],2)}}"
                                           required
                                           style="background-color: aquamarine !important;" placeholder="Tier {{$i}}"
                                           name="{{$unitPriceKey}}[]">
                                    @if($order_detail->type == 2 && checkUserRoles("it_department") && @$order_taking->quote_by == null)
                                    @php
                                        // Check if sale_representative has e_com_user role
                                        $hasEcommRoleForDiscount = false;
                                        if(@$order_taking->sale_representative_id) {
                                            $hasEcommRoleForDiscount = \App\Models\User::where('id', $order_taking->sale_representative_id)
                                                ->whereHas('roles', function($q) {
                                                    $q->where('name', 'e_com_user');
                                                })->first();
                                        }
                                        
                                        // Only show discount if e_com_user role
                                        $showDiscountForEcomm = $hasEcommRoleForDiscount;
                                        
                                        if($showDiscountForEcomm) {
                                            $calculatedPriceForText = round(@$order_detail->unit_price[$i-1], 3);
                                            $suggestedPriceForText = $order_detail->{"unit_cost".$i} != null ? round(@$order_detail->{"unit_cost".$i}, 3) : $calculatedPriceForText;

                                            // Apply discount_on_ecomm if available
                                            if(@$order_detail->discount_on_ecomm[$i-1] != null) {
                                                $discountPercentForText = round(@$order_detail->discount_on_ecomm[$i-1], 2);
                                            } else {
                                                $discountPercentForText = $calculatedPriceForText > 0 ? round((($calculatedPriceForText - $suggestedPriceForText) / $calculatedPriceForText) * 100, 2) : 0;
                                            }
                                        }
                                    @endphp
                                    @if($showDiscountForEcomm)
                                    <div class="discount-text-display" style="text-align: center; margin-top: 5px; font-size: 12px; color: #666;">
                                        Discount: <span class="discount-text-{{$i}}">{{$discountPercentForText}}%</span>
                                    </div>
                                    @endif
                                    @endif
                                </div>
                                <div class="hide showdiv{{$i}}" style="margin-top: 5px">
                                    <table class="table table-bordered" id="acc_table">
                                        <thead>
                                        <th>Weight</th>
                                        <th>Price per kg</th>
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
                                </div>
                                </div>
                            </div>
                        @endfor
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td style="padding-bottom: 0px !important;">
                <div class="col-md-12">
                    <div class="row">

        @if($order_detail->type == 2)
        @php
            // Check if sale_representative has e_com_user role
            $hasEcommRoleForHidden = false;
            if(@$order_taking->sale_representative_id) {
                $hasEcommRoleForHidden = \App\Models\User::where('id', $order_taking->sale_representative_id)
                    ->whereHas('roles', function($q) {
                        $q->where('name', 'e_com_user');
                    })->first();
            }
            
            // Only initialize discount if it_department role, quote_by is null, and e_com_user role
            $showDiscountForItDept = checkUserRoles("it_department") && @$order_taking->quote_by == null && $hasEcommRoleForHidden;

            for($i = 1; $i <= 3; $i++) {
                if($showDiscountForItDept) {
                    $calculatedPrice = round(@$order_detail->unit_price[$i-1], 3);
                    $suggestedPrice = $order_detail->{"unit_cost".$i} != null ? round(@$order_detail->{"unit_cost".$i}, 3) : $calculatedPrice;

                    // Apply discount_on_ecomm if available
                    if(@$order_detail->discount_on_ecomm[$i-1] != null) {
                        $discountPercent = round(@$order_detail->discount_on_ecomm[$i-1], 2);
                    } else {
                        $discountPercent = $calculatedPrice > 0 ? round((($calculatedPrice - $suggestedPrice) / $calculatedPrice) * 100, 2) : 0;
                    }
                } else {
                    $discountPercent = 0;
                }

                echo '<input type="hidden" class="form-control suggested-discount-percent suggested-discount-'.$i.'" value="'.$discountPercent.'">';
                // Add hidden input to track auto-calculated suggested price from discount
                if($showDiscountForItDept && $discountPercent > 0) {
                    $calculatedPriceForAuto = round(@$order_detail->unit_price[$i-1], 3);
                    $autoCalculatedSuggestedPrice = $calculatedPriceForAuto * (1 - $discountPercent / 100);
                    echo '<input type="hidden" class="auto-calculated-suggested-price auto-calculated-suggested-'.$i.'" name="auto_calculated_suggested_price['.$order_detail->id.']['.$i.']" value="'.round($autoCalculatedSuggestedPrice, 3).'">';
                    echo '<input type="hidden" class="auto-discount-percent auto-discount-'.$i.'" name="auto_discount_percent['.$order_detail->id.']['.$i.']" value="'.$discountPercent.'">';
                } else {
                    echo '<input type="hidden" class="auto-calculated-suggested-price auto-calculated-suggested-'.$i.'" name="auto_calculated_suggested_price['.$order_detail->id.']['.$i.']" value="">';
                    echo '<input type="hidden" class="auto-discount-percent auto-discount-'.$i.'" name="auto_discount_percent['.$order_detail->id.']['.$i.']" value="">';
                }
            }
        @endphp
        @endif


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
                                </label>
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

                            <h3 class="mobile-tooltip-trigger" data-tooltip-group="final-cost-kg" style="display: flex;justify-content: end;font-size: 20px;cursor: pointer;">Final Cost / KG:</h3>
                        </div>
                        <div class="col-md-2 col-xs-2 col-sm-2">
                            <div class="mobile-tooltip-wrapper" data-tooltip-group="final-cost-kg">
                                <div class="mobile-tooltip">Final Cost per KG</div>
                                <input type="text" class="form-control shipment_cost1 final-cost-kg"
                                       value="{{@$order_detail->shipment_cost[0]}}"
                                       placeholder="Tier 1" @if($enable==1)  @else   @endif>
                            </div>
                        </div>
                        <div class="col-md-2 col-xs-2 col-sm-2">
                            <div class="mobile-tooltip-wrapper" data-tooltip-group="final-cost-kg">
                                <div class="mobile-tooltip">Final Cost per KG</div>
                                <input type="text" class="form-control shipment_cost2 final-cost-kg"
                                       value="{{@$order_detail->shipment_cost[1]}}"
                                       placeholder="Tier 2" @if($enable==1)  @else   @endif>
                            </div>
                        </div>
                        <div class="col-md-2 col-xs-2 col-sm-2">
                            <div class="mobile-tooltip-wrapper" data-tooltip-group="final-cost-kg">
                                <div class="mobile-tooltip">Final Cost per KG</div>
                                <input type="text" class="form-control shipment_cost3 final-cost-kg"
                                       value="{{@$order_detail->shipment_cost[2]}}"
                                       placeholder="Tier 3" @if($enable==1)  @else   @endif>
                            </div>
                        </div>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td>
                <div class="col-md-12">
                    <div class="row">


                        <div class="col-md-6-xs-6 col-sm-6">

                            <h3 class="mobile-tooltip-trigger" data-tooltip-group="total-price" style="display: flex;justify-content: end;font-size: 20px;cursor: pointer;">Total Price:</h3>
                        </div>
                        @php
                            if($order_detail->unit_cost1!=null){
                                $p1=round(@$order_detail->unit_cost1,3);
                            }else{
                                $p1=round(@$order_detail->unit_price[0],3);
                        }
                            if($order_detail->unit_cost2!=null){
                                $p2=round(@$order_detail->unit_cost2,3);
                            }else{
                                $p2=round(@$order_detail->unit_price[1],3);
                        }
                            if($order_detail->unit_cost3!=null){
                                $p3=round(@$order_detail->unit_cost3,3);
                            }else{
                                $p3=round(@$order_detail->unit_price[2],3);
                        }
                        @endphp
                        <div class="col-md-2 col-xs-2 col-sm-2">
                            <div class="mobile-tooltip-wrapper" data-tooltip-group="total-price">
                                <div class="mobile-tooltip">Previous Prices</div>
                                <input type="text" class="form-control total-price price1_main" name="price1[]"
                                       value="{{round(array_sum($sku1)*$p1,2)}}" placeholder="Tier 1"
                                       title="Previous Prices"
                                       data-tier="1"
                                       @if($enable==1)  @else readonly @endif>
                            </div>
                        </div>
                        <div class="col-md-2 col-xs-2 col-sm-2">
                            <div class="mobile-tooltip-wrapper" data-tooltip-group="total-price">
                                <div class="mobile-tooltip">Previous Prices</div>
                                <input type="text" class="form-control total-price price2_main" name="price2[]"
                                       value="{{round(array_sum($sku2)*$p2,2)}}" placeholder="Tier 2"
                                       title="Previous Prices"
                                       data-tier="2"
                                       @if($enable==1)  @else readonly @endif>
                            </div>
                        </div>
                        <div class="col-md-2 col-xs-2 col-sm-2">
                            <div class="mobile-tooltip-wrapper" data-tooltip-group="total-price">
                                <div class="mobile-tooltip">Previous Prices</div>
                                <input type="text" class="form-control total-price price3_main" name="price3[]"
                                       value="{{round(array_sum($sku3)*$p3,2)}}" placeholder="Tier 3"
                                       title="Previous Prices"
                                       data-tier="3"
                                       @if($enable==1)  @else readonly @endif>
                            </div>
                        </div>
                    </div>
                </div>
            </td>
        </tr>
        @include('vendor.voyager.us_customer_order_leatest.referral')
        @if(@$countries && $order_detail->type == 2)
            <tr>
                <td>
                    <div class="col-md-12">
                        <div class="row">


                            <div class="col-md-6-xs-6 col-sm-6">
                                <h3 style="display: flex;justify-content: end;font-size: 20px">Production Country:</h3>
                            </div>
                            @foreach($countries as $country)
                                @if($country->id != 1)
                                    <div class="col-md-2 col-xs-2 col-sm-2">
                                        <label for="{{$order_detail->id}}-{{$country->id}}">
                                            <input id="{{$order_detail->id}}-{{$country->id}}"
                                                   type="checkbox" class="country country-{{$order_detail->id}}"
                                                   data-id="{{$country->id}}"  data-detail_id="{{$order_detail->id}}"
                                                   name="country[{{$order_detail->id}}]"
                                                   value="{{$country->id}}"
                                                   @if($order_detail->production_country == $country->id) checked @endif
                                            >
                                            <img @if($country->id==3) class="flagchina" @endif style="width: 50px; height: 30px"
                                                 {{--                                             src="{{url("storage/".$country->image)}}"--}}
                                                 src="{{"https://erp.print247.us/storage/".$country->image}}"
                                                 alt="">
                                        </label>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </td>
            </tr>
        @endif
    @endif


            </thead>


    </table>
</div>

</div>
<script>
    // function setSuggestedPrice(input) {
    //     const suggested = input.getAttribute('data-suggested');
    //     if (suggested && suggested !== 'null' && suggested !== '') {
    //         if (input.value !== suggested) {
    //             input.value = suggested;
    //             input.style.color = '#00008B'; // Dark blue color
    //         }
    //     }
    // }

</script>

<script>
    // Reusable function to redirect to URL with additional parameters
    function redirectWithParams(baseUrl, params, target = '_blank') {
        let url = new URL(baseUrl);

        // Add parameters to URL
        Object.keys(params).forEach(key => {
            if (!url.searchParams.has(key)) {
                url.searchParams.set(key, params[key]);
            }
        });

        window.open(url.toString(), target);
    }

    document.querySelectorAll('.flagchina').forEach(function (el) {
        // Desktop double click functionality
        el.addEventListener('dblclick', function () {
            redirectWithParams(window.location.href, { dev: '11' });
        });

        // Mobile long press functionality (3 seconds)
        let pressTimer;
        let isLongPress = false;

        el.addEventListener('touchstart', function (e) {
            isLongPress = false;
            pressTimer = setTimeout(function () {
                isLongPress = true;
                // Add visual feedback
                el.style.backgroundColor = '#ffeb3b';
                el.style.transform = 'scale(1.1)';

                // Trigger the same action as double click
                redirectWithParams(window.location.href, { dev: '11' });
            }, 3000); // 3 seconds
        });

        el.addEventListener('touchend', function (e) {
            clearTimeout(pressTimer);
            // Reset visual feedback
            el.style.backgroundColor = '';
            el.style.transform = '';
        });

        el.addEventListener('touchmove', function (e) {
            clearTimeout(pressTimer);
            el.style.backgroundColor = '';
            el.style.transform = '';
        });

        // Prevent context menu on long press
        el.addEventListener('contextmenu', function (e) {
            e.preventDefault();
        });
    });
</script>
<script>

    $(document).ready(function () {

        $('.unit_cost1').each(function () {
            var cost = $(this).val();
            var weight = $(this).closest('table').find('.weight_single').val();


            var price = $(this).closest('table').find('.qty1_main').val();
            $(this).closest('table').find('.price1_main').val((cost * price).toFixed(3));
            $(this).closest('table').find('.shipment_cost1').val(((cost / weight) * 1000).toFixed(0));
        });
        $('.unit_cost2').each(function () {
            var cost = $(this).val();
            var weight = $(this).closest('table').find('.weight_single').val();


            var price = $(this).closest('table').find('.qty2_main').val();
            $(this).closest('table').find('.price2_main').val((cost * price).toFixed(3));
            $(this).closest('table').find('.shipment_cost2').val(((cost / weight) * 1000).toFixed(0));
        });
        $('.unit_cost3').each(function () {
            var cost = $(this).val();
            var weight = $(this).closest('table').find('.weight_single').val();
            var price = $(this).closest('table').find('.qty3_main').val();
            $(this).closest('table').find('.price3_main').val((cost * price).toFixed(3));
            $(this).closest('table').find('.shipment_cost3').val(((cost / weight) * 1000).toFixed(0));
        });


        $('.unit_cost1').keyup(function () {
            var cost = $(this).val();
            var weight = $(this).closest('table').find('.weight_single').val();
            var price = $(this).closest('table').find('.qty1_main').val();
            $(this).closest('table').find('.price1_main').val((cost * price).toFixed(3));
            $(this).closest('table').find('.shipment_cost1').val(((cost / weight) * 1000).toFixed(0));
        });
        $('.unit_cost2').keyup(function () {
            var cost = $(this).val();
            var weight = $(this).closest('table').find('.weight_single').val();
            var price = $(this).closest('table').find('.qty2_main').val();
            $(this).closest('table').find('.price2_main').val((cost * price).toFixed(3));
            $(this).closest('table').find('.shipment_cost2').val(((cost / weight) * 1000).toFixed(0));

        });
        $('.unit_cost3').keyup(function () {
            var cost = $(this).val();
            var weight = $(this).closest('table').find('.weight_single').val();
            var price = $(this).closest('table').find('.qty3_main').val();
            $(this).closest('table').find('.price3_main').val((cost * price).toFixed(3));
            $(this).closest('table').find('.shipment_cost3').val(((cost / weight) * 1000).toFixed(0));

        });

        // Function to update discount text display (only if discount text is visible)
        function updateDiscountTextDisplay(tierNum, discountPercent) {
            var $discountText = $('.discount-text-' + tierNum);
            if ($discountText.length && $discountText.closest('.discount-text-display').is(':visible')) {
                $discountText.text(discountPercent.toFixed(2) + '%');
            }
        }

        // Function to apply discount calculation
        function applyDiscountCalculation($discountInput, tierNum) {
            var discountPercent = parseFloat($discountInput.val());
            if (isNaN(discountPercent)) {
                discountPercent = 0;
            }
            // Update discount text display
            updateDiscountTextDisplay(tierNum, discountPercent);

            // Get calculated unit price from the calculated price field
            var calculatedPrice = parseFloat($discountInput.closest('table.asad').find('.total_sku' + tierNum).val()) || 0;
            if (calculatedPrice > 0 && discountPercent >= 0 && discountPercent <= 100) {
                var suggestedPrice = calculatedPrice * (1 - discountPercent / 100);
                var unitCostInput = $discountInput.closest('table.asad').find('.unit_cost' + tierNum);
                // Set a flag to prevent discount update from unit_cost handler
                unitCostInput.data('updating-from-discount', true);
                unitCostInput.val(suggestedPrice.toFixed(3));
                
                // Update hidden inputs for auto-calculated suggested price and discount
                var $autoCalculatedInput = $discountInput.closest('table.asad').find('.auto-calculated-suggested-' + tierNum);
                var $autoDiscountInput = $discountInput.closest('table.asad').find('.auto-discount-' + tierNum);
                if ($autoCalculatedInput.length && discountPercent > 0) {
                    $autoCalculatedInput.val(suggestedPrice.toFixed(3));
                    $autoDiscountInput.val(discountPercent.toFixed(2));
                } else if ($autoCalculatedInput.length) {
                    $autoCalculatedInput.val('');
                    $autoDiscountInput.val('');
                }
                
                // Trigger the existing keyup handler to update total price and shipment cost
                unitCostInput.trigger('keyup');
                setTimeout(function() {
                    unitCostInput.data('updating-from-discount', false);
                    // Update referral and credit prices after discount is applied
                    if (typeof window.updateReferralPrices === 'function') {
                        window.updateReferralPrices();
                    }
                }, 100);
            }
        }

        // Auto-update discount percentage when suggested unit price is manually changed
        // Only update discount for it_department role when quote_by is null and e_com_user role
        @php
            $hasEcommRoleForJsCheck = false;
            if(@$order_taking->sale_representative_id) {
                $hasEcommRoleForJsCheck = \App\Models\User::where('id', $order_taking->sale_representative_id)
                    ->whereHas('roles', function($q) {
                        $q->where('name', 'e_com_user');
                    })->exists();
            }
            $showDiscountJsCondition = checkUserRoles("it_department") && @$order_taking->quote_by == null && $hasEcommRoleForJsCheck;
        @endphp
        @if($showDiscountJsCondition)
        $('.unit_cost1').keyup(function () {
            var $this = $(this);
            // Don't update discount if we're updating from discount field
            if ($this.data('updating-from-discount')) {
                return;
            }
            var suggestedPrice = parseFloat($this.val()) || 0;
            var calculatedPrice = parseFloat($this.closest('table.asad').find('.total_sku1').val()) || 0;
            if (calculatedPrice > 0) {
                var discountPercent = ((calculatedPrice - suggestedPrice) / calculatedPrice) * 100;
                $this.closest('table.asad').find('.suggested-discount-1').val(discountPercent.toFixed(2));
                updateDiscountTextDisplay(1, discountPercent);
                
                // Clear auto-calculated values when user manually changes suggested price
                var $autoCalculatedInput = $this.closest('table.asad').find('.auto-calculated-suggested-1');
                var $autoDiscountInput = $this.closest('table.asad').find('.auto-discount-1');
                if ($autoCalculatedInput.length) {
                    $autoCalculatedInput.val('');
                    $autoDiscountInput.val('');
                }
            }

            // Update referral and credit prices
            if (typeof window.updateReferralPrices === 'function') {
                window.updateReferralPrices();
            }
        });
        @endif

        @if($showDiscountJsCondition)
        $('.unit_cost2').keyup(function () {
            var $this = $(this);
            // Don't update discount if we're updating from discount field
            if ($this.data('updating-from-discount')) {
                return;
            }
            var suggestedPrice = parseFloat($this.val()) || 0;
            var calculatedPrice = parseFloat($this.closest('table.asad').find('.total_sku2').val()) || 0;
            if (calculatedPrice > 0) {
                var discountPercent = ((calculatedPrice - suggestedPrice) / calculatedPrice) * 100;
                $this.closest('table.asad').find('.suggested-discount-2').val(discountPercent.toFixed(2));
                updateDiscountTextDisplay(2, discountPercent);
                
                // Clear auto-calculated values when user manually changes suggested price
                var $autoCalculatedInput = $this.closest('table.asad').find('.auto-calculated-suggested-2');
                var $autoDiscountInput = $this.closest('table.asad').find('.auto-discount-2');
                if ($autoCalculatedInput.length) {
                    $autoCalculatedInput.val('');
                    $autoDiscountInput.val('');
                }
            }

            // Update referral and credit prices
            if (typeof window.updateReferralPrices === 'function') {
                window.updateReferralPrices();
            }
        });
        @endif

        @if($showDiscountJsCondition)
        $('.unit_cost3').keyup(function () {
            var $this = $(this);
            // Don't update discount if we're updating from discount field
            if ($this.data('updating-from-discount')) {
                return;
            }
            var suggestedPrice = parseFloat($this.val()) || 0;
            var calculatedPrice = parseFloat($this.closest('table.asad').find('.total_sku3').val()) || 0;
            if (calculatedPrice > 0) {
                var discountPercent = ((calculatedPrice - suggestedPrice) / calculatedPrice) * 100;
                $this.closest('table.asad').find('.suggested-discount-3').val(discountPercent.toFixed(2));
                updateDiscountTextDisplay(3, discountPercent);
                
                // Clear auto-calculated values when user manually changes suggested price
                var $autoCalculatedInput = $this.closest('table.asad').find('.auto-calculated-suggested-3');
                var $autoDiscountInput = $this.closest('table.asad').find('.auto-discount-3');
                if ($autoCalculatedInput.length) {
                    $autoCalculatedInput.val('');
                    $autoDiscountInput.val('');
                }
            }

            // Update referral and credit prices
            if (typeof window.updateReferralPrices === 'function') {
                window.updateReferralPrices();
            }
        });
        @endif

        // Auto-apply discount_on_ecomm on page load if conditions are met (only for it_department, when quote_by is null and e-commerce user)
        @php
            $hasEcommRoleForPageLoad = false;
            if(@$order_taking->sale_representative_id) {
                $hasEcommRoleForPageLoad = \App\Models\User::where('id', $order_taking->sale_representative_id)
                    ->whereHas('roles', function($q) {
                        $q->where('name', 'e_com_user');
                    })->exists();
            }
            $applyDiscountOnEcommPageLoad = checkUserRoles("it_department") && $hasEcommRoleForPageLoad && @$order_taking->quote_by == null && @$order_detail->discount_on_ecomm != null;
        @endphp
        @if($applyDiscountOnEcommPageLoad)
        // Apply discount_on_ecomm to all tiers on page load
        $('.suggested-discount-1, .suggested-discount-2, .suggested-discount-3').each(function() {
            var $this = $(this);
            var discountPercent = parseFloat($this.val());
            if (!isNaN(discountPercent) && discountPercent > 0) {
                var tierNum = $this.hasClass('suggested-discount-1') ? 1 : ($this.hasClass('suggested-discount-2') ? 2 : 3);
                var calculatedPrice = parseFloat($this.closest('table.asad').find('.total_sku' + tierNum).val()) || 0;
                if (calculatedPrice > 0) {
                    var suggestedPrice = calculatedPrice * (1 - discountPercent / 100);
                    var unitCostInput = $this.closest('table.asad').find('.unit_cost' + tierNum);
                    unitCostInput.data('updating-from-discount', true);
                    unitCostInput.val(suggestedPrice.toFixed(3));
                    
                    // Update hidden inputs for auto-calculated suggested price and discount
                    var $autoCalculatedInput = $this.closest('table.asad').find('.auto-calculated-suggested-' + tierNum);
                    var $autoDiscountInput = $this.closest('table.asad').find('.auto-discount-' + tierNum);
                    if ($autoCalculatedInput.length && discountPercent > 0) {
                        $autoCalculatedInput.val(suggestedPrice.toFixed(3));
                        $autoDiscountInput.val(discountPercent.toFixed(2));
                    }
                    
                    unitCostInput.trigger('keyup');
                    setTimeout(function() {
                        unitCostInput.data('updating-from-discount', false);
                        // Update referral and credit prices after discount is applied
                        if (typeof window.updateReferralPrices === 'function') {
                            window.updateReferralPrices();
                        }
                    }, 100);
                }
            }
        });
        @endif

        // Apply discount calculation on page load for all discount fields that have values (only for it_department when quote_by is null and e_com_user)
        @if($showDiscountJsCondition)
        $('.suggested-discount-1, .suggested-discount-2, .suggested-discount-3').each(function() {
            var $this = $(this);
            var discountPercent = parseFloat($this.val());
            if (!isNaN(discountPercent) && discountPercent > 0) {
                var tierNum = $this.hasClass('suggested-discount-1') ? 1 : ($this.hasClass('suggested-discount-2') ? 2 : 3);
                // Use the calculated unit price to calculate suggested price
                var calculatedPrice = parseFloat($this.closest('table.asad').find('.total_sku' + tierNum).val()) || 0;
                if (calculatedPrice > 0) {
                    applyDiscountCalculation($this, tierNum);
                }
            }
        });

        // Update referral and credit prices after all discounts are applied on page load
        setTimeout(function() {
            if (typeof window.updateReferralPrices === 'function') {
                window.updateReferralPrices();
            }
        }, 500);
        @endif

    })

</script>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<div id="myModal" class="modal fade" tabindex="-1" style="margin: 0px !important;">
    <div class="modal-dialog" style="margin: 0px !important;">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Rate Report</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div id="modal_body" class="modal-body">
                {{--                Name: <span id="name"></span><br>--}}
                {{--                Range: <span id="range"></span><br>--}}
                <table class="table table-bordered" id="acc_table">
                    <thead>
                    <th>Total Weight</th>
                    <th>Price per kg</th>
                    </thead>
                    <tbody class="appendtable">
                    <tr>
                        <td>1</td>
                        <td>2</td>
                    </tr>
                    </tbody>
                </table>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                {{--                    <button type="button" class="btn btn-primary">Save</button>--}}
            </div>
        </div>
    </div>
</div>
<script>
    $(document).ready(function () {
        $(".removeshowdiv").click(function () {
            $(this).closest('tr').find('.showdiv1').addClass('hide');
            $(this).closest('tr').find('.showdiv2').addClass('hide');
            $(this).closest('tr').find('.showdiv3').addClass('hide');
        });
        @if(in_array(auth()->user()->id,[17,43,54]))

        $(".unit_cost1").dblclick(function () {
            $(this).closest('tr').find('.showdiv1').removeClass('hide');
        });
        $(".unit_cost2").dblclick(function () {
            $(this).closest('tr').find('.showdiv2').removeClass('hide');
        });
        $(".unit_cost3").dblclick(function () {
            $(this).closest('tr').find('.showdiv3').removeClass('hide');
        });
        @endif
        $(".showbutton").click(function () {
            var data = $(this).attr('data-id');
            var name = $(this).attr('data-name');
            var range = $(this).attr('data-range');
            data = JSON.parse(data);
            $('.appendtable').empty();
            var tableBody = $('.appendtable');

            $.each(data, function (key, value) {
                var newRow = $('<tr>');
                newRow.append($('<td>').text(key));
                newRow.append($('<td>').text(value));
                tableBody.append(newRow);
            });
            $("#myModal").modal('show');
        });


        $(document).on('click', '.view_item', function () {
            var id = $(this).attr('customer-id');

            $.ajax({
                url: public_var + '/admin/customer-products/' + id,
                type: 'get',
                success: function (response) {
                    $('#acc_table tr').remove();
                    var product_count = response.length
                    if (product_count > 0) {
                        for (var j = 0; j < product_count; j++) {
                            $('#acc_table').append('<tr><td>' +
                                response[j].id +
                                '</td><td>' +
                                response[j].item_name +
                                '</td>' +
                                '<td class="action "> <div> <input type="checkbox" style="float:left;" name="child_item[]" value=' + response[j].id + ' > <input type="radio" value=' + response[j].id + ' style="float:right;" name="parent_item"></div>  </td>' +
                                '</tr>')
                        }
                    } else {
                        $('#acc_table').append('<tr>' +
                            '<td>' +
                            '<h1>No Product Found</h1>' +
                            '</td>' +

                            '</tr>')
                    }

                }
            })

            $('#customerItem').modal('show');
        })

        $('.deleteCustom').click(function () {
            var id = $(this).attr('dataid');
            $('#deleteid').val(id);
            $('#myModal').modal('show');
        });
    })


    $('.new_rate1').click(function () {
        var cost = parseFloat($(this).text());
        var weight = $(this).closest('table.asad').find('.weight_single').val();
        var price = $(this).closest('table.asad').find('.qty1_main').val();
        $(this).closest('table.asad').find('.unit_cost1').val((cost).toFixed(3));
        $(this).closest('table.asad').find('.price1_main').val((cost * price).toFixed(3));
        $(this).closest('table.asad').find('.shipment_cost1').val(((cost / weight) * 1000).toFixed(0));
    });
    $('.new_rate2').click(function () {
        var cost = parseFloat($(this).text());
        var weight = $(this).closest('table.asad').find('.weight_single').val();
        var price = $(this).closest('table.asad').find('.qty2_main').val();
        $(this).closest('table.asad').find('.unit_cost2').val((cost).toFixed(3));
        $(this).closest('table.asad').find('.price2_main').val((cost * price).toFixed(3));
        $(this).closest('table.asad').find('.shipment_cost2').val(((cost / weight) * 1000).toFixed(0));
    });
    $('.new_rate3').click(function () {
        var cost = parseFloat($(this).text());
        var weight = $(this).closest('table.asad').find('.weight_single').val();
        var price = $(this).closest('table.asad').find('.qty3_main').val();
        $(this).closest('table.asad').find('.unit_cost3').val((cost).toFixed(3));
        $(this).closest('table.asad').find('.price3_main').val((cost * price).toFixed(3));
        $(this).closest('table.asad').find('.shipment_cost3').val(((cost / weight) * 1000).toFixed(0));
    });
    var shipmentCostTimeout1, shipmentCostTimeout2, shipmentCostTimeout3;

    $('.shipment_cost1').on('input', function () {
        var $this = $(this);
        clearTimeout(shipmentCostTimeout1);

        shipmentCostTimeout1 = setTimeout(function() {
            var kg_rate = parseFloat($this.val());
            if (isNaN(kg_rate) || kg_rate <= 0) {
                return;
            }
            var weight = parseFloat($this.closest('table.asad').find('.weight_single').val()) || 0;
            if (weight <= 0) {
                return;
            }
            var cost = (kg_rate / 1000) * weight;
            var price = parseFloat($this.closest('table.asad').find('.qty1_main').val()) || 0;
            var $unitCostInput = $this.closest('table.asad').find('.unit_cost1');
            $unitCostInput.val((cost).toFixed(3));
            $this.closest('table.asad').find('.price1_main').val((cost * price).toFixed(3));

            // Trigger unit_cost keyup to update discount and other calculations
            $unitCostInput.trigger('keyup');
        }, 300);
    });

    $('.shipment_cost2').on('input', function () {
        var $this = $(this);
        clearTimeout(shipmentCostTimeout2);

        shipmentCostTimeout2 = setTimeout(function() {
            var kg_rate = parseFloat($this.val());
            if (isNaN(kg_rate) || kg_rate <= 0) {
                return;
            }
            var weight = parseFloat($this.closest('table.asad').find('.weight_single').val()) || 0;
            if (weight <= 0) {
                return;
            }
            var cost = (kg_rate / 1000) * weight;
            var price = parseFloat($this.closest('table.asad').find('.qty2_main').val()) || 0;
            var $unitCostInput = $this.closest('table.asad').find('.unit_cost2');
            $unitCostInput.val((cost).toFixed(3));
            $this.closest('table.asad').find('.price2_main').val((cost * price).toFixed(3));

            // Trigger unit_cost keyup to update discount and other calculations
            $unitCostInput.trigger('keyup');
        }, 300);
    });

    $('.shipment_cost3').on('input', function () {
        var $this = $(this);
        clearTimeout(shipmentCostTimeout3);

        shipmentCostTimeout3 = setTimeout(function() {
            var kg_rate = parseFloat($this.val());
            if (isNaN(kg_rate) || kg_rate <= 0) {
                return;
            }
            var weight = parseFloat($this.closest('table.asad').find('.weight_single').val()) || 0;
            if (weight <= 0) {
                return;
            }
            var cost = (kg_rate / 1000) * weight;
            var price = parseFloat($this.closest('table.asad').find('.qty3_main').val()) || 0;
            var $unitCostInput = $this.closest('table.asad').find('.unit_cost3');
            $unitCostInput.val((cost).toFixed(3));
            $this.closest('table.asad').find('.price3_main').val((cost * price).toFixed(3));

            // Trigger unit_cost keyup to update discount and other calculations
            $unitCostInput.trigger('keyup');
        }, 300);
    });
    $(document).ready(function () {
        $('#mytooltip').tooltip();
    });

</script>

<style>
    /* Mobile tooltip styles */
    .mobile-tooltip-wrapper {
        position: relative;
    }

    .mobile-tooltip {
        display: none;
        position: absolute;
        top: -35px;
        left: 50%;
        transform: translateX(-50%);
        background-color: rgba(0, 0, 0, 0.85);
        color: white;
        padding: 6px 12px;
        border-radius: 5px;
        font-size: 12px;
        white-space: nowrap;
        z-index: 9999;
        pointer-events: none;
        box-shadow: 0 2px 8px rgba(0,0,0,0.3);
    }

    .mobile-tooltip::after {
        content: '';
        position: absolute;
        top: 100%;
        left: 50%;
        transform: translateX(-50%);
        border: 6px solid transparent;
        border-top-color: rgba(0, 0, 0, 0.85);
    }

    .mobile-tooltip.active {
        display: block;
        animation: fadeIn 0.2s ease-in;
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateX(-50%) translateY(-5px);
        }
        to {
            opacity: 1;
            transform: translateX(-50%) translateY(0);
        }
    }

    /* Add visual feedback for clickable headings */
    .mobile-tooltip-trigger {
        user-select: none;
        -webkit-tap-highlight-color: transparent;
    }

    @media (hover: hover) {
        .mobile-tooltip-trigger:hover {
            opacity: 0.8;
        }
    }

    /* Show on desktop hover (preserve existing behavior) */
    @media (min-width: 768px) {
        .mobile-tooltip-wrapper:hover .mobile-tooltip {
            display: block;
        }
    }
</style>

<script>
    $(document).ready(function() {
        let activeTooltipGroup = null;

        // Handle heading clicks to toggle tooltips
        $('.mobile-tooltip-trigger').on('click touchend', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            const tooltipGroup = $(this).data('tooltip-group');
            
            // If clicking the same group, hide it
            if (activeTooltipGroup === tooltipGroup) {
                $('.mobile-tooltip').removeClass('active');
                activeTooltipGroup = null;
            } else {
                // Hide all tooltips first
                $('.mobile-tooltip').removeClass('active');
                
                // Show tooltips for this group
                $(`.mobile-tooltip-wrapper[data-tooltip-group="${tooltipGroup}"] .mobile-tooltip`).addClass('active');
                activeTooltipGroup = tooltipGroup;
            }
        });

        // Hide tooltips when clicking outside
        $(document).on('click touchend', function(e) {
            if (!$(e.target).closest('.mobile-tooltip-trigger, .mobile-tooltip-wrapper').length) {
                $('.mobile-tooltip').removeClass('active');
                activeTooltipGroup = null;
            }
        });

        // Prevent tooltip hiding when clicking on inputs
        $('.mobile-tooltip-wrapper input').on('click touchend', function(e) {
            e.stopPropagation();
        });
    });
</script>

