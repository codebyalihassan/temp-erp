<input type="hidden" value="" class="type_main" name="type[]">
<input type="hidden" class="groups" name="product_data[]" value="{{@$order ? $order->product_data : ""}}">
<input type="hidden" class="shipment_options" name="shipment_options[]"
       value="{{@$order ? $order->shipment_options : ""}}">
<input type="hidden" class="product_cost" name="product_cost[]"
       value="{{@$order ? $order->product_cost : ""}}">
@if(@$order)
    <input type="hidden" name="order_id[]" value="{{@$new ? 0 : $order->id}}">
    @endif

<div class="main_boxes opacity newOp main3" style="display: flex; margin: auto; justify-content: center; gap: 20px;">
    <div class="sub_selected" style="width: 100%">
        <div class="sinalite-project"
             style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 40px; padding: 0px 80px;">
            <div class="opacity newOp  " style="width: 50%;">
                <div style="display: flex; gap: 30px;"><img alt="abcd" src="/img/sinalite.png"
                                                            style="width: 159px; height: 111px;">
                    <div class="headings"><p>Project</p><span>Commercial Order</span></div>
                </div>
            </div>
            <div class="append-category">
                @if(!$new && @$order)
                    <div class="sinalite_category_type1"
                         style="display: flex; justify-content: center; margin-top: 40px; gap: 20px; flex-wrap: wrap;">
                        <div class="sub_main_boxes2 newOp"
                             style="display: flex; align-items: center; justify-content: space-between;">
                            <div class="cards">
                                <img src="/storage/{{@$order->subcategory->img}}" alt="box1" class="imagesection"
                                     style="width: 132px; height: 110px;">
                                <p class="imagetextsection">{{@$order->subcategory->name}}</p>
                            </div>
                            <input type="hidden" class="imagesectionid" name="imageid[]" value="{{$order->sub_category_id}}">
                            <div class="dimension_append" style="display: flex">
                                <div class="form-group" style="display: flex">
                                    <div>
                                        <h4 style="background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0px; border-radius: 10px;">
                                            Type:</h4>
                                    </div>
                                    <select class="form-control sinalite_material_option select2" required="" name="board_id[]"
                                            style="margin-left: 10px" @if(@$read) disabled @endif>
                                        <option value="">Please Select</option>
                                        @if(@$order->subcategory->detail && $order->subcategory->detail->count())
                                            @foreach($order->subcategory->detail->pluck("name","sinalite_id")->toArray() as $sinalite_category_id => $sinalite_category_name)
                                                @if(@$read)
                                                    @if($order->board_id == $sinalite_category_id)
                                                        <option selected>{{$sinalite_category_name}}</option>
                                                    @endif
                                                @else
                                                    <option value="{{$sinalite_category_id}}"
                                                            @if($order->board_id == $sinalite_category_id) selected @endif >{{$sinalite_category_name}}</option>
                                                @endif
                                            @endforeach
                                        @endif
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
        @if(!@$read)
            <div>
                <div class="sinalite_category"
                     style="width: 100%; display: @if(!$new && @$order) none @else block @endif">
                    <h5 class="MuiTypography-root MuiTypography-h5 css-1d7pth5-MuiTypography-root"
                        style="background-color: rgb(222, 222, 222);">
                        Select Product Category</h5>
                    <div class="sinalite_category_type"
                         style="display: flex; justify-content: center; margin-top: 40px; gap: 20px; flex-wrap: wrap;">
                        @foreach($categories as $s_category)
                            <div class="sinalite1"><img src="/storage/{{$s_category->img}}" alt="box1"
                                                        style="width: 106px; height: 100px;">
                                <p style="text-align: center;">{{$s_category->name}}</p>
                                <input type="hidden" class="sinalite_material"
                                       value="{{json_encode($s_category->detail->pluck("name","sinalite_id")->toArray())}}">
                                <input type="hidden" class="sinalite_img" value="/storage/{{$s_category->img}}">
                                <input type="hidden" class="sinalite_name" value="{{$s_category->name}}">
                                <input type="hidden" class="sinalite_id" value="{{$s_category->id}}">
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>

<div class="processing_data_section">
    @include('vendor.voyager.commercial-orders.sinalite')
</div>
