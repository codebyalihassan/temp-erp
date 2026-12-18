@extends('voyager::master')

@section('page_title', 'Zoho Sign Integration')

@section('css')
    <style>
        .zoho-sign-page {
            padding-bottom: 30px;
        }

        .zoho-sign-card {
            background: #fff;
            border: 1px solid #e4eaec;
            border-radius: 4px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, .04);
            margin-bottom: 20px;
        }

        .zoho-sign-card__header,
        .zoho-sign-card__body {
            padding: 22px 24px;
        }

        .zoho-sign-card__header {
            align-items: center;
            border-bottom: 1px solid #edf1f2;
            display: flex;
            justify-content: space-between;
            gap: 12px;
        }

        .zoho-sign-card__header h3,
        .zoho-sign-card__body p:last-child {
            margin: 0;
        }

        .zoho-sign-card__header .subtitle {
            color: #76838f;
            font-size: 13px;
            margin: 4px 0 0;
        }

        .zoho-sign-status {
            align-items: center;
            display: flex;
            gap: 16px;
        }

        .zoho-sign-status__icon {
            align-items: center;
            background: #f1f4f5;
            border-radius: 50%;
            display: flex;
            flex: 0 0 54px;
            height: 54px;
            justify-content: center;
            width: 54px;
        }

        .zoho-sign-status__icon.connected {
            background: #e5f7ee;
            color: #22a06b;
        }

        .zoho-sign-status__icon.disconnected {
            background: #fff1f0;
            color: #d9534f;
        }

        .zoho-sign-status__icon i {
            font-size: 27px;
        }

        .zoho-sign-status h2 {
            font-size: 22px;
            margin: 0 0 5px;
        }

        .zoho-sign-status p {
            color: #76838f;
            margin: 0;
        }

        .zoho-sign-details {
            margin: 0;
        }

        .zoho-sign-details dt,
        .zoho-sign-details dd {
            border-bottom: 1px solid #edf1f2;
            margin: 0;
            padding: 12px 0;
        }

        .zoho-sign-details dt {
            color: #526069;
            font-weight: 600;
        }

        .zoho-sign-details dd {
            overflow-wrap: anywhere;
            text-align: right;
        }

        .zoho-sign-details .last-row {
            border-bottom: 0;
        }

        .zoho-sign-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 22px;
        }

        .zoho-sign-actions form {
            margin: 0;
        }

        .zoho-sign-note {
            color: #76838f;
            font-size: 13px;
            margin-top: 12px;
        }

        .zoho-sign-setting-row {
            align-items: center;
            border-bottom: 1px solid #edf1f2;
            display: flex;
            gap: 16px;
            justify-content: space-between;
            padding: 14px 0;
        }

        .zoho-sign-setting-row:last-child {
            border-bottom: 0;
        }

        .zoho-sign-setting-row__meta {
            flex: 1 1 auto;
            min-width: 0;
        }

        .zoho-sign-setting-row__meta label {
            color: #37474f;
            display: block;
            font-weight: 600;
            margin: 0 0 3px;
        }

        .zoho-sign-setting-row__meta .help {
            color: #76838f;
            font-size: 12px;
            margin: 0;
        }

        .zoho-sign-setting-row__control {
            align-items: center;
            display: flex;
            flex: 0 0 auto;
            gap: 10px;
            justify-content: flex-end;
            max-width: 420px;
            min-width: 180px;
        }

        .zoho-sign-setting-row__control .form-control {
            min-width: 220px;
        }

        .zoho-sign-source {
            font-size: 11px;
            font-weight: 600;
            letter-spacing: .02em;
            text-transform: uppercase;
        }

        .zoho-sign-source.database {
            color: #22a06b;
        }

        .zoho-sign-source.default {
            color: #76838f;
        }

        .zoho-sign-group-title {
            border-bottom: 1px solid #edf1f2;
            color: #526069;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: .04em;
            margin: 8px 0 4px;
            padding-bottom: 8px;
            text-transform: uppercase;
        }

        .zoho-sign-group-title:first-child {
            margin-top: 0;
        }

        .zoho-sign-client-table td,
        .zoho-sign-client-table th {
            vertical-align: middle !important;
        }

        .zoho-sign-inline-form .form-group {
            margin-bottom: 12px;
        }

        .zoho-sign-badge-active {
            background: #22a06b;
        }

        .zoho-sign-nav-tabs {
            border-bottom: 1px solid #e4eaec;
            margin-bottom: 0;
        }

        .zoho-sign-nav-tabs > li > a {
            border-radius: 4px 4px 0 0;
            color: #526069;
            font-weight: 600;
        }

        .zoho-sign-nav-tabs > li.active > a,
        .zoho-sign-nav-tabs > li.active > a:focus,
        .zoho-sign-nav-tabs > li.active > a:hover {
            border-color: #e4eaec #e4eaec #fff;
            color: #22a7f0;
        }

        .zoho-sign-tab-pane {
            padding-top: 4px;
        }

        @media (max-width: 767px) {
            .zoho-sign-card__header,
            .zoho-sign-card__body {
                padding: 18px;
            }

            .zoho-sign-card__header {
                align-items: flex-start;
                flex-direction: column;
            }

            .zoho-sign-details dd {
                text-align: left;
            }

            .zoho-sign-actions,
            .zoho-sign-actions form,
            .zoho-sign-actions .btn,
            .zoho-sign-setting-row,
            .zoho-sign-setting-row__control,
            .zoho-sign-setting-row__control .form-control {
                width: 100%;
            }

            .zoho-sign-setting-row {
                align-items: flex-start;
                flex-direction: column;
            }

            .zoho-sign-setting-row__control {
                justify-content: flex-start;
                max-width: none;
                min-width: 0;
            }
        }
    </style>
@stop

@section('page_header')
    <h1 class="page-title">
        <i class="voyager-key"></i>
        Zoho Sign Integration
    </h1>
@stop

@section('content')
    <div class="page-content container-fluid zoho-sign-page">
        @if (empty($settingsTablesReady))
            <div class="alert alert-danger" role="alert">
                <strong>Database tables missing.</strong>
                Run <code>php artisan migrate</code> to create
                <code>zoho_sign_settings</code> and <code>zoho_sign_client_profiles</code>.
            </div>
        @endif

        @if (!$configurationReady)
            <div class="alert alert-danger" role="alert">
                <strong>OAuth configuration is incomplete.</strong>
                {{ implode(', ', $missingConfiguration) }}.
                Add and activate a client profile in the <strong>Client credentials</strong> tab below.
            </div>
        @endif

        @if (!$enabled)
            <div class="alert alert-warning" role="alert">
                Zoho Sign is currently disabled. Enable it in the <strong>Integration settings</strong> tab below.
            </div>
        @endif

        @if (!$webhookConfigured)
            <div class="alert alert-warning" role="alert">
                Webhook secret is not configured. Connect can still work, but webhook requests will not be accepted securely.
            </div>
        @endif

        @if (!empty($connection) && empty($connection['credentials_match']) && !empty($connection['connected']))
            <div class="alert alert-danger" role="alert">
                <strong>OAuth app credentials changed.</strong>
                The stored Zoho connection belongs to a previous Client ID.
                Click <strong>Disconnect</strong>, then <strong>Connect Zoho Sign</strong> while logged into the new Zoho account.
            </div>
        @endif

        @if ($connected && !empty($connection['email']))
            <div class="alert alert-success" role="alert">
                <strong>Connected Zoho Sign account:</strong>
                {{ $connection['email'] }}
                @if(!empty($connection['org']))
                    ({{ $connection['org'] }})
                @endif
                <br>
                Daily send limits apply to this Zoho organization. If you still see “Maximum limit for sending documents per day”, that org’s quota is exhausted or the plan is too low — upgrade in Zoho Sign or wait for the daily reset.
            </div>
        @endif

        @if ($testing)
            <div class="alert alert-warning" role="alert">
                <strong>Testing mode is on.</strong>
                Zoho will stamp <em>Zoho Sign Document ID</em> and <em>For demo purpose only</em> on every page.
                Turn <strong>Testing mode</strong> off in Integration settings, Save, then resend the approval.
                If stamps remain after that, your Zoho Sign org is still on a <strong>trial</strong> —
                in Zoho Sign go to Settings → Subscription → Cancel trial (or upgrade), then send a new request.
            </div>
        @else
            <div class="alert alert-info" role="alert">
                Live mode is on (no ERP testing watermark). If pages still show
                <em>Zoho Sign Document ID</em> / <em>For demo purpose only</em>, the connected Zoho account is on a trial plan —
                cancel the trial or upgrade in Zoho Sign, then resend (old trial documents keep the stamp).
            </div>
        @endif

        <div class="row">
            <div class="col-md-7">
                <section class="zoho-sign-card">
                    <div class="zoho-sign-card__header">
                        <div class="zoho-sign-status">
                            <div class="zoho-sign-status__icon {{ $connected ? 'connected' : 'disconnected' }}">
                                <i class="{{ $connected ? 'voyager-check' : 'voyager-x' }}"></i>
                            </div>
                            <div>
                                <h2>{{ $connected ? 'Zoho Sign is connected' : 'Zoho Sign is not connected' }}</h2>
                                <p>
                                    {{ $connected
                                        ? 'Artwork approval documents can use the saved Zoho OAuth connection.'
                                        : 'Connect an administrator-owned Zoho Sign account to get started.' }}
                                </p>
                            </div>
                        </div>
                        <span class="label label-{{ $connected ? 'success' : 'danger' }}">
                            {{ $connected ? 'CONNECTED' : 'DISCONNECTED' }}
                        </span>
                    </div>

                    <div class="zoho-sign-card__body">
                        @if (!empty($activeClientProfile))
                            <p class="zoho-sign-note" style="margin-top: 0;">
                                Active OAuth app:
                                <strong>{{ $activeClientProfile->account_name }}</strong>
                                @if ($activeClientProfile->account_email)
                                    &lt;{{ $activeClientProfile->account_email }}&gt;
                                @endif
                                (<code>{{ $activeClientProfile->maskedClientId() }}</code>)
                            </p>
                        @else
                            <p class="zoho-sign-note" style="margin-top: 0;">
                                No active client profile — add one in the Client credentials tab before connecting.
                            </p>
                        @endif

                        <div class="zoho-sign-actions">
                            @if ($configurationReady)
                                <a href="{{ $connect_url }}" class="btn btn-primary">
                                    <i class="voyager-plug"></i>
                                    {{ $connected ? 'Reconnect Zoho Sign' : 'Connect Zoho Sign' }}
                                </a>
                            @else
                                <button type="button" class="btn btn-primary" disabled>
                                    <i class="voyager-plug"></i> Connect Zoho Sign
                                </button>
                            @endif

                            @if ($connected)
                                <form method="POST"
                                      action="{{ route('admin.zoho-sign.disconnect') }}"
                                      onsubmit="return confirm('Disconnect Zoho Sign? Artwork approval requests will stop using this connection.');">
                                    @csrf
                                    <button type="submit" class="btn btn-danger">
                                        <i class="voyager-power"></i> Disconnect
                                    </button>
                                </form>
                            @endif
                        </div>

                        <p class="zoho-sign-note">
                            Reconnecting replaces the stored OAuth credentials. Existing artwork approval records are not removed.
                            Switching the active client profile also disconnects OAuth automatically.
                        </p>
                    </div>
                </section>
            </div>

            <div class="col-md-5">
                <section class="zoho-sign-card">
                    <div class="zoho-sign-card__header">
                        <h3>Configuration</h3>
                    </div>
                    <div class="zoho-sign-card__body">
                        <dl class="row zoho-sign-details">
                            <dt class="col-sm-6">Integration</dt>
                            <dd class="col-sm-6">
                                <span class="label label-{{ $enabled ? 'success' : 'default' }}">
                                    {{ $enabled ? 'Enabled' : 'Disabled' }}
                                </span>
                            </dd>

                            <dt class="col-sm-6">Mode</dt>
                            <dd class="col-sm-6">
                                <span class="label label-{{ $testing ? 'warning' : 'primary' }}">
                                    {{ $testing ? 'Testing' : 'Live' }}
                                </span>
                            </dd>

                            <dt class="col-sm-6">OAuth settings</dt>
                            <dd class="col-sm-6">
                                <span class="label label-{{ $configurationReady ? 'success' : 'danger' }}">
                                    {{ $configurationReady ? 'Ready' : 'Incomplete' }}
                                </span>
                            </dd>

                            <dt class="col-sm-6">Webhook secret</dt>
                            <dd class="col-sm-6">
                                <span class="label label-{{ $webhookConfigured ? 'success' : 'warning' }}">
                                    {{ $webhookConfigured ? 'Configured' : 'Missing' }}
                                </span>
                            </dd>

                            <dt class="col-sm-6">Sign every page</dt>
                            <dd class="col-sm-6">
                                <span class="label label-{{ config('zoho_sign.sign_every_page') ? 'info' : 'default' }}">
                                    {{ config('zoho_sign.sign_every_page') ? 'On' : 'Off' }}
                                </span>
                            </dd>

                            <dt class="col-sm-6">Require OTP</dt>
                            <dd class="col-sm-6">
                                <span class="label label-{{ config('zoho_sign.require_otp') ? 'info' : 'default' }}">
                                    {{ config('zoho_sign.require_otp') ? 'On' : 'Off' }}
                                </span>
                            </dd>

                            @if ($account)
                                <dt class="col-sm-6">Connected / updated</dt>
                                <dd class="col-sm-6">{{ optional($account->updated_at)->format('M j, Y g:i A') ?: 'Unknown' }}</dd>

                                <dt class="col-sm-6">Access token expires</dt>
                                <dd class="col-sm-6">
                                    {{ optional($account->access_token_expires_at)->format('M j, Y g:i A') ?: 'Unknown' }}
                                    <span class="text-muted">(refreshes automatically)</span>
                                </dd>
                            @endif

                            <dt class="col-sm-6 last-row">OAuth callback URL</dt>
                            <dd class="col-sm-6 last-row"><code>{{ $callbackUrl }}</code></dd>

                            <dt class="col-sm-6 last-row">V6 webhook URL</dt>
                            <dd class="col-sm-6 last-row"><code>{{ url('/api/zoho-sign/webhook') }}</code></dd>
                        </dl>
                    </div>
                </section>
            </div>
        </div>

        <section class="zoho-sign-card">
            <div class="zoho-sign-card__header" style="border-bottom: 0; padding-bottom: 0;">
                <div>
                    <h3>Settings &amp; client credentials</h3>
                    <p class="subtitle">All Zoho Sign options are stored in the database. Client ID / Secret come from the active client profile.</p>
                </div>
            </div>
            <div class="zoho-sign-card__body" style="padding-top: 8px;">
                <ul class="nav nav-tabs zoho-sign-nav-tabs" role="tablist">
                    <li role="presentation" class="{{ request('tab') === 'clients' ? '' : 'active' }}">
                        <a href="#zoho-sign-tab-settings" aria-controls="zoho-sign-tab-settings" role="tab" data-toggle="tab">
                            Integration settings
                        </a>
                    </li>
                    <li role="presentation" class="{{ request('tab') === 'clients' ? 'active' : '' }}">
                        <a href="#zoho-sign-tab-clients" aria-controls="zoho-sign-tab-clients" role="tab" data-toggle="tab">
                            Client credentials
                            @if (!empty($activeClientProfile))
                                <span class="label zoho-sign-badge-active">1 active</span>
                            @endif
                        </a>
                    </li>
                </ul>

                <div class="tab-content zoho-sign-tab-pane">
                    <div role="tabpanel" class="tab-pane {{ request('tab') === 'clients' ? '' : 'active' }}" id="zoho-sign-tab-settings">
                        <div class="zoho-sign-actions" style="margin: 12px 0 8px; justify-content: flex-end;">
                            <form method="POST"
                                  action="{{ route('admin.zoho-sign.settings.import-env') }}"
                                  onsubmit="return confirm('Load built-in defaults into the database settings table? Existing DB values for those keys will be overwritten.');">
                                @csrf
                                <button type="submit" class="btn btn-default" @if (empty($settingsTablesReady)) disabled @endif>
                                    <i class="voyager-refresh"></i> Load defaults
                                </button>
                            </form>
                        </div>
                        <form method="POST" action="{{ route('admin.zoho-sign.settings.save') }}" class="zoho-sign-inline-form">
                            @csrf
                            @foreach ($settingGroups as $groupKey => $groupLabel)
                                @php
                                    $groupKeys = array_keys(array_filter($settingDefinitions, function ($def) use ($groupKey) {
                                        return ($def['group'] ?? '') === $groupKey;
                                    }));
                                @endphp
                                @if (count($groupKeys))
                                    <div class="zoho-sign-group-title">{{ $groupLabel }}</div>
                                    @foreach ($groupKeys as $settingKey)
                                        @php
                                            $def = $settingDefinitions[$settingKey];
                                            $value = $formValues[$settingKey] ?? null;
                                            $source = $settingSources[$settingKey] ?? 'env';
                                        @endphp
                                        <div class="zoho-sign-setting-row">
                                            <div class="zoho-sign-setting-row__meta">
                                                <label for="zoho_setting_{{ $settingKey }}">{{ $def['label'] }}</label>
                                                @if (!empty($def['help']))
                                                    <p class="help">{{ $def['help'] }}</p>
                                                @endif
                                            </div>
                                            <div class="zoho-sign-setting-row__control">
                                                {{-- <span class="zoho-sign-source {{ $source }}" title="Effective source">{{ $source }}</span> --}}
                                                @if ($def['type'] === 'bool')
                                                    <input type="hidden" name="{{ $settingKey }}" value="0">
                                                    <label class="switch" style="margin: 0;">
                                                        <input id="zoho_setting_{{ $settingKey }}"
                                                               type="checkbox"
                                                               name="{{ $settingKey }}"
                                                               value="1"
                                                               @if (!empty($value)) checked @endif
                                                               @if (empty($settingsTablesReady)) disabled @endif>
                                                        <span class="slider round"></span>
                                                    </label>
                                                @elseif (!empty($def['secret']))
                                                    <input id="zoho_setting_{{ $settingKey }}"
                                                           type="password"
                                                           class="form-control"
                                                           name="{{ $settingKey }}"
                                                           value=""
                                                           autocomplete="new-password"
                                                           placeholder="{{ !empty($formValues[$settingKey . '_is_set']) ? '•••••••• (leave blank to keep)' : 'Enter secret' }}"
                                                           @if (empty($settingsTablesReady)) disabled @endif>
                                                @else
                                                    <input id="zoho_setting_{{ $settingKey }}"
                                                           type="{{ $def['type'] === 'int' ? 'number' : 'text' }}"
                                                           class="form-control"
                                                           name="{{ $settingKey }}"
                                                           value="{{ is_bool($value) ? ($value ? '1' : '0') : $value }}"
                                                           @if ($def['type'] === 'int') min="0" step="1" @endif
                                                           @if (empty($settingsTablesReady)) disabled @endif>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                @endif
                            @endforeach

                            <div class="zoho-sign-actions" style="margin-top: 18px;">
                                <button type="submit" class="btn btn-primary" @if (empty($settingsTablesReady)) disabled @endif>
                                    <i class="voyager-check"></i> Save settings
                                </button>
                            </div>
                        </form>
                    </div>

                    <div role="tabpanel" class="tab-pane {{ request('tab') === 'clients' ? 'active' : '' }}" id="zoho-sign-tab-clients">
                        <p class="zoho-sign-note" style="margin-top: 12px;">
                            Save multiple Zoho API console apps. Only one profile can be active.
                            Activating a different profile disconnects the current OAuth connection so you reconnect under the correct organization.
                            Client secrets are encrypted at rest.
                        </p>

                        <div class="table-responsive" style="margin-top: 16px;">
                            <table class="table table-hover table-striped zoho-sign-client-table" style="margin-bottom: 0;">
                                <thead>
                                    <tr>
                                        <th>Account</th>
                                        <th>Client ID</th>
                                        <th>Status</th>
                                        <th class="text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($clientProfiles as $profile)
                                        <tr>
                                            <td>
                                                <strong>{{ $profile->account_name }}</strong>
                                                @if ($profile->account_email)
                                                    <br><small>{{ $profile->account_email }}</small>
                                                @endif
                                            </td>
                                            <td><code>{{ $profile->maskedClientId() }}</code></td>
                                            <td>
                                                @if ($profile->is_active)
                                                    <span class="label label-success">Active</span>
                                                @else
                                                    <span class="label label-default">Inactive</span>
                                                @endif
                                            </td>
                                            <td class="text-right" style="white-space: nowrap;">
                                                <button type="button"
                                                        class="btn btn-sm btn-default"
                                                        data-toggle="collapse"
                                                        data-target="#edit-client-{{ $profile->id }}">
                                                    Edit
                                                </button>
                                                @unless ($profile->is_active)
                                                    <form method="POST"
                                                          action="{{ route('admin.zoho-sign.clients.activate', $profile) }}"
                                                          style="display: inline;"
                                                          onsubmit="return confirm('Activate this client? The current Zoho OAuth connection will be disconnected.');">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-primary">Activate</button>
                                                    </form>
                                                @endunless
                                                <form method="POST"
                                                      action="{{ route('admin.zoho-sign.clients.destroy', $profile) }}"
                                                      style="display: inline;"
                                                      onsubmit="return confirm('Delete this client profile?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                                </form>
                                            </td>
                                        </tr>
                                        <tr class="collapse" id="edit-client-{{ $profile->id }}">
                                            <td colspan="4" style="background: #fafbfc;">
                                                <form method="POST"
                                                      action="{{ route('admin.zoho-sign.clients.update', $profile) }}"
                                                      class="zoho-sign-inline-form"
                                                      style="max-width: 720px;">
                                                    @csrf
                                                    @method('PUT')
                                                    <div class="row">
                                                        <div class="col-sm-6">
                                                            <div class="form-group">
                                                                <label>Account name</label>
                                                                <input type="text" name="account_name" class="form-control" required value="{{ $profile->account_name }}">
                                                            </div>
                                                        </div>
                                                        <div class="col-sm-6">
                                                            <div class="form-group">
                                                                <label>Account email <span class="text-danger">*</span></label>
                                                                <input type="email" name="account_email" class="form-control" required value="{{ $profile->account_email }}">
                                                            </div>
                                                        </div>
                                                        <div class="col-sm-6">
                                                            <div class="form-group">
                                                                <label>Client ID</label>
                                                                <input type="text" name="client_id" class="form-control" required value="{{ $profile->client_id }}">
                                                            </div>
                                                        </div>
                                                        <div class="col-sm-6">
                                                            <div class="form-group">
                                                                <label>Client secret</label>
                                                                <input type="password" name="client_secret" class="form-control" autocomplete="new-password" placeholder="Leave blank to keep current">
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <button type="submit" class="btn btn-primary btn-sm">
                                                        <i class="voyager-check"></i> Update profile
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center text-muted" style="padding: 24px;">
                                                No client profiles yet. Add one below to connect Zoho Sign.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <hr style="margin: 24px 0;">
                        <h4 style="margin-top: 0;">Add client profile</h4>
                        <form method="POST" action="{{ route('admin.zoho-sign.clients.store') }}" class="zoho-sign-inline-form" style="max-width: 860px;">
                            @csrf
                            <div class="row">
                                <div class="col-sm-6">
                                    <div class="form-group">
                                        <label for="new_account_name">Account name</label>
                                        <input id="new_account_name" type="text" name="account_name" class="form-control" required placeholder="e.g. Print247 Production" @if (empty($settingsTablesReady)) disabled @endif>
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="form-group">
                                        <label for="new_account_email">Account email <span class="text-danger">*</span></label>
                                        <input id="new_account_email" type="email" name="account_email" class="form-control" required placeholder="zoho-admin@example.com" @if (empty($settingsTablesReady)) disabled @endif>
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="form-group">
                                        <label for="new_client_id">Client ID</label>
                                        <input id="new_client_id" type="text" name="client_id" class="form-control" required @if (empty($settingsTablesReady)) disabled @endif>
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="form-group">
                                        <label for="new_client_secret">Client secret</label>
                                        <input id="new_client_secret" type="password" name="client_secret" class="form-control" required autocomplete="new-password" @if (empty($settingsTablesReady)) disabled @endif>
                                    </div>
                                </div>
                            </div>
                            <div class="checkbox" style="margin-bottom: 16px;">
                                <label>
                                    <input type="checkbox" name="activate" value="1" @if ($clientProfiles->isEmpty()) checked @endif @if (empty($settingsTablesReady)) disabled @endif>
                                    Activate this profile immediately (disconnects current OAuth if switching)
                                </label>
                            </div>
                            <button type="submit" class="btn btn-success" @if (empty($settingsTablesReady)) disabled @endif>
                                <i class="voyager-plus"></i> Save client profile
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </section>

        <section class="zoho-sign-card">
            <div class="zoho-sign-card__header">
                <div>
                    <h3>Recent Artwork Signature Agreements</h3>
                    <p class="zoho-sign-note">The latest 50 Zoho Sign transactions, including superseded and failed requests.</p>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover table-striped" style="margin-bottom: 0;">
                    <thead>
                        <tr>
                            <th>Status</th>
                            <th>Order / Proof</th>
                            <th>Customer</th>
                            <th>Zoho Request ID</th>
                            <th>Lifecycle</th>
                            <th class="text-right">Evidence</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentAgreements as $agreement)
                            @php
                                $orderReference = data_get($agreement->spec_snapshot, 'order_reference')
                                    ?: data_get($agreement->spec_snapshot, 'serial')
                                    ?: optional($agreement->pdf)->serial;
                                $statusTone = in_array($agreement->status, [
                                    App\Models\ArtworkSignatureAgreement::SIGNED,
                                ], true) ? 'success' : (in_array($agreement->status, [
                                    App\Models\ArtworkSignatureAgreement::FAILED,
                                    App\Models\ArtworkSignatureAgreement::DECLINED,
                                ], true) ? 'danger' : (in_array($agreement->status, [
                                    App\Models\ArtworkSignatureAgreement::SUPERSEDED,
                                    App\Models\ArtworkSignatureAgreement::SIGNED_SUPERSEDED,
                                    App\Models\ArtworkSignatureAgreement::EXPIRED,
                                    App\Models\ArtworkSignatureAgreement::CANCELLED,
                                ], true) ? 'warning' : 'info'));
                                $layout = data_get($agreement->spec_snapshot, 'document_layout');
                                $downloadRoute = $layout === App\Services\ZohoSign\V6ProofAgreementDocument::LAYOUT_VERSION
                                    ? 'pdf.approval.v6.signature-download'
                                    : ($layout === App\Services\ZohoSign\V5ProofAgreementDocument::LAYOUT_VERSION
                                        ? 'pdf.approval.v5.signature-download'
                                        : ($layout === App\Services\ZohoSign\V4ProofAgreementDocument::LAYOUT_VERSION
                                            ? 'pdf.approval.v4.signature-download'
                                            : 'pdf.approval.v3.signature-download'));
                            @endphp
                            <tr>
                                <td><span class="label label-{{ $statusTone }}">{{ str_replace('_', ' ', $agreement->status) }}</span></td>
                                <td>
                                    <strong>{{ $orderReference ?: 'Unknown order' }}</strong><br>
                                    <small>Proof #{{ $agreement->proof_version }}, V{{ $agreement->proof_version }}</small>
                                </td>
                                <td>
                                    {{ $agreement->signer_name }}<br>
                                    <small>{{ $agreement->signer_email }}</small>
                                </td>
                                <td><code>{{ $agreement->provider_request_id ?: 'Not created' }}</code></td>
                                <td>
                                    <small>Sent: {{ optional($agreement->submitted_at)->format('M j, Y g:i A') ?: 'Pending' }}</small><br>
                                    @if($agreement->viewed_at)<small>Viewed: {{ $agreement->viewed_at->format('M j, Y g:i A') }}</small><br>@endif
                                    @if($agreement->completed_at)<small>Completed: {{ $agreement->completed_at->format('M j, Y g:i A') }}</small>@endif
                                </td>
                                <td class="text-right">
                                    @if ($agreement->status === App\Models\ArtworkSignatureAgreement::SIGNED && optional($agreement->pdf)->serial)
                                        @if ($agreement->signed_document_path)
                                            <a href="{{ route($downloadRoute, [optional($agreement->pdf)->serial, $agreement->public_id, 'signed']) }}" class="btn btn-sm btn-primary">Signed PDF</a>
                                        @endif
                                        @if ($agreement->completion_certificate_path)
                                            <a href="{{ route($downloadRoute, [optional($agreement->pdf)->serial, $agreement->public_id, 'certificate']) }}" class="btn btn-sm btn-default">Certificate</a>
                                        @endif
                                    @else
                                        <span class="text-muted">Not available</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted" style="padding: 28px;">No artwork signature agreements have been created yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@stop
