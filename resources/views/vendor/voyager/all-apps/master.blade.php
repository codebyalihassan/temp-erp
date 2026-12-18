<!DOCTYPE html>
<html lang="{{ config('app.locale') }}" dir="{{ __('voyager::generic.is_rtl') == 'true' ? 'rtl' : 'ltr' }}">
<head>
    <title>@yield('page_title', setting('admin.title') . " - " . setting('admin.description'))</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}"/>
    <meta name="assets-path" content="{{ route('voyager.voyager_assets') }}"/>
    @if(request()->isSecure())
        <meta http-equiv="Content-Security-Policy" content="upgrade-insecure-requests">
    @endif
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css?family=Open+Sans:300,400,700" rel="stylesheet">

    <!-- Favicon -->
    <?php $admin_favicon = Voyager::setting('admin.icon_image', ''); ?>
    @if($admin_favicon == '')
        <link rel="shortcut icon" href="{{ voyager_asset('images/logo-icon.png') }}" type="image/png">
    @else
        <link rel="shortcut icon" href="{{ Voyager::image($admin_favicon) }}" type="image/png">
    @endif

    <link rel="stylesheet" href="{{asset('custom/toggle.css')}}">


    <!-- App CSS -->
    <link rel="stylesheet" href="{{ voyager_asset('css/app.css') }}">
    <link href="{{asset("/fontawesome/css/all.css")}}" rel="stylesheet">
    <link href="{{asset("/fontawesome/css/fontawesome.css")}}" rel="stylesheet">
    <link href="{{asset('/fontawesome/css/brands.css')}}" rel="stylesheet">
    <link href="{{asset("/fontawesome/css/solid.css")}}" rel="stylesheet">
    <style>
        .button-unclickable {
            pointer-events: none;
            opacity: 0.6;
        }

    </style>
    @yield('css')
    @if(__('voyager::generic.is_rtl') == 'true')
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-rtl/3.4.0/css/bootstrap-rtl.css">
        <link rel="stylesheet" href="{{ voyager_asset('css/rtl.css') }}">
    @endif
    <!-- Few Dynamic Styles -->
    <style type="text/css">
        .voyager .side-menu .navbar-header {
            background: {{ config('voyager.primary_color','#22A7F0') }};
            border-color: {{ config('voyager.primary_color','#22A7F0') }};
        }

        .widget .btn-primary {
            border-color: {{ config('voyager.primary_color','#22A7F0') }};
        }

        .widget .btn-primary:focus, .widget .btn-primary:hover, .widget .btn-primary:active, .widget .btn-primary.active, .widget .btn-primary:active:focus {
            background: {{ config('voyager.primary_color','#22A7F0') }};
        }

        .voyager .breadcrumb a {
            color: {{ config('voyager.primary_color','#22A7F0') }};
        }
        .app-container{
        min-height: calc(100vh - 50px) !important;
        }

    </style>

    @if(!empty(config('voyager.additional_css')))
        <!-- Additional CSS -->
        @foreach(config('voyager.additional_css') as $css)
            <link rel="stylesheet" type="text/css" href="{{ asset($css) }}">
        @endforeach
    @endif

    @yield('head')
</head>

<body class="voyager @if(isset($dataType) && isset($dataType->slug)){{ $dataType->slug }}@endif">

<div id="voyager-loader">
    <?php $admin_loader_img = Voyager::setting('admin.loader', ''); ?>
    @if($admin_loader_img == '')
        <img src="{{ voyager_asset('images/logo-icon.png') }}" alt="Voyager Loader">
    @else
        <img src="{{ Voyager::image($admin_loader_img) }}" alt="Voyager Loader">
    @endif
</div>

<?php
if (\Illuminate\Support\Str::startsWith(Auth::user()->avatar, 'http://') || \Illuminate\Support\Str::startsWith(Auth::user()->avatar, 'https://')) {
    $user_avatar = Auth::user()->avatar;
} else {
    $user_avatar = Voyager::image(Auth::user()->avatar);
}
?>

<div class="app-container" >
    <div class="fadetoblack visible-xs"></div>
    <div class="row content-container">
        <div class="side-menu"></div>

        <script>
            (function () {
                var appContainer = document.querySelector('.app-container'),
                    sidebar = appContainer.querySelector('.side-menu'),
                    navbar = appContainer.querySelector('nav.navbar.navbar-top'),
                    loader = document.getElementById('voyager-loader'),
                    hamburgerMenu = document.querySelector('.hamburger'),
                    sidebarTransition = sidebar.style.transition,
                    navbarTransition = navbar.style.transition,
                    containerTransition = appContainer.style.transition;

                sidebar.style.WebkitTransition = sidebar.style.MozTransition = sidebar.style.transition =
                    appContainer.style.WebkitTransition = appContainer.style.MozTransition = appContainer.style.transition =
                        navbar.style.WebkitTransition = navbar.style.MozTransition = navbar.style.transition = 'none';

                if (window.innerWidth > 768 && window.localStorage && window.localStorage['voyager.stickySidebar'] == 'true') {
                    appContainer.className += ' expanded no-animation';
                    loader.style.left = (sidebar.clientWidth / 2) + 'px';
                    hamburgerMenu.className += ' is-active no-animation';
                }

                navbar.style.WebkitTransition = navbar.style.MozTransition = navbar.style.transition = navbarTransition;
                sidebar.style.WebkitTransition = sidebar.style.MozTransition = sidebar.style.transition = sidebarTransition;
                appContainer.style.WebkitTransition = appContainer.style.MozTransition = appContainer.style.transition = containerTransition;
            })();
        </script>
        <!-- Main Content -->
        <div class="container-fluid">
            <div class="side-body padding-top">
                @yield('page_header')
                <div id="voyager-notifications"></div>
                @yield('content')
            </div>
        </div>
    </div>
</div>
@include('voyager::partials.app-footer')

<!-- Javascript Libs -->


<script type="text/javascript" src="{{ voyager_asset('js/app.js') }}"></script>
<!-- firebase start -->
<script src="https://www.gstatic.com/firebasejs/7.13.1/firebase-app.js"></script>

<!-- TODO: Add SDKs for Firebase products that you want to use -->
<script src="https://www.gstatic.com/firebasejs/7.13.1/firebase-storage.js"></script>

<script type="text/javascript" src="{{ asset('firebasejs/config.js') }}"></script>


<!-- Pusher -->

<script src="https://js.pusher.com/7.2/pusher.min.js"></script>

<script>
    // document.cookie = 'authToken=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;';
    // document.cookie = 'sessionID=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;';
    //
    // // Perform a hard refresh
    //  location.reload(true);
    @if(Session::has('alerts'))
    let alerts = {!! json_encode(Session::get('alerts')) !!};
    helpers.displayAlerts(alerts, toastr);
    @endif

    @if(Session::has('message'))

    // TODO: change Controllers to use AlertsMessages trait... then remove this
    var alertType = {!! json_encode(Session::get('alert-type', 'info')) !!};
    var alertMessage = {!! json_encode(Session::get('message')) !!};
    var alerter = toastr[alertType];

    if (alerter) {
        alerter(alertMessage);
    } else {
        toastr.error("toastr alert-type " + alertType + " is unknown");
    }
    @endif
</script>
@include('voyager::media.manager')
@yield('javascript')
@stack('javascript')
@if(!empty(config('voyager.additional_js')))
    <!-- Additional Javascript -->
    @foreach(config('voyager.additional_js') as $js)
        <script type="text/javascript" src="{{ asset($js) }}"></script>
    @endforeach
@endif




<!-- Modal -->
<div class="modal fade" id="imageModal" role="dialog">
    <div class="modal-dialog modal-lg">

        <!-- Modal content-->
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Image</h4>
            </div>
            <div class="modal-body" style="justify-content: center;display: flex">
                <img id="imege_show" style="width: 600px;margin: auto" src="" alt="">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            </div>
        </div>

    </div>
</div>
@if(!empty(\Illuminate\Support\Facades\Auth::user()))
    <input type="hidden" name="userIdForNotification" id="userIdForNotification"
           value="{{\Illuminate\Support\Facades\Auth::user()->id}}">
@endif

<input type="hidden" id="notification_url" value="{{route('get-notifications')}}">
<input type="hidden" id="notification_tune" value="{{asset('notification/notification.mp3')}}">

</body>
</html>
<script>
    $(document).on('click', '.view_image', function () {
        var src = $(this).attr('src');
        $('#imege_show').attr('src', src);
        $('#imageModal').modal();
    })
</script>
<script>
    $(document).on("click", "button[type='submit']", function () {
        var button = $(this);
        button.addClass("button-unclickable");

        setTimeout(function () {
            button.removeClass("button-unclickable");
        }, 3000);
    });
    $('#hard-refresh').click(function (e) {
        e.preventDefault();
        location.reload(true)
    })
</script>
{{--<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.3/jquery.min.js"></script>--}}
<script>


    document.addEventListener("wheel", function (event) {
        if (document.activeElement.type === "number") {
            document.activeElement.blur();
        }
    });

</script>

<script type="text/javascript">
    var currentUserId = {{Auth::user()->id}};
    // alert(currentUserId);
    (function (c, l, a, r, i, t, y) {
        c[a] = c[a] || function () {
            (c[a].q = c[a].q || []).push(arguments)
        };
        t = l.createElement(r);
        t.async = 1;
        t.src = "https://www.clarity.ms/tag/" + i;
        y = l.getElementsByTagName(r)[0];
        y.parentNode.insertBefore(t, y);
        clarity("set", "userId", currentUserId.toString());

    })(window, document, "clarity", "script", "i2bn4j6hoz");
</script>

{{--Notification JS--}}
<script type="text/javascript">
    const notificationURL = document.getElementById('notification_url').value;
    const notifications = document.getElementById('notificationUL')
    $.ajax({
        type: 'GET',
        url: notificationURL,
        success: function (response) {
            let notify = response.notifications;
            let user_id = parseInt(response.user_id);
            let li = '';
            let count = 0;
            notify.forEach(function (val) {
                let styleFont = '';
                let read_users = JSON.parse(val.read_users)
                let unread_users = JSON.parse(val.unread_users)
                let link = val.link ? val.link : '#'
                read_users = read_users ? !!read_users.includes(user_id) : false
                unread_users = unread_users ? !!unread_users.includes(user_id) : false
                if (read_users || unread_users) {
                    if (unread_users) {
                        count++;
                        styleFont = 'font-weight: bold;';
                    }
                    li += appendNotification(val.id, val.title, val.body, styleFont, val.image, link);
                }
            });
            if (notify.length > 0) {
                li += '<li><a href="/admin/notifications" style="padding-bottom: 0px;text-align: center">View All</a></li>';
            }

            notifications.innerHTML += li;
            const countSpanTag = '<span id="count-notification" style="position: absolute; top: 10px; right: 0; font-size: 8px; color: white; background: #22a7f0; border-radius: 23px; padding: 1px 3px;">' + count + '</span>';
            notifications.insertAdjacentHTML('afterend', countSpanTag);
        },
        error: function (xhr, status, error) {
            console.log(xhr.responseText);
        }
    });
    Pusher.logToConsole = true;
    const pusherForNotification = new Pusher('c5c02d57e64395e53e03', {
        cluster: 'ap2'
    });
    const print247 = pusherForNotification.subscribe('print247');
    print247.bind('notification', function (data) {
        let unreadUsers = data.message.unread_users;
        if (unreadUsers) {
            unreadUsers = JSON.parse(unreadUsers);
            if (unreadUsers && unreadUsers.length > 0) {
                const inputElement = document.getElementById("userIdForNotification");
                let user_id = parseInt(inputElement.value);
                if (unreadUsers.includes(user_id)) {
                    play()
                    showNotification(data.message.title, data.message.body, data.message.image)
                    let countNotification = document.getElementById('count-notification')
                    let count = countNotification.textContent
                    count = parseInt(count) + 1;
                    countNotification.textContent = count;

                    let link = data.message.link ? data.message.link : '#'
                    let styleFont = 'font-weight: bold;';

                    let li = appendNotification(data.message.id, data.message.title, data.message.body, styleFont, data.message.image, link);
                    notifications.insertAdjacentHTML('afterbegin', li);
                } else {
                    console.log(`${user_id} does not exist in the array.`);
                }
            }
        }
    });
    $('body').on('click', '.notify_li', function (e) {
        e.preventDefault()
        let id = $(this).data('id');
        let link = $(this).data('link');
        let url = '/admin/notification/read/' + id;
        let csrfToken = $('meta[name="csrf-token"]').attr('content');
        let data = {'_token': csrfToken}
        $.ajax({
            url: url,
            type: 'POST',
            data: data,
            success: function (response) {
                if (response.alert === 'success') {
                    if (link) {
                        window.location.href = link;
                    }
                }
            },
            error: function (xhr, status, error) {
                console.log(error)
            }
        });

    })

    function play() {
        let url = document.getElementById('notification_tune').value;
        const audio = new Audio(url);
        audio.play();
        $('.notification .dropdown-toggle').click()
    }

    function sendNotification(title, body, icon) {
        new Notification(title, {
            body: body,
            icon: icon
        })
    }

    function showNotification(title, body, icon) {
        if (Notification.permission === 'granted') {
            sendNotification(title, body, icon)
        } else if (Notification.permission !== 'denied') {
            Notification.requestPermission().then(permission => {
                if (Notification.permission === 'granted') {
                    sendNotification(title, body, icon)
                }
            })
        }
    }

    function appendNotification(id, title, body, styleFont, icon, link) {
        return '<li class="notify_li" style="display: flex;align-items: center;padding-bottom: 10px;margin: 0px;" data-id="' + id + '" data-link="' + link + '" >' +
            '       <div class="notify_icon" style="width: 40px; margin-right: 15px">' +
            '           <img src="' + icon + '" style="width: 100%" alt="">' +
            '       </div>' +
            '       <div class="notify_body" style="padding: 0px;color: black;">' +
            '           <h4 style="' + styleFont + 'margin-bottom: 5px;font-size: 14px;">' + title + '</h4>' +
            '           <h5 style="' + styleFont + 'font-size: 12px;">' + (body.length > 40 ? body.slice(0, 40) + '...' : body) + '</h5>' +
            '       </div>' +
            '   </li>';
    }
</script>
</body>
</html>
