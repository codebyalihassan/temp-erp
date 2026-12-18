<div class="listings" data-id="{{$mail->id}}">
    <div class="mail-title" style="color:black;">
        <div class="check"><input class="input-check" data-id="{{$mail->id}}" type="checkbox"></div>
        <div class="title">

            <?php $seenStyle = (@$mail->seen && $mail->seen == 1) ? "" : "font-weight: bold";?>
            <h5 style="margin-top:3px; {{$seenStyle}}">
                @if(@$mail->from_name)
                    {{$mail->from_name}}
                @else
                    @foreach($mail->all_from_emails as $key => $val)
                        @if(!empty($key)){{$key}}@else{{$val}}@endif
                        @if(!$loop->last),@endif
                    @endforeach
                @endif
            </h5>
        </div>
        <div class="deleteBtn" data-id="{{$mail->id}}"><i class="fa fa-trash-can"
                               aria-hidden="true"></i></div>
        <div class="menu">
            <div class="dropdown" data-id="" onclick="showDropdown(this)">
                <i class="voyager-dot-3"
                   style="display:flex; transform: rotate(90deg)"></i>
            </div>
            <ul class="dropdown-content dropdown-data">
                <li><a href="#home">Go To</a></li>
                <li><a href="#home">Go To</a></li>
            </ul>
        </div>
    </div>
    <div class="mail-subject " style="color:black;">
        <div class="subject" style="color:black;"><h6 style="{{$seenStyle}}">{{$mail->subject}}</h6></div>
        <div class="time" style="color:black;{{$seenStyle}}">{{date('d/m/y',strtotime($mail->date))}}</div>
    </div>
    <div class="mail-description">
        <div class="check"></div>
        <div class="description"
             style="color:black;font-size: 14px;{{$seenStyle}}">{{(strlen($mail->text) > 70) ? substr($mail->text, 0, 70) . '...' : $mail->text}}</div>
    </div>
</div>
