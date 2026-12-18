<li style="width:100%;" class="contact" id="{{$contact_id}}" data-id="{{$id}}"
    data-name="{{$name}}"
    data-number="{{$number}}" data-count="{{$count}}">
    <div class="wrap">
        <img style="width: 40px; height: 40px"
             src="@if(@$photo) {{$photo}} @else {{asset('images/user.png')}} @endif "
             alt=""/>
        <div class="meta">
            <p class="name">{{$name}}</p>
            <p class="preview">@if($last_direction === 'outbound-api')
                    You:
                @endif{{$last_message}}</p>
        </div>
        @if($name == $number)
            <div class="contact_img_div"
                 style="width: 25px;position: absolute;top: 0;right: @if($name == $number) -51px @else @if($count == 0) 0 @else 33px @endif @endif;">
                <img class="add_contact" style="width: 100%;"
                     src="{{asset('images/add-contact.png')}}" alt="">
            </div>
        @endif
        @if($count != 0)
            <div class="count"
                 style="width: 25px;position: absolute;top: 6px;right: @if($name == $number) -51px @else 0 @endif;">
                <span
                    style="width: auto;height: auto;padding: 2px 4px;background-color: hsl(145.44deg 63.2% 49.02%)">{{$count}}</span>
            </div>
        @endif
    </div>
</li>
