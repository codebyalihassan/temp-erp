


@foreach($filetypes as $key2 => $imageType)
    <div id="all_subcategory{{$imageType->id}}" class="hidden">
        <div class="sub_selected" style="width: 100%">
            <div
                style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 40px; padding: 0px 80px;">
                <div class="opacity newOp  ">
                    <div  style="display: flex; gap: 30px;"><img class="gotomain reversecheck" alt="abcd" src="https://erp.print247.us/storage/{{$imageType->image}}"
                                                                 style="width: 159px; height: 111px;">
                        <div class="headings"><p>Project</p><span>{{$imageType->name}}</span></div>
                    </div>
                </div>
            </div>
            <div>
                <div class="product_types submaintype"  style="width: 100%"><h5 class="MuiTypography-root MuiTypography-h5 css-1d7pth5-MuiTypography-root"
                                                                                style="border-radius: 22px;background: #a5e1ff;padding: 12px;">Select Product Type</h5>
                    <div class="main_boxes newOp mainboxtype"
                         style="display: flex; justify-content: center; margin-top: 40px; gap: 20px; flex-wrap: wrap;">
                        @php
                            $subcategory=$allnew->where('type',$imageType->id);
                        @endphp
                        @foreach($subcategory as $key=>$order)
                            <div class="section34"><img src="https://erp.print247.us/storage/{{$order->name}}" alt="box1" style="width: 120px; height: 90px;;border: 2px solid black;border-radius: 10px">
                                <p style="text-align: center;">{{$order->img_name}}</p>
                                <input type="hidden" class="dieline_id" value="{{$order->dieline_id}}">
                                <input type="hidden" class="mainimg" value="https://erp.print247.us/storage/{{$order->name}}">
                                <input type="hidden" class="mainname" value="{{$order->img_name}}">
                                <input type="hidden" class="mainid" value="{{$order->id}}">
                                <input type="hidden" class="dimension_name" value="{{$order->dimension_name}}">
                                <input type="hidden" class="dimension_total" value="{{$order->dimension}}">
                            </div>
                        @endforeach

                    </div>
                    <div class="main_boxes newOp mainbox"
                         style="display: flex; justify-content: center; margin-top: 40px; gap: 20px; flex-wrap: wrap;">


                    </div>

                </div>
            </div>
        </div>
    </div>
@endforeach
