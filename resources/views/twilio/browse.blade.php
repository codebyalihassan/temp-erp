@extends('voyager::master')
@php  $landing=new App\TwilioCall(); @endphp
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
                animation: spin1 2s linear infinite;
                margin: 300px 615px;
            }

            @keyframes spin1 {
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

            .msg-action {
                min-width: 65px;
                text-align: center
            }

            .msg-action span {
                display: block;
                padding: 0px 10px;
                color: black;
                cursor: pointer;
            }

            .msg-action span:hover {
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

            .contact-active {
                background: #32465a;
            }

            #loadingOverlay {
                display: none;
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background-color: rgba(0, 0, 0, 0.5);
                z-index: 9999;
            }

            .spinner {
                position: absolute;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                border: 4px solid #f3f3f3;
                border-top: 4px solid #3498db;
                border-radius: 50%;
                width: 50px;
                height: 50px;
                animation: spin 1s linear infinite;
            }

            @keyframes spin {
                0% {
                    transform: rotate(0deg);
                }
                100% {
                    transform: rotate(360deg);
                }
            }


        </style>

    @stop
    @section('page_header')
    @stop

    @section('content')
        <div id="loadingOverlay">
            <div class="spinner"></div>
        </div>
        @if(Auth::user()->hasRole('admin'))
            <a href="/admin/twilio-calls" class="btn btn-primary">Change User</a>
        @endif
        <button id="reload" class="btn btn-primary">Reload</button>
        <div id="frame" style="overflow: hidden">
            <div id="sidepanel">
                <div id="profile">
                    <div class="wrap">
                        <img id="profile-img" src="{{asset('storage/'.Auth::user()->avatar)}}" class="online" alt=""
                             style="margin-right: 7px"/>
                        <h3>{{substr(@$twimil_app->name, 0, 9)}}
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
                                        $last_message = '';
                                        $last_direction = '';
                                        $count = 0;
                                    }
                                    $contact_id = "contact$number";
                                    ?>
                                @include('twilio.contact-listing')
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
                                        $last_message = '';
                                        $last_direction = '';
                                        $count = 0;
                                    }
                                    $contact_id = "whatsapp_contact$number";
                                    ?>
                                @include('twilio.contact-listing')
                            @endforeach
                        @endforeach
                    </ul>
                </div>
                <div id="bottom-bar">
                    <button data-id="messages_log" class="call-chat bactive main_active"><i class="fa fa-message"></i>
                        <span>SMS</span>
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
                            <p style="padding: 30px 10px;color: white"><span id="incoming-number"></span></p>
                            {{--                            <p style="color: white" id="incoming-number"></p>--}}
                            <span style="color: white;padding-top: 10px;" id="timer"></span>
                            <p id="reconnectingIncoming"
                               style="padding: 10px 10px 10px 10px;color: white; display: none;">Reconnecting...</p>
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
                            <button id="button-reject-incoming"`
                                    style="margin-top: 40px; padding: 10px 14px 10px 12px; background-color: red; border-radius: 19px;border: none;">
                                <i style="color: white; transform: rotate(135deg); font-size: 25px;"
                                   class="fa fa-phone"></i>
                            </button>
                            <button class="hide" id="button-hangup-incoming"
                                    style="margin-left: 40px;margin-top: 40px; padding: 10px 14px 10px 12px; background-color: red; border-radius: 19px;border: none;">
                                <i style="color: white; transform: rotate(135deg); font-size: 25px;"
                                   class="fa fa-phone"></i>
                            </button>
                            <button id="button-forward" class=""
                                    style="margin-top: 160px;padding: 10px 14px 10px 12px;background-color: green;border-radius: 19px;
                                               border: none">Dont Use This Button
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
                        <button id="all-calls-button"
                                style="border: none; outline: none;  background-color: transparent;">All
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
                                if($call->direction == 'inbound'){
                                    $direction = 'https://erp.print247.us/icons/calls/incoming.png';
                                    if($call->status == 'missed'){
                                        $status = 'https://erp.print247.us/icons/calls/missed.png';
                                    }
                                }
                                else{
                                  $direction = 'https://erp.print247.us/icons/calls/outgoing.png';
                                }
                                $carbonDate = $call->time;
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
                                        <h1 style="padding: 10px 15px 0px;" class="name">{{$call->name}}</h1>
                                        <div style="display: flex; padding-left: 15px">
                                            <div style="padding: 14px 0px 0px 0px;width: 4%;">
                                                <img src="{{$direction}}"
                                                     style="width: 100%; border-radius: 0%;">
                                            </div>
                                            <p style="padding-left: 10px">{{$formattedDate.' '.date("h:i a", $call->time)}}</p>
                                        </div>
                                    </div>
                                    @if($call->recording)
                                        <div class="meta">
                                            <audio class="audio-player" src="{{$call->recording}}" controls onplay="handlePlay(this)"></audio>
                                        </div>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>

                </div>
                <div class="templates">
                    @foreach($templates as $template)
                        <span class="send-template">{{$template}}</span>
                    @endforeach
                </div>

                <div class="message-input">
                    <div class="wrap">
                        <form id="messageFormDiv" class="messageForm">
                            @csrf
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
                        <div id="recorderDiv"
                             style="display:flex;flex-direction: column; width: 100%;height: 130px;padding: 10px 15px;position: relative">
                            <div style="width: 100%;height: 50px;">
                                <audio style="width: 100%" id="audioPlayer" controls></audio>
                            </div>
                            <div
                                style="width: 100%;height: 50px;display: flex;justify-content: space-between;padding: 30px 10px 0px">
                                <div id="deleteVoice">
                                    <i style="font-size: 20px; cursor: pointer;" class="fa fa-trash"></i>
                                </div>
                                <div id="stopRecording">
                                    <i style="font-size: 20px; cursor: pointer; color: red;" class="fa fa-microphone"
                                       aria-hidden="true"></i>
                                </div>
                                <div id="sendVoice">
                                    <i style="font-size: 20px; cursor: pointer; color: green;" class="fa fa-paper-plane"
                                       aria-hidden="true"></i>
                                </div>
                            </div>
                            <div id="voiceLoader"
                                 style="position: absolute; width: 50px; height: 50px; top: 50%; left: 50%; transform: translate(-50%, -50%);">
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
                                       name="number" class="form-control" required>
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
        <input type="hidden" name="my_number" value="{{$twimil_app->number}}">
        <input type="hidden" name="customer_number">
        <input type="hidden" name="user_id" value="{{$twimil_app->user_id}}">
        <input type="hidden" name="onscreen" value="chat">
        <input type="hidden" name="voice_click_button" value="stop">
        <input type="hidden" name="show_template" value="stop">
        <input type="hidden" name="default-user" value="{{asset('images/user.png')}}">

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
    <script type="text/javascript" src="{{asset('twilio/quickstart.js')}}"></script>
    <script type="text/javascript" src="{{asset('twilio/custom.js')}}"></script>
@stop
