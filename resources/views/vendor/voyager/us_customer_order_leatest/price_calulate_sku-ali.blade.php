@php
    $selected_tier = json_decode($order_detail->selected_tier) ?? [1,2,3];
    $qtyMatched = @$order_detail->same_qty_found ? json_decode($order_detail->same_qty_found) : [];
    $isLinkedChild = !empty($order_detail->linked_query_detail_id);
    if ($isLinkedChild) {
        $order_detail->unit_cost1 = 0;
        $order_detail->unit_cost2 = 0;
        $order_detail->unit_cost3 = 0;
    }
@endphp
<div class="col-md-12">
    <h3 class=" " style="padding: 8px;border-radius: 7px;background-color: rgb(222, 222, 222)">Project Detail</h3>
</div>
<div class="col-md-12">
    <div class="row">


        <div class="col-md-6 col-xs-6 col-sm-6">
        @php
                $prevUpsId = $order_detail->previous_ups_service;
                $prevShipmentLabel = null;
                if ($prevUpsId !== null && !empty($ups_shipment_services)) {
                    $prevShipmentLabel = collect($ups_shipment_services)->firstWhere('id', $prevUpsId);
                    $prevShipmentLabel = $prevShipmentLabel ? $prevShipmentLabel->service : ('#'.$prevUpsId);
                }
            @endphp
            <label @if($prevShipmentLabel !== null) style="color:#c0392b;font-weight:600;" @endif>Select Service</label>
            <select
            @if(in_array($order_detail->ups_service,[2,9]))
             style="background-color: {{$order_detail->ups_service == 2 ? '#22A7F0' : '#2ecc71'}} !important;color: white"
             @endif  data-type="{{$order_detail->type}}"
             class="form-control shipping_service_select" @if($order_taking->status_order > 3) disabled @endif required name="ups_service[]">
                <option value="">Please Select</option>
                @foreach(@$ups_shipment_services as $service)
                    <option value="{{@$service->id}}" @if($service->id==$order_detail->ups_service) selected
                            @endif  data-browse="{{@$service->time}}"
                            data-time2="{{@$service->time2}}">{{@$service->service}}</option>
                @endforeach
            </select>

            @if($prevShipmentLabel !== null)
                <div style="margin-top:8px;font-size:14px;line-height:1.35;font-weight:500;color:#c0392b;">Previous shipment: <span style="text-decoration:line-through">{{ $prevShipmentLabel }}</span></div>
            @endif

        </div>

                <div class="col-md-6 col-xs-6 col-sm-6">
            <label>Turnaround Time</label>
            @include('vendor.voyager.us_customer_order_leatest.include.turnaround-time-select')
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
            <label class="mobile-tooltip-trigger" data-tooltip-group="number-of-sku" style="cursor: pointer;">Number of Sku</label>
            @php
                $oldsku_qty=@$order_detail->noofsku();

            @endphp


            <div class="mobile-tooltip-wrapper" data-tooltip-group="number-of-sku">
                <input type="number" class="form-control no_of_sku" value="{{$order_detail->no_of_qty}}"
                       @if($enable==1)  @else disabled
                       @endif  style="font-weight:bolder;color:{{color_change($oldsku_qty,$order_detail->no_of_qty)}}" data-placement="right">
                <div class="mobile-tooltip">{{$order_detail->noofsku()}}</div>
            </div>
        </div>



        {{--        @dd($base_area,$area,$tuckflap,$side_flap)--}}





        {{--        @dd($order_detail->area_calculate_check)--}}
        <div class="col-md-2 col-xs-2 col-sm-2">
            <label class="mobile-tooltip-trigger" data-tooltip-group="area" style="cursor: pointer;">Area <br></label>
            <div class="mobile-tooltip-wrapper" data-tooltip-group="area">
                <input type="number" class="form-control no_of_sku" value="{{round($order_detail->area,2)}}"
                       data-placement="right"
                       style="color:{{color_change($order_detail->area,$order_detail->change_area())}}"
                       @if($enable==1)  @else disabled @endif>
                <div class="mobile-tooltip">Area: {{@$order_detail->change_area()}}</div>
            </div>
        </div>
        <div class="col-md-1 col-xs-1 col-sm-1">
            <label >LayFlat</label>
            @php
                $size="";
                if($order_detail->type==2){
                    $dimensionsArr = [];
                  foreach ($order_detail->dimensions_as_array as $dimension) {
                      $dimensionsArr[$dimension['name']] = $dimension['inch'];
                  }

                  $w = $dimensionsArr['W'] ?? ($dimensionsArr['w'] ?? 0);
                  $h = $dimensionsArr['H'] ?? ($dimensionsArr['h'] ?? 0);
                  $g = $dimensionsArr['G'] ?? ($dimensionsArr['g'] ?? 0);
                  if ($order_detail->image == 51) {
                      $l = $w ;
                      $w = $h;
                  } else {
                      $l = $g ? ($h * 2) + $g : $h * 2;
                  }

                  $width =round( ($w * 25.4) ?: 1);
                  $length =round( ($l * 25.4) ?: 1);
                  $size=$length."mm X ".$width."mm";
                  }


            @endphp


            <input type="text" readonly value="{{$size}}" class="form-control">
        </div>

        {{--        <div class="col-md-1 col-xs-1 col-sm-1">--}}
        {{--            <label>Snap Area</label>--}}
        {{--            <input type="number" class="form-control no_of_sku" value="{{$order_detail->area}}" @if($enable==1)  @else disabled  @endif>--}}
        {{--        </div>--}}
        <div class="col-md-1 col-xs-1 col-sm-1">
            <label>View </label>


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
                            @if(checkUserRoles('developer'))
                            <span class="tier-history-icon" data-detailid="{{ $order_detail->id }}" data-number="{{ $i }}">
                                <i class="fa fa-spinner fa-spin tier-history-loading"></i>
                                <span class="tier-history-indicators">
                                    <span class="tier-history-badge tier-history-approved" style="display:none;" title="Same quantity approved & paid in history">
                                        <i class="fa fa-check"></i>
                                    </span>
                                    <span class="tier-history-badge tier-history-up" style="display:none;" title="Higher quantity in history">
                                        <i class="fa fa-arrow-up"></i>
                                    </span>
                                    <span class="tier-history-badge tier-history-down" style="display:none;" title="Lower quantity in history">
                                        <i class="fa fa-arrow-down"></i>
                                    </span>
                                    <span class="tier-history-badge tier-history-equal" style="display:none;" title="Exact quantity in history">=</span>
                                </span>
                            </span>
                            <label class="tier-label" data-detailid="{{$order_detail->id}}" data-number="{{$i}}">Tier {{$i}}</label>
                            @else
                            <label>Tier {{$i}}</label>
                            @endif
                            @if($order_detail->type == 2 && checkUserRoles("it_department") && (is_mylor_plan_product($order_detail, 'Cw - Digital') || @$order_detail->usOrderdelImg->material_name_chinese != null))
                                <a style="text-decoration: none;height: 25px;margin-left: 10px;background-color: grey;margin-top: -6px;" target="_blank" class="btn btn-success plan-link1" href="/admin/show-mylar-plan/{{@$pricingusa[$order_detail->id]['plan_id'][$i-1]}}"><i class="voyager-eye"></i></a>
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

                                <h3 class="mobile-tooltip-trigger" data-tooltip-group="volumatic-weight" style="display: flex;justify-content: end;font-size: 20px;cursor: pointer;">Volumatic Weight /
                                    Gram:</h3>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <div class="mobile-tooltip-wrapper" data-tooltip-group="volumatic-weight">
                                    <div class="mobile-tooltip">{{round($previous_vol_weight,3)}}</div>
                                    <input type="text" class="form-control "
                                           style="@if($order_detail->weight<$order_detail->vol_weight) background:lightblue !important; @endif "
                                           value="{{round($order_detail->vol_weight,2)}}" placeholder="Tier 1"
                                           @if($enable==1)  @else disabled @endif>
                                </div>
                            </div>
                            <div class="col-md-1 col-xs-1 col-sm-1">
                                <h3 style="display: flex;justify-content: end;font-size: 20px">Vol. Dims:</h3>
                            </div>
                            <div class="col-md-1 col-xs-1 col-sm-1 mobile-tooltip-wrapper" data-tooltip-group="volumatic-weight">
                                @if(@$previousLength)<div class="mobile-tooltip">{{$previousLength}}</div>@endif
                                <input type="text" class="form-control " value="{{$order_detail->lenght}}"
                                       @if($enable==1)  @else disabled @endif>
                            </div>
                            <div class="col-md-1 col-xs-1 col-sm-1 mobile-tooltip-wrapper" data-tooltip-group="volumatic-weight">
                                @if(@$previousWidth)<div class="mobile-tooltip">{{$previousWidth}}</div>@endif
                                <input type="text" class="form-control " value="{{$order_detail->width}}"
                                       @if($enable==1)  @else disabled @endif>
                            </div>
                            <div class="col-md-1 col-xs-1 col-sm-1 mobile-tooltip-wrapper" data-tooltip-group="volumatic-weight">
                                @if(@$previousHeight)<div class="mobile-tooltip">{{$previousHeight}}</div>@endif
                                <input type="text" class="form-control " value="{{$order_detail->height}}"
                                       @if($enable==1)  @else disabled  @endif>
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

                                <h3 class="mobile-tooltip-trigger" data-tooltip-group="volumatic-weight" style="display: flex;justify-content: end;font-size: 20px;cursor: pointer;">Volumatic Weight /
                                    Gram:</h3>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <div class="mobile-tooltip-wrapper" data-tooltip-group="volumatic-weight">
                                    <div class="mobile-tooltip">Volumatic Weight: {{round($order_detail->vol_weight,2)}}</div>
                                    <input type="text" class="form-control "
                                           style="@if($order_detail->weight<$order_detail->vol_weight) background:lightblue !important; @endif "
                                           readonly
                                           value="{{round($order_detail->vol_weight,2)}}" placeholder="Tier 1"
                                    >
                                </div>
                            </div>

                        </div>
                    </div>

                </td>
            </tr>
        @endif

        @php

        $qtyArr = [
            ["qty" => $total1, "sku_total" => array_sum($sku1),"color" => color_change($total1 ?? 0,array_sum($sku1)  ?? 0)],
            ["qty" => $total2, "sku_total" => array_sum($sku2),"color" => color_change($total2 ?? 0,array_sum($sku2)  ?? 0)],
            ["qty" => $total3, "sku_total" => array_sum($sku3),"color" => color_change($total3 ?? 0,array_sum($sku3)  ?? 0)],
        ];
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
        <tr style="border-top: 2px solid white !important;
              border-color: transparent !important;">
            <td style="padding-bottom:0px">
                <div class="col-md-12">
                    <div class="row">
                        <div class="col-md-6-xs-6 col-sm-6">

                            <h3 class="mobile-tooltip-trigger" data-tooltip-group="total-qty" style="display: flex;justify-content: end;font-size: 20px;cursor: pointer;">Total Qty:</h3>
                        </div>
                        @foreach($qtyArr as $tier => $qty)
                        @php $tier_number = $tier + 1; @endphp
                        <div class="col-md-2 col-xs-2 col-sm-2">
                            <div class="mobile-tooltip-wrapper" data-tooltip-group="total-qty">
                                <div class="mobile-tooltip">Qty: {{$qty["qty"]}}</div>
                                <input type="text" class="form-control qty{{$tier_number}}_main  qty-main-refrel @if(in_array($qty["sku_total"],$qtyMatched)) fade-highlight @endif"
                                       style="color:{{$qty["color"]}}"
                                       @if($qty["qty"]>$qty["sku_total"]) style="color: red !important;font-weight: bolder"
                                       @elseif($qty["qty"]<$qty["sku_total"]) style="color: green !important;font-weight: bolder"
                                       @else @endif  data-placement="right"
                                       value="{{$qty["sku_total"]}}" placeholder="Tier {{$tier_number}}" readonly>
                                @if(!empty($prevVersionQtyMatch[$tier_number]) && sameQtyIndication()==true)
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
                        @endforeach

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

                                if(Auth::user()->id == 43){
                                    $running_meter = @$pricingusa[$order_detail->id]["running_meter"][$i-1] ?? 0;
                                    $ups = @$pricingusa[$order_detail->id]["no_of_ups"][$i-1] ?? 1;
                                    $singleUpRunningMeter = $running_meter / $ups;

                                }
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
                                    <select class="form-control print-machine-{{$i}}"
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
        @if (!in_array($order_detail->type, [6,7,8,9,10]))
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
                                <input type="text" class="form-control shipment-cost shipment-per-unit-1" name="shipment_cost_unit[{{$key11}}][]"
                                       value="{{round(@$order_detail->ship_cost[0],3)}}" placeholder="Tier 1"
                                       @if($enable==1)  @else readonly @endif>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control shipment-cost shipment-per-unit-2" name="shipment_cost_unit[{{$key11}}][]"
                                       value="{{round(@$order_detail->ship_cost[1],3)}}" placeholder="Tier 2"
                                       @if($enable==1)  @else readonly @endif>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control shipment-cost     shipment-per-unit-3" name="shipment_cost_unit[{{$key11}}][]"
                                       value="{{round(@$order_detail->ship_cost[2],3)}}" placeholder="Tier 3"
                                       @if($enable==1)  @else readonly @endif>
                            </div>
                        </div>
                    </div>
                </td>
            </tr>

        <tr class="product-cost-row" style="border-top: 2px solid black !important;border-color: transparent !important;">
                <td>
                    <div class="col-md-12">
                        <div class="row">
                            <div class="col-md-6-xs-6 col-sm-6">

                                <h3 style="display: flex;justify-content: end;align-items: center;font-size: 20px">
                                    Product
                                    Cost / Unit:
                                </h3>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control "
                                    name="product_cost[{{ $key11 }}][]"
                                    value="{{ round(@$order_detail->unit_price[0] - @$order_detail->ship_cost[0] - @$order_detail->startup_charges[0], 3) }}"
                                    placeholder="Tier 1" @if ($enable == 1) @else readonly @endif>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control "
                                    name="product_cost[{{ $key11 }}][]"
                                    value="{{ round(@$order_detail->unit_price[1] - @$order_detail->ship_cost[1] - @$order_detail->startup_charges[1], 3) }}"
                                    placeholder="Tier 2" @if ($enable == 1) @else readonly @endif>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control "
                                    name="product_cost[{{ $key11 }}][]"
                                    value="{{ round(@$order_detail->unit_price[2] - @$order_detail->ship_cost[2] - @$order_detail->startup_charges[2], 3) }}"
                                    placeholder="Tier 3" @if ($enable == 1) @else readonly @endif>
                            </div>
                        </div>
                    </div>
                </td>
            </tr>
        @else
            <tr class="product-cost-row"
                style="border-top: 2px solid black !important;border-color: transparent !important;">
                <td>
                    <div class="col-md-12">
                        <div class="row">
                            <div class="col-md-6-xs-6 col-sm-6">

                            <h3 style="display: flex;justify-content: end;align-items: center;font-size: 20px">Product Cost / Unit:
                                </h3>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control "
                                    name="product_cost[{{ $key11 }}][]"
                                    value="{{ round(@$order_detail->product_cost[0], 3) }}" placeholder="Tier 1"
                                    @if ($enable == 1) @else readonly @endif>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control "
                                    name="product_cost[{{ $key11 }}][]"
                                    value="{{ round(@$order_detail->product_cost[1], 3) }}" placeholder="Tier 2"
                                    @if ($enable == 1) @else readonly @endif>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control "
                                    name="product_cost[{{ $key11 }}][]"
                                    value="{{ round(@$order_detail->product_cost[2], 3) }}" placeholder="Tier 3"
                                    @if ($enable == 1) @else readonly @endif>
                            </div>
                        </div>
                    </div>
                </td>
            </tr>

            <tr class="product-cost-row"
                style="border-top: 2px solid black !important;border-color: transparent !important;">
            <td>
                <div class="col-md-12">
                    <div class="row">
                        <div class="col-md-6-xs-6 col-sm-6">

                                <h3 style="display: flex;justify-content: end;align-items: center;font-size: 20px">
                                    Premium Percentage:
                            </h3>
                        </div>
                            @foreach($order_detail->premium_percentage as $premium_percentage)
                        <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control "
                                    name="premium_percentage[{{ $key11 }}][]"
                                    value="{{ $premium_percentage }} %" 
                                    @if ($enable == 1) @else readonly @endif>
                        </div>
                            @endforeach
                        </div>
                    </div>
                </td>
            </tr>
            <tr class="product-cost-row"
                style="border-top: 2px solid black !important;border-color: transparent !important;">
                <td>
                    <div class="col-md-12">
                        <div class="row">
                            <div class="col-md-6-xs-6 col-sm-6">

                                <h3 style="display: flex;justify-content: end;align-items: center;font-size: 20px">
                                    Premium Amount:
                                </h3>
                            </div>
                            @foreach($order_detail->premium_amount as $premium_amount)
                        <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control "
                                    name="premium_amount[{{ $key11 }}][]"
                                    value="{{ $premium_amount }}"
                                    @if ($enable == 1) @else readonly @endif>
                        </div>
                            @endforeach
                    </div>
                </div>
            </td>
        </tr>

        @endif

        {{--        <tr><td><div class="col-md-12"> --}}
        {{--                    <div class="row"> --}}

        {{--                        <div class="col-md-6-xs-6 col-sm-6" > --}}

        {{--                            <h3 style="display: flex;justify-content: end;font-size: 20px">Total Cost / KG:</h3> --}}
        {{--                        </div> --}}
        {{--                        <div class="col-md-2 col-xs-2 col-sm-2"> --}}
        {{--                            <input type="text"  class="form-control " value="{{@$order_detail->shipment_cost[0]}}" placeholder="Tier 1" @if ($enable == 1)  @else disabled  @endif> --}}
        {{--                        </div> --}}
        {{--                        <div class="col-md-2 col-xs-2 col-sm-2"> --}}
        {{--                            <input type="text"  class="form-control " value="{{@$order_detail->shipment_cost[1]}}" placeholder="Tier 2" @if ($enable == 1)  @else disabled  @endif> --}}
        {{--                        </div> --}}
        {{--                        <div class="col-md-2 col-xs-2 col-sm-2"> --}}
        {{--                            <input type="text"  class="form-control " value="{{@$order_detail->shipment_cost[2]}}" placeholder="Tier 3" @if ($enable == 1)  @else disabled  @endif> --}}
        {{--                        </div> --}}
        {{--                    </div> --}}
        {{--                </div></td> --}}
        {{--        </tr> --}}
        @if (
            $order_detail->type == 6 ||
                $order_detail->type == 7 ||
                $order_detail->type == 8 ||
                $order_detail->type == 9 ||
                $order_detail->type == 10)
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

                                <input type="text" class="form-control total_sku{{$i_NO}} calculated-unit-price" data-number="{{$i_NO}}"
                                       value="{{round(@$order_detail->unit_price[$i],3)}}" placeholder="Tier {{$i_NO}}"
                                       style="color: {{color_change(round(@$order_detail->unit_price[$i],3) ?? 0,round($order_detail->change_actual_price()[$i],3) ?? 0)}}"
                                       name="actual_cost{{$i_NO}}[]" @if($enable==1)  @else readonly
                                       @endif>
                                </div>
                            </div>
                        @endfor
                        {{--                        <div class="col-md-2 col-xs-2 col-sm-2">--}}
                        {{--                            <input type="text" class="form-control total_sku2"--}}
                        {{--                                   value="{{round(@$order_detail->unit_price[1],3)}}" placeholder="Tier 2"--}}
                        {{--                                   style="color: {{color_change(round(@$order_detail->unit_price[1],3) ?? 0,round($order_detail->change_actual_price()[1],3) ?? 0)}}"--}}
                        {{--                                   name="actual_cost2[]" @if($enable==1)  @else readonly @endif  data-toggle="tooltip"--}}
                        {{--                                   >--}}
                        {{--                        </div>--}}
                        {{--                        <div class="col-md-2 col-xs-2 col-sm-2">--}}
                        {{--                            <input type="text" class="form-control total_sku3"--}}
                        {{--                                   value="{{round(@$order_detail->unit_price[2],3)}}" placeholder="Tier 3"--}}
                        {{--                                   style="color: {{color_change(round(@$order_detail->unit_price[2],3) ?? 0,round($order_detail->change_actual_price()[2],3) ?? 0)}}"--}}
                        {{--                                   name="actual_cost3[]" @if($enable==1)  @else readonly @endif  data-toggle="tooltip"--}}
                        {{--                                   >--}}
                        {{--                        </div>--}}
                    </div>
                </div>
            </td>
        </tr>
        <tr class="suggested">
            <td>
                <div class="col-md-12 ">
                    <div class="row">


                        <div class="col-md-6-xs-6 col-sm-6 removeshowdiv">

                            <h3 class="mobile-tooltip-trigger" data-tooltip-group="suggested-price" style="display: flex;justify-content: end;align-items: center;font-size: 20px;cursor: pointer;">Suggested Unit
                                Price: @include('vendor.voyager.query_pricing.appendimportantfinish')
                                @include('vendor.voyager.us_customer_order_leatest.include.ai-pricing-suggestion', ['selected_tier' => $selected_tier])
                            </h3>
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
                                <div class="tags-div @if($order_detail->ups_service == 5 || $order_detail->ups_service == 10) has-exwork-tag @endif">
                                        @if($order_detail->ups_service == 5 || $order_detail->ups_service == 10)
                                            <span class="exwork-tag">Ex Work</span>
                                        @endif
                                    @if($order_taking->tags == 1)
                                        <span style="color: black;font-weight: bold">Reprint</span>
                                    @elseif($order_taking->tags == 2)
                                        <span style="color: black;font-weight: bold">Damage</span>
                                    @elseif($order_taking->tags == 3)
                                        <span style="color: black;font-weight: bold">Short Qty</span>
                                    @endif

                                    <input type="number" step="any"
                                           class="form-control {{$unitPriceKey}}   sugested-main-price"
                                           data-qty="{{$all_qtys[$i]}}"
                                           data-tier="{{$i}}"
                                           data-number="{{$i}}"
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
                                             if($order_detail->type == 2){
                                             $runnuningmetersuggest=mylor_running_meter_by_roll_sizes($order_detail,$i);
                                             }
                                    @endphp
                                    @if($showDiscountForEcomm)
                                    <div class="discount-text-display" style="text-align: center; margin-top: 5px; font-size: 12px; color: #666;">
                                        Discount: <span class="discount-text-{{$i}}">{{$discountPercentForText}}%</span>
                                    </div>
                                    @endif

                                    @endif
                                            @php
                                                if($order_detail->type == 2){
                                                           $runnuningmetersuggest=mylor_running_meter_by_roll_sizes($order_detail,$i);
                                                 }
                                            @endphp

                                            @if(@$runnuningmetersuggest && $order_detail->type == 2 && $runnuningmetersuggest[0]['running_meter']>2000)
                                                <div  style="text-align: center; margin-top: 5px; font-size: 12px; color: #666;">
                                                    R.M: <span class="">{{round($runnuningmetersuggest[0]['running_meter'],0)}}</span>
                                                </div>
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
                                    <table class="table table-bordered" id="acc_table">
                                        <thead>
                                        <th>Size</th>
                                        <th>Ups</th>
                                        <th>Waste mm</th>
                                        <th>R . M</th>
                                        </thead>
                                        <tbody>
                                             @php
                                             if($order_detail->type == 2){
                                             $runnuningmetersuggest=mylor_running_meter_by_roll_sizes($order_detail,$i);
                                             }
                                             @endphp
                                             @if(@$runnuningmetersuggest && $order_detail->type == 2)
                                                 @foreach($runnuningmetersuggest as $dt)
                                                        <tr>
                                                            <td>{{round($dt["size"],0)}}</td>
                                                            <td>{{round($dt["total_ups_on_sheet"],0)}}</td>
                                                            <td>{{round($dt["waste"],0)}}</td>
                                                            <td>{{round($dt["running_meter"],0)}}</td>
                                                        </tr>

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
        @include('vendor.voyager.us_customer_order_leatest.include.set-price-row')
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
                                {{-- <div class="mobile-tooltip">Final Cost per KG</div> --}}
                                <input type="text" class="form-control shipment_cost1 final-cost-kg final-cost"
                                       data-number="1"
                                       value="{{@$order_detail->shipment_cost[0]}}"
                                       placeholder="Tier 1" @if($enable==1)  @else   @endif>
                            </div>
                        </div>
                        <div class="col-md-2 col-xs-2 col-sm-2">
                            <div class="mobile-tooltip-wrapper" data-tooltip-group="final-cost-kg">
                                {{-- <div class="mobile-tooltip">Final Cost per KG</div> --}}
                                <input type="text" class="form-control shipment_cost2 final-cost-kg final-cost"
                                       data-number="2"
                                       value="{{@$order_detail->shipment_cost[1]}}"
                                       placeholder="Tier 2" @if($enable==1)  @else   @endif>
                            </div>
                        </div>
                        <div class="col-md-2 col-xs-2 col-sm-2">
                            <div class="mobile-tooltip-wrapper" data-tooltip-group="final-cost-kg">
                                {{-- <div class="mobile-tooltip">Final Cost per KG</div> --}}
                                <input type="text" class="form-control shipment_cost3 final-cost-kg final-cost"
                                       data-number="3"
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


                        <div class="col-md-6-xs-6 col-sm-6 total-price-label">

                            <h3 style="display: flex;justify-content: end;font-size: 20px;cursor: pointer;">Total Price:</h3>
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
                                <input type="text" class="form-control total-price price1_main" name="price1[]"
                                       value="{{round(array_sum($sku1)*$p1,2)}}" placeholder="Tier 1"
                                       data-tier="1"
                                       data-number="1"
                                       @if($enable==1)  @else readonly @endif>
                        </div>
                        <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control total-price price2_main" name="price2[]"
                                       value="{{round(array_sum($sku2)*$p2,2)}}" placeholder="Tier 2"
                                       data-tier="2"
                                       data-number="2"
                                       @if($enable==1)  @else readonly @endif>
                        </div>
                        <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control total-price price3_main" name="price3[]"
                                       value="{{round(array_sum($sku3)*$p3,2)}}" placeholder="Tier 3"
                                       data-tier="3"
                                       data-number="3"
                                       @if($enable==1)  @else readonly @endif>
                        </div>
                    </div>
                </div>
            </td>
        </tr>

        @include('vendor.voyager.us_customer_order_leatest.referral')
        @include('vendor.voyager.us_customer_order_leatest.discount-found')
        @php
            $detail_pricingusa_reasons = $pricingusa_reasons_by_detail[$order_detail->id] ?? $pricingusa_reasons ?? [];
            $detail_has_usa_price = !empty($pricingusa[$order_detail->id]);
        @endphp
        @if($order_detail->type == 2 && !$detail_has_usa_price && !empty($detail_pricingusa_reasons))
            <tr>
                <td colspan="20" style="background:#fff3cd !important;border:1px solid #ffc107;padding:10px 14px;">
                    {!! formatMylorBagUsaPricingReasonsHtml($detail_pricingusa_reasons) !!}
                </td>
            </tr>
        @elseif($order_detail->type == 2 && !$detail_has_usa_price && !empty($pricingusa_reason))
            <tr>
                <td colspan="20" style="background:#fff3cd !important;border:1px solid #ffc107;padding:10px 14px;">
                    <strong>USA price not available:</strong> {{ $pricingusa_reason }}
                </td>
            </tr>
        @endif
        @if($order_detail->type == 2 && $detail_has_usa_price)
            @php
                $usa_compitable_show = !empty($pricingusa[$order_detail->id]['compitable']) && (
                    ($pricingusa[$order_detail->id]['compitable'][0] ?? 0) == 1 ||
                    ($pricingusa[$order_detail->id]['compitable'][1] ?? 0) == 1 ||
                    ($pricingusa[$order_detail->id]['compitable'][2] ?? 0) == 1
                );
            @endphp
            @if(!$usa_compitable_show)
                <tr>
                    <td colspan="20" style="background:#fff3cd !important;border:1px solid #ffc107;padding:10px 14px;">
                        {!! formatMylorBagUsaPricingReasonsHtml($detail_pricingusa_reasons) !!}
                    </td>
                </tr>
            <tr class="usa-pricing-toggle-row">
                <td style="background: #eda6b9 !important;">
                    <a href="javascript:void(0)" class="usa-pricing-toggle-btn" title="Show USA pricing" data-detail-id="{{ $order_detail->id }}">
                        <i class="fas fa-eye"></i> View USA Pricing (Not Eligible for USA)
                    </a>
                </td>
            </tr>
            @endif
            {{--            @dump($pricingusa[$order_detail->id],array_sum($sku1))--}}
            <tr class="usa-pricing-row" style="{{ !$usa_compitable_show ? 'display:none;' : '' }}">
                <td style=" background: #eda6b9 !important;">
                    <div class="col-md-12">
                        <div class="row">

                            <div class="col-md-6-xs-6 col-sm-6">

                                <h3 class="mobile-tooltip-trigger" data-tooltip-group="final-cost-kg" style="display: flex;justify-content: end;font-size: 20px;cursor: pointer;">USA Running Meter:</h3>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control " style="{{ ($pricingusa[$order_detail->id]['size_used'][0] ?? null) == '785' ? 'color:red;' : '' }}"
                                       value="{{round((@$pricingusa[$order_detail->id]['running_meter'][0]),3)}}"
                                       placeholder="Tier 1" readonly>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control " style="{{ ($pricingusa[$order_detail->id]['size_used'][1] ?? null) == '785' ? 'color:red;' : '' }}"
                                       value="{{round((@$pricingusa[$order_detail->id]['running_meter'][1]),3)}}"
                                       placeholder="Tier 2" readonly>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control " style="{{ ($pricingusa[$order_detail->id]['size_used'][2] ?? null) == '785' ? 'color:red;' : '' }}"
                                       value="{{round((@$pricingusa[$order_detail->id]['running_meter'][2]),3)}}"
                                       placeholder="Tier 3" readonly>
                            </div>

                        </div>
                    </div>
                </td>
            </tr>   <tr class="usa-pricing-row" style="{{ !$usa_compitable_show ? 'display:none;' : '' }}">
                <td style=" background: #eda6b9 !important;">
                    <div class="col-md-12">
                        <div class="row">

                            <div class="col-md-6-xs-6 col-sm-6">

                                <h3 class="mobile-tooltip-trigger" data-tooltip-group="final-cost-kg" style="display: flex;justify-content: end;font-size: 20px;cursor: pointer;">USA Product Cost:</h3>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control " style="{{ ($pricingusa[$order_detail->id]['size_used'][0] ?? null) == '785' ? 'color:red;' : '' }}"
                                       value="{{@$pricingusa[$order_detail->id] ? round(($pricingusa[$order_detail->id]['price'][0]/array_sum($sku1)),3) : 0}}"
                                       placeholder="Tier 1" readonly>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control " style="{{ ($pricingusa[$order_detail->id]['size_used'][1] ?? null) == '785' ? 'color:red;' : '' }}"

                                       value="{{@$pricingusa[$order_detail->id] ? round(($pricingusa[$order_detail->id]['price'][1]/array_sum($sku2)),3) : 0}}"
                                       placeholder="Tier 2" readonly>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control " style="{{ ($pricingusa[$order_detail->id]['size_used'][2] ?? null) == '785' ? 'color:red;' : '' }}"

                                       value="{{@$pricingusa[$order_detail->id] ? round(($pricingusa[$order_detail->id]['price'][2]/array_sum($sku3)),3) : 0}}"
                                       placeholder="Tier 3" readonly>
                            </div>

                        </div>
                    </div>
                </td>
            </tr>
            <tr class="usa-pricing-row" style="{{ !$usa_compitable_show ? 'display:none;' : '' }}">
                <td style=" background: #eda6b9 !important;">
                    <div class="col-md-12">
                        <div class="row">

                            <div class="col-md-6-xs-6 col-sm-6">

                                <h3 class="mobile-tooltip-trigger" data-tooltip-group="final-cost-kg" style="display: flex;justify-content: end;font-size: 20px;cursor: pointer;">USA Unit Cost:</h3>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control " style="{{ ($pricingusa[$order_detail->id]['size_used'][0] ?? null) == '785' ? 'color:red;' : '' }}"
                                       value="{{@$pricingusa[$order_detail->id] ? round(($pricingusa[$order_detail->id]['price_with_premium'][0]/array_sum($sku1)),3) : 0}}"
                                       placeholder="Tier 1" readonly>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control " style="{{ ($pricingusa[$order_detail->id]['size_used'][1] ?? null) == '785' ? 'color:red;' : '' }}"
                                       value="{{@$pricingusa[$order_detail->id] ? round(($pricingusa[$order_detail->id]['price_with_premium'][1]/array_sum($sku2)),3) : 0}}"
                                       placeholder="Tier 2" readonly>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control " style="{{ ($pricingusa[$order_detail->id]['size_used'][2] ?? null) == '785' ? 'color:red;' : '' }}"
                                       value="{{@$pricingusa[$order_detail->id] ? round(($pricingusa[$order_detail->id]['price_with_premium'][2]/array_sum($sku3)),3) : 0}}"
                                    placeholder="Tier 3" readonly>
                            </div>

                        </div>
                    </div>
                </td>
            </tr>
            <tr class="usa-pricing-row" style="{{ !$usa_compitable_show ? 'display:none;' : '' }}">
                <td style=" background: #eda6b9 !important;">
                    <div class="col-md-12">
                        <div class="row">

                            <div class="col-md-6-xs-6 col-sm-6">

                                <h3  class="mobile-tooltip-trigger" data-tooltip-group="final-cost-kg" style="display: flex;justify-content: end;font-size: 20px;cursor: pointer;">USA Total Price:</h3>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control "   style="{{ ($pricingusa[$order_detail->id]['size_used'][0] ?? null) == '785' ? 'color:red;' : '' }}"
                                       value="{{@$pricingusa[$order_detail->id] ? round($pricingusa[$order_detail->id]['price_with_premium'][0],0) : 0}}"
                                    placeholder="Tier 1" readonly>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control "  style="{{ ($pricingusa[$order_detail->id]['size_used'][1] ?? null) == '785' ? 'color:red;' : '' }}"
                                       value="{{@$pricingusa[$order_detail->id] ? round($pricingusa[$order_detail->id]['price_with_premium'][1],0) : 0}}"
                                    placeholder="Tier 2" readonly>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control "  style="{{ ($pricingusa[$order_detail->id]['size_used'][2] ?? null) == '785' ? 'color:red;' : '' }}"
                                       value="{{@$pricingusa[$order_detail->id] ? round($pricingusa[$order_detail->id]['price_with_premium'][2],0) : 0}}"
                                       placeholder="Tier 3" readonly>
                            </div>

                        </div>
                    </div>
                </td>
            </tr>

        @endif
        @php
            $detail_has_china_price = !empty(($pricingchina ?? [])[$order_detail->id] ?? null);
        @endphp
        @if($order_detail->type == 2 && $detail_has_china_price)
            <tr class="china-pricing-toggle-row" data-china-detail="{{ $order_detail->id }}">
                <td style="background: #e6d5f2 !important;">
                    <div class="col-md-12">
                        <div class="row" style="align-items: center;">
                            <div class="col-md-6 col-xs-6 col-sm-6">
                                <button type="button"
                                        class="china-pricing-toggle-btn"
                                        data-china-detail="{{ $order_detail->id }}"
                                        aria-expanded="false">
                                    <h3 class="china-pricing-toggle-title">China Pricing Details</h3>
                                    <span class="china-pricing-toggle-right">
                                        <span class="china-pricing-toggle-state">Show</span>
                                        <i class="voyager-angle-down china-pricing-chevron"></i>
                                    </span>
                                </button>
                            </div>
                            <div class="col-md-6 col-xs-6 col-sm-6">
                                {{-- <span class="china-pricing-toggle-hint">Running meter, product & unit cost</span> --}}
                            </div>
                        </div>
                    </div>
                </td>
            </tr>
            <tr class="china-pricing-row china-pricing-collapsible" data-china-detail="{{ $order_detail->id }}" style="display: none;">
                <td style=" background: #e6d5f2 !important;">
                    <div class="col-md-12">
                        <div class="row">

                            <div class="col-md-6-xs-6 col-sm-6">

                                <h3 class="mobile-tooltip-trigger" data-tooltip-group="final-cost-kg" style="display: flex;justify-content: end;font-size: 20px;cursor: pointer;">China Running Meter:</h3>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control china-running-meter china-running-meter1"
                                       value="{{round((@$pricingchina[$order_detail->id]['running_meter'][0]),3)}}"
                                       placeholder="Tier 1" readonly>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control china-running-meter china-running-meter2"
                                       value="{{round((@$pricingchina[$order_detail->id]['running_meter'][1]),3)}}"
                                       placeholder="Tier 2" readonly>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control china-running-meter china-running-meter3"
                                       value="{{round((@$pricingchina[$order_detail->id]['running_meter'][2]),3)}}"
                                       placeholder="Tier 3" readonly>
                            </div>

                        </div>
                    </div>
                </td>
            </tr>
            <tr class="china-pricing-row china-pricing-collapsible" data-china-detail="{{ $order_detail->id }}" style="display: none;">
                <td style=" background: #e6d5f2 !important;">
                    <div class="col-md-12">
                        <div class="row">

                            <div class="col-md-6-xs-6 col-sm-6">

                                <h3 class="mobile-tooltip-trigger" data-tooltip-group="final-cost-kg" style="display: flex;justify-content: end;font-size: 20px;cursor: pointer;">China Product Cost:</h3>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control "
                                       value="{{@$pricingchina[$order_detail->id] ? round(($pricingchina[$order_detail->id]['price'][0]/array_sum($sku1)),3) : 0}}"
                                       placeholder="Tier 1" readonly>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control "
                                       value="{{@$pricingchina[$order_detail->id] ? round(($pricingchina[$order_detail->id]['price'][1]/array_sum($sku2)),3) : 0}}"
                                       placeholder="Tier 2" readonly>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control "
                                       value="{{@$pricingchina[$order_detail->id] ? round(($pricingchina[$order_detail->id]['price'][2]/array_sum($sku3)),3) : 0}}"
                                       placeholder="Tier 3" readonly>
                            </div>

                        </div>
                    </div>
                </td>
            </tr>
            <tr class="china-pricing-row china-pricing-collapsible" data-china-detail="{{ $order_detail->id }}" style="display: none;">
                <td style=" background: #e6d5f2 !important;">
                    <div class="col-md-12">
                        <div class="row">

                            <div class="col-md-6-xs-6 col-sm-6">

                                <h3 class="mobile-tooltip-trigger" data-tooltip-group="final-cost-kg" style="display: flex;justify-content: end;font-size: 20px;cursor: pointer;">China Unit Cost:</h3>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control "
                                       value="{{@$pricingchina[$order_detail->id] ? round(($pricingchina[$order_detail->id]['price_with_premium'][0]/array_sum($sku1)),3) : 0}}"
                                       placeholder="Tier 1" readonly>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control "
                                       value="{{@$pricingchina[$order_detail->id] ? round(($pricingchina[$order_detail->id]['price_with_premium'][1]/array_sum($sku2)),3) : 0}}"
                                       placeholder="Tier 2" readonly>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control "
                                       value="{{@$pricingchina[$order_detail->id] ? round(($pricingchina[$order_detail->id]['price_with_premium'][2]/array_sum($sku3)),3) : 0}}"
                                       placeholder="Tier 3" readonly>
                            </div>

                        </div>
                    </div>
                </td>
            </tr>
            <tr class="china-pricing-row china-pricing-collapsible" data-china-detail="{{ $order_detail->id }}" style="display: none;">
                <td style=" background: #e6d5f2 !important;">
                    <div class="col-md-12">
                        <div class="row">

                            <div class="col-md-6-xs-6 col-sm-6">

                                <h3 class="mobile-tooltip-trigger" data-tooltip-group="final-cost-kg" style="display: flex;justify-content: end;font-size: 20px;cursor: pointer;">China Total Price:</h3>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control "
                                       value="{{@$pricingchina[$order_detail->id] ? round($pricingchina[$order_detail->id]['price_with_premium'][0],0) : 0}}"
                                       placeholder="Tier 1" readonly>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control "
                                       value="{{@$pricingchina[$order_detail->id] ? round($pricingchina[$order_detail->id]['price_with_premium'][1],0) : 0}}"
                                       placeholder="Tier 2" readonly>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control "
                                       value="{{@$pricingchina[$order_detail->id] ? round($pricingchina[$order_detail->id]['price_with_premium'][2],0) : 0}}"
                                       placeholder="Tier 3" readonly>
                            </div>

                        </div>
                    </div>
                </td>
            </tr>
            @once
                @push('javascript')
                <style>
                    tr.china-pricing-collapsible {
                        display: none !important;
                    }

                    tr.china-pricing-collapsible.is-visible {
                        display: table-row !important;
                    }

                    .china-pricing-toggle-btn {
                        width: 100%;
                        display: flex;
                        align-items: center;
                        justify-content: flex-end;
                        gap: 10px;
                        border: none;
                        background: transparent;
                        color: #581c87;
                        padding: 0;
                        box-shadow: none;
                        text-align: right;
                        cursor: pointer;
                    }

                    .china-pricing-toggle-btn:hover,
                    .china-pricing-toggle-btn:focus {
                        background: transparent;
                        outline: none;
                    }

                    .china-pricing-toggle-btn:hover .china-pricing-toggle-title {
                        color: #6b21a8;
                        text-decoration: underline;
                    }

                    .china-pricing-toggle-title {
                        display: flex;
                        justify-content: flex-end;
                        align-items: center;
                        margin: 0;
                        font-size: 20px;
                        font-weight: 700;
                        color: #581c87;
                        line-height: 1.2;
                    }

                    .china-pricing-toggle-right {
                        display: inline-flex;
                        align-items: center;
                        gap: 6px;
                        flex-shrink: 0;
                    }

                    .china-pricing-toggle-hint {
                        display: inline-block;
                        font-size: 12px;
                        font-weight: 500;
                        color: #7c3aed;
                        padding-left: 4px;
                    }

                    .china-pricing-toggle-state {
                        font-size: 11px;
                        font-weight: 700;
                        text-transform: uppercase;
                        letter-spacing: 0.4px;
                        color: #6b21a8;
                        background: rgba(255, 255, 255, 0.75);
                        border: 1px solid #d8b4fe;
                        border-radius: 999px;
                        padding: 2px 8px;
                    }

                    .china-pricing-chevron {
                        font-size: 14px;
                        color: #7e22ce;
                        transition: transform 0.2s ease;
                    }

                    .china-pricing-toggle-btn.is-open .china-pricing-chevron {
                        transform: rotate(180deg);
                    }

                    tr.china-pricing-collapsible td {
                        border-top: 0 !important;
                    }

                    @media (max-width: 768px) {
                        .china-pricing-toggle-hint {
                            display: none;
                        }
                    }
                </style>
                <script>
                    (function () {
                        if (window.__chinaPricingCollapseBound) {
                            return;
                        }
                        window.__chinaPricingCollapseBound = true;

                        function setChinaPricingOpen(detailId, open) {
                            const btn = document.querySelector(
                                '.china-pricing-toggle-btn[data-china-detail="' + detailId + '"]'
                            );
                            const rows = document.querySelectorAll(
                                'tr.china-pricing-collapsible[data-china-detail="' + detailId + '"]'
                            );

                            if (btn) {
                                btn.classList.toggle('is-open', open);
                                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
                                const stateLabel = btn.querySelector('.china-pricing-toggle-state');
                                if (stateLabel) {
                                    stateLabel.textContent = open ? 'Hide' : 'Show';
                                }
                            }

                            rows.forEach(function (row) {
                                row.classList.toggle('is-visible', open);
                                row.style.setProperty('display', open ? 'table-row' : 'none', 'important');
                            });
                        }

                        function hideAllChinaPricingByDefault() {
                            document.querySelectorAll('.china-pricing-toggle-btn').forEach(function (btn) {
                                const detailId = btn.getAttribute('data-china-detail');
                                if (detailId) {
                                    setChinaPricingOpen(detailId, false);
                                }
                            });
                        }

                        document.addEventListener('click', function (e) {
                            const btn = e.target.closest('.china-pricing-toggle-btn');
                            if (!btn) {
                                return;
                            }

                            e.preventDefault();
                            e.stopPropagation();

                            const detailId = btn.getAttribute('data-china-detail');
                            if (!detailId) {
                                return;
                            }

                            setChinaPricingOpen(detailId, !btn.classList.contains('is-open'));
                        }, true);

                        if (document.readyState === 'loading') {
                            document.addEventListener('DOMContentLoaded', hideAllChinaPricingByDefault);
                        } else {
                            hideAllChinaPricingByDefault();
                        }

                        setTimeout(hideAllChinaPricingByDefault, 300);
                        setTimeout(hideAllChinaPricingByDefault, 1000);
                    })();
                </script>
                @endpush
            @endonce
        @endif
        @if (checkUserRoles('admin') && $order_detail->type == 2)
                <tr class="china-ai-anchor-row">
                    <td style="background: #f5e9ff !important;">
                        <div class="col-md-12">
                            <div class="row">
                                <div class="col-md-6 col-xs-6 col-sm-6">
                                    <h3 style="display:flex;justify-content:end;align-items:center;font-size:20px;margin:0;">
                                        China AI Pricing:
                                        @include('vendor.voyager.us_customer_order_leatest.include.china-production-cost-new')
                                    </h3>
                                </div>
                            </div>
                        </div>
                    </td>
                </tr>
            @endif
        @if(@$countries && ($order_detail->type == 2 || $order_detail->type == 10))
            {{-- <tr>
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
                                                 src="{{"https://erp.print247.us/storage/".$country->image}}"
                                                 alt="">
                                        </label>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </td>
            </tr> --}}
        {{-- @endif --}}
        {{-- @if(checkUserRoles('developer')) --}}
        @include('vendor.voyager.us_customer_order_leatest.include.tier-production-country')
        {{-- @endif --}}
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
        $(".removeshowdiv").dblclick(function () {
            // alert('clickedabd');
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

    // $(document).on('click', '.usa-pricing-toggle-btn', function (e) {
    //     e.preventDefault();
    //     var $btn = $(this);
    //     var $table = $btn.closest('table');
    //     console.log($table);
    //     var $rows = $table.find('tr.usa-pricing-row');
    //     if ($rows.first().is(':visible')) {
    //         $rows.hide();
    //         $btn.attr('title', 'Show USA pricing').html('<i class="fas fa-eye"></i>View USA Pricing (Not Eligible for USA)');
    //     } else {
    //         $rows.show();
    //         $btn.attr('title', 'Hide USA pricing').html('<i class="fas fa-eye-slash"></i> Hide USA Pricing (Not Eligible for USA)');
    //     }
    // });
    $(document).on('click', '.usa-pricing-toggle-btn', function (e) {
        e.preventDefault();

        var $btn = $(this);
        var $table = $btn.closest('table');
        var $rows = $table.find('tr.usa-pricing-row');

        if ($rows.length === 0) return;

        var isVisible = $rows.first().is(':visible');

        $rows.toggle(!isVisible);

        if (isVisible) {
            $btn
                .attr('title', 'Show USA pricing')
                .html('<i class="fas fa-eye"></i> View USA Pricing (Not Eligible for USA)');
        } else {
            $btn
                .attr('title', 'Hide USA pricing')
                .html('<i class="fas fa-eye-slash"></i> Hide USA Pricing (Not Eligible for USA)');
        }
    });
</script>

