@if(@$order_detail->type!=5)
    <div class="col-md-12">
        <h3 class=" " style="padding: 8px;border-radius: 7px;background-color: rgb(222, 222, 222)">Project Detail</h3>
    </div>
    <div class="col-md-12">
        <div class="row">

            {{--        @dd(@$order_detail);--}}

            <div class="col-md-2 col-xs-4 col-sm-4">
                <label>Select Service</label>
                <select class="form-control shipping_service_select" required name="ups_service[]">

                    @foreach(@$ups_shipment_services as $service)
                        <option  value="{{@$service->id}}" @if($service->id==$order_detail->ups_service) selected @endif  data-browse="{{@$service->time}}">{{@$service->service}}</option>
                    @endforeach
                </select>

            </div>
            <div class="col-md-2 col-xs-4 col-sm-4" >
                <label>Turnaround Time</label>
                <input type="text" class="form-control turnaroundtime " readonly value="{{$order_detail->time}}" required name="time[]">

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
                <input type="number" class="form-control no_of_sku" name="no_of_sku[]"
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
                                <label>Sku Name</label>
                            </div>
                            @if(@$order_detail->qtyselect)
                                <div class="col-md-2 col-xs-2 col-sm-2">
                                    <label>Quanity</label>
                                </div>
                            @else
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <label>Tier 1</label>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <label>Tier 2</label>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <label>Tier 3</label>
                            </div>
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
{{--                                @dd($order_detail)--}}
                                @if(@$order_detail->qtyselect)
                                    @if(@$order_detail->qtyselect==array_sum($sku1))
                                        <div class="col-md-6 col-xs-6 col-sm-6">
                                            <input type="text" class="form-control sku_qty1" required value="{{$sku1[$keysku]}}"
                                                   placeholder="Tier 1" @if($enable==1)  @else disabled @endif>
                                        </div>
                                    @elseif(@$order_detail->qtyselect==array_sum($sku2))
                                        <div class="col-md-6 col-xs-6 col-sm-6">
                                            <input type="text" class="form-control sku_qty1" required value="{{$sku2[$keysku]}}"
                                                   placeholder="Tier 1" @if($enable==1)  @else disabled @endif>
                                        </div>
                                    @elseif(@$order_detail->qtyselect==array_sum($sku3))
                                        <div class="col-md-6 col-xs-6 col-sm-6">
                                            <input type="text" class="form-control sku_qty1" required value="{{$sku3[$keysku]}}"
                                                   placeholder="Tier 1" @if($enable==1)  @else disabled @endif>
                                        </div>
                                    @endif
                                @else

                                <div class="col-md-2 col-xs-2 col-sm-2">
                                    <input type="text" class="form-control sku_qty1" required value="{{$sku1[$keysku]}}"
                                           placeholder="Tier 1" @if($enable==1)  @else disabled @endif>
                                </div>
                                <div class="col-md-2 col-xs-2 col-sm-2">
                                    <input type="text" class="form-control sku_qty2" required value="{{$sku2[$keysku]}}"
                                           placeholder="Tier 2" @if($enable==1)  @else disabled @endif>
                                </div>
                                <div class="col-md-2 col-xs-2 col-sm-2">
                                    <input type="text" class="form-control sku_qty3" required value="{{$sku3[$keysku]}}"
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
                                    <input type="text" class="form-control total_sku1" value="{{$order_detail->qtyselect}}"
                                           placeholder="Tier 1" @if($enable==1)  @else disabled @endif>
                                </div>
                            @else
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control total_sku1" value="{{array_sum($sku1)}}"
                                       placeholder="Tier 1" @if($enable==1)  @else disabled @endif>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control total_sku2" value="{{array_sum($sku2)}}"
                                       placeholder="Tier 2" @if($enable==1)  @else disabled @endif>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text" class="form-control total_sku3" value="{{array_sum($sku3)}}"
                                       placeholder="Tier 3" @if($enable==1)  @else disabled @endif>
                            </div>
                            @endif
                        </div>
                    </div>
                </td>
            </tr>


        </table>
    </div>



    </div>
@else

    <div class="MuiBox-root css-1opm0co"
         style="margin: 40px 0px; cursor: pointer; padding-left: 50px; background-color: rgb(222, 222, 222);">
        <div class="MuiBox-root css-70qvj9" style="height: 50px;">
            <h5 class="MuiTypography-root MuiTypography-h5 css-6zoulh-MuiTypography-root">
                Project Details</h5></div>
    </div>
    <div>
        <div class="col-md-12">
            <div class="row">
                <div class="col-md-6 col-xs-6 col-sm-6">
                    <label>Shipping</label>
                    <select class="form-control shipping_charges_select" name="shipping[]">
                        <option value="">Please Select</option>
                        <option
                            @if(@$order_detail->shipping=="The shipping charge will be applied separately.") selected
                            @endif value="The shipping charge will be applied separately.">The shipping charge will be
                            applied separately.
                        </option>
                        <option
                            @if(@$order_detail->shipping=="FREE SHIPPING (Your order is eligible for free shipping)") selected
                            @endif value="FREE SHIPPING (Your order is eligible for free shipping)">FREE SHIPPING (Your
                            order is eligible for free shipping)
                        </option>
                    </select>
                </div>
                {{--        @dd(@$order_detail);--}}
                <div class="col-md-2 col-xs-2 col-sm-2">
                    <label>Shipping Charges</label>
                    <input type="number" class="form-control shipping_charges" readonly
                           value="{{@$order_detail->shipping_charges}}" required name="shipping_charges[]">
                </div>
                <div class="col-md-4 col-xs-4 col-sm-4">
                    <label>Turnaround Time</label>
                    <input type="text" class="form-control " value="{{@$order_detail->time}}" required name="time[]">
                </div>
            </div>
        </div>


        <div class="col-md-12">
            <div class="row">

                <div class="col-md-6 col-xs-6 col-sm-6">
                    <label>Project Name</label>
                    <input type="text" class="form-control project_name" name="job_name[]"
                           value="{{@$order_detail->job_name}}" @if($enable==1)  @else disabled @endif >
                </div>
                <div class="col-md-3 col-xs-6 col-sm-6">
                    <label>Number of Sku</label>
                    <input type="number" class="form-control no_of_sku" name="no_of_sku[]"
                           value="{{@$order_detail->no_of_qty}}" @if($enable==1)  @else disabled @endif>
                </div>


            </div>
        </div>

        <div class="col-md-12">

            <table style="width: 100%">
                <thead>
                <tr>
                    <th>
                        <div class="col-md-12">
                            <div class="row">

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

                <tbody class="appendsku2">
                @php
                    $sku1=json_decode(@$order_detail->sku_qty1);
                    $sku2=json_decode(@$order_detail->sku_qty2);
                    $sku3=json_decode(@$order_detail->sku_qty3);
                    $sku_name=json_decode(@$order_detail->sku_name);
                @endphp
                @php
                    $sku1=json_decode(@$order_detail->sku_qty1);
                    $sku2=json_decode(@$order_detail->sku_qty2);
                    $sku3=json_decode(@$order_detail->sku_qty3);
                    $sku_name=json_decode(@$order_detail->sku_name);
                @endphp
                @if(@$_REQUEST["id"] == "1212")
                    @dd($order_detail,$sku_name)
                @endif
                @foreach($sku_name as $keysku=>$dt)
                    <tr @if($keysku!=0) class="countsku" @endif>
                        <td>
                            <div class="col-md-12">

                                <div class="row">

                                    <div class="col-md-6 col-xs-6 col-sm-6">
                                        <input type="text" class="form-control sku_name" value="{{$sku_name[$keysku]}}"
                                               placeholder="Sku Name" required @if(@$enable==1)  @else disabled @endif>
                                    </div>
                                    {{--                                @dd($order_detail)--}}
                                    @if(@$order_detail->qtyselect)
                                        @if(@$order_detail->qtyselect==array_sum($sku1))
                                            <div class="col-md-6 col-xs-6 col-sm-6">
                                                <input type="text" class="form-control sku_qty1" required value="{{$sku1[$keysku]}}"
                                                       placeholder="Tier 1" @if($enable==1)  @else disabled @endif>
                                            </div>
                                        @elseif(@$order_detail->qtyselect==array_sum($sku2))
                                            <div class="col-md-6 col-xs-6 col-sm-6">
                                                <input type="text" class="form-control sku_qty1" required value="{{$sku2[$keysku]}}"
                                                       placeholder="Tier 1" @if($enable==1)  @else disabled @endif>
                                            </div>
                                        @elseif(@$order_detail->qtyselect==array_sum($sku3))
                                            <div class="col-md-6 col-xs-6 col-sm-6">
                                                <input type="text" class="form-control sku_qty1" required value="{{$sku3[$keysku]}}"
                                                       placeholder="Tier 1" @if($enable==1)  @else disabled @endif>
                                            </div>
                                        @endif
                                    @else

                                        <div class="col-md-2 col-xs-2 col-sm-2">
                                            <input type="text" class="form-control sku_qty1" required value="{{$sku1[$keysku]}}"
                                                   placeholder="Tier 1" @if($enable==1)  @else disabled @endif>
                                        </div>
                                        <div class="col-md-2 col-xs-2 col-sm-2">
                                            <input type="text" class="form-control sku_qty2" required value="{{$sku2[$keysku]}}"
                                                   placeholder="Tier 2" @if($enable==1)  @else disabled @endif>
                                        </div>
                                        <div class="col-md-2 col-xs-2 col-sm-2">
                                            <input type="text" class="form-control sku_qty3" required value="{{$sku3[$keysku]}}"
                                                   placeholder="Tier 3" @if($enable==1)  @else disabled @endif>
                                        </div>
                                    @endif
                                </div>

                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
                {{--                @dd('as')--}}
                <tr>
                    <td>
                        <div class="col-md-12">
                            <div class="row">

                                <div class="col-md-4 col-xs-4 col-sm-4">
                                </div>
                                <div class="col-md-2 col-xs-2 col-sm-2" style="font-size: 20px">
                                    Total Qty
                                </div>
                                <div class="col-md-2 col-xs-2 col-sm-2">
                                    <input type="text" class="form-control total_sku1" value="{{array_sum($sku1)}}"
                                           placeholder="Tier 1" @if($enable==1)  @else disabled @endif>
                                </div>
                                <div class="col-md-2 col-xs-2 col-sm-2">
                                    <input type="text" class="form-control total_sku2" value="{{array_sum($sku2)}}"
                                           placeholder="Tier 2" @if($enable==1)  @else disabled @endif>
                                </div>
                                <div class="col-md-2 col-xs-2 col-sm-2">
                                    <input type="text" class="form-control total_sku3" value="{{array_sum($sku3)}}"
                                           placeholder="Tier 3" @if($enable==1)  @else disabled @endif>
                                </div>
                            </div>
                        </div>
                    </td>
                </tr>


            </table>
        </div>


    </div>

@endif
