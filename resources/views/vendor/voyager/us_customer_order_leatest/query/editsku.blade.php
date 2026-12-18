<div class="col-md-12">
    <h3 class=" " style="padding: 8px;border-radius: 7px;background-color: rgb(222, 222, 222)">Project Detail</h3>
</div>
@php
    $ups_shipment_services=\App\UpsShipmentService::query()->where('status','active')->get();
@endphp
<div class="col-md-12">
    <div class="row">
        <div class="col-md-6 col-xs-4 col-sm-4">
            <label>Select Service</label>
            <select class="form-control shipping_service_select" required name="ups_service[]"
                    @if(@$enable==1)  @else disabled @endif >
                <option value="">Please Select</option>
                @foreach(@$ups_shipment_services as $service)
                    <option
                        @if($service->id==@$order_detail->ups_service) selected @endif
                    @if(!(!($order_detail->type == 1) || in_array(@$service->id, [2,5, 8,9,10]))) class="hide" @endif
                        data-time2="{{@$service->time2}}" data-browse="{{@$service->time}}"
                        data-name="{{@$service->service}}"
                        value="{{@$service->id}}"
                    >{{@$service->service}}</option>
                @endforeach
            </select>

        </div>
        <div class="col-md-6 col-xs-4 col-sm-4">
            <label>Turnaround Time</label>
            <input type="text" class="form-control turnaroundtime " readonly value="{{$order_detail->time}}" required
                   name="time[]">

        </div>

    </div>

</div>
<div class="col-md-12">
    <div class="row">

        <div class="col-md-6 col-xs-6 col-sm-6">
            <label>Project Name</label>
            <input type="text" class="form-control project_name" name="job_name[]"
                   value="{{@$order_detail->job_name}}" @if(@$enable==1)  @else disabled @endif >
        </div>
        <div class="col-md-3 col-xs-6 col-sm-6">
            <label>Number of Sku</label>
            <input type="number" min="1" max="350" class="form-control no_of_sku" name="no_of_sku[]"
                   value="{{@$order_detail->no_of_qty}}" @if(@$enable==1)  @else disabled @endif>
        </div>


    </div>
</div>

<div class="col-md-12">

    <table style="width: 100%">
        <thead>
        <tr>
            <th>
                <div class="col-md-12">
                    <div class="row ">

                        <div class="col-md-6 col-xs-6 col-sm-6">
                            <label>Sku Name *</label>
                        </div>
                        @if(@$order_detail->qtyselect)
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <label>Quanity</label>
                            </div>
                        @else
                            @php $plans = json_decode($order_detail->plans); @endphp
                            @for($i = 1; $i <= 3; $i++)
                                @php
                                    $flag = null;
                                    if($plans && @$plans[$i-1]){
                                      $parts = explode("_",$plans[$i-1]);
                                        $planType = end($parts);
                                        unset($parts[array_key_last($parts)]);
                                        if(count($parts)){
                                            unset($parts[array_key_last($parts)]);
                                            if(count($parts)){
                                                $plan = implode("_",$parts);
                                                $flag = strpos($plan,"Komori") ? "usa" : "china";
                                            }
                                        }
                                    }

                                @endphp
                                <div class="col-md-2 col-xs-2 col-sm-2"
                                     style="display: flex;align-items: center;justify-content: start;gap:7px;">
                                    <label class="tier-label" data-number="{{$i}}">Tier {{$i}}</label>
                                    @if($flag)
                                        <img src="{{url("images/$flag.png")}}"
                                                                style="width: 30px; height: 22px;border-radius: 2px">@endif
                                </div>
                            @endfor
                        @endif

                    </div>
                </div>

            </th>

        </tr>

        </thead>
        <tbody class="appendsku">

        @php
            $sku1=json_decode(@$order_detail->sku_qty1);
            $sku2=json_decode(@$order_detail->sku_qty2);
            $sku3=json_decode(@$order_detail->sku_qty3);
            $sku_name=json_decode(@$order_detail->sku_name);
        @endphp
        @foreach($sku_name as $keysku=>$dt)
            <tr @if($keysku!=0) class="countsku" @endif>
                <td>
                    <div class="col-md-12">

                        <div class="row">

                            <div class="col-md-6 col-xs-6 col-sm-6">
                                <input type="text" class="form-control sku_name" value="{{$sku_name[$keysku]}}"
                                       placeholder="Sku Name" required @if(@$enable==1)  @else disabled @endif>
                            </div>
                            @if(@$order_detail->qtyselect)
                                @if(@$order_detail->qtyselect==array_sum($sku1))
                                    <div class="col-md-6 col-xs-6 col-sm-6">
                                        <input type="number" min="1" class="form-control sku_qty1 tiers"
                                               name="sku_qty[]" required data-number="1"
                                               value="{{$sku1[$keysku]}}"
                                               placeholder="Tier 1" @if($enable==1)  @else readonly @endif>
                                    </div>
                                @elseif(@$order_detail->qtyselect==array_sum($sku2))
                                    <div class="col-md-6 col-xs-6 col-sm-6">
                                        <input type="number" min="1" class="form-control sku_qty1 tiers"
                                               name="sku_qty[]" required data-number="2"
                                               value="{{$sku2[$keysku]}}"
                                               placeholder="Tier 1" @if($enable==1)  @else readonly @endif>
                                    </div>
                                @elseif(@$order_detail->qtyselect==array_sum($sku3))
                                    <div class="col-md-6 col-xs-6 col-sm-6">
                                        <input type="number" min="1" class="form-control sku_qty1 tiers"
                                               name="sku_qty[]" required data-number="3"
                                               value="{{$sku3[$keysku]}}"
                                               placeholder="Tier 1" @if($enable==1)  @else readonly @endif>
                                    </div>
                                @endif
                            @else

                                <div class="col-md-2 col-xs-2 col-sm-2">
                                    <input type="number" min="1" class="form-control sku_qty1 tiers" required
                                           data-number="1"
                                           value="{{$sku1[$keysku]}}"
                                           placeholder="Tier 1" @if($enable==1)  @else disabled @endif>
                                </div>
                                <div class="col-md-2 col-xs-2 col-sm-2">
                                    <input type="number" min="1" class="form-control sku_qty2 tiers" required
                                           data-number="2"
                                           value="{{$sku2[$keysku]}}"
                                           placeholder="Tier 2" @if($enable==1)  @else disabled @endif>
                                </div>
                                <div class="col-md-2 col-xs-2 col-sm-2">
                                    <input type="number" min="1" class="form-control sku_qty3 tiers" required
                                           data-number="3"
                                           value="{{$sku3[$keysku]}}"
                                           placeholder="Tier 3" @if($enable==1)  @else disabled @endif>
                                </div>
                            @endif
                        </div>

                    </div>
                </td>
            </tr>
        @endforeach

        </tbody>
        <tr>
            <td>
                <div class="col-md-12">
                    <div class="row">

                        <div class="col-md-4 col-xs-4 col-sm-4">
                        </div>
                        <div class="col-md-2 col-xs-2 col-sm-2" style="font-size: 20px">
                            Total Qty
                        </div>
                        @if(@$order_detail->qtyselect)
                            <div class="col-md-6 col-xs-6 col-sm-6">
                                <input type="number" min="1" readonly class="form-control total_sku1 total_sku_a"
                                       value="{{$order_detail->qtyselect}}" data-number="1"
                                       placeholder="Tier 1" @if($enable==1)  @else disabled @endif>
                            </div>
                        @else
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="number" min="1" readonly class="form-control total_sku1 total_sku_a"
                                       value="{{array_sum($sku1)}}" data-number="1"
                                       placeholder="Tier 1" @if($enable==1)  @else disabled @endif>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="number" min="1" readonly class="form-control total_sku2 total_sku_a"
                                       value="{{array_sum($sku2)}}" data-number="2"
                                       placeholder="Tier 2" @if($enable==1)  @else disabled @endif>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="number" min="1" readonly class="form-control total_sku3 total_sku_a"
                                       value="{{array_sum($sku3)}}" data-number="3"
                                       placeholder="Tier 3" @if($enable==1)  @else disabled @endif>
                            </div>
                        @endif
                    </div>
                </div>
            </td>
        </tr>
        @if(checkUserRoles("gravure-checking","admin") && request()->is('admin/us-customer-order-latests/*/gravure-checking'))
            @php
            $print_machine = json_decode($order_detail->print_machine) ?? [null, null, null];
            @endphp
            <tr>
                <td style="padding-bottom:0px">
                    <div class="col-md-12">
                        <div class="row">
                            <div class="col-md-6-xs-6 col-sm-6">
                                <h3 style="display: flex;justify-content: end;font-size: 20px">Printing Machine:</h3>
                            </div>
                            @for($i = 1; $i <= 3; $i++)
                                <div class="col-md-2 col-xs-2 col-sm-2" style="position: relative">
                                    <select class="form-control"
                                            name="print_machine[{{$order_detail->id}}][]"
                                            @if($order_taking->status_order > 3) readonly @endif>
                                        @foreach(["digital","gravure"] as $mch)
                                            <option value="{{$mch}}" @if(@$print_machine[$i-1] == $mch) selected @endif>{{ucfirst($mch)}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endfor
                        </div>
                    </div>
                </td>
            </tr>
        @endif
    </table>
</div>

