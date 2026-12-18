<!DOCTYPE html>
<html lang="{{ config('app.locale') }}" dir="{{ __('voyager::generic.is_rtl') == 'true' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="robots" content="none" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
    <meta name="description" content="admin login">
    <title>@yield('title', 'Admin - '.Voyager::setting("admin.title"))</title>
    <link rel="stylesheet" href="{{ voyager_asset('css/app.css') }}">
    @if (__('voyager::generic.is_rtl') == 'true')
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-rtl/3.4.0/css/bootstrap-rtl.css">
        <link rel="stylesheet" href="{{ voyager_asset('css/rtl.css') }}">
    @endif
    <style>
        body {
            background-image:url('{{ asset('images/login_page.jpg') }}');
            {{--background-image:url('{{ asset('images/bg_vid.mp4') }}');--}}
            {{--background-color: {{ Voyager::setting("admin.bg_color", "#FFFFFF" ) }};--}}
        }
        body.login .login-sidebar {
            border-top:5px solid {{ config('voyager.primary_color','#22A7F0') }};
        }
        @media (max-width: 767px) {
            body.login .login-sidebar {
                border-top:0px !important;
                border-left:5px solid {{ config('voyager.primary_color','#22A7F0') }};
            }
        }
        body.login .form-group-default.focused{
            border-color:{{ config('voyager.primary_color','#22A7F0') }};
        }
        .login-button, .bar:before, .bar:after{
            background:{{ config('voyager.primary_color','#22A7F0') }};
        }
        .remember-me-text{
            padding:0 5px;
        }
        body.login .login-sidebarr {
            min-height: 100vh;
            position: relative;
            border-radius: 5px;
            z-index: 2;
            padding: 0;
            -webkit-box-pack: center;
            justify-content: center;
            border-top: 5px solid #22a7f0;
        }
        {{--#bgVideo {--}}
        {{--    position: fixed;--}}
        {{--    right: 0;--}}
        {{--    bottom: 0;--}}
        {{--    min-width: 100%;--}}
        {{--    min-height: 100%;--}}
        {{--    width: auto;--}}
        {{--    height: auto;--}}
        {{--    /*z-index: -100;*/--}}
        {{--    background: url('{{ asset('images/fallback_image.jpg') }}') no-repeat;--}}
        {{--    background-size: cover;--}}
        {{--}--}}

    </style>

    @yield('pre_css')
    <link href="https://fonts.googleapis.com/css?family=Open+Sans:300,400,700" rel="stylesheet">
</head>
<body class="login">

{{--@dd('as')--}}
<div class="container-fluid">
    <div class="row">
        <div class="animated"></div>
{{--        <div class="hidden-xs col-sm-7 col-md-9">--}}
        <div class="">
            <div class="clearfix">
                <div class="col-sm-12 col-md-10 col-md-offset-2">
{{--                    <div class="logo-title-container">--}}
{{--                        <?php $admin_logo_img = Voyager::setting('admin.icon_image', ''); ?>--}}
{{--                        @if($admin_logo_img == '')--}}
{{--                            <img class="img-responsive pull-left flip logo hidden-xs animated fadeIn" src="{{ asset('images/login_page.jpg') }}" alt="Logo Icon">--}}
{{--                        @else--}}
{{--                            <img class="img-responsive pull-left flip logo hidden-xs animated fadeIn" src="{{ asset('images/login_page.jpg') }}" alt="Logo Icon">--}}
{{--                        @endif--}}
{{--                        <div class="copy animated fadeIn">--}}
{{--                            <h1>{{ Voyager::setting('admin.title', 'Voyager') }}</h1>--}}
{{--                            <p>{{ Voyager::setting('admin.description', __('voyager::login.welcome')) }}</p>--}}
{{--                        </div>--}}
{{--                    </div> <!-- .logo-title-container -->--}}
                </div>
            </div>
        </div>

{{--        <div class="col-xs-12 col-sm-5 col-md-3 login-sidebarr">--}}
        <div class="">

           @yield('content')

        </div> <!-- .login-sidebar -->
    </div> <!-- .row -->
</div> <!-- .container-fluid -->
@yield('post_js')
</body>
</html>
