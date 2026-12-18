<tr class="count" data="{{$key11}}" data-id="{{$dt->id}}">
    <td>

        @php
            $filetype=\App\Models\FileType::find($order_detail->type);
        @endphp

            <div class="sub_selected" style="width: 100%">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 40px; padding: 0px 80px;">
                    <div class="opacity newOp  ">
                        <div  style="display: flex; gap: 30px;">
                            @if($order_detail->type==1)
                            <img class="gotomain" alt="abcd" src="/img/box1.png" style="width: 159px; height: 111px;">
                            <div class="headings"><p>Category</p><span>Boxes</span></div>
                            @elseif($order_detail->type==2)
                                <img  class="gotomain" alt="abcd" src="/img/box2.png" style="width: 159px; height: 111px;">
                                <div class="headings"><p>Category</p><span>Mylor Bags</span></div>
                            @else
                                <img  class="gotomain" alt="abcd" src="{{asset('storage/'.@$filetype->image)}}" style="width: 159px; height: 111px;">
                                <div class="headings"><p>Category</p><span>{{$filetype->name}}</span></div>
                            @endif
                        </div>
                    </div>
                    <div style="display: flex">
                        <div class="sub_selected" style="width: 100%">
                            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 40px; padding: 0px 80px;">
                                <div  style="display: flex; gap: 30px;">

{{--                                    <img  class="gotomain" alt="abcd" src="https://erp.print247.us/storage/{{@$order_detail->us_orderdel_img->name}}"--}}
{{--                                          style="width: 209px; height: 111px;border-radius: 14px;border: 2px solid black">--}}
{{--                                    <div class="headings"><p>Project</p><span>{{@$order_detail->us_orderdel_img->img_name}}</span></div>--}}
                                    @php

                                        $type = $order_detail->type;
   $sub_category = \App\Models\UsCustomerOrderImg::whereHas('filetype', function ($q) use ($type) {
       $q->where('type', $type);
   }, '>=', 1)->get();

                                    @endphp

                                    <select name="sub_category[]" class="form-control select" disabled>
                                        <option value="">Please Select</option>
                                        @foreach($sub_category as $checksubcategory)
                                            <option value="{{$checksubcategory->id}}" @if($checksubcategory->id==$order_detail->us_orderdel_img->id) selected @endif>{{$checksubcategory->img_name}}</option>

                                        @endforeach
                                    </select>

                                </div>
                            </div>
                        </div>
                        <input type="hidden" class="imagesectionid" name="imageid[]" value="{{@$order_detail->us_orderdel_img->id}}">
                        <div class="dimension_append" style="display: block;">
                            @php
                                $dimension=json_decode(@$order_detail->us_orderdel_img->dimension_name);
                                $value=json_decode($order_detail->dimension);
                            @endphp
                            @if($dimension)
                                @foreach(@$dimension as $keydem=>$dt1)
                                    {{--                                                                                            <label style="padding: 10px;font-weight: 800;font-size: 15px;margin-top: -4px;">Dimension {{$dt}} : {{$value[$keydem]}}</label>--}}
                                    <div class="MuiBox-root css-2ghe9d">{{$dt1}} : <input style="width: 50px;margin: 8px;" type="number" step="any" value="{{$value[$keydem]}}" name="dimension[][]" class="dimensionall"> Inch</div>
                                @endforeach
                            @endif
                        </div>
                    </div>
                </div>
            </div>

        <div class="col-md-12">
            <h3 class=" " style="padding: 8px;border-radius: 7px;background-color: rgb(222, 222, 222)">Project Detail</h3>
        </div>

        <div class="col-md-12">
            <div class="row">

                <div class="col-md-6 col-xs-6 col-sm-6">
                    <label>Project Name</label>
                    <input type="text" class="form-control project_name" name="job_name[]" value="{{$order_detail->job_name}}"  >
                </div>
                <div class="col-md-3 col-xs-6 col-sm-6">
                    <label>Number of Sku</label>
                    <input type="number" class="form-control no_of_sku" name="no_of_sku[]" value="{{$order_detail->no_of_qty}}" @if($enable==1)  @else disabled  @endif>
                </div>


            </div>
        </div>

        <div class="col-md-12">
            {{--@dd($dt->unit_quantity)--}}
            <table style="width: 100%">
                <thead>
                <tr >
                    <th>
                        <div class="col-md-12">
                            <div class="row ">

                                <div class="col-md-6 col-xs-6 col-sm-6">
                                    <label>Sku Name</label>
                                </div>
                                <div class="col-md-6 col-xs-6 col-sm-6">
                                    <label>Quantity</label>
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
                @foreach($sku_name as $keysku=>$dt1)
                    <tr @if($keysku!=0) class="countsku" @endif><td><div class="col-md-12">

                                <div class="row">

                                    <div class="col-md-6 col-xs-6 col-sm-6">
                                        <input type="text" class="form-control sku_name" name="sku_name[]" value="{{$sku_name[$keysku]}}" placeholder="Sku Name" >
                                    </div>
                                    @if($dt->unit_quantity==array_sum($sku1))
                                        <div class="col-md-6 col-xs-6 col-sm-6">
                                            <input type="text"  class="form-control sku_qty1" name="sku_qty1[]" value="{{$sku1[$keysku]}}" placeholder="Tier 1" @if($enable==1)  @else disabled  @endif>
                                        </div>
                                    @elseif($dt->unit_quantity==array_sum($sku2))
                                        <div class="col-md-6 col-xs-6 col-sm-6">
                                            <input type="text"  class="form-control sku_qty1" name="sku_qty1[]" value="{{$sku2[$keysku]}}" placeholder="Tier 1" @if($enable==1)  @else disabled  @endif>
                                        </div>
                                    @elseif($dt->unit_quantity==array_sum($sku3))
                                        <div class="col-md-6 col-xs-6 col-sm-6">
                                            <input type="text"  class="form-control sku_qty1" name="sku_qty1[]" value="{{$sku3[$keysku]}}" placeholder="Tier 1" @if($enable==1)  @else disabled  @endif>
                                        </div>
                                    @endif


                                </div>

                            </div></td></tr>
                @endforeach

                </tbody>
                <tr><td><div class="col-md-12">
                            <div class="row">

                                <div class="col-md-4 col-xs-4 col-sm-4">
                                </div>
                                <div class="col-md-2 col-xs-2 col-sm-2" style="font-size: 20px">
                                    Total Qty
                                </div>
                                <div class="col-md-6 col-xs-6 col-sm-6">
                                    <input type="text"  class="form-control total_sku1" value="{{@$dt->unit_quantity}}" placeholder="Tier 1" @if($enable==1)  @else disabled  @endif>
                                </div>

                            </div>
                        </div></td></tr>
                @if($enable==0)
                <tr><td><div class="col-md-12">
                            <div class="row">

                                <div class="col-md-4 col-xs-4 col-sm-4">
                                </div>
                                <div class="col-md-2 col-xs-2 col-sm-2" style="font-size: 20px">
                                    Rate
                                </div>
                                <div class="col-md-6 col-xs-6 col-sm-6">
                                    <input type="text"  class="form-control rate" name="rate[]" value="{{@$dt->unit_price}}"  @if(Auth::user()->hasRole('admin')) @else readonly @endif placeholder="Tier 1" >
                                </div>

                            </div>
                        </div></td></tr>
                    <tr><td><div class="col-md-12">
                                <div class="row">

                                    <div class="col-md-4 col-xs-4 col-sm-4">
                                    </div>
                                    <div class="col-md-2 col-xs-2 col-sm-2" style="font-size: 20px">
                                        Price
                                    </div>
                                    <div class="col-md-6 col-xs-6 col-sm-6">
                                        <input type="text"  class="form-control price" name="price[]"     readonly
                                        value="{{@$dt->line_total}}" placeholder="Tier 1" >
                                    </div>

                                </div>
                            </div></td></tr>
                @endif




            </table>

        </div>




        @php
            $enable=1;
        @endphp
        @include('vendor.voyager.us_customer_order_leatest.query.edit_processing')
        @php
            $enable=0;
        @endphp


    </td>
</tr>
