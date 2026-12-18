@if(request()->getHost() === 'erp.colorwing.com')
    <style>
    li.active > a {
        background-color: #d567a5 !important;
        color: #fff  !important; /* optional, for contrast */
    }
</style>
@endif
<div class="side-menu sidebar-inverse">
    <nav class="navbar navbar-default  "  @if(request()->getHost() === 'erp.colorwing.com') style="background: white!important;" @endif role="navigation">
        <div class="side-menu-container">
            <div class="navbar-header">
                @if(request()->getHost() === 'erp.colorwing.com')
                    <a href="/admin" class="brand-logo">
                        <img alt="image" style="max-width: 280px;min-width: 50px;margin-left: -31px;" src="https://portal.colorwing.com/images/logo2.png">
                    </a>
                @else

                <a class="navbar-brand" href="{{ route('voyager.dashboard') }}"    >
                    <div class="logo-icon-container">
                        <?php $admin_logo_img = Voyager::setting('admin.icon_image', ''); ?>
                        @if($admin_logo_img == '')
                            <img src="{{ voyager_asset('images/logo-icon-light.png') }}" alt="Logo Icon">
                        @else
                            @if(request()->getHost() === 'erp.colorwing.com')
                                <img src="https://portal.colorwing.com/images/logo2.png" alt="Logo Icon">
                            @else
                                <img src="{{ Voyager::image($admin_logo_img) }}" alt="Logo Icon">
                            @endif
                        @endif
                    </div>
                    <div class="title">
                        {{Voyager::setting('admin.title', 'VOYAGER')}}
                    </div>
                </a>
                @endif
            </div><!-- .navbar-header -->

            <div class="panel widget center bgimage"
                 style="background-image:url({{ Voyager::image( Voyager::setting('admin.bg_image'), voyager_asset('images/bg.jpg') ) }}); background-size: cover; background-position: 0px;">
                <div class="dimmer"></div>
                <div class="panel-content">
                    <img src="{{ $user_avatar }}" class="avatar" alt="{{ Auth::user()->name }} avatar">
                    <h4>{{ ucwords(Auth::user()->name) }}</h4>
                    <p>{{ Auth::user()->email }}</p>

                    <a href="{{ route('voyager.profile') }}" class="btn btn-primary">{{ __('voyager::generic.profile') }}</a>
                    <div style="clear:both"></div>
                </div>
            </div>

        </div>
            <div id="adminmenu">
                <admin-menu :items="{{ menu('admin', '_json') }}"></admin-menu>
            </div>
    </nav>
</div>
