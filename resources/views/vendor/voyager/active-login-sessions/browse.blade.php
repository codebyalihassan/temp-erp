@extends('voyager::master')

@if(auth()->check() && auth()->user()->hasRole('admin'))

@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0">
            <div class="col-md-8" style="margin-bottom: 0">
                <p class="page-title">
                    <i class="voyager-people"></i>
                    Active Login Sessions
                </p>
                <p style="margin: 0 0 10px;">
                    All logged-in users, last {{ (int) ($historyDays ?? 10) }} days login history, and password login access.
                    Max session idle time: <strong>{{ number_format(((int) ($maxIdleMinutes ?? 120)) / 60, 0) }} hours</strong>
                    ({{ (int) ($maxIdleMinutes ?? 120) }} minutes).
                </p>
            </div>
            <div class="col-md-4" style="margin-bottom: 0; text-align: right;">
                <a href="{{ route('admin.user-settings') }}" class="btn btn-primary btn-sm" style="margin-right:8px;">
                    User Settings
                </a>
                <span class="label label-success" style="font-size: 13px;">Users online: {{ $onlineUsers ?? $totalUsers }}</span>
                &nbsp;
                <span class="label label-info" style="font-size: 13px;">Active sessions: {{ $totalSessions }}</span>
                &nbsp;
                <span class="label label-warning" style="font-size: 13px;">Inactive today: {{ $totalInactiveToday ?? 0 }}</span>
                &nbsp;
                <form action="{{ route('admin.active-login-sessions.expire-all') }}"
                      method="POST"
                      style="display:inline-block; margin-left: 8px;"
                      onsubmit="return confirm('Logout ALL users from every device? Your current session will stay logged in.');">
                    @csrf
                    <button type="submit" class="btn btn-danger btn-sm">Logout All Sessions</button>
                </form>
            </div>
        </div>
    </div>
@stop

@section('content')
    <div class="page-content browse container-fluid">
        @if (session('message'))
            <div class="alert alert-{{ session('alert-type', 'info') }}">
                {{ session('message') }}
            </div>
        @endif

        <div class="panel panel-bordered">
            <div class="panel-body">
                <ul class="nav nav-tabs" role="tablist" style="margin-bottom: 15px;">
                    <li role="presentation" class="{{ ($activeTab ?? 'sessions') === 'sessions' ? 'active' : '' }}">
                        <a href="#tab-sessions" aria-controls="tab-sessions" role="tab" data-toggle="tab">
                            Active Sessions
                            <span class="badge">{{ $totalUsers }}</span>
                            <small style="opacity:.85;">(+{{ $totalInactiveToday ?? 0 }} inactive today)</small>
                        </a>
                    </li>
                    <li role="presentation" class="{{ ($activeTab ?? '') === 'history' ? 'active' : '' }}">
                        <a href="#tab-history" aria-controls="tab-history" role="tab" data-toggle="tab">
                            Login History
                            <span class="badge">{{ isset($historyRows) ? $historyRows->count() : 0 }}</span>
                        </a>
                    </li>
                    <li role="presentation" class="{{ ($activeTab ?? '') === 'map' ? 'active' : '' }}">
                        <a href="#tab-map" aria-controls="tab-map" role="tab" data-toggle="tab" id="map-tab-link">
                            Map
                            <span class="badge">{{ isset($mapUsers) ? $mapUsers->count() : 0 }}</span>
                        </a>
                    </li>
                    <li role="presentation" class="{{ ($activeTab ?? '') === 'user-map' ? 'active' : '' }}">
                        <a href="#tab-user-map" aria-controls="tab-user-map" role="tab" data-toggle="tab" id="user-map-tab-link">
                            User Map
                        </a>
                    </li>
                    <li role="presentation" class="{{ ($activeTab ?? '') === 'password' ? 'active' : '' }}">
                        <a href="#tab-password" aria-controls="tab-password" role="tab" data-toggle="tab">
                            Password Access
                            <span class="badge" style="background:#22c55e;">{{ $passwordAllowedCount ?? 0 }} allowed</span>
                        </a>
                    </li>
                    <li role="presentation" class="{{ ($activeTab ?? '') === 'location' ? 'active' : '' }}">
                        <a href="#tab-location" aria-controls="tab-location" role="tab" data-toggle="tab">
                            Login Without Location
                            <span class="badge" style="background:#0ea5e9;">{{ $locationOptionalCount ?? 0 }} allowed</span>
                        </a>
                    </li>
                    <li role="presentation" class="{{ ($activeTab ?? '') === 'holy' ? 'active' : '' }}">
                        <a href="#tab-holy" aria-controls="tab-holy" role="tab" data-toggle="tab">
                            Holy Screen
                            <span class="badge" style="background:#a855f7;">{{ $holyAllowedCount ?? 0 }} allowed</span>
                        </a>
                    </li>
                </ul>

                <div class="tab-content">
                    {{-- TAB 1: Active sessions --}}
                    <div role="tabpanel" class="tab-pane {{ ($activeTab ?? 'sessions') === 'sessions' ? 'active' : '' }}" id="tab-sessions">
                        <div class="table-responsive">
                            <table class="table table-hover table-bordered" id="active-login-sessions-table" style="width:100%">
                                <thead>
                                <tr>
                                    <th style="width: 50px;">#</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th style="width: 160px;">Sessions</th>
                                    <th>IP Addresses</th>
                                    <th>Last Activity</th>
                                    <th style="width: 110px;">Locations</th>
                                    <th style="width: 260px;">Actions</th>
                                </tr>
                                </thead>
                                <tbody>
                                @forelse($rows as $index => $row)
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        <td>
                                            {{ $row->name }}
                                            @if(!empty($row->is_online))
                                                <span class="label label-success" style="margin-left:4px;">Online</span>
                                            @else
                                                <span class="label label-default" style="margin-left:4px;">Inactive today</span>
                                            @endif
                                        </td>
                                        <td>{{ $row->email ?? 'N/A' }}</td>
                                        <td>
                                            <span class="badge" style="background: #22c55e; font-size: 13px;" title="Active">
                                                {{ $row->active_sessions }} active
                                            </span>
                                            @if(($row->inactive_sessions ?? 0) > 0)
                                                <span class="badge" style="background: #f59e0b; font-size: 13px;" title="Inactive today">
                                                    {{ $row->inactive_sessions }} inactive
                                                </span>
                                            @endif
                                        </td>
                                        <td>
                                            @foreach($row->ips as $ip)
                                                <code style="margin-right: 4px;">{{ $ip }}</code>
                                            @endforeach
                                        </td>
                                        <td>{{ $row->last_activity_at ?? 'N/A' }}</td>
                                        <td>
                                            @if(($row->locations_count ?? 0) > 0)
                                                <button type="button"
                                                        class="btn btn-sm btn-success js-user-map-btn"
                                                        data-user-id="{{ $row->user_id }}"
                                                        data-toggle="modal"
                                                        data-target="#userMapModal{{ $row->user_id }}">
                                                    <i class="voyager-location"></i>
                                                    Map ({{ $row->locations_count }})
                                                </button>
                                            @else
                                                <span class="label label-default">No GPS</span>
                                            @endif
                                        </td>
                                        <td>
                                            <button type="button"
                                                    class="btn btn-sm btn-primary"
                                                    data-toggle="modal"
                                                    data-target="#sessionModal{{ $row->user_id }}">
                                                View
                                            </button>
                                            @if(!empty($row->is_online))
                                                <form action="{{ route('admin.active-login-sessions.expire-user') }}"
                                                      method="POST"
                                                      style="display:inline;"
                                                      onsubmit="return confirm('Logout {{ addslashes($row->name) }} from ALL devices?');">
                                                    @csrf
                                                    <input type="hidden" name="user_id" value="{{ $row->user_id }}">
                                                    <button type="submit" class="btn btn-sm btn-danger">Logout All</button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center">No sessions for today</td>
                                    </tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- TAB 2: Login history (last N days) --}}
                    <div role="tabpanel" class="tab-pane {{ ($activeTab ?? '') === 'history' ? 'active' : '' }}" id="tab-history">
                        <p style="margin-bottom: 12px;">
                            Login history for the last <strong>{{ (int) ($historyDays ?? 10) }} days</strong>
                            (active, logged out, expired, revoked).
                        </p>
                        <div class="table-responsive">
                            <table class="table table-hover table-bordered" id="login-history-table" style="width:100%">
                                <thead>
                                <tr>
                                    <th style="width: 50px;">#</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Method</th>
                                    <th>IP</th>
                                    <th>Device</th>
                                    <th>Login At</th>
                                    <th>Logout At</th>
                                    <th>Last Activity</th>
                                    <th>Status</th>
                                </tr>
                                </thead>
                                <tbody>
                                @forelse(($historyRows ?? collect()) as $index => $hRow)
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        <td>{{ $hRow->name }}</td>
                                        <td>{{ $hRow->email ?? 'N/A' }}</td>
                                        <td>{{ strtoupper((string) ($hRow->login_method ?? 'N/A')) }}</td>
                                        <td><code>{{ $hRow->ip_address ?? 'N/A' }}</code></td>
                                        <td>
                                            <small style="word-break: break-word;">
                                                {{ $hRow->device ?: \Illuminate\Support\Str::limit($hRow->user_agent ?? 'N/A', 80) }}
                                            </small>
                                        </td>
                                        <td>{{ $hRow->login_at ?? 'N/A' }}</td>
                                        <td>{{ $hRow->logout_at ?? '—' }}</td>
                                        <td>{{ $hRow->last_activity_at ?? 'N/A' }}</td>
                                        <td>
                                            @php $status = strtolower((string) ($hRow->status ?? '')); @endphp
                                            @if($status === 'active')
                                                <span class="label label-success">Active</span>
                                            @elseif($status === 'logged_out')
                                                <span class="label label-default">Logged out</span>
                                            @elseif($status === 'expired')
                                                <span class="label label-warning">Expired</span>
                                            @elseif($status === 'revoked')
                                                <span class="label label-danger">Revoked</span>
                                            @else
                                                <span class="label label-info">{{ $hRow->status ?? 'N/A' }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="10" class="text-center">No login history in the last {{ (int) ($historyDays ?? 10) }} days.</td>
                                    </tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- TAB 3: Map (lat/long) --}}
                    <div role="tabpanel" class="tab-pane {{ ($activeTab ?? '') === 'map' ? 'active' : '' }}" id="tab-map">
                        <p style="margin-bottom: 10px;">
                            Active / today sessions plotted from browser GPS latitude / longitude only.
                        </p>
                        <div id="active-sessions-map"
                             style="width: 100%; height: 480px; border: 1px solid #ddd; border-radius: 4px; background: #f3f4f6;"></div>

                        <div class="table-responsive" style="margin-top: 15px;">
                            <table class="table table-bordered table-striped" id="map-users-table" style="width:100%">
                                <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>IP</th>
                                    <th>Latitude</th>
                                    <th>Longitude</th>
                                    <th>Last Activity</th>
                                </tr>
                                </thead>
                                <tbody>
                                @forelse(($mapUsers ?? collect()) as $i => $mUser)
                                    <tr>
                                        <td>{{ $i + 1 }}</td>
                                        <td>{{ $mUser->name }}</td>
                                        <td>{{ $mUser->email ?? 'N/A' }}</td>
                                        <td><code>{{ $mUser->ip_address }}</code></td>
                                        <td>{{ $mUser->latitude }}</td>
                                        <td>{{ $mUser->longitude }}</td>
                                        <td>{{ $mUser->last_activity_at ?? 'N/A' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center">
                                            No location data for active sessions yet. Users need location enabled at login.
                                        </td>
                                    </tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- TAB: Select one user and plot all login places --}}
                    <div role="tabpanel" class="tab-pane {{ ($activeTab ?? '') === 'user-map' ? 'active' : '' }}" id="tab-user-map">
                        <div class="row" style="margin-bottom: 12px;">
                            <div class="col-md-8">
                                <label for="user-map-select" style="font-weight: 600;">Select user</label>
                                <select id="user-map-select" class="form-control select2" style="width:100%; max-width: 520px;">
                                    <option value="">— Choose a user —</option>
                                    @foreach(($mapPickerUsers ?? collect()) as $pUser)
                                        <option value="{{ $pUser->id }}"
                                            {{ (int) ($selectedMapUserId ?? 0) === (int) $pUser->id ? 'selected' : '' }}>
                                            {{ $pUser->name }} @if($pUser->email) ({{ $pUser->email }}) @endif
                                        </option>
                                    @endforeach
                                </select>
                                <p id="user-map-status" class="text-muted" style="margin: 8px 0 0;">
                                    Select a user to see GPS login places (browser latitude / longitude only).
                                </p>
                            </div>
                            <div class="col-md-4" style="text-align:right; padding-top: 24px;">
                                <span class="label label-info" id="user-map-count-badge" style="font-size:13px;">0 places</span>
                            </div>
                        </div>

                        <div id="user-map-selected"
                             style="width: 100%; height: 480px; border: 1px solid #ddd; border-radius: 4px; background: #f3f4f6;"></div>

                        <div class="table-responsive" style="margin-top: 15px;">
                            <table class="table table-bordered table-striped" id="user-map-locations-table" style="width:100%">
                                <thead>
                                <tr>
                                    <th>#</th>
                                    <th>IP</th>
                                    <th>GPS Latitude</th>
                                    <th>GPS Longitude</th>
                                    <th>When</th>
                                    <th>Open</th>
                                </tr>
                                </thead>
                                <tbody id="user-map-locations-body">
                                <tr>
                                    <td colspan="6" class="text-center text-muted">No user selected yet.</td>
                                </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- TAB: Password access true/false --}}
                    <div role="tabpanel" class="tab-pane {{ ($activeTab ?? '') === 'password' ? 'active' : '' }}" id="tab-password">
                        
                            <p style="margin-bottom: 12px;">
                                <strong>True</strong> = email/password login allowed.
                                <strong>False</strong> = Zoho login only.
                            </p>
                            <div class="table-responsive">
                                <table class="table table-hover table-bordered" id="password-access-table" style="width:100%">
                                    <thead>
                                    <tr>
                                        <th style="width: 50px;">#</th>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th style="width: 100px;">Active</th>
                                        <th style="width: 160px;">Password Access</th>
                                        <th style="width: 140px;">Action</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @forelse($passwordUsers as $index => $pUser)
                                        <tr>
                                            <td>{{ $index + 1 }}</td>
                                            <td>{{ $pUser->name }}</td>
                                            <td>{{ $pUser->email }}</td>
                                            <td>
                                                @if((int) $pUser->is_active === 1)
                                                    <span class="label label-success">Yes</span>
                                                @else
                                                    <span class="label label-default">No</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($pUser->allow_password_login)
                                                    <span class="label label-success">True</span>
                                                @else
                                                    <span class="label label-danger">False</span>
                                                @endif
                                            </td>
                                            <td>
                                                <form action="{{ route('admin.active-login-sessions.toggle-password') }}"
                                                      method="POST"
                                                      style="display:inline;"
                                                      onsubmit="return confirm('{{ $pUser->allow_password_login ? 'Disable' : 'Enable' }} password login for {{ addslashes($pUser->email) }}?');">
                                                    @csrf
                                                    <input type="hidden" name="user_id" value="{{ $pUser->id }}">
                                                    <button type="submit"
                                                            class="btn btn-sm {{ $pUser->allow_password_login ? 'btn-warning' : 'btn-success' }}">
                                                        {{ $pUser->allow_password_login ? 'Set False' : 'Set True' }}
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td></td>
                                            <td></td>
                                            <td class="text-center">No users found</td>
                                            <td></td>
                                            <td></td>
                                            <td></td>
                                        </tr>
                                    @endforelse
                                    </tbody>
                                </table>
                            </div>
                    </div>

                    {{-- TAB: Login without location true/false --}}
                    <div role="tabpanel" class="tab-pane {{ ($activeTab ?? '') === 'location' ? 'active' : '' }}" id="tab-location">
                            <p style="margin-bottom: 12px;">
                                <strong>True</strong> = location optional after login (no forced logout).
                                <strong>False</strong> = location required on every request (logout if missing).
                            </p>
                            <div class="table-responsive">
                                <table class="table table-hover table-bordered" id="location-optional-table" style="width:100%">
                                    <thead>
                                    <tr>
                                        <th style="width: 50px;">#</th>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th style="width: 100px;">Active</th>
                                        <th style="width: 200px;">Login Without Location</th>
                                        <th style="width: 140px;">Action</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @forelse(($locationUsers ?? collect()) as $index => $lUser)
                                        <tr>
                                            <td>{{ $index + 1 }}</td>
                                            <td>{{ $lUser->name }}</td>
                                            <td>{{ $lUser->email }}</td>
                                            <td>
                                                @if((int) $lUser->is_active === 1)
                                                    <span class="label label-success">Yes</span>
                                                @else
                                                    <span class="label label-default">No</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($lUser->login_without_location)
                                                    <span class="label label-success">True</span>
                                                @else
                                                    <span class="label label-danger">False</span>
                                                @endif
                                            </td>
                                            <td>
                                                <form action="{{ route('admin.active-login-sessions.toggle-location-optional') }}"
                                                      method="POST"
                                                      style="display:inline;"
                                                      onsubmit="return confirm('{{ $lUser->login_without_location ? 'Disable' : 'Enable' }} login without location for {{ addslashes($lUser->email) }}?');">
                                                    @csrf
                                                    <input type="hidden" name="user_id" value="{{ $lUser->id }}">
                                                    <button type="submit"
                                                            class="btn btn-sm {{ $lUser->login_without_location ? 'btn-warning' : 'btn-success' }}">
                                                        {{ $lUser->login_without_location ? 'Set False' : 'Set True' }}
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td></td>
                                            <td></td>
                                            <td class="text-center">No users found (run migration for login_without_location)</td>
                                            <td></td>
                                            <td></td>
                                            <td></td>
                                        </tr>
                                    @endforelse
                                    </tbody>
                                </table>
                            </div>
                    </div>

                    {{-- TAB: Holy screen true/false --}}
                    <div role="tabpanel" class="tab-pane {{ ($activeTab ?? '') === 'holy' ? 'active' : '' }}" id="tab-holy">
                            <p style="margin-bottom: 12px;">
                                <strong>True</strong> = user sees the holy-book iframe during the daily window.
                                <strong>False</strong> = holy screen never shown for this user.
                            </p>
                            <div class="table-responsive">
                                <table class="table table-hover table-bordered" id="holy-screen-table" style="width:100%">
                                    <thead>
                                    <tr>
                                        <th style="width: 50px;">#</th>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th style="width: 100px;">Active</th>
                                        <th style="width: 160px;">Holy Screen</th>
                                        <th style="width: 140px;">Action</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @forelse(($holyUsers ?? collect()) as $index => $hUser)
                                        <tr>
                                            <td>{{ $index + 1 }}</td>
                                            <td>{{ $hUser->name }}</td>
                                            <td>{{ $hUser->email }}</td>
                                            <td>
                                                @if((int) $hUser->is_active === 1)
                                                    <span class="label label-success">Yes</span>
                                                @else
                                                    <span class="label label-default">No</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($hUser->holy_screen)
                                                    <span class="label label-success">True</span>
                                                @else
                                                    <span class="label label-danger">False</span>
                                                @endif
                                            </td>
                                            <td>
                                                <form action="{{ route('admin.active-login-sessions.toggle-holy-screen') }}"
                                                      method="POST"
                                                      style="display:inline;"
                                                      onsubmit="return confirm('{{ $hUser->holy_screen ? 'Disable' : 'Enable' }} holy screen for {{ addslashes($hUser->email) }}?');">
                                                    @csrf
                                                    <input type="hidden" name="user_id" value="{{ $hUser->id }}">
                                                    <button type="submit"
                                                            class="btn btn-sm {{ $hUser->holy_screen ? 'btn-warning' : 'btn-success' }}">
                                                        {{ $hUser->holy_screen ? 'Set False' : 'Set True' }}
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td></td>
                                            <td></td>
                                            <td class="text-center">No users found (run migration for holy_screen)</td>
                                            <td></td>
                                            <td></td>
                                            <td></td>
                                        </tr>
                                    @endforelse
                                    </tbody>
                                </table>
                            </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Full-width modals outside the DataTable so layout does not squash --}}
    @foreach($rows as $row)
        <div class="modal fade" id="sessionModal{{ $row->user_id }}" tabindex="-1" role="dialog">
            <div class="modal-dialog modal-lg" role="document" style="width: 90%; max-width: 1100px;">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                        <h4 class="modal-title">
                            Sessions — {{ $row->name }}
                            <small>({{ $row->email ?? 'N/A' }})</small>
                        </h4>
                    </div>
                    <div class="modal-body" style="overflow-x: auto;">
                        <table class="table table-bordered table-striped" style="width: 100%; margin: 0;">
                            <thead>
                            <tr>
                                <th style="min-width: 110px;">IP</th>
                                <th style="min-width: 220px;">Device / Browser</th>
                                <th style="min-width: 140px;">Last Activity</th>
                                <th style="min-width: 140px;">Expires At</th>
                                <th style="min-width: 80px;">Idle (min)</th>
                                <th style="min-width: 120px;">Lat / Lng</th>
                                <th style="min-width: 100px;">Status</th>
                                <th style="min-width: 90px;">Action</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($row->sessions as $session)
                                <tr>
                                    <td><code>{{ $session->ip_address }}</code></td>
                                    <td style="word-break: break-word; white-space: normal;">
                                        <small>{{ $session->user_agent ?: 'N/A' }}</small>
                                    </td>
                                    <td>{{ $session->last_activity_at ?? 'N/A' }}</td>
                                    <td>{{ $session->expires_at ?? 'N/A' }}</td>
                                    <td>{{ $session->idle_minutes !== null ? $session->idle_minutes : 'N/A' }}</td>
                                    <td>
                                        @if(!is_null($session->latitude ?? null) && !is_null($session->longitude ?? null))
                                            <small>{{ $session->latitude }}, {{ $session->longitude }}</small>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($session->is_current)
                                            <span class="label label-success">This device</span>
                                        @elseif(!empty($session->is_active))
                                            <span class="label label-info">Online</span>
                                        @else
                                            <span class="label label-warning">Inactive today</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if(!empty($session->is_active))
                                            <form action="{{ route('admin.active-login-sessions.expire') }}"
                                                  method="POST"
                                                  style="display:inline;"
                                                  onsubmit="return confirm('Expire this session? User will need to log in again.');">
                                                @csrf
                                                <input type="hidden" name="session_id" value="{{ $session->id }}">
                                                <button type="submit" class="btn btn-sm btn-danger">Expire</button>
                                            </form>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>

                        @if(($row->locations_count ?? 0) > 0)
                            <hr>
                            <h5 style="margin-top: 0;">Login locations (last 10 days)</h5>
                            <div id="sessionModalMap{{ $row->user_id }}"
                                 class="js-user-map-canvas"
                                 data-user-id="{{ $row->user_id }}"
                                 style="width:100%; height:280px; border:1px solid #ddd; border-radius:4px; margin-bottom:12px;"></div>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <form action="{{ route('admin.active-login-sessions.expire-user') }}"
                              method="POST"
                              style="display:inline; float:left;"
                              onsubmit="return confirm('Logout {{ addslashes($row->name) }} from ALL devices?');">
                            @csrf
                            <input type="hidden" name="user_id" value="{{ $row->user_id }}">
                            <button type="submit" class="btn btn-danger">Logout All Sessions</button>
                        </form>
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="userMapModal{{ $row->user_id }}" tabindex="-1" role="dialog">
            <div class="modal-dialog modal-lg" role="document" style="width: 90%; max-width: 1100px;">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                        <h4 class="modal-title">
                            Login map — {{ $row->name }}
                            <small>({{ $row->locations_count ?? 0 }} places, last 10 days)</small>
                        </h4>
                    </div>
                    <div class="modal-body">
                        @if(($row->locations_count ?? 0) > 0)
                            <div id="userMapCanvas{{ $row->user_id }}"
                                 class="js-user-map-canvas"
                                 data-user-id="{{ $row->user_id }}"
                                 style="width:100%; height:420px; border:1px solid #ddd; border-radius:4px; margin-bottom:12px;"></div>
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped" style="margin:0;">
                                    <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>IP</th>
                                        <th>GPS Latitude</th>
                                        <th>GPS Longitude</th>
                                        <th>When</th>
                                        <th>Open</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($row->locations as $li => $loc)
                                        <tr>
                                            <td>{{ $li + 1 }}</td>
                                            <td><code>{{ $loc['ip'] ?? 'N/A' }}</code></td>
                                            <td>{{ $loc['lat'] }}</td>
                                            <td>{{ $loc['lng'] }}</td>
                                            <td>{{ $loc['at'] ?? 'N/A' }}</td>
                                            <td>
                                                <a href="https://www.google.com/maps?q={{ $loc['lat'] }},{{ $loc['lng'] }}"
                                                   target="_blank" rel="noopener">Google Maps</a>
                                            </td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p class="text-center text-muted" style="margin:20px 0;">No GPS locations for this user yet.</p>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
@stop

@section('javascript')
    @php
        $mapsKey = config('voyager.googlemaps.key') ?: config('sensitive.google.maps_key');
        $mapMarkers = collect($mapUsers ?? [])->map(function ($u) {
            return [
                'name' => $u->name,
                'email' => $u->email,
                'ip' => $u->ip_address,
                'lat' => (float) $u->latitude,
                'lng' => (float) $u->longitude,
                'last' => $u->last_activity_at,
            ];
        })->values();
        $userLocationsMap = collect($rows ?? [])->mapWithKeys(function ($row) {
            return [
                (string) $row->user_id => [
                    'name' => $row->name,
                    'email' => $row->email,
                    'locations' => $row->locations ?? [],
                ],
            ];
        });
    @endphp
    <script>
        window.__activeSessionMapUsers = @json($mapMarkers);
        window.__userLocationsById = @json($userLocationsMap);
        window.__activeSessionMapReady = false;
        window.__userMapInstances = {};

        function initActiveSessionsMap() {
            var el = document.getElementById('active-sessions-map');
            if (!el || typeof google === 'undefined' || !google.maps) {
                return;
            }

            var users = window.__activeSessionMapUsers || [];
            var center = {
                lat: {{ (float) config('voyager.googlemaps.center.lat', 30.3753) }},
                lng: {{ (float) config('voyager.googlemaps.center.lng', 69.3451) }}
            };

            if (users.length) {
                center = { lat: users[0].lat, lng: users[0].lng };
            }

            var map = new google.maps.Map(el, {
                center: center,
                zoom: users.length ? 5 : 4,
                mapTypeControl: true,
                streetViewControl: false
            });

            var bounds = new google.maps.LatLngBounds();
            var info = new google.maps.InfoWindow();

            users.forEach(function (u) {
                var pos = { lat: u.lat, lng: u.lng };
                var marker = new google.maps.Marker({
                    position: pos,
                    map: map,
                    title: u.name || 'User'
                });
                bounds.extend(pos);

                marker.addListener('click', function () {
                    info.setContent(
                        '<div style="min-width:180px">' +
                        '<strong>' + (u.name || 'User') + '</strong><br>' +
                        (u.email ? (u.email + '<br>') : '') +
                        'IP: ' + (u.ip || 'N/A') + '<br>' +
                        'Lat/Lng: ' + u.lat + ', ' + u.lng + '<br>' +
                        'Last: ' + (u.last || 'N/A') +
                        '</div>'
                    );
                    info.open(map, marker);
                });
            });

            if (users.length > 1) {
                map.fitBounds(bounds);
            }

            window.__activeSessionMapReady = true;
            window.__activeSessionMapInstance = map;
            setTimeout(function () {
                google.maps.event.trigger(map, 'resize');
                if (users.length > 1) {
                    map.fitBounds(bounds);
                } else if (users.length === 1) {
                    map.setCenter({ lat: users[0].lat, lng: users[0].lng });
                }
            }, 200);
        }

        function renderUserLocationsMap(canvasEl) {
            if (!canvasEl || typeof google === 'undefined' || !google.maps) {
                return;
            }

            var userId = String(canvasEl.getAttribute('data-user-id') || '');
            var key = canvasEl.id || ('user-map-' + userId);
            var payload = (window.__userLocationsById || {})[userId] || {};
            var locations = payload.locations || [];
            if (!locations.length) {
                return;
            }

            var center = { lat: Number(locations[0].lat), lng: Number(locations[0].lng) };
            var map = window.__userMapInstances[key];
            if (!map) {
                map = new google.maps.Map(canvasEl, {
                    center: center,
                    zoom: 5,
                    mapTypeControl: true,
                    streetViewControl: false
                });
                window.__userMapInstances[key] = map;

                var bounds = new google.maps.LatLngBounds();
                var info = new google.maps.InfoWindow();
                locations.forEach(function (loc, idx) {
                    var pos = { lat: Number(loc.lat), lng: Number(loc.lng) };
                    var marker = new google.maps.Marker({
                        position: pos,
                        map: map,
                        title: (payload.name || 'User') + ' #' + (idx + 1)
                    });
                    bounds.extend(pos);
                    marker.addListener('click', function () {
                        info.setContent(
                            '<div style="min-width:180px">' +
                            '<strong>' + (payload.name || 'User') + '</strong><br>' +
                            'IP: ' + (loc.ip || 'N/A') + '<br>' +
                            'Lat/Lng: ' + loc.lat + ', ' + loc.lng + '<br>' +
                            'When: ' + (loc.at || 'N/A') + '<br>' +
                            'Source: ' + (loc.source || 'N/A') +
                            '</div>'
                        );
                        info.open(map, marker);
                    });
                });

                if (locations.length > 1) {
                    map.fitBounds(bounds);
                }
                map.__fitBounds = bounds;
                map.__locCount = locations.length;
                map.__center = center;
            }

            setTimeout(function () {
                google.maps.event.trigger(map, 'resize');
                if (map.__locCount > 1 && map.__fitBounds) {
                    map.fitBounds(map.__fitBounds);
                } else if (map.__center) {
                    map.setCenter(map.__center);
                }
            }, 250);
        }

        function initMapsInModal(modalEl) {
            if (!modalEl) {
                return;
            }
            $(modalEl).find('.js-user-map-canvas').each(function () {
                renderUserLocationsMap(this);
            });
        }

        window.__selectedUserMap = null;
        window.__selectedUserMapMarkers = [];

        function clearSelectedUserMapMarkers() {
            (window.__selectedUserMapMarkers || []).forEach(function (m) {
                m.setMap(null);
            });
            window.__selectedUserMapMarkers = [];
        }

        function ensureSelectedUserMap() {
            var el = document.getElementById('user-map-selected');
            if (!el || typeof google === 'undefined' || !google.maps) {
                return null;
            }
            if (!window.__selectedUserMap) {
                window.__selectedUserMap = new google.maps.Map(el, {
                    center: {
                        lat: {{ (float) config('voyager.googlemaps.center.lat', 30.3753) }},
                        lng: {{ (float) config('voyager.googlemaps.center.lng', 69.3451) }}
                    },
                    zoom: 4,
                    mapTypeControl: true,
                    streetViewControl: false
                });
            }
            setTimeout(function () {
                if (window.__selectedUserMap) {
                    google.maps.event.trigger(window.__selectedUserMap, 'resize');
                }
            }, 200);
            return window.__selectedUserMap;
        }

        function renderSelectedUserLocations(payload) {
            var map = ensureSelectedUserMap();
            var $body = $('#user-map-locations-body');
            var $status = $('#user-map-status');
            var $badge = $('#user-map-count-badge');
            clearSelectedUserMapMarkers();
            $body.empty();

            var user = payload.user || {};
            var locations = payload.locations || [];
            $badge.text((locations.length || 0) + ' places');

            if (!locations.length) {
                $status.text((user.name || 'This user') + ' — no GPS latitude/longitude found yet.');
                $body.append('<tr><td colspan="6" class="text-center text-muted">No GPS login locations for this user.</td></tr>');
                return;
            }

            $status.text((user.name || 'User') + ' — ' + locations.length + ' GPS place(s).');

            var appendRow = function (loc, idx) {
                $body.append(
                    '<tr>' +
                    '<td>' + (idx + 1) + '</td>' +
                    '<td><code>' + (loc.ip || 'N/A') + '</code></td>' +
                    '<td>' + loc.lat + '</td>' +
                    '<td>' + loc.lng + '</td>' +
                    '<td>' + (loc.at || 'N/A') + '</td>' +
                    '<td><a href="https://www.google.com/maps?q=' + loc.lat + ',' + loc.lng + '" target="_blank" rel="noopener">Google Maps</a></td>' +
                    '</tr>'
                );
            };

            if (map) {
                var bounds = new google.maps.LatLngBounds();
                var info = new google.maps.InfoWindow();
                locations.forEach(function (loc, idx) {
                    var pos = { lat: Number(loc.lat), lng: Number(loc.lng) };
                    var marker = new google.maps.Marker({
                        position: pos,
                        map: map,
                        title: (user.name || 'User') + ' #' + (idx + 1)
                    });
                    bounds.extend(pos);
                    marker.addListener('click', function () {
                        info.setContent(
                            '<div style="min-width:180px">' +
                            '<strong>' + (user.name || 'User') + '</strong><br>' +
                            'IP: ' + (loc.ip || 'N/A') + '<br>' +
                            'GPS: ' + loc.lat + ', ' + loc.lng + '<br>' +
                            'When: ' + (loc.at || 'N/A') +
                            '</div>'
                        );
                        info.open(map, marker);
                    });
                    window.__selectedUserMapMarkers.push(marker);
                    appendRow(loc, idx);
                });

                setTimeout(function () {
                    google.maps.event.trigger(map, 'resize');
                    if (locations.length > 1) {
                        map.fitBounds(bounds);
                    } else {
                        map.setCenter({ lat: Number(locations[0].lat), lng: Number(locations[0].lng) });
                        map.setZoom(12);
                    }
                }, 250);
            } else {
                locations.forEach(appendRow);
            }
        }

        function loadSelectedUserMap(userId) {
            var $status = $('#user-map-status');
            if (!userId) {
                clearSelectedUserMapMarkers();
                $('#user-map-count-badge').text('0 places');
                $status.text('Select a user to see GPS login places (browser latitude / longitude only).');
                $('#user-map-locations-body').html('<tr><td colspan="6" class="text-center text-muted">No user selected yet.</td></tr>');
                return;
            }

            $status.text('Loading locations...');
            $.getJSON(@json(route('admin.active-login-sessions.user-locations')), { user_id: userId })
                .done(function (res) {
                    if (!res || !res.ok) {
                        $status.text((res && res.message) ? res.message : 'Could not load locations.');
                        return;
                    }
                    renderSelectedUserLocations(res);
                })
                .fail(function () {
                    $status.text('Could not load locations for this user.');
                });
        }

        $(function () {
            @if(($activeTab ?? 'sessions') === 'password')
                $('a[href="#tab-password"]').tab('show');
            @elseif(($activeTab ?? '') === 'location')
                $('a[href="#tab-location"]').tab('show');
            @elseif(($activeTab ?? '') === 'holy')
                $('a[href="#tab-holy"]').tab('show');
            @elseif(($activeTab ?? '') === 'history')
                $('a[href="#tab-history"]').tab('show');
            @elseif(($activeTab ?? '') === 'user-map')
                $('a[href="#tab-user-map"]').tab('show');
            @elseif(($activeTab ?? '') === 'map')
                $('a[href="#tab-map"]').tab('show');
            @endif

            $('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
                var href = $(e.target).attr('href');
                if (href === '#tab-map') {
                    if (!window.__activeSessionMapReady) {
                        initActiveSessionsMap();
                    } else if (window.__activeSessionMapInstance && typeof google !== 'undefined') {
                        google.maps.event.trigger(window.__activeSessionMapInstance, 'resize');
                    }
                }
                if (href === '#tab-user-map') {
                    ensureSelectedUserMap();
                    var selected = $('#user-map-select').val();
                    if (selected) {
                        loadSelectedUserMap(selected);
                    }
                }
            });

            var $userMapSelect = $('#user-map-select');
            if ($userMapSelect.length && $.fn.select2) {
                $userMapSelect.select2({
                    width: '100%',
                    placeholder: '— Choose a user —',
                    allowClear: true,
                    dropdownParent: $('#tab-user-map')
                });
            }
            $userMapSelect.on('change', function () {
                loadSelectedUserMap($(this).val());
            });

            $(document).on('shown.bs.modal', '.modal', function () {
                initMapsInModal(this);
            });

            if ($.fn.DataTable) {
                var $sessions = $('#active-login-sessions-table');
                if ($sessions.length && {{ (int) $totalUsers }} > 0) {
                    $sessions.DataTable({
                        order: [[3, 'desc']],
                        pageLength: 100,
                        lengthMenu: [[100, 25, 50, -1], [100, 25, 50, 'All']],
                        autoWidth: false,
                        columnDefs: [
                            { orderable: false, targets: [6, 7] },
                            { width: '50px', targets: 0 },
                            { width: '110px', targets: 6 },
                            { width: '260px', targets: 7 }
                        ]
                    });
                }

                var $history = $('#login-history-table');
                if ($history.length && {{ (int) (($historyRows ?? collect())->count()) }} > 0) {
                    $history.DataTable({
                        order: [[6, 'desc']],
                        pageLength: 100,
                        lengthMenu: [[100, 25, 50, -1], [100, 25, 50, 'All']],
                        autoWidth: false
                    });
                }

                var $password = $('#password-access-table');
                if ($password.length && {{ (int) ($passwordUsers->count() ?? 0) }} > 0) {
                    $password.DataTable({
                        order: [[4, 'desc']],
                        pageLength: 50,
                        autoWidth: false,
                        columnDefs: [
                            { orderable: false, targets: [5] }
                        ]
                    });
                }

                var $location = $('#location-optional-table');
                if ($location.length && {{ (int) (($locationUsers ?? collect())->count()) }} > 0) {
                    $location.DataTable({
                        order: [[4, 'desc']],
                        pageLength: 50,
                        autoWidth: false,
                        columnDefs: [
                            { orderable: false, targets: [5] }
                        ]
                    });
                }

                var $holy = $('#holy-screen-table');
                if ($holy.length && {{ (int) (($holyUsers ?? collect())->count()) }} > 0) {
                    $holy.DataTable({
                        order: [[4, 'desc']],
                        pageLength: 50,
                        autoWidth: false,
                        columnDefs: [
                            { orderable: false, targets: [5] }
                        ]
                    });
                }
            }

            @if(($activeTab ?? '') === 'map')
                setTimeout(initActiveSessionsMap, 300);
            @endif
            @if(($activeTab ?? '') === 'user-map')
                setTimeout(function () {
                    ensureSelectedUserMap();
                    var selected = $('#user-map-select').val();
                    if (selected) {
                        loadSelectedUserMap(selected);
                    }
                }, 400);
            @endif
        });
    </script>
    <script async defer
            src="https://maps.googleapis.com/maps/api/js?key={{ $mapsKey }}&callback=initActiveSessionsMap"></script>
@stop

@else
    @include('vendor.voyager.errors.authenticate_error')
@endif
