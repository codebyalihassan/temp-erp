<div class="main_boxes opacity newOp main2 hide-on-collapse"
     style="display: flex; margin: auto; justify-content: center; gap: 20px;">


    @php
        $filetype=\App\Models\FileType::find($order_detail->type);
    @endphp

    <input type="hidden" value="{{@$order_detail->type}}" class="type_main" >

    @if($order_detail->type==1)
        <div class="sub_selected" style="width: 100%">
            <div
                style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; padding: 0;">
                <div class="opacity newOp  ">
                    <div style="display: flex; gap: 16px; align-items: center;"><img class="gotomain" alt="abcd" src="/img/box1.png"
                                                                style="width: 150px; height: 110px; object-fit: contain; padding: 0; background: transparent;">
                        <div class="headings"><p>Category</p><span>Boxes</span></div>
                    </div>
                </div>
            </div>
        </div>
    @elseif($order_detail->type==2)
        <div class="sub_selected" style="width: 100%">
            <div
                style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; padding: 0;">
                <div class="opacity newOp">
                    <div style="display: flex; gap: 16px; align-items: center;"><img class="gotomain" alt="abcd" src="/img/box2.png"
                                                                style="width: 150px; height: 110px; object-fit: contain; padding: 0; background: transparent;">
                        <div class="headings"><p>Category</p><span>Mylor Bags</span></div>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="sub_selected" style="width: 100%">
            <div
                style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; padding: 0;">
                <div class="opacity newOp">
                    <div style="display: flex; gap: 16px; align-items: center;"><img class="gotomain" alt="abcd"
                                                                src="{{asset('storage/'.@$filetype->image)}}"
                                                                style="width: 150px; height: 110px; object-fit: contain; padding: 0; background: transparent;">
                        <div class="headings"><p>Category</p><span>{{$filetype->name}}</span></div>
                    </div>
                </div>
            </div>
        </div>

    @endif

    <div class="row" style="margin-left: 0px">

        <form class="sub_main_boxes2 newOp" style="display: flex; align-items: center; justify-content: space-between;">
            <div style="display: flex;align-items: center">

                <div class="sub_selected" style="width: 100%">
                    <div
                        style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; padding: 0;">
                        <div class="opacity newOp">
                            {{--@dd($order_detail)--}}
                            @if($order_detail->type!=5)
                                <div style="display: flex; gap: 16px; align-items: center;"><img  data-id="{{$order_detail->id}}" class="gotomain product" alt="abcd" onclick="toggleProductHistoryPanel(this)"
                                                                            src="https://erp.print247.us/storage/{{@$order_detail->usOrderdelImg->name}}"
                                                                            style="width: 170px; height: 150px; object-fit: contain; padding: 0; background: transparent; cursor: pointer;">
                                    <div class="headings"><p>Project</p>
                                        <span class="product-name">{{@$order_detail->usOrderdelImg->img_name}}</span></div>
                                    <input type="hidden" class="imageidthis" value="{{$order_detail->usOrderdelImg->id}}">
                                </div>
                            @else

                                <div style="display: flex; gap: 16px; align-items: center;"><img class="gotomain" alt="abcd"
                                                                            src="/storage/{{@$order_detail->sanalite_category->img}}"
                                                                            style="width: 170px; height: 150px; object-fit: contain; padding: 0; background: transparent;">
                                    <div class="headings"><p>Project</p>
                                        <span>{{@$order_detail->sanalite_category->name}}</span></div>
                                </div>

                            @endif
                        </div>
                    </div>
                </div>


                @if($order_detail->type!=5)

                    {{--            <input type="hidden" class="imagesectionid" name="imageid[]" value="{{$order_detail->usOrderdelImg->id}}">--}}
                    <div class="dimension_append" style="display: block;margin-top: -12px" data-dimensions="{{implode(' x ',json_decode(@$order_detail->dimension))}}">


                        @php
                            $dimension=json_decode(@$order_detail->usOrderdelImg->dimension_name);
                            $value=json_decode(@$order_detail->dimension);
                            $oldDimensions = @$order_detail->old_dimensions ?? [];
                        @endphp
{{--                        @if(is_dev())--}}
{{--                            @dd($oldDimensions,$value)--}}
{{--                        @endif--}}
                        @if(@$dimension)
                            @foreach($dimension as $keydem=>$dt)
                                @php
                                    $old = @$oldDimensions[$keydem];
                                    $new = @$value[$keydem];

                                    if ($new > $old) {
                                        $color = 'red';
                                    } elseif ($new < $old) {
                                        $color = 'green';
                                    } else {
                                        $color = 'black';
                                    }
                                @endphp


                                {{--                    <label style="padding: 10px;font-weight: 800;font-size: 15px;margin-top: -4px;">Dimension {{$dt}} : {{$value[$keydem]}}</label>--}}
                                <div style="display: flex">
                                    @if($oldDimensions && ($oldDimensions != $value))

                                    <div class="MuiBox-root css-2ghe9d" style="width: 50px;@if(@$oldDimensions[$keydem] != @$value[$keydem])   @endif ">{{@$dt}}
                                        : {{@$oldDimensions[$keydem]}}
                                    </div>
                                    @endif
                                    <div class="MuiBox-root css-2ghe9d" style="width: 100px;color: {{$color}}">{{@$dt}}
                                        : {{@$value[$keydem]}} Inch
                                    </div>
                                    @if(Auth::user()->hasRole('dieline') || Auth::user()->hasRole('admin'))
                                        <div class="MuiBox-root css-2ghe9d"
                                             style="width: 100px;margin-left: 10px">{{@$dt}} : {{$value[$keydem]*25.4}}
                                            mm
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        @endif
                    </div>
                @else
                    <div class="dimension_append" style="display: block;margin-top: -12px;margin-left: -150px">

                        <div class="form-group" style="display: flex">
                            <div>
                                <h4 style="background-color: rgb(239, 239, 239); padding: 10px 30px;  margin: 0px; border-radius: 10px;">
                                    Type:</h4>
                            </div>
                            @php
                                $data=@$order_detail->sanalite_category->detail;

                            @endphp
                            {{--                    @dd($order_detail)--}}
                            <select class="form-control sinalite_material_option" required="" name="board_id[]"
                                    style="margin-left: 10px">
                                @foreach($data as $dt)
                                    <option @if($order_detail->board_id==$dt->sinalite_id) selected
                                            @endif value="{{$dt->sinalite_id}}">{{$dt->name}}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                @endif
            </div>
        </form>
    </div>
</div>
