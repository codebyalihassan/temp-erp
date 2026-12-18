<div class="main_boxes opacity newOp main2" style="display: flex; margin: auto; justify-content: center; gap: 20px;">


    @php
        $filetype = \App\Models\FileType::find($order_detail->type);
    @endphp


    @if ($order_detail->type == 1)
        <div class="sub_selected" style="width: 100%">
            <div
                style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;padding: 0; ">
                <div class="opacity newOp  ">
                    <div style="display: flex; gap: 16px; align-items: center;"><img class="gotomain" alt="abcd" src="/img/box1.png"
                            style="width: 150px; height: 110px; object-fit: contain; padding: 0; background: transparent;">
                        <div class="headings">
                            <p>Category</p><span>Boxes</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @elseif($order_detail->type == 2)
        <div class="sub_selected" style="width: 100%">
            <div
                style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;padding: 0;">
                <div class="opacity newOp">
                    <div style="display: flex; gap: 16px; align-items: center;"><img class="gotomain" alt="abcd" src="/img/box2.png"
                            style="width: 150px; height: 110px; object-fit: contain; padding: 0; background: transparent;">
                        <div class="headings">
                            <p>Category</p><span>Mylor Bags</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="sub_selected" style="width: 100%">
            <div
                style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;padding: 0;">
                <div class="opacity newOp">
                    <div style="display: flex; gap: 16px; align-items: center;"><img class="gotomain" alt="abcd"
                            src="{{ asset('storage/' . @$filetype->image) }}" style="width: 150px; height: 110px; object-fit: contain; padding: 0; background: transparent;">
                        <div class="headings">
                            <p>Category</p><span>{{ $filetype->name }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <div class="row" style="margin-left: 0px">

        <div style="display: flex;align-items: center">

            <div class="sub_selected" style="width: 100%">
                <div
                    style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;padding: 0;">
                    <div class="opacity newOp">

                        @if ($order_detail->type != 5)
                            <div style="display: flex; gap: 16px; align-items: center;"><img class="gotomain" alt="abcd"
                                    src="https://erp.print247.us/storage/{{ @$order_detail->usOrderdelImg->name ?? $order_detail->us_orderdel_img->name }}"
                                    style="width: 170px; height: 150px; object-fit: contain; padding: 0; background: transparent;">
                                <div class="headings">
                                    <p>Project</p>
                                    <span>{{ @$order_detail->usOrderdelImg->img_name ?? $order_detail->us_orderdel_img->img_name }}</span>
                                </div>
                            </div>
                        @else
                            <div style="display: flex; gap: 16px; align-items: center;"><img class="gotomain" alt="abcd"
                                    src="/storage/{{ @$order_detail->sanalite_category->img }}"
                                    style="width: 170px; height: 150px; object-fit: contain; padding: 0; background: transparent;">
                                <div class="headings">
                                    <p>Project</p>
                                    <span>{{ @$order_detail->sanalite_category->name }}</span>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>


            @if ($order_detail->type != 5)

                <div class="dimension_append" style="display: block;margin-top: -12px">


                    @php
                        $dimension = json_decode(
                            @$order_detail->usOrderdelImg->dimension_name ??
                                $order_detail->us_orderdel_img->dimension_name,
                        );
                        $value = json_decode(@$order_detail->dimension);
                    @endphp
                    @if (@$dimension)
                        @foreach ($dimension as $keydem => $dt)
                            <div style="display: flex">
                                <div class="MuiBox-root css-2ghe9d" style="width: 100px">{{ @$dt }}
                                    : {{ @$value[$keydem] }} Inch
                                </div>
                                @if (Auth::user()->hasRole('dieline') || Auth::user()->hasRole('admin'))
                                    <div class="MuiBox-root css-2ghe9d" style="width: 100px;margin-left: 10px">
                                        {{ @$dt }} : {{ $value[$keydem] * 25.4 }}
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
                            <h4
                                style="background-color: rgb(239, 239, 239); padding: 10px 30px;  margin: 0px; border-radius: 10px;">
                                Type:</h4>
                        </div>
                        @php
                            $data = @$order_detail->sanalite_category->detail;

                        @endphp
                        <select class="form-control sinalite_material_option" required="" name="board_id[]"
                            style="margin-left: 10px">
                            @foreach ($data as $dt)
                                <option @if ($order_detail->board_id == $dt->sinalite_id) selected @endif
                                    value="{{ $dt->sinalite_id }}">{{ $dt->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

            @endif
        </div>
    </div>
</div>
