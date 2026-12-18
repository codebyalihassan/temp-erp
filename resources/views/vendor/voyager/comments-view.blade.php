<div class="chat-HTML">
    <link rel="stylesheet" href="{{asset("assets/custom/chat/style.css")}}">
    <input type="hidden" id="usersForComments" value="{{json_encode($allUsers)}}">
    <input type="hidden" id="moduleForComments" value="{{$module}}">
    <input type="hidden" id="moduleIdForComments" value="{{$module_id}}">
    <input type="hidden" id="userIdForComments" value="{{$user_id}}">
    <input type="hidden" id="baseURLForComments" value="{{url("/")}}">
    <input type="hidden" id="csrfTokenForComments" value="{{csrf_token()}}">
    <input type="hidden" id="recordId" name="record_id">
    <div class="comments">
        <div class="card">
            <div class="row g-0">
                <div class="col-12">
                    <div class="position-relative">
                        <div class="chat-messages p-4" id="chat-messages">
                            @foreach($chat as $message)
                                @php $isSender = $message->sender_id == $user_id; @endphp
                                <div class="chat-message-{{$isSender ? 'right' : 'left'}} pb-4" style="position: relative;">
                                    @if (!$isSender)
                                        <div>
                                            <img src="{{url("storage")}}/{{$message->sender->avatar}}"
                                                 class="rounded-circle mr-1" alt="{{$message->sender->name}}" width="40"
                                                 height="40">
                                        </div>
                                    @endif
                                    <div class="flex-shrink-1 bg-light rounded py-2 px-3 mr-3">
                                        <div
                                            class="font-weight-bold mb-1 " @if($message->file_type=='file') style="width: 300px !important;" @endif>{{$isSender ? 'You' : $message->sender->name}}</div>
                                        @if ($message->file_type === "text")
                                            <span style=" display: inline-block; width: 300px; word-break: break-word; text-align: left; background-color: #f1f1f1; padding: 8px 12px; border-radius: 8px; color: #000; ">
                                              {{ $message->message }}
                                            </span>


                                        @elseif($message->file_type === "image")
                                            <img src="{{$message->url}}" alt="image" style="width: 300px !important;height: 200px"
                                                 class="rounded img-fluid media-element view_image">
                                        @elseif($message->file_type === "pdf" )
                                            <div style="position: relative; width: 300px; height: 200px;">
                                                <!-- Transparent link over iframe -->
                                                <a href="{{ $message->url }}" target="_blank"
                                                   style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; z-index: 2;text-decoration: none">
                                               </a>

                                                <iframe src="{{ $message->url }}" width="300px" height="200px"
                                                        class="rounded border" style="z-index: 1; position: relative;"></iframe>
                                            </div>
                                        @elseif($message->file_type === "audio")
                                            <audio controls class="audio-control media-element" style="width: 300px">
                                                <source src="{{$message->url}}" type="audio/mpeg">
                                                Your browser does not support the audio element.
                                            </audio>
                                        @elseif($message->file_type === "video")
                                            <video controls class="video-fluid media-element rounded border" style="width: 300px; height: auto;">
                                                <source src="{{ $message->url }}" type="video/mp4">
                                                Your browser does not support the video tag.
                                            </video>

                                        @else
                                            <a target="_blank"
                                               href="{{ $message->url }}"
                                               download
                                               class="media-element d-flex align-items-center gap-2"
                                               style="width: 220px;">
                                                <img src="{{ asset('assets/icons/other1.png') }}" alt="File" style="width: 100px; height: 60px;" class="img-fluid">
                                                <span class="text-muted small">Download File</span>
                                            </a>


                                        @endif
                                    </div>

                                    @php $time = \Carbon\Carbon::parse($message->created_at); @endphp
                                    <span class="message-time" style="position: absolute; {{$isSender ? 'bottom: 25px; right: 0;' : 'bottom: 25px; left: 0;'}} font-size: 10px; color: #999; padding: 2px 5px; white-space: nowrap;">
                                        {{ $time->format('j/n/y') }} <br> {{ $time->format('h:i a') }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="flex-grow-0 py-3 px-4 border-top">
                        <div class="input-group" style="width: 100%;display: flex;align-items: center;gap:5px;">
                            <input type="text" class="form-control comment-text-input" placeholder="Type your message"
                                {{--                                   oninput="handleSendMessageButton(this)"--}}
                            >
                            <div class="button" style="display: flex; gap: 5px">
                                <button type="button" class="btn btn-primary send-voice" id="record-voice-btn">
                                    <img id="mic-icon" style="width: 20px; height: 20px;"
                                         src="{{ asset('assets/icons/microphone.png') }}" alt="Mic">
                                </button>
                                <input type="file" id="fileInput" style="display: none;"
                                       accept="image/*,video/*,application/pdf,.zip,.rar">                                <button type="button" class="btn btn-primary" id="openFilePicker">
                                    <img style="width: 20px; height: 20px;" src="{{ asset('assets/icons/attach.png') }}" alt="Attach">
                                </button>


{{--                                <button type="button" class="btn btn-primary" data-toggle="modal"--}}
{{--                                        data-target="#selectFileTypeModal">--}}
{{--                                    <img style="width: 20px; height: 20px;" src="{{ asset('assets/icons/attach.png') }}"--}}
{{--                                         alt="Attach">--}}
{{--                                </button>--}}

                                <button type="button" class="btn btn-primary send-message">
                                    <img style="width: 20px; height: 20px;"
                                         src="{{asset("assets/icons/send-text.png")}}"
                                         alt="">
                                </button>

                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script type="text/javascript" src="{{ voyager_asset('js/app.js') }}"></script>

    <!-- Firebase Core (v8) -->
    <!-- Firebase Core -->
    <script src="https://www.gstatic.com/firebasejs/8.6.5/firebase-app.js"></script>

    <!-- Firebase Messaging -->
    <script src="https://www.gstatic.com/firebasejs/8.6.5/firebase-messaging.js"></script>
    <script src="https://www.gstatic.com/firebasejs/8.6.5/firebase-firestore.js"></script>


    <!-- Firebase Storage (v8) -->
    <script src="https://www.gstatic.com/firebasejs/8.6.5/firebase-storage.js"></script>

    <!-- (Optional) Firebase Messaging (v8) -->

    @php
        $chatFirebaseConfig = [
            'apiKey' => env('CHAT_FIREBASE_API_KEY'),
            'authDomain' => env('CHAT_FIREBASE_AUTH_DOMAIN'),
            'projectId' => env('CHAT_FIREBASE_PROJECT_ID'),
            'storageBucket' => env('CHAT_FIREBASE_STORAGE_BUCKET'),
            'messagingSenderId' => env('CHAT_FIREBASE_MESSAGING_SENDER_ID'),
            'appId' => env('CHAT_FIREBASE_APP_ID'),
            'measurementId' => env('CHAT_FIREBASE_MEASUREMENT_ID'),
        ];
        $chatEncoded = base64_encode(json_encode($chatFirebaseConfig));
    @endphp

    <script>
        window.chatFirebaseConfig = JSON.parse(atob("<?php echo $chatEncoded; ?>"));
    </script>

    <script src="{{asset("assets/custom/chat/script.js")}}?v=1"></script>

</div>
<!-- Loader Container -->
<!-- Modal -->
<!-- Voice Upload Modal -->
<!-- Bootstrap Modal -->

<!-- Add Spin Animation -->
<style>
    @keyframes spin {
        0%   { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
</style>



<!-- Optional Preview -->
