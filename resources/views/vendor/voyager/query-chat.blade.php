<div class="chat-container">
    <section class="chat">
        <div class="messages-chat">
            @php $currentUserId = auth()->user()->id; $lastMessageSenderId = 0; @endphp
            @if(@$comments)
            @foreach($comments as $comment)
                @php
                    $sender_id = $comment->sender_id;
                    $isSenderMessage = $currentUserId == $sender_id;
                    $align = $isSenderMessage ? "right" : "left";
                    $showPhoto = !$isSenderMessage && $lastMessageSenderId != $sender_id; @endphp
                <div
                    class="message @if(!$showPhoto) text-only @endif message-{{$align}} ">
                    @if($showPhoto)
                        <div class="photo"
                             style="background-image: url({{$comment->sender->avatar}});">
                        </div>
                    @endif
                    <div class="__text">
                        @if($comment->message_type == "text")
                            <p class="text">{{$comment->message}}</p>
                        @else
                            @if($comment->file_type == "image")
                                <div class="text">
                                    <img style="width: 100%"
                                         src="{{$comment->url}}"
                                         alt="">
                                </div>
                            @endif
                        @endif
                        <span class="time-{{$align}}">{{date("h:i",strtotime($comment->created_at))}}</span>
                    </div>
                </div>
{{--                <div class="message text-only message-right">--}}
{{--                    <div class="__text">--}}
{{--                        <audio class="text" controls="" src="./file.mp3"></audio>--}}

{{--                        <span class="time-right">15:40</span>--}}
{{--                    </div>--}}
{{--                </div>--}}

                @php $lastMessageSenderId = $comment->sender_id; @endphp
            @endforeach
            @endif
        </div>

        <div class="footer-chat">
            <input type="text" class="write-message chat-message-input" placeholder="Type your message here"/>
            <div class="sendButtonDiv">
                <i class="fa fa-paperclip attachment"></i>
                <i class="fa fa-microphone send record-button"></i>
                <i class="fa fa-paper-plane send hide send-chat-message"></i>
            </div>
            <input type="file" class="attach-file" style="display:none;">
        </div>
        <div class="previewFile">
            <div class="preview">
                <div class="fileName">Test.png</div>
                <div class="discardIcon">&times;</div>
            </div>
        </div>
    </section>
</div>
