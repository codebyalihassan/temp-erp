<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>Whatsapp</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.0.10/css/all.css">
    <link rel="stylesheet" href="{{asset('twilio/style.css')}}">
    <style>
        .adjust_navbar {
            height: 100vh !important;
            overflow: hidden;
        }

        .bottom_chat2 {
            overflow: scroll;
            height: 90vh;
        }
    </style>
</head>
<body>
<div class="container-fluid" id="main-container">
    <div class="row h-100 justify-content-center">
        <div class="col-12 p-0 adjust_navbar" id="message-area">
            <div class="w-100 h-100 overlay d-none"></div>
            <div class="row d-flex flex-row align-items-center p-2 m-0 w-100" id="navbar">
                <div class="d-block d-sm-none">
                    <i class="fas fa-arrow-left p-2 mr-2 text-white" style="font-size: 1.5rem; cursor: pointer;"></i>
                </div>
                <a><img src="{{asset('twilio/print247-logo.jpg')}}" alt="Profile Photo"
                        class="img-fluid rounded-circle mr-2" style="height:50px;" id="pic"></a>
                <div class="d-flex flex-column">
                    <div class="text-white font-weight-bold" id="name">{{$user}}</div>
                </div>
                <div class="d-flex flex-row align-items-center ml-auto">
                    <div class="nav-item dropdown ml-auto">
                        <a class="nav-link dropdown-toggle" data-toggle="dropdown" href="#" role="button"
                           aria-haspopup="true" aria-expanded="false"><i class="fas fa-ellipsis-v text-white"></i></a>
                        <div class="dropdown-menu dropdown-menu-right" x-placement="bottom-end"
                             style="position: absolute; transform: translate3d(-122px, 40px, 0px); top: 0px; left: 0px; will-change: transform;">
                            <a class="dropdown-item" href="{{route('recording-logs','all')}}">All</a>
                            @foreach($sale_reps as $sale_rep)
                                <a class="dropdown-item"
                                   href="{{route('recording-logs',$sale_rep->id)}}">{{$sale_rep->name}}</a>
                            @endforeach
                        </div>
                    </div>

                </div>
            </div>
            <div class="d-flex flex-column bottom_chat2" id="messages">
                @forelse($call_logs as $key=> $call)
                    <div id="call{{$call->id}}"
                         class="align-self-start p-1 my-1 mx-3 rounded bg-white shadow-sm message-item"
                         style="background-color: red">
                        <div class="d-flex flex-row">
                                <?php
                                if (request('call_id') == $call->id) {
                                    $style = "background-color: #58cfc4;";
                                } else {
                                    $style = '';
                                }
                                ?>
                            <div class="body m-1 mr-2" style="width: 100%;{{$style}}">
                                Sale Representative: {{@$call->user}}<br>
                                Customer: {{@$call->customer}}<br>
                                Time: {{date('H:i:s', $call->time)}}<br>
                                Duration: {{gmdate('H:i:s', $call->duration)}}<br>
                                <audio class="audio-player" id="audio{{$call->duration}}" onplay="handlePlay(this)"
                                       style="width: 100%" controls>
                                    <source
                                        src="{{$call->recording}}" type="audio/mpeg">
                                </audio>
                            </div>
                        </div>
                    </div>
                @empty
                    <h3 style="text-align: center; color: white;margin-top: 40px">No recording Found</h3>
                @endforelse
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.3.1.slim.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.14.0/umd/popper.min.js"></script>
<script>
    window.onload = function () {
        const url = new URL(window.location.href);
        const searchParams = url.searchParams;
        const call_id = searchParams.get('call_id');
        if (call_id) {
            const element = document.getElementById("call" + call_id)
            if (element) {
                element.scrollIntoView({behavior: 'smooth'});
            }
        }
    }
    const allAudioTags = document.querySelectorAll(".audio-player");
    const handlePlay = (audio) => {
        console.log(audio);
        allAudioTags.forEach(function (audioTag) {
            if (audioTag !== audio) {
                audioTag.pause()
            }
        })
    }
</script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.1.0/js/bootstrap.min.js"></script>
</body>
</html>
