<div class="sub_selected" style="width: 100%">
    <div
        style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 40px; padding: 0px 80px;">
        <div class="opacity newOp">
            <div  style="display: flex; gap: 30px;"><img class="gotomain" alt="abcd" src="/img/box2.png"
                                                         style="width: 159px; height: 111px;">
                <div class="headings"><p>Project</p><span>Mylor Bags</span></div>
            </div>
        </div>
    </div>
    <div>
        <div class="product_types submaintype"  style="width: 100%"><h5 class="MuiTypography-root MuiTypography-h5 css-1d7pth5-MuiTypography-root"
                                                                        style="background-color: rgb(222, 222, 222);">Select Product Type</h5>
            <div class="main_boxes newOp mainmailertype"
                 style="display: flex; justify-content: center; margin-top: 40px; gap: 20px; flex-wrap: wrap;">
                @foreach($mylor as $key=>$order)
                    {{--@dd($order)--}}
                    <div class="section5"><img src="https://erp.print247.us/storage/{{$order->name}}" alt="box1" style="width: 106px; height: auto;">
                        <p style="text-align: center;">{{$order->img_name}}</p>
                        <input type="hidden" class="mainimg" value="https://erp.print247.us/storage/{{$order->name}}">
                        <input type="hidden" class="mainname" value="{{$order->img_name}}">
                        <input type="hidden" class="mainid" value="{{$order->id}}">
                        <input type="hidden" class="dimension_name" value="{{$order->dimension_name}}">
                        <input type="hidden" class="dimension_total" value="{{$order->dimension}}">
                    </div>
                @endforeach

            </div>
            <div class="main_boxes newOp mainmailer"
                 style="display: flex; justify-content: center; margin-top: 40px; gap: 20px; flex-wrap: wrap;">


            </div>
            {{--            <form class="sub_main_boxes2 iniOp"--}}
            {{--                  style="display: flex; align-items: center; justify-content: space-between;">--}}
            {{--                <div class="cards"><img src="https://erp.print247.us/storage/undefined" alt="box1"--}}
            {{--                                        style="width: 132px; height: 110px;">--}}
            {{--                    <p></p></div>--}}
            {{--                <div class="delete_icon"><img src="/img/delete.svg" alt="delete"></div>--}}
            {{--                <button--}}
            {{--                    class="MuiButtonBase-root MuiButton-root MuiButton-outlined MuiButton-outlinedPrimary MuiButton-sizeMedium MuiButton-outlinedSizeMedium MuiButton-root MuiButton-outlined MuiButton-outlinedPrimary MuiButton-sizeMedium MuiButton-outlinedSizeMedium css-1eg3c74-MuiButtonBase-root-MuiButton-root"--}}
            {{--                    tabindex="0" type="submit">Next<span--}}
            {{--                        class="MuiTouchRipple-root css-8je8zh-MuiTouchRipple-root"></span></button>--}}
            {{--            </form>--}}
            {{--            <div class="iniOp">--}}
            {{--                <div class="section_new MuiBox-root css-i3lffm">--}}
            {{--                    <div style="position: relative;"><img width="100px" src="/img/hang.png" alt=""></div>--}}
            {{--                    <div style="position: relative;"><img width="100px" src="/img/tray.png" alt=""></div>--}}
            {{--                    <div style="position: relative;"><img width="100px" src="/img/sleve.png" alt=""></div>--}}
            {{--                </div>--}}
            {{--            </div>--}}
        </div>
    </div>
</div>
