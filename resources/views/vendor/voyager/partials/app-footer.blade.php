<footer class="app-footer">
    <div class="site-footer-right">
        @if (rand(1,100) == 100)
            <i class="voyager-rum-1"></i> {{ __('voyager::theme.footer_copyright2') }}
        @else
            {!! __('voyager::theme.footer_copyright') !!} <a href="https://biztekapps.com/" target="_blank">Biztek Apps</a>
        @endif
{{--        @php $version = Voyager::getVersion(); @endphp--}}
{{--        @if (!empty($version))--}}
{{--            - {{ $version }}--}}
{{--        @endif--}}
    </div>
</footer>
