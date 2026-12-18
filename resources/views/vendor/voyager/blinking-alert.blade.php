@php
$left = isset($left) ? $left."%" : "40%";
@endphp

<style>
    body {
        font-family: Arial, sans-serif;
        margin: 0;
        padding: 0;
    }


    .alert-container {
        width: 220px;
        margin: 50px auto;
        position: fixed;
        left: {{$left}};
        top: 1%;
        z-index: 22222;
        transform: translate(-50%,-1%);
    }

    .alert {
        padding: 20px;
        background-color: {{$color}};
        color: #fff;
        border-radius: 8px;
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.3);
        animation: blink 0.5s infinite alternate;
    }

    .alert h4 {
        margin-top: 0;
    }

    @keyframes blink {
        0% {
            opacity: 1;
        }
        70% {
            opacity: 1;
        }
        100% {
            opacity: 0;
        }
    }
</style>
<div class="alert-container">
    <div class="alert">
        <h4>{{$title}}</h4>
        <p>{{$message}}</p>
    </div>
</div>
