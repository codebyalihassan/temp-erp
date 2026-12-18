<div class="email">
    <div class="subject">
        <div class="tab-heading"><h4 style="font-weight: 600">{{$mail->subject}}</h4></div>
        <div class="actions">
            <button class="single-action">+</button>
            <button class="single-action">+</button>
            <button class="single-action">+</button>
        </div>
    </div>
    <div class="email-user">
        <div class="tab-heading">
            @foreach($mail->all_from_emails as $key => $val)
                <h5 style="font-weight:bold;">{{!empty($key) ? $key : 'From'}} : <span
                        style="font-weight:500 ; font-size: 13px">{{$val}}</span></h5>
            @endforeach
            <h6>To : @foreach($mail->all_to_emails as $key => $val)
                    {{$val}},
                @endforeach</h6>
            <h6>Cc : @foreach($mail->all_cc_emails as $key => $val)
                    {{$key}},
                @endforeach</h6>
        </div>
        <div class="actions">
            <p class="single-action">{{date('d/m/y - H:i',strtotime($mail->date))}}</p>
        </div>
    </div>
    <div class="email-body">
        {!! $mail->html !!}
        <div class="email-attachments">
            @if($mail->attachments)
                <h3 style="color: black; font-weight: bold">Attachments</h3>
                @foreach(json_decode($mail->attachments) as $attachment)
                    <a title="{{$attachment->name}}" style="text-decoration: none; text-align: center" href="{{$attachment->url}}" target="_blank">
                        <div style="height: 70px; background-color: #f0f0f1 ;width: 200px; border: 1px solid black; padding: 5px;">
                            <span style="color: black;font-size: 20px; font-weight: bold">{{(strlen($attachment->name) > 15) ? substr($attachment->name, 0, 15) . '...' : $attachment->name}}</span>
                        </div>
                    </a>
                @endforeach
            @endif
        </div>
    </div>

</div>
