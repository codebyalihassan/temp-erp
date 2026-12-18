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
@php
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
            <label>Shipping</label>
            <select class="form-control shipping_charges_select" name="shipping[]">
                <option value="">Please Select</option>
                <option @if($order_detail->shipping=="The shipping charge will be applied separately.") selected
                        @endif value="The shipping charge will be applied separately.">The shipping charge will be
                    applied separately.
                </option>
                <option
                    @if($order_detail->shipping=="FREE SHIPPING (Your order is eligible for free shipping)") selected
                    @endif value="FREE SHIPPING (Your order is eligible for free shipping)">FREE SHIPPING (Your order is
                    eligible for free shipping)
                </option>
                <option @if($order_detail->shipping=="Ex-Work Without Shipping Price") selected
                        @endif value="Ex-Work Without Shipping Price">Ex-Work Without Shipping Price
                </option>
            </select>
        </div>
        {{--        @dd($order_detail);--}}
        <div class="col-md-2 col-xs-2 col-sm-2">
            <label>Shipping Charges</label>
            <input type="number" class="form-control shipping_charges"
                   @if($order_detail->shipping=='FREE SHIPPING (Your order is eligible for free shipping)') readonly
                   @endif value="{{$order_detail->shipping_charges}}" required name="shipping_charges[]">
        </div>
        <div class="col-md-2 col-xs-4 col-sm-4">
            <label>Select Service</label>
            <select class="form-control shipping_service_select" disabled required name="ups_service[]">

                @foreach(@$ups_shipment_services as $service)
                    <option value="{{@$service->id}}" @if($service->id==$order_detail->ups_service) selected
                            @endif  data-browse="{{@$service->time}}">{{@$service->service}}</option>
                @endforeach
            </select>

        </div>
        <div class="col-md-2 col-xs-4 col-sm-4">
            <label>Turnaround Time</label>
            <input type="text" class="form-control turnaroundtime " value="{{$order_detail->time}}" required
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
            <label>Number of Sku</label>
            <input type="number" class="form-control no_of_sku" value="{{$order_detail->no_of_qty}}"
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
                        <div class="col-md-2 col-xs-2 col-sm-2">
                            <label>Tier 1</label>
                        </div>
                        <div class="col-md-2 col-xs-2 col-sm-2">
                            <label>Tier 2</label>
                        </div>
                        <div class="col-md-2 col-xs-2 col-sm-2">
                            <label>Tier 3</label>
                        </div>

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
            $history=\App\Models\Audit::where('auditable_type','App\Models\UsCustomerOrderLatestDetails')->where('auditable_id',$order_detail->id)->where('new_values','Like',"%sku_qty1%")->latest()->first();
           //dd($history);
           $total1=0;
           $total2=0;
           $total3=0;
           if(@$history){
           //    dd($history);
           $history->new_changing=json_decode($history->new_values);
           if(@$history->new_changing->sku_qty1){
           $total1=array_sum(json_decode(@$history->new_changing->sku_qty1));
           }if(@$history->new_changing->sku_qty2){
           $total2=array_sum(json_decode(@$history->new_changing->sku_qty2));
           }
           if(@$history->new_changing->sku_qty3){
           $total3=array_sum(json_decode(@$history->new_changing->sku_qty3));

           }
           }
           //$total2=6000;
           //dd($total1);

        @endphp


        </tbody>
        <hr>
        @if(checkUserRoles("admin"))
            <tr style="border-top: 1px solid black !important;
             margin-top: 10px">
                <td style="padding-bottom:0px">
                    <div class="col-md-12">
                        <div class="row">
                            <div class="col-md-6-xs-6 col-sm-6">
                                <h3 style="display: flex;justify-content: end;font-size: 20px">Single Unit Weight /
                                    Gram:</h3>
                            </div>
                            <div class="col-md-6 col-xs-6 col-sm-6">
                                <input type="text" class="form-control weight_single"
                                       style="@if($order_detail->type==4) @if(@$order_detail->weight>$order_detail->vol_weight) background:lightblue !important; @endif @endif"
                                       value="{{round($order_detail->weight,1)}}" placeholder="Tier 1"
                                       @if($enable==1)  @else disabled @endif>
                            </div>
                        </div>
                    </div>
                </td>
            </tr>
        @else
            <input type="hidden" class="form-control weight_single"
                   value="{{round($order_detail->weight,1)}}">
        @endif
        @if($order_detail->type==4)
            @if(checkUserRoles("admin"))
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
                                           value="{{round($order_detail->vol_weight,2)}}" placeholder="Tier 1"
                                           @if($enable==1)  @else disabled @endif>
                                </div>
                                <div class="col-md-1 col-xs-1 col-sm-1">
                                    <h3 style="display: flex;justify-content: end;font-size: 20px">Vol. Dims:</h3>
                                </div>
                                @for($i = 1; $i<=3; $i++)
                                    <div class="col-md-1 col-xs-1 col-sm-1">
                                        <input type="text" class="form-control"
                                               value="{{$i == 1 ? $order_detail->lenght : ($i == 2 ? $order_detail->width : $order_detail->height)}}"
                                               @if($enable==1)  @else disabled @endif>
                                    </div>
                                @endfor

                            </div>
                        </div>

                    </td>
                </tr>

            @else
                @for($i = 1; $i<=3; $i++)
                    <input type="hidden"
                           value="{{$i == 1 ? $order_detail->lenght : ($i == 2 ? $order_detail->width : $order_detail->height)}}">
                @endfor
            @endif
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
                            <input type="text" class="form-control qty1_main"
                                   @if($total1>array_sum($sku1)) style="color: red !important;font-weight: bolder"
                                   @elseif($total1<array_sum($sku1)) style="color: green !important;font-weight: bolder"
                                   @else @endif   data-toggle="tooltip" title="Qty: {{$total1}}"
                                   data-placement="right"
                                   value="{{array_sum($sku1)}}" placeholder="Tier 1"
                                   @if($enable==1)  @else disabled @endif>
                        </div>
                        <div class="col-md-2 col-xs-2 col-sm-2">
                            <input type="text" class="form-control qty2_main"
                                   @if($total2>array_sum($sku2)) style="color: red !important;font-weight: bolder"
                                   @elseif($total2<array_sum($sku2)) style="color: green !important;font-weight: bolder"
                                   @else @endif data-toggle="tooltip" title="Qty: {{$total2}}" data-placement="top"
                                   value="{{array_sum($sku2)}}" placeholder="Tier 2"
                                   @if($enable==1)  @else disabled @endif>
                        </div>
                        <div class="col-md-2 col-xs-2 col-sm-2">
                            <input type="text" class="form-control qty3_main"
                                   @if($total3>array_sum($sku3)) style="color: red !important;font-weight: bolder"
                                   @elseif($total3<array_sum($sku3)) style="color: green !important;font-weight: bolder"
                                   @else @endif data-toggle="tooltip" title="Qty: {{$total3}}" data-placement="top"
                                   value="{{array_sum($sku3)}}" placeholder="Tier 3"
                                   @if($enable==1)  @else disabled @endif>
                        </div>
                    </div>
                </div>
            </td>
        </tr>
        @if(checkUserRoles("admin"))
        <tr style="border-top: 2px solid white !important;
              border-color: transparent !important;">
            <td style="padding-bottom:0px">
                <div class="col-md-12">
                    <div class="row">

                        <div class="col-md-6-xs-6 col-sm-6">

                            <h3 style="display: flex;justify-content: end;font-size: 20px">Shipment Weight /
                                KG:</h3>
                        </div>
                        @for($i = 1; $i <= 3; $i++)
                        <div class="col-md-2 col-xs-2 col-sm-2">
                            <input type="text" class="form-control shipment_weight_per_kg{{$i}}"
                                   value="{{round(@$order_detail->wps[$i-1],1)}}" placeholder="Tier {{$i}}"
                                   @if($enable==1)  @else disabled @endif>
                        </div>
                            @endfor
                    </div>
                </div>
            </td>
        </tr>

        @else
            @for($i = 1; $i<=3; $i++)
                <input type="hidden" class="shipment_weight_per_kg{{$i}}"
                       value="{{round(@$order_detail->wps[$i-1],1)}}">
            @endfor
        @endif
        @if($order_detail->usOrderdelImg->id==156)
            @if(checkUserRoles("admin"))
            <tr style="border-top: 2px solid white !important;
              border-color: transparent !important;">
                <td style="padding-bottom:0px">
                    <div class="col-md-12">
                        <div class="row">

                            <div class="col-md-6-xs-6 col-sm-6">

                                <h3 style="display: flex;justify-content: end;font-size: 20px">Product Weight /
                                    KG:</h3>
                            </div>
                            @for($i = 1; $i<=3; $i++)
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control"
                                       value="{{round(@$order_detail->wps2[$i-1],1)}}" placeholder="Tier {{$i}}"
                                       @if($enable==1)  @else disabled @endif>
                            </div>
                            @endfor
                        </div>
                    </div>
                </td>
            </tr>
            @else
                @for($i = 1; $i<=3; $i++)
                    <input type="hidden" value="{{round(@$order_detail->wps2[$i-1],1)}}">
                @endfor
            @endif
        @endif
        @if(checkUserRoles("admin"))
        <tr style="border-top: 1px solid black !important">
            <td>
                <div class="col-md-12">
                    <div class="row">

                        <div class="col-md-6-xs-6 col-sm-6">

                            <h3 style="display: flex;justify-content: end;font-size: 20px">Startup Charges /
                                Unit:</h3>
                        </div>
                        @for($i = 1; $i<=3; $i++)
                        <div class="col-md-2 col-xs-2 col-sm-2">
                            <input type="text" class="form-control "
                                   value="{{round(@$order_detail->startup_charges[$i-1],3)}}" placeholder="Tier {{$i}}"
                                   @if($enable==1)  @else disabled @endif>
                        </div>
                        @endfor
                    </div>
                </div>
            </td>
        </tr>
        @else
            @for($i = 1; $i<=3; $i++)
                <input type="hidden" value="{{round(@$order_detail->startup_charges[$i-1],3)}}">
            @endfor
        @endif

        @if(@$order_detail->ship_cost[0])
            @if(checkUserRoles("admin"))
            <tr style="border-top: 2px solid black !important;border-color: transparent !important;">
                <td>
                    <div class="col-md-12">
                        <div class="row">

                            <div class="col-md-6-xs-6 col-sm-6">

                                <h3 style="display: flex;justify-content: end;font-size: 20px">Shipment Cost /
                                    Unit:</h3>
                            </div>
                            @for($i = 1; $i<=3; $i++)
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control "
                                       value="{{round(@$order_detail->ship_cost[$i-1],3)}}" placeholder="Tier {{$i}}"
                                       @if($enable==1)  @else disabled @endif>
                            </div>
                                @endfor
                        </div>
                    </div>
                </td>
            </tr>
        @else
            @for($i = 1; $i<=3; $i++)
                <input type="hidden" value="{{round(@$order_detail->ship_cost[$i-1],3)}}">
            @endfor
        @endif
        @endif
        @if(checkUserRoles("admin"))
        <tr style="border-top: 2px solid black !important;border-color: transparent !important;">
            <td>
                <div class="col-md-12">
                    <div class="row">

                        <div class="col-md-6-xs-6 col-sm-6">

                            <h3 style="display: flex;justify-content: end;font-size: 20px">Product Cost / Unit:</h3>
                        </div>
                        @for($i = 1; $i<=3; $i++)
                        <div class="col-md-2 col-xs-2 col-sm-2">
                            <input type="text" class="form-control "
                                   value="{{round(@$order_detail->unit_price[$i-1]-@$order_detail->ship_cost[$i-1]-@$order_detail->startup_charges[$i-1],3)}}"
                                   placeholder="Tier {{$i}}" @if($enable==1)  @else disabled @endif>
                        </div>
                        @endfor
                    </div>
                </div>
            </td>
        </tr>
        @else
            @for($i = 1; $i<=3; $i++)
                <input type="hidden" value="{{round(@$order_detail->unit_price[$i-1]-@$order_detail->ship_cost[$i-1]-@$order_detail->startup_charges[$i-1],3)}}">
            @endfor
        @endif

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
            @endphp
        @endif


        <tr style="border-top: 1px solid black !important;">
            <td>
                <div class="col-md-12">
                    <div class="row">

                        <div class="col-md-6-xs-6 col-sm-6">

                            <h3 style="display: flex;justify-content: end;font-size: 20px">Calculated Unit Price
                                :</h3>
                        </div>
                        @for($i = 1; $i<=3; $i++)
                        <div class="col-md-2 col-xs-2 col-sm-2">
                            <input data-number="{{$i}}" type="text" class="form-control total_sku{{$i}} calculated-unit-price{{$i}}"
                                   value="{{round(@$order_detail->unit_price[$i-1],3)}}" placeholder="Tier {{$i}}"
                                   name="actual_cost{{$i}}[]" @if($enable==1)  @else readonly @endif >
                        </div>
                            @endfor
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td>
                <div class="col-md-12 ">
                    <div class="row">
                        <div class="col-md-6-xs-6 col-sm-6 removeshowdiv">
                            <h3 style="display: flex;justify-content: end;font-size: 20px">Suggested Unit
                                Price:</h3>
                        </div>

                        @for($i = 1; $i<=3; $i++)
                            @php $columnKey = "unit_cost".$i; @endphp
                        <div class="col-md-2 col-xs-2 col-sm-2">
                            <input data-number="{{$i}}" type="number" step="any" class="form-control unit_cost{{$i}} suggested-unit-price"
                                   @if(checkUserRoles('manager'))
                                       min="{{(($order_detail->unit_price[$i-1])/10)*9}}"
                                   @endif
                                   value="{{$order_detail->$columnKey != null ? round(@$order_detail->$columnKey,3) : round(@$order_detail->unit_price[$i-1],3)}}"
                                   required
                                   style="background-color: aquamarine !important;" placeholder="Tier {{$i}}"
                                   name="unit_cost{{$i}}[]">
                        </div>
                        @endfor
                    </div>
                </div>
            </td>
        </tr>
        @include('vendor.voyager.us_customer_order_leatest.include.set-price-row')


        @if(checkUserRoles("admin"))
        <tr>
            <td>
                <div class="col-md-12">
                    <div class="row">

                        <div class="col-md-6-xs-6 col-sm-6">

                            <h3 style="display: flex;justify-content: end;font-size: 20px">Final Cost / KG:</h3>
                        </div>
                        @for($i = 1; $i<=3; $i++)
                        <div class="col-md-2 col-xs-2 col-sm-2">
                            <input data-number="{{$i}}"  type="text" class="form-control shipment_cost{{$i}}"
                                   value="{{@$order_detail->shipment_cost[$i-1]}}"
                                   placeholder="Tier {{$i}}">
                        </div>
                            @endfor
                    </div>
                </div>
            </td>
        </tr>
        @else
            @for($i = 1; $i<=3; $i++)
                <input type="hidden" class="shipment_cost{{$i}}" value="{{@$order_detail->shipment_cost[$i-1]}}">
            @endfor
        @endif

        <tr>
            <td>
                <div class="col-md-12">
                    <div class="row">


                        <div class="col-md-6-xs-6 col-sm-6">

                            <h3 style="display: flex;justify-content: end;font-size: 20px">Total Price:</h3>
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
                            <input type="text" class="form-control price1_main" name="price1[]"
                                   value="{{round(array_sum($sku1)*$p1,2)}}" placeholder="Tier 1"
                                   @if($enable==1)  @else readonly @endif>
                        </div>
                        <div class="col-md-2 col-xs-2 col-sm-2">
                            <input type="text" class="form-control price2_main" name="price2[]"
                                   value="{{round(array_sum($sku2)*$p2,2)}}" placeholder="Tier 2"
                                   @if($enable==1)  @else readonly @endif>
                        </div>
                        <div class="col-md-2 col-xs-2 col-sm-2">
                            <input type="text" class="form-control price3_main" name="price3[]"
                                   value="{{round(array_sum($sku3)*$p3,2)}}" placeholder="Tier 3"
                                   @if($enable==1)  @else readonly @endif>
                        </div>
                    </div>
                </div>
            </td>
        </tr>
    </table>
</div>

