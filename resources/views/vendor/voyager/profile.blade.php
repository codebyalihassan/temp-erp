@extends('voyager::master')

@section('css')
    <style>
        .user-email {
            font-size: .85rem;
            margin-bottom: 1.5em;
        }
        .profile-timezone-card {
            max-width: 420px;
            margin: 28px auto 0;
            text-align: left;
            background: #fff;
            border: 1px solid #e6e9ee;
            border-radius: 10px;
            padding: 18px 18px 14px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, .06);
        }
        .profile-timezone-card h5 {
            margin: 0 0 4px;
            font-weight: 700;
            color: #184a6b;
        }
        .profile-timezone-card p {
            margin: 0 0 14px;
            color: #64748b;
            font-size: 13px;
        }
        .profile-timezone-options {
            display: flex;
            gap: 10px;
        }
        .profile-timezone-option {
            flex: 1;
            border: 1px solid #d7e3ef;
            border-radius: 8px;
            padding: 10px 12px;
            cursor: pointer;
            background: #f8fbff;
            margin: 0;
            font-weight: 600;
            color: #184a6b;
        }
        .profile-timezone-option input {
            margin-right: 6px;
        }
        .profile-timezone-option.is-selected {
            border-color: #1d4ed8;
            background: #eef4ff;
        }
        .profile-timezone-card .btn {
            margin-top: 14px;
            width: 100%;
        }
    </style>
@stop

@section('content')
    <div style="background-size:cover; background-image: url({{ Voyager::image( Voyager::setting('admin.bg_image'), voyager_asset('/images/bg.jpg')) }}); background-position: center center;position:absolute; top:0; left:0; width:100%; height:300px;"></div>
    <div style="height:160px; display:block; width:100%"></div>
    <div style="position:relative; z-index:9; text-align:center; padding-bottom: 40px;">
        <img src="@if( !filter_var(Auth::user()->avatar, FILTER_VALIDATE_URL)){{ Voyager::image( Auth::user()->avatar ) }}@else{{ Auth::user()->avatar }}@endif"
             class="avatar"
             style="border-radius:50%; width:150px; height:150px; border:5px solid #fff;"
             alt="{{ Auth::user()->name }} avatar">
        <h4>{{ ucwords(Auth::user()->name) }}</h4>
        <div class="user-email text-muted">{{ ucwords(Auth::user()->email) }}</div>
        <p>{{ Auth::user()->bio }}</p>
        @if ($route != '')
            <a href="{{ $route }}" class="btn btn-primary">{{ __('voyager::profile.edit') }}</a>
        @endif

        @php
            $selectedTimezone = Auth::user()->displayTimezone();
        @endphp
        <form class="profile-timezone-card" method="POST" action="{{ route('voyager.profile.timezone') }}">
            @csrf
            <h5>Time display</h5>
            <p>Clock times in the ERP follow this choice. Texas is Central time. PKT is Pakistan time.</p>
            <div class="profile-timezone-options">
                @foreach (\App\Models\User::DISPLAY_TIMEZONES as $tz => $label)
                    <label class="profile-timezone-option {{ $selectedTimezone === $tz ? 'is-selected' : '' }}">
                        <input type="radio" name="display_timezone" value="{{ $tz }}" {{ $selectedTimezone === $tz ? 'checked' : '' }}>
                        {{ $label }}
                    </label>
                @endforeach
            </div>
            @error('display_timezone')
                <div class="text-danger" style="margin-top:8px; font-size:13px;">{{ $message }}</div>
            @enderror
            <button type="submit" class="btn btn-primary">Save timezone</button>
        </form>
    </div>
    <script>
        document.querySelectorAll('.profile-timezone-option input').forEach(function (input) {
            input.addEventListener('change', function () {
                document.querySelectorAll('.profile-timezone-option').forEach(function (label) {
                    label.classList.remove('is-selected');
                });
                if (input.checked) {
                    input.closest('.profile-timezone-option').classList.add('is-selected');
                }
            });
        });
    </script>
@stop
