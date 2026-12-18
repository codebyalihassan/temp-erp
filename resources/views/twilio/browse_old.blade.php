@extends('voyager::master')
@php  $landing=new App\Exhibition(); @endphp
@can('browse',$landing)
    @section('css')
        <link rel='stylesheet prefetch' href='https://cdnjs.cloudflare.com/ajax/libs/meyer-reset/2.0/reset.min.css'>
        <link rel='stylesheet prefetch'
              href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.6.2/css/font-awesome.min.css'>
        <link href="{{asset('twilio/chat_style.css')}}" rel="stylesheet">
        <style>
            #myLoader {
                background-image: url("https://erp.print247.us/admin/voyager-assets?path=images%2Flogo-icon.png");
                background-size: cover;
                width: 120px;
                height: 120px;
                animation: spin 2s linear infinite;
                margin: 300px 615px;
            }

            @keyframes spin {
                0% {
                    transform: rotate(0deg);
                }
                100% {
                    transform: rotate(360deg);
                }
            }

            .bactive {
                background-color: #435f7a !important;
            }

            .dial-pad {
                display: grid;
                grid-template-columns: repeat(3, 1fr);
                grid-gap: 10px;
                width: 200px; /* You can adjust the width as needed */
                margin: auto;
            }

            .dial-pad button {
                width: 60px;
                height: 60px;
                font-size: 24px;
                border: 2px solid #ccc;
                border-radius: 50%;
                background-color: #fff;
                color: #333;
                cursor: pointer;
                transition: background-color 0.2s, transform 0.1s;
            }

            .dial-pad button:hover {
                background-color: #f0f0f0;
            }

            .dial-pad button:active {
                transform: scale(0.95);
            }

            .dial-pad button:nth-child(9) {
                grid-column: 2;
                grid-row: 4;
            }

            #all_calls li:hover {
                background-color: #d3d3d3 !important;
            }
            .msg-action{
                min-width: 65px;
                text-align: center
            }
            .msg-action span{
                display: block;
                padding: 0px 10px;
                color: black;
                cursor: pointer;
            }
            .msg-action span:hover{
                background-color: #d3d3d3;
            }
            .templates {
                margin-top: -24px;
                width: 100%;
                padding: 20px 20px;
            }
            .templates span {
                padding: 12px;
                background-color: white;
                color: black;
                font-size: 17px;
                cursor: pointer;
            }

        </style>
        }
    @stop
    @section('page_header')
    @stop

    @section('content')
        @if(Auth::user()->hasRole('admin'))
            <a href="/admin/twilio-calls" class="btn btn-primary">Change User</a>
        @endif
        <div id="frame" style="overflow: hidden">
            <div id="sidepanel">
                <div id="profile">
                    <div class="wrap">
                        <img id="profile-img" src="{{asset('storage/'.Auth::user()->avatar)}}" class="online" alt=""
                             style="margin-right: 7px"/>
                        <h3>{{substr(@$twimil_app->user->name, 0, 9)}}
                            : {{strpos('+',$twimil_app->number) === false ? '+'.$twimil_app->number : $twimil_app->number}}</h3>
                    </div>
                </div>
                <div id="search">
                    <label for=""><i class="fa fa-search" aria-hidden="true"></i></label>
                    <input id="customSearch" type="text" placeholder="Search contacts..."/>
                </div>
                <div id="contacts">
                    <ul id="contact_ul">
                        @foreach($all_contacts as $key => $val)
                            @if(count($val) > 0)
                                <h1 style="text-align: center;color: darkgray;padding: 10px 0px;">{{ucfirst($key)}}</h1>
                            @endif
                            @foreach($val as $data)
                                    <?php
                                    if ($key == 'conversation') {
                                        $id = $data->id;
                                        $number = $data->number;
                                        $name = $data->name;
                                        $photo = $data->photo;
                                        $last_message = $data->last_message;
                                        $last_direction = $data->last_direction;
                                        $count = $data->count;
                                    } elseif ($key == 'contact') {
                                        $id = $data->id;
                                        $number = $data->number;
                                        $name = $data->name;
                                        $photo = $data->photo;
                                        $last_message = @$data->conversation->last_message;
                                        $last_direction = @$data->conversation->last_direction;
                                        $count = @$data->conversation->count;
                                    }
                                    ?>
                                <li style="width:100%;" class="contact" id="contact{{$number}}" data-id="{{$id}}"
                                    data-name="{{$name}}"
                                    data-number="{{$number}}" data-count="{{$count}}">
                                    <div class="wrap">
                                        <img
                                            src="@if($photo) {{$photo}} @else {{asset('images/user.png')}} @endif "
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
                            @endforeach
                        @endforeach
                    </ul>
                </div>
                <div id="whatsapp_contacts">
                    <ul id="contact_ul">
                        @foreach($all_wp_contacts as $key => $val)
                            @if(count($val) > 0)
                                <h1 style="text-align: center;color: darkgray;padding: 10px 0px;">
                                    Whatsapp {{ucfirst($key)}}</h1>
                            @endif
                            @foreach($val as $data)
                                    <?php
                                    if ($key == 'conversation') {
                                        $id = $data->contact->id;
                                        $number = $data->contact->number;
                                        $name = $data->contact->name;
                                        $photo = $data->contact->photo;
                                        $last_message = $data->last_message;
                                        $last_direction = $data->last_direction;
                                        $count = $data->count;
                                    } elseif ($key == 'contact') {
                                        $id = $data->id;
                                        $number = $data->number;
                                        $name = $data->name;
                                        $photo = $data->photo;
                                        $last_message = @$data->conversation->last_message;
                                        $last_direction = @$data->conversation->last_direction;
                                        $count = @$data->conversation->count;
                                    }
                                    ?>
                                <li style="width:100%;" class="contact" id="whatsapp_contact{{$number}}"
                                    data-id="{{$id}}"
                                    data-name="{{$name}}"
                                    data-number="{{$number}}" data-count="{{$count}}">
                                    <div class="wrap">
                                        <img
                                            src="@if($photo) {{$photo}} @else {{asset('images/user.png')}} @endif "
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
                            @endforeach
                        @endforeach
                    </ul>
                </div>
                <div id="bottom-bar">
                    <button data-id="messages_log" class="call-chat bactive main_active"><i class="fa fa-message"></i>
                        <span>Chat</span>
                    </button>
                    <button data-id="calls_log" class="call-chat"><i class="fa fa-phone"></i> <span>Calls</span>
                    </button>
                    <button data-id="whatsapp_log" class="call-chat"><i class="fa fa-whatsapp"></i>
                        <span>Whatsapp</span>
                    </button>
                </div>
            </div>

            <div id="call_incoming" style="width: 100%; height: 100%; background-color: #1f2e25;" class="hide">
                <div id="call-controls">
                    <div id="incoming-call" class="hide">
                        <div style="width: 100%; height: auto; text-align: center;padding-top: 50px">
                            <img id="imcoming_img" style="width: 12%;border-radius: 53px"
                                 src="{{asset('images/user.png')}}"
                                 alt=""></div>
                        <div style="width: 100%;text-align: center;">
                            <p style="padding: 30px 10px;color: white">Incoming call from </p>
                            <p style="color: white" id="incoming-number"></p>
                            <span style="color: white;padding-top: 10px;" id="timer"></span>
                        </div>
                        <div class="dial-pad hide">
                            <button class="digit-btn" value="1">1</button>
                            <button class="digit-btn" value="2">2</button>
                            <button class="digit-btn" value="3">3</button>
                            <button class="digit-btn" value="4">4</button>
                            <button class="digit-btn" value="5">5</button>
                            <button class="digit-btn" value="6">6</button>
                            <button class="digit-btn" value="7">7</button>
                            <button class="digit-btn" value="8">8</button>
                            <button class="digit-btn" value="9">9</button>
                            <button class="digit-btn" value="*">*</button>
                            <button class="digit-btn" value="0">0</button>
                            <button class="digit-btn" value="#">#</button>
                        </div>
                        <div style="text-align: center">
                            <button id="button-accept-incoming"
                                    style="margin-right: 40px;margin-top: 40px; padding: 10px 14px 10px 12px; background-color: green; border-radius: 19px;border: none;">
                                <i style="color: white; font-size: 25px;" class="fa fa-phone"></i>
                            </button>
                            <button id="button-reject-incoming"
                                    style="margin-top: 40px; padding: 10px 14px 10px 12px; background-color: red; border-radius: 19px;border: none;">
                                <i style="color: white; transform: rotate(135deg); font-size: 25px;"
                                   class="fa fa-phone"></i>
                            </button>
                            <button class="hide" id="button-hangup-incoming"
                                    style="margin-left: 40px;margin-top: 40px; padding: 10px 14px 10px 12px; background-color: red; border-radius: 19px;border: none;">
                                <i style="color: white; transform: rotate(135deg); font-size: 25px;"
                                   class="fa fa-phone"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="content">
                <div class="contact-profile" id="contact-details">
                    <img id="contact_img" src="" alt=""/>
                    <p id="contact_name"></p>
                    <div class="social-media">
                        <button id="all-calls" style="border: none; outline: none;  background-color: transparent;">All
                            Calls
                        </button>
                        <button id="button-call" data-id="number"
                                style="border: none; outline: none;  background-color: transparent;">
                            <i style="color:green; font-size: 25px;" class="fa fa-phone"></i>
                        </button>
                    </div>
                </div>
                <div class="contact-profile" id="all_calls_details">
                    <p style="padding-left: 10px; font-weight: bold;" id="contact_name">All Calls</p>
                    <div class="social-media">
                        <button id="go-back" style="border: none; outline: none;  background-color: transparent;">Go
                            Back
                        </button>
                    </div>
                </div>
                <div class="messages" id="messages" style="width: 100%;">
                    <ul class="chat_calls" id="messages_log"></ul>
                    <ul class="chat_calls" id="calls_log"></ul>
                    <ul class="chat_calls" id="whatsapp_log" style="width: 100%;"></ul>
                    <ul class="chat_calls" id="all_calls">
                        @foreach($calls as $call)
                            @php
                                if($call['direction'] == 'inbound'){
                                    $direction = 'https://erp.print247.us/icons/calls/incoming.png';
                                    if($call['status'] == 'missed'){
                                        $status = 'https://erp.print247.us/icons/calls/missed.png';
                                    }
                                }
                                else{
                                  $direction = 'https://erp.print247.us/icons/calls/outgoing.png';
                                }
                                $carbonDate = $call['time'];
                                $currentDate = time();
                                $diff = (int)floor(($currentDate - $carbonDate) / (60 * 60 * 24));
//                                dd($diff);
                                if ($diff === 0) {
                                    $formattedDate = "Today";
                                } elseif ($diff === 1) {
                                    $formattedDate = "Yesterday";
                                } elseif (in_array($diff, [2, 3, 4, 5, 6])) {
                                    $formattedDate = date("l", $carbonDate);
                                } else {
                                    $formattedDate = date("j F", $carbonDate);
                                }
                            @endphp
                            <li style="padding-bottom: 6px; padding-left: 13px">
                                <div class="wrap" style="display: flex;align-items: center">
                                    <div class="meta" style="width: 6%">
                                        <img style="width: 100%;" src="https://erp.print247.us/images/user.png" alt=""/>
                                    </div>
                                    <div class="meta">
                                        <h1 style="padding: 10px 15px 0px;" class="name">{{$call['name']}}</h1>
                                        <div style="display: flex; padding-left: 15px">
                                            <div style="padding: 14px 0px 0px 0px;width: 4%;">
                                                <img src="{{$direction}}"
                                                     style="width: 100%; border-radius: 0%;">
                                            </div>
                                            <p style="padding-left: 10px">{{$formattedDate.' '.gmdate("h:i a", $call['time'])}}</p>
                                        </div>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>

                </div>
                <div class="templates">
                    {{--                    @foreach($templates as $template)--}}
                    <span class="send-template">your order has been dispatched</span>
                    {{--                    @endforeach--}}
                </div>

                <div class="message-input">
                    <div class="wrap">
                        <form id="messageFormDiv" class="messageForm">
                            @csrf
                            <input type="hidden" name="to" value="">
                            <input type="text" id="type_message" name="body" placeholder="Write your message..."
                                   required/>
                            <a id="attach"
                               style="border: none; outline: none;  background-color: transparent;cursor: pointer">
                                <i style="font-size: 25px;transform: rotate(-90deg); margin-top: 8px"
                                   class="fa fa-paperclip"></i>
                            </a>
                            <button type="submit" id="send_message" class="submit"><i class="fa fa-paper-plane"
                                                                                      aria-hidden="true"></i></button>
                            <button type="button" id="startRecording" class="submit"><i class="fa fa-microphone"
                                                                                        aria-hidden="true"></i></button>
                        </form>
                        <div id="recorderDiv" style="display:flex;flex-direction: column; width: 100%;height: 130px;padding: 10px 15px;position: relative">
                            <div style="width: 100%;height: 50px;">
                                <audio style="width: 100%" id="audioPlayer" controls></audio>
                            </div>
                            <div style="width: 100%;height: 50px;display: flex;justify-content: space-between;padding: 30px 10px 0px">
                                <div id="deleteVoice">
                                    <i style="font-size: 20px; cursor: pointer;" class="fa fa-trash"></i>
                                </div>
                                <div id="stopRecording">
                                    <i style="font-size: 20px; cursor: pointer; color: red;" class="fa fa-microphone" aria-hidden="true"></i>
                                </div>
                                <div id="sendVoice">
                                    <i style="font-size: 20px; cursor: pointer; color: green;" class="fa fa-paper-plane" aria-hidden="true"></i>
                                </div>
                            </div>
                            <div id="voiceLoader" style="position: absolute; width: 50px; height: 50px; top: 50%; left: 50%; transform: translate(-50%, -50%);">
                                <img style="width: 100%" src="{{asset('icons/loader.gif')}}" alt="">
                            </div>
                        </div>
                    </div>
                </div>
                <div id="outgoing-call" style="background-color: #1f2e25; height: 100%;">
                </div>
            </div>
        </div>

        <!-- Modal -->
        <div class="modal fade" id="addContactModal" role="dialog">
            <div class="modal-dialog">

                <!-- Modal content-->
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" onclick="closeModal()">&times;</button>
                        <h4 class="modal-title">Add Contact</h4>
                    </div>
                    <form id="addContact">
                        @csrf
                        <input type="hidden" name="id">
                        <div class="modal-body">
                            <div style="padding:10px 0px" class="col-lg-12">
                                <label style="padding-bottom: 5px">Name</label>
                                <input type="text" name="name" class="form-control" required>
                            </div>
                            <div style="padding:10px 0px" class="col-lg-12">
                                <label style="padding-bottom: 5px">Mobile</label>
                                <input id="mobile_number" maxlength="10" oninput="formatPhoneNumber(this)" type="text"
                                       name="number[]" class="form-control" placeholder="(123) 456-7890" required>
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="submit" class="btn btn-success">Submit</button>
                            <button type="button" class="btn btn-default" data-dismiss="modal" onclick="closeModal()">
                                Close
                            </button>
                        </div>
                    </form>
                </div>

            </div>
        </div>

        <input type="hidden" name="user_role" value="{{Auth::user()->role->name}}">
        <input type="hidden" name="to_number" value="{{$twimil_app->number}}">
        <input type="hidden" name="customer_number">
        <input type="hidden" name="user_id" value="{{$twimil_app->user_id}}">
        <input type="hidden" name="onscreen" value="chat">
        <input type="hidden" name="voice_click_button" value="stop">
        <input type="hidden" name="show_template" value="stop">
        <div class="modal fade" id="myModal" role="dialog">

            <div class="modal-dialog">
                <!-- Modal content-->
                <div class="modal-content">
                    <div id="modal-loader"
                         style="width: 100px; position: absolute; left: 50%; top: 50%; transform: translate(-50%,-50%);">
                        <img style="width: 100%" src="{{asset('icons/loader.gif')}}" alt=""></div>

                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title">Send Image</h4>
                    </div>
                    <div class="modal-body">
                        <form id="imageForm" enctype="multipart/form-data" method="post">
                            @csrf
                            <input type="hidden" name="to" value="">
                            <input type="text" id="body" name="body">
                            <input type="file" id="media" name="media">
                            <input type="hidden" id="file" name="file">
                            <input type="hidden" id="file_ext" name="file_ext">

                            <div id="upload-demo-i"><img style="width: 100%;height: 300px" src=""/></div>
                            <center>
                                <button type="submit" id="uploadButton"
                                        class="submit btn btn-success" disabled>Upload
                                </button>
                            </center>
                        </form>

                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    </div>
                </div>

            </div>
        </div>

        </div>
    @stop

@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan
@section('javascript')

    <script type="text/javascript" src="{{asset('twilio/twilio.min.js')}}"></script>
    <script type="text/javascript" src="{{asset('twilio/quickstart1.js')}}"></script>
    <script src="https://js.pusher.com/7.2/pusher.min.js"></script>

    <script>
        $(document).ready(function () {
            let mediaRecorder;
            let recordedChunks = [];

            const startRecordingButton = $('#startRecording');
            const stopRecordingButton = $('#stopRecording');
            const sendVoice = $('#sendVoice');
            const audioPlayer = $('#audioPlayer')[0];
            const messageFormDiv = $('#messageFormDiv');
            const recorderDiv = $('#recorderDiv');
            const deleteVoice = $('#deleteVoice');
            const voiceLoader = $('#voiceLoader')
            voiceLoader.hide()

            startRecordingButton.on('click', async () => {
                try {
                    const stream = await navigator.mediaDevices.getUserMedia({audio: true});
                    messageFormDiv.hide();
                    recorderDiv.show();
                    stopRecordingButton.prop('disabled', false);
                    recordedChunks = [];

                    mediaRecorder = new MediaRecorder(stream);

                    mediaRecorder.ondataavailable = (event) => {
                        if (event.data.size > 0) {
                            recordedChunks.push(event.data);
                        }
                    };
                    mediaRecorder.onstop = async () => {

                        const dateFolder = dateFolderName()

                        const audioBlob = new Blob(recordedChunks, { type: 'audio/webm' });
                        const storageRef = firebase.storage().ref(`whatsapp/voice/webm/${dateFolder}`);

                        const fileName = new Date().toISOString() + '.webm';

                        const fileRef = storageRef.child(fileName);
                        await fileRef.put(audioBlob);

                        const downloadURL = await fileRef.getDownloadURL();
                        audioPlayer.src = downloadURL;
                        var clickButton = $('input[name="voice_click_button"]').val()
                        if (clickButton == 'send') {
                            sendVoice.click();
                        }else{
                            voiceLoader.hide()
                        }
                    };

                    mediaRecorder.start();
                } catch (error) {
                    toastr.error("Microphone not enable");
                    console.error('This device has no access to microphone:', error);
                }
            });
            stopRecordingButton.on('click', () => {
                voiceLoader.show()
                mediaRecorder.stop();
            });
            sendVoice.on('click', () => {
                voiceLoader.show()

                var file_src = $('#audioPlayer').attr('src');
                if (!file_src) {
                    $('input[name="voice_click_button"]').val('send')
                    mediaRecorder.stop();
                } else {
                    var user_id = $('input[name="user_id"]').val();
                    var csrf_token = "{{ csrf_token() }}";
                    var to = $('input[name="to"]').val();
                    var data = {
                        'type': 'voice',
                        'file_ext': 'ogg',
                        'file': file_src,
                        'to': to,
                        'from': user_id,
                        '_token': csrf_token
                    };
                    var time1 = formatTime();
                    $.ajax({
                        type: 'POST',
                        url: '/admin/send-whatsapp',
                        data: data,
                        success: function (response) {
                            if(!response.status) {
                                voiceLoader.hide()
                                recorderDiv.hide();
                                messageFormDiv.show();
                                toastr.error('Error in generating OGG');
                                return
                            }
                            console.log(response)
                            voiceLoader.hide()
                            recorderDiv.hide();
                            messageFormDiv.show();
                            var html = appendMessage('outbound-api', null, time1, 'audio', file_src)
                            $('#whatsapp_log').append(html);
                            scrollDiv()
                        },
                        error: function (xhr, status, error) {
                            console.log(xhr.responseText);
                        }
                    });

                }
            });
            deleteVoice.on('click', () => {
                audioPlayer.src = '';
                recorderDiv.hide();
                messageFormDiv.show();
            });

            $('#recorderDiv').hide();
            $('#type_message').on('keyup', function () {
                var screen = $('input[name="onscreen"]').val();
                if (screen == 'whatsapp') {
                    var val = $(this).val();
                    if (val != '') {
                        $('#send_message').show();
                        $('#startRecording').hide();
                    } else {
                        $('#send_message').hide();
                        $('#startRecording').show();
                    }
                }
            });
            Pusher.logToConsole = true;
            const pusher = new Pusher('c5c02d57e64395e53e03', {
                cluster: 'ap2'
            });
            const twilio = pusher.subscribe('twilio');
            twilio.bind('receive-sms', function (data) {
                var user_id = $('input[name="to_number"]').val()
                user_id = user_id.replace("+", "");
                var to = data.message.To;
                to = to.replace("+", "");
                console.log(user_id, to)
                if (user_id != to) {
                    return;
                }
                var whatsapp = data.message.is_whatsapp && data.message.is_whatsapp == 1;
                var key = data.message.From;
                var number = key.replace("+", "");
                var time = formatTime();
                var body = data.message.Body;
                var type = null;
                var file = null;
                var appendLogDiv = 'messages_log';
                var findContact = "contact" + number;
                var prependContactDiv = 'contacts'

                if (whatsapp) {
                    $('.templates').hide()
                    $('.message-input').show()
                    type = data.message.type;
                    file = data.message.file;
                    findContact = "whatsapp_contact" + number;
                    appendLogDiv = 'whatsapp_log';
                    prependContactDiv = 'whatsapp_contacts'
                }

                var contact = document.getElementById(findContact)
                if (contact) {
                    var contact_id = contact.getAttribute('data-id')
                    var open_contact = $('#button-call').attr('data-id')
                    if (open_contact == number) {
                        // $.getJSON(`/admin/sms/update-count/${contact_id}`);
                        var html = appendMessage('inbound', body, time, type, file)
                        $(`#${appendLogDiv}`).append(html);

                    } else {
                        var li = $(`#${findContact}`)
                        var count = li.attr('data-count')
                        count = parseInt(count) + 1;
                        var countDiv = li.find('.wrap .count')
                        var imgDivd = li.find('.wrap .contact_img_div').length
                        var right_left = imgDivd ? "-51px" : "0";
                        if (countDiv.length == 0) {
                            li.find('.wrap').append('<div class="count" style="width: 25px;position: absolute;top: 6px;right:' + right_left + '"> <span style="width: auto;height: auto;padding: 2px 4px;background-color: hsl(145.44deg 63.2% 49.02%)">' + count + '</span></div>')
                        } else {
                            countDiv.find('span').html(count)
                        }
                        li.attr('data-count', count)
                        li.prependTo(`#${prependContactDiv} #contact_ul`)
                    }
                } else {
                    var html = '<li class="contact" id="' + findContact + '" data-name="' + number + '" data-number="' + number + '">' +
                        '           <div class="wrap">' +
                        '               <span class="contact-status online"></span>' +
                        '               <img src="https://erp.print247.us/images/user.png" alt=""/>' +
                        '               <div class="meta">' +
                        '                   <p class="name">' + key + '</p>' +
                        '                   <p class="preview"></p>' +
                        '               </div>' +
                        '               <div style="width: 25px;position: absolute;top: 0;right: 0;">' +
                        '                   <img class="add_contact" style="width: 100%;" src="https://erp.print247.us/images/add-contact.png" alt=""> ' +
                        '               </div>' +
                        '           </div>' +
                        '       </li>';
                    $(`#${prependContactDiv} #contact_ul`).prepend(html)
                }

                scrollDiv()
            });

            $('#calls_log').hide();
            $('.content').hide();
            $(document).on('click', '.contact', function () {
                // $('input[name="onscreen"]').val('chat');
                var user_id = $('input[name="user_id"]').val();
                $(this).find('.wrap .count').remove()
                var number = $(this).attr('data-number');
                var name = $(this).attr('data-name');
                var img = $(this).find('.wrap img').attr('src')

                $('input[name="customer_number"]').val(number)
                $('#contact_img').attr('src', img)
                $('#contact_name').text(name + ' (' + number + ')')
                $('#button-call').attr('data-id', number)
                $('input[name="to"]').val(number)

                getTwilioClient(number, user_id)
                showSendButton()
                // $('.main_active').click();

            })

            $('.call-chat').click(function () {
                $('.call-chat').removeClass('bactive')
                $(this).addClass('bactive')
                var id = $(this).attr('data-id')
                $('.message-input').show()
                $('.chat_calls').hide();
                var previous_screen = $('input[name="onscreen"]').val()
                if (id == 'whatsapp_log') {
                    if (previous_screen != 'whatsapp') {
                        var customer_number = $('input[name="customer_number"]').val()
                        var contact_id = `whatsapp_contact${customer_number}`
                        var contact = document.getElementById(contact_id)
                        $('input[name="onscreen"]').val('whatsapp')
                        if(contact){
                            contact.click();
                        }
                    }
                    $('#contacts').hide()
                    $('#whatsapp_contacts').show()
                    $('input[name="onscreen"]').val('whatsapp');
                    $('.messages').css('background-image', 'url("https://erp.print247.us/whatsapp_background.png")');
                    $('.submit').css('background-color', 'green');
                    $('#button-call').hide();
                    $('#attach').show();
                    $('#whatsapp_log').show()
                    showTemplate()
                } else {
                    $('#whatsapp_contacts').hide()
                    $('#contacts').show()
                    $('.messages').css('background-image', '');
                    $('.submit').css('background-color', '');
                    $('#attach').hide()
                    $('#button-call').show();
                    if (id == 'calls_log') {
                        $('input[name="onscreen"]').val('calls');
                        $('.message-input').hide()
                        $('#calls_log').show()
                    } else {
                        $('input[name="onscreen"]').val('chat');
                        $('#messages_log').show()
                    }
                    if (previous_screen == 'whatsapp') {
                        var customer_number = $('input[name="customer_number"]').val()
                        var contact_id = `contact${customer_number}`
                        var contact = document.getElementById(contact_id)
                        if(contact){
                            contact.click();
                        }
                    }
                }
            })

            $('.messageForm').submit(function (e) {
                e.preventDefault();
                var screen = $('input[name="onscreen"]').val();
                var from = $('input[name="user_id"]').val();
                var time = formatTime();
                var input = $(this).find('input[name="body"]');
                var html = appendMessage('outbound-api', input.val(), time)
                var formData = $(this).serialize();
                if (screen == 'whatsapp') {
                    $('#whatsapp_log').append(html);
                    var url = '/admin/send-whatsapp?from=' + from;
                } else {
                    $('#messages_log').append(html);
                    var url = '/admin/send-message?from=' + from
                }
                $.ajax({
                    type: 'POST',
                    url: url,
                    data: formData,
                    success: function (response) {
                        scrollDiv();
                    },
                    error: function (xhr, status, error) {
                        console.log(xhr.responseText);
                    }
                });
                input.val('');
            })

            $('#customSearch').on('keyup change', function () {
                $('.custom_li').remove()
                var screen = $('input[name="onscreen"]').val();
                if (screen == 'whatsapp') {
                    var contactUl = 'whatsapp_contacts'
                } else {
                    var contactUl = 'contacts'
                }
                var searchText = $(this).val().toLowerCase();
                var items = $(`#${contactUl} #contact_ul li .meta .name`);
                var visibleItemCount = 0;

                items.each(function () {
                    var itemText = $(this).text().toLowerCase();
                    var isVisible = itemText.includes(searchText);
                    $(this).parent().parent().parent().toggle(isVisible);

                    if ($(this).parent().parent().parent().is(':visible')) {
                        visibleItemCount++;
                    }
                });
                if (visibleItemCount == 0) {
                    var a = checkIntegerType(searchText)
                    var number = searchText
                    if (a) {
                        console.log(searchText)
                        var html = '<li style="width: 84%;" class="contact custom_li" id="contact' + number + '" data-id="" data-name="' + number + '"  data-number="' + number + '" data-first_number="number_style">' +
                            '           <div class="wrap">' +
                            '               <img src="https://erp.print247.us/images/user.png" alt=""/>' +
                            '               <div class="meta">' +
                            '                   <p class="name">' + number + '</p>' +
                            '                   <p class="preview"></p>' +
                            '               </div>' +
                            '               <div style="width: 25px;position: absolute;top: 0;right: -51px;">' +
                            '                   <img class="add_contact" style="width: 100%;" src="https://erp.print247.us/images/add-contact.png" alt="">' +
                            '               </div>' +
                            '           </div>' +
                            '       </li>';
                        $(`#${contactUl} #contact_ul`).prepend(html)
                    }
                }

            });

            $(document).on('click', '.add_contact', function () {
                var li = $(this).parent().parent().parent()
                var number = li.attr('data-number')
                if (!li.hasClass('custom_li')) {
                    // var first_number = li.data('first_number')
                    var name = li.attr('data-name')
                    // var all_numbers = li.data('all_numbers');
                    // var all_numbers1 = [...all_numbers];
                    // if (all_numbers.length > 1) {
                    //     all_numbers.shift()
                    //     var html = '';
                    //     all_numbers.forEach(function (val) {
                    //         html += '<div style="padding:10px 3% 10px 0px; display: flex; justify-content: space-between;align-items: center;"class="col-lg-12">' +
                    //             '           <input maxlength="10" oninput="formatPhoneNumber(this)" style="width: 91%;" type="text" name="number[]" class="form-control" placeholder="(123) 456-7890" value="' + val + '">' +
                    //             '           <button type="button" class="remove_number_input" style="width: 4%; height: 20px; background-color: red; color: white; border-radius: 10px; border: none; padding: 3px;"> - </button>' +
                    //             '       </div>';
                    //     })
                    //     $('#other_numbers').append(html);
                    // }
                    // li.data('all_numbers', all_numbers1);
                    if (name == number) {
                        name = '';
                    }
                    var id = li.attr('data-id')
                    $('input[name="name"]').val(name)
                    $('input[name="id"]').val(id)
                    // $('#mobile_number').val(first_number)
                } else {
                    // var first_number = formatPhoneNumber(number)
                }
                $('#mobile_number').val(number)
                $('#addContactModal').modal('show')
            })

            $('#add_number_input').click(function () {
                var html = '<div style="padding:10px 3% 10px 0px; display: flex; justify-content: space-between;align-items: center;"class="col-lg-12">' +
                    '           <input maxlength="10" oninput="formatPhoneNumber(this)" style="width: 91%;" type="text" name="number[]" class="form-control" placeholder="(123) 456-7890">' +
                    '           <button type="button" class="remove_number_input" style="width: 4%; height: 20px; background-color: red; color: white; border-radius: 10px; border: none; padding: 3px;"> - </button>' +
                    '       </div>';
                $('#other_numbers').append(html);
            })

            $(document).on('click', '.remove_number_input', function () {
                $(this).parent().remove()
            })

            $('#addContact').submit(function (e) {
                e.preventDefault();
                var formData = $(this).serialize()
                var user_id = $('input[name="user_id"]').val();
                $.ajax({
                    type: 'POST',
                    url: '/admin/add-twilio-contact?user_id=' + user_id,
                    data: formData,
                    success: function (response) {
                        var number = response.number;
                        var name = response.name;
                        var li = $('#contact' + number)
                        var li_name = li.find('.wrap .meta .name')
                        li_name.html(name)
                        li.attr('data-name', name)
                        li.attr('data-number', number)
                        // li.attr('data-first_number',number1)
                        // li.attr('data-all_numbers',all_numbers)
                        $('#addContactModal').modal('hide')
                        closeModal()
                        location.reload();
                    },
                    error: function (xhr, status, error) {
                        console.log(xhr.responseText);
                    }
                });
            })
            $('#all_calls').hide()
            $('#all_calls_details').hide()
            $(document).on('click', '#all-calls', function () {
                $('.chat_calls').hide()
                $('#all_calls').show()
                $('#contact-details').hide()
                $('#all_calls_details').show()

            })
            $(document).on('click', '#go-back', function () {
                manageScreens()
            })
            $('#whatsapp_contacts').hide()
            $('#attach').click(function () {
                $('#myModal').modal('show');
            })
            $('#media').change(function () {
                fileCount = this.files.length;
                var url = '';
                if (fileCount) {
                    url = URL.createObjectURL(event.target.files[0]);
                }
                $('#upload-demo-i img').attr('src', url)
                $('#modal-loader').show()
                sendImage()
            })
            $('#modal-loader').hide()

            $('#imageForm').submit(function (e) {
                var body = $('#body').val();
                var file = $('#file').val();
                var time = formatTime();
                var html = appendMessage('outbound-api', body, time, 'media', file)
                $('#whatsapp_log').append(html);
                scrollDiv()
                e.preventDefault();
                var user_id = $('input[name="user_id"]').val();
                var data = $(this).serialize();
                data = data + '&from=' + user_id
                $.ajax({
                    type: 'POST',
                    url: '/admin/send-whatsapp',
                    data: data,
                    success: function (response) {
                        $('#myModal').modal('hide');
                        console.log(response)
                    },
                    error: function (xhr, status, error) {

                        console.log(xhr.responseText);
                    }
                });
            })
            $('body').on('click','.msg-action-type',function (){
                let action = $(this).data('action');
                if(action == 'reply'){

                }
            })
            $('.send-template').click(function () {
                if($(this).hasClass('sent')){
                    if (confirm(`You have already sent this message.\nDo you want to send it again`) !== true) {
                        return;
                    }
                }
                $('.send-template').removeClass('sent')
                $(this).addClass('sent')
                var template_text = $(this).text();
                var formatedTime = formatTime();
                var user_id = $('input[name="user_id"]').val();
                var customer_numer = $('input[name="customer_number"]').val();
                var csrf_token = "{{ csrf_token() }}";
                var data = {
                    'body': template_text,
                    'to': customer_numer,
                    'from': user_id,
                    '_token': csrf_token
                };
                $.ajax({
                    type: 'POST',
                    url: '/admin/send-whatsapp',
                    data: data,
                    success: function (response) {
                        var html = appendMessage('outbound-api', template_text, formatedTime, 'text')
                        $('#whatsapp_log').append(html);
                        scrollDiv()
                    },
                    error: function (xhr, status, error) {

                        console.log(xhr.responseText);
                    }
                });

            })
        })

        function dateFolderName(){
            const date = new Date();
            const year = date.getFullYear();
            const monthNames = [
                "January", "February", "March", "April", "May", "June",
                "July", "August", "September", "October", "November", "December"
            ];
            const currentMonth = date.getMonth(); // Returns a number from 0 to 11
            const month = monthNames[currentMonth];
            const day = date.getDate();
            return `${year}/${month}/${day}`;
        }


        function reset_content() {
            $('.content').hide();
            $('#type_message').val('')

        }

        function showSendButton() {
            var screen = $('input[name="onscreen"]').val();
            console.log(screen, 'here it is')
            if (screen == 'whatsapp') {
                $('#send_message').hide();
                $('#startRecording').show();
            } else {
                $('#startRecording').hide();
                $('#send_message').show();
            }
        }

        function manageScreens() {
            $('.chat_calls').hide()
            $('.content').show()

            $('.messages').css('background-image', '');
            $('.submit').css('background-color', '');
            $('#attach').hide();


            $('#button-call').show();
            $('.message-input').show()
            $('#all_calls').hide()

            var screen = $('input[name="onscreen"]').val();
            if (screen == 'chat') {
                $('#messages_log').show()
            } else if (screen == 'calls') {
                $('.message-input').hide()

                $('#calls_log').show()
            } else if (screen == 'whatsapp') {
                $('#all-calls').hide()
                $('.messages').css('background-image', 'url("https://erp.print247.us/whatsapp_background.png")');
                $('.submit').css('background-color', 'green');
                $('#button-call').hide();
                $('#attach').show();

                $('#whatsapp_log').show()

            }

            // $('#all_calls').show()
            $('#all_calls_details').hide()
            $('#contact-details').show()

        }

        function closeModal() {
            $('#other_numbers').empty()
        }

        function formatTime(date = null) {
            if (!date) {
                date = new Date();
            } else {
                date = new Date(date);
            }
            date.setHours(date.getHours() - 12);
            var hours = date.getHours();
            var minutes = date.getMinutes();
            var period = hours >= 12 ? 'pm' : 'am';
            hours = hours % 12;
            hours = hours ? hours : 12;
            minutes = minutes < 10 ? '0' + minutes : minutes;
            return hours + ':' + minutes + ' ' + period;
        }

        function changeTimeFormat(unixTimestamp) {
            const date = new Date(unixTimestamp * 1000);
            return date.toLocaleTimeString([], {hour: '2-digit', minute: '2-digit'});
        }

        function checkIntegerType(value) {
            var parsedValue = parseInt(value);

            if (!isNaN(parsedValue)) {
                return true
            } else {
                return false
            }
        }

        function formatPhoneNumber(number) {
            number = number.toString().includes("+") ? number.replace("+", "") : number;
            number = number.toString()
            if (number.length < 10) {
                return number;
            } else {
                if (number.length > 10) {
                    number = number.substr(-10);
                }
                return "(" + number.substring(0, 3) + ") " + number.substring(3, 6) + "-" + number.substring(6);
            }
        }

        function scrollDiv() {
            var myDiv = $('#messages');
            myDiv.scrollTop(myDiv[0].scrollHeight);

            const callsLog = document.getElementById("calls_log");
            callsLog.scrollHeight;
        }

        function getTwilioClient(number, user_id) {
            // alert(number);
            $('#messages_log').empty();
            $('#whatsapp_log').empty();
            $('#calls_log').empty();
            var msg_html = '<li style="text-align: center"><span>No Messages Here</span></li>';
            var call_html = '<li style="text-align: center"><span>No Calls Here</span></li>';
            var whatsapp_msg_html = '<li style="text-align: center"><span>No Whatsapp Message Here</span></li>';
            var url = '/admin/get-twilio-client/' + number + '?screen=chat&caller_id=' + user_id;
            var screen = $('input[name="onscreen"]').val();
            if (screen == 'whatsapp') {
                url = '/admin/get-twilio-client/' + number + '?screen=whatsapp&caller_id=' + user_id;
            }
            $.ajax({
                url: url,
                type: 'GET',
                dataType: 'json',
                success: function (response) {
                    if (response.status && response.status == 'error') {
                        toastr.error("Select Sale Executive first");
                        return;
                    }
                    if (response.messages) {
                        const messages = Object.entries(response.messages)
                        if (messages.length) {
                            msg_html = '';
                            messages.forEach(function (days) {
                                msg_html += '<li style="text-align: center"><span>' + days[0] + '</span></li>';
                                days[1].forEach(function (msg) {
                                    var time = formatTime(msg.dateSent * 1000);
                                    var html = appendMessage(msg.direction, msg.body, time)
                                    msg_html += html;
                                })
                            });
                        }
                    }

                    if (response.calls) {
                        const calls = Object.entries(response.calls)
                        if (calls.length) {
                            call_html = '';
                            calls.forEach(function (days) {
                                call_html += '<li style="text-align: center"><span>' + days[0] + '</span></li>';
                                days[1].forEach(function (cls) {
                                    var call_type = 'Outgoing Call';
                                    var li_class = 'replies'
                                    var width = 'left';
                                    if (cls.direction == 'inbound') {
                                        call_type = 'Incoming Call';
                                        li_class = 'sent'
                                        width = 'right';
                                    }
                                    call_html += '<li class="' + li_class + '"><img src="https://emilcarlsson.se/assets/mikeross.png" alt=""/><p style="position:relative;">' + call_type + '<span style="position: absolute;' + width + ': -68px;bottom: 9px;width: 65px; color: #32465a">' + formatTime(cls.time * 1000) + '</span></p></li>'
                                })
                            });
                        }
                    }
                    if (response.whatsapp) {
                        const messages = Object.entries(response.whatsapp)
                        if (messages.length) {
                            whatsapp_msg_html = '';
                            messages.forEach(function (days) {
                                whatsapp_msg_html += '<li style="text-align: center"><span>' + days[0] + '</span></li>';
                                days[1].forEach(function (msg) {
                                    var time = formatTime(msg.dateSent * 1000);
                                    var html = appendMessage(msg.direction, msg.body, time, msg.type, msg.file)
                                    whatsapp_msg_html += html;
                                })
                            });
                        }
                    }

                    $('#messages_log').append(msg_html);
                    $('#whatsapp_log').append(whatsapp_msg_html);
                    $('#calls_log').append(call_html);
                    manageScreens()

                    $('input[name="show_template"]').val(response.show_template)
                    showTemplate()

                    scrollDiv()
                },
                error: function (xhr, status, error) {
                    $('#messages_log').append(msg_html);
                    $('#calls_log').append(call_html);
                    $('#all_calls').hide()
                }
            });
        }

        function showTemplate(){
            var status = $('input[name="show_template"]').val()
            if(status){
                $('.message-input').hide()
                $('.templates').show()
            }else{
                $('.templates').hide()
            }
        }

        function appendMessage(direction, body, time, type = null, file = null) {
            let li_class = 'replies';
            let width = 'left';
            // let drop_down = '-77px';
            if (direction == 'inbound') {
                li_class = 'sent'
                width = 'right';
            }
            var html = '<li class="' + li_class + '"><img src="http://emilcarlsson.se/assets/mikeross.png" alt=""/>';

            if (!type || type == 'text') {

                html += '<p style="position:relative;">' + body;

            } else {

                // drop_down = '-70px';
                if (type == 'audio') {

                    // drop_down = '-63px';
                    html += '<p style="position:relative;">' +
                        '       <audio src="' + file + '" style="width: 270px;height: 60px;border-radius: initial;margin: auto;" controls="false"></audio>';
                } else {
                    if (body) {
                        html += '<p style="position:relative;padding-bottom:20px;">' +
                            '       <img src="' + file + '" style="width: 150px;height: 200px;border-radius: initial;padding: -47px;margin: auto;"/>' +
                            '       <span style="position:absolute;bottom:0;left:15px;">' + body + '</span>';
                    } else {
                        html += '<p style="position:relative;">' +
                            '       <img src="' + file + '" style="width: 150px;height: 200px;border-radius: initial;padding: -47px;margin: auto;"/>';
                    }
                }
            }

            html +='<span style="position: absolute;' + width + ': -68px;bottom: 9px;width: 65px; color: #32465a">' + time + '</span>' +
                // '<span class="dropdown pull-right">' +
                // '   <span class="dropdown-toggle" data-toggle="dropdown" style="position: absolute; right: '+drop_down+';width: 65px; cursor: pointer;">' +
                // '       <i class="fa fa-ellipsis-v"></i>' +
                // '   </span>' +
                // '   <span class="dropdown-menu msg-action">' +
                // '       <span data-action="reply" class="msg-action-type">Reply</span>' +
                // '       <span data-action="forward" class="msg-action-type">Forward</span>' +
                // '   </span>' +
                // '</span>' +
                '</p></li>';
            return html;
        }
    </script>
    <script>

        function sendImage() {
            var file = document.getElementById("media").files[0];
            var name = file.name.replace(/\.[^/.]+$/, "");
            var file_name = name + '-' + Date.now();
            var ext = file.name.split('.').pop()
            var dateFolder = dateFolderName()
            $('#file_ext').val(ext);
            var storage = firebase.storage().ref(`whatsapp/${ext}/${file_name}`);
            var upload = storage.put(file);
            upload.on(
                "state_changed",
                function complete() {
                    var storage = firebase.storage().ref(`whatsapp/media/${ext}/${dateFolder}/${file_name}`);
                    storage
                        .getDownloadURL()
                        .then(function (url) {
                            console.log("ok", url)
                            $('#file').val(url);
                            $('#uploadButton').attr('disabled', false);
                            $('#modal-loader').hide()

                        })
                })
        }
    </script>
@stop
