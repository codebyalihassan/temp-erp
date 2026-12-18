<style>
    .navbarr {
        display: flex;
        justify-content: start;
        align-items: center;
        padding: 10px 10px 10px 0;
        gap: 20px;
        background-color: #d9d4d4;
        color: black;
        margin: auto;
        position: fixed;
        width: 100%;
        z-index: 10;
    }

    .logo-button {
        display: flex;
        align-items: center;
    }

    .logo {
        margin-right: 20px;
        font-size: 25px;
    }

    button {
        padding: 5px 10px;
        background-color: #555;
        color: white;
        border: none;
        cursor: pointer;
    }

    .menu-bar {
        display: flex;
        overflow-x: scroll;
        max-width: 70%;
        margin: auto;
        gap: 10px;
        padding: 10px;
    }

    .menu-bar::-webkit-scrollbar {
        display: none;
    }

    .menu-bar {
        -ms-overflow-style: none;
        scrollbar-width: none;
    }

    .menu-bar a {
        padding: 7px;
        text-decoration: none;
        background: #fff;
        border: 0;
        border-radius: 3px;
        color: #22a7f0;
        opacity: .9;
        font-size: 15px;
    }

    .menu-bar .active {
        background: #22a7f0;
        color: #fff;
    }

    .icons {
        display: flex;
        align-items: center;
        list-style: none;
        gap: 30px;
        justify-content: center;
    }

    .profileSection {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    #back-to-apps:hover {
        transform: scale(1.2);
        transition-duration: 3s;
    }
    .erp-timezone-clock {
        list-style: none;
        display: flex;
        align-items: center;
        margin-right: 4px;
        padding: 0;
    }
    .erp-timezone-clock__inner {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 999px;
        background: #eef6ff;
        border: 1px solid #cfe3f8;
        color: #184a6b;
        line-height: 1.2;
        white-space: nowrap;
    }
    .erp-timezone-clock__label {
        font-size: 10px;
        font-weight: 700;
        letter-spacing: .04em;
        text-transform: uppercase;
        color: #1d4ed8;
    }
    .erp-timezone-clock__time {
        font-size: 12px;
        font-weight: 600;
        font-variant-numeric: tabular-nums;
    }
</style>
<div class="navbarr container-fluid">
    <div class="logo-button" title="All Apps">
            <a href="{{url("/admin/all-apps")}}" class="logo" title="All Apps">
                <span id="back-to-apps" class="{{ @current_app()["icon"] }}"></span>
            </a>
        <div>
            <button style="font-size: 20px;" class="btn btn-primary">{{ @current_app()["title"] }}</button>
        </div>
    </div>
    <div class="menu-bar" id="menu-bar">
        @foreach(@current_app()["children"] ?? [] as $sibling)
            <a href="{{ $sibling["url"]}}"
               class="btn {{$sibling["active"] ? "active" : ""}}" title="{{ $sibling["title"] }}"><span class="{{ $sibling["icon"] ?? "voyager-boat" }}"></span></a>
        @endforeach

    </div>
    <ul class="icons navbar-right">
        @include('vendor.voyager.includes.erp-timezone-clock')
        <li class="dropdown">
            <a href="#"  class="dropdown-toggle text-right" data-toggle="dropdown" role="button"
               aria-expanded="false"> <span
                    class="voyager-search"></span></a>
        </li>
        <li class="dropdown">
            <a href="#" id="hard-refresh" class="dropdown-toggle text-right" data-toggle="dropdown" role="button"
               aria-expanded="false"> <span
                    class="voyager-refresh"></span></a>
        </li>
        <li class="dropdown  notification">

            <a href="#" class="dropdown-toggle text-right" data-toggle="dropdown" role="button"
               aria-expanded="false"> <span
                    class="voyager-bell"></span></a>
            <ul class="dropdown-menu dropdown-menu-animated" id="notificationUL"
                style="padding: 10px; width: 450px"></ul>
        </li>
        <li class="dropdown profile">
            <a href="#" class="dropdown-toggle text-right" data-toggle="dropdown" role="button"
               aria-expanded="false"><img src="https://erp.print247.us/storage/users/default.png"
                                          class="profile-img"> <span
                    class="caret"></span></a>
            <ul class="dropdown-menu dropdown-menu-animated" style="width: 200px">
                <li class="profile-img profileSection">
                    {{--                                <img src="{{ $user_avatar }}" class="profile-img">--}}
                    <img style="width: 50px; height: 50px;" src="https://erp.print247.us/storage/users/default.png"
                         class="profile-img">
                    <div class="profile-body">
                        <h5>{{ Auth::user()->name }}</h5>
                        <h6>{{ Auth::user()->email }}</h6>
                    </div>
                </li>
                <li class="divider"></li>
                <?php $nav_items = config('voyager.dashboard.navbar_items');?>
                @if(Auth::user()->hasRole("admin"))

                <li>
                    <a style="cursor:pointer;" id="change-layout">
                        <i class="voyager-boat"></i>
                        Change Layout
                    </a>
                </li>
                @endif
                @if(is_array($nav_items) && !empty($nav_items))
                    @foreach($nav_items as $name => $item)
                        <li {!! !empty($item['classes']) ? 'class="'.$item['classes'].'"' : '' !!}>
                            @if(isset($item['route']) && $item['route'] == 'voyager.logout')
                                <form action="{{ route('voyager.logout') }}" method="POST">
                                    {{ csrf_field() }}
                                    <button type="submit" class="btn btn-danger btn-block">
                                        @if(!empty($item['icon_class']))
                                            <i class="{!! $item['icon_class'] !!}"></i>
                                        @endif
                                        {{__($name)}}
                                    </button>
                                </form>
                            @else
                                <a href="{{ Route::has(@$item['route']) ? route($item['route']) : '#' }}" {!! @$item['target_blank'] ? 'target="_blank"' : '' !!}>
                                    @if(!empty($item['icon_class']))
                                        <i class="{!! $item['icon_class'] !!}"></i>
                                    @endif
                                    {{__($name)}}
                                </a>
                            @endif
                        </li>
                    @endforeach
                @endif
            </ul>
        </li>
    </ul>
</div>
<script>
    const menuBar = document.getElementById('menu-bar');
    const backToApps = document.getElementById("back-to-apps");
    const appIcon = backToApps.classList[0];
    let isMouseDown = false;
    let startX;
    let scrollLeft;
    let scrollPosition = 0;

    menuBar.addEventListener('mousedown', (e) => {
        isMouseDown = true;
        startX = e.pageX - menuBar.offsetLeft;
        scrollLeft = menuBar.scrollLeft;
    });

    menuBar.addEventListener('mouseleave', () => {
        isMouseDown = false;
    });

    menuBar.addEventListener('mouseup', () => {
        isMouseDown = false;
    });

    menuBar.addEventListener('mousemove', (e) => {
        if (!isMouseDown) return;
        e.preventDefault();
        const x = e.pageX - menuBar.offsetLeft;
        const walk = (x - startX) * 2; // You can adjust the scrolling speed by changing the multiplier
        menuBar.scrollLeft = scrollLeft - walk;
    });


    backToApps.addEventListener('mousemove', () => {
        backToApps.setAttribute("class", "voyager-angle-left")
    });
    backToApps.addEventListener('mouseleave', () => {
        backToApps.setAttribute("class", appIcon)
    });
</script>
