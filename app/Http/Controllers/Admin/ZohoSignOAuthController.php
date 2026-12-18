<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ArtworkSignatureAgreement;
use App\Models\IntegrationOAuthAccount;
use App\Models\ZohoSignClientProfile;
use App\Services\ZohoSign\ZohoSignOAuthService;
use App\Services\ZohoSign\ZohoSignSettingsService;
use Illuminate\Http\Request;
use Throwable;

class ZohoSignOAuthController extends Controller
{
    private ZohoSignOAuthService $oauth;

    private ZohoSignSettingsService $settings;

    public function __construct(ZohoSignOAuthService $oauth, ZohoSignSettingsService $settings)
    {
        $this->oauth = $oauth;
        $this->settings = $settings;
    }

    public function status(Request $request)
    {
        $this->authorizeAdministrator();
        $this->settings->applyToConfig();

        $account = IntegrationOAuthAccount::query()
            ->where('provider', 'zoho_sign')
            ->whereNotNull('refresh_token')
            ->first([
                'id',
                'provider',
                'access_token_expires_at',
                'accounts_domain',
                'scopes',
                'metadata',
                'created_at',
                'updated_at',
            ]);

        $connection = $this->oauth->connectedAccountSummary();
        $connected = $connection['connected'] && $connection['credentials_match'];

        $missingConfiguration = [];
        foreach ([
            'client_id' => 'Client ID (active client profile)',
            'client_secret' => 'Client Secret (active client profile)',
            'redirect_uri' => 'Redirect URI',
        ] as $key => $label) {
            if (!trim((string) config('zoho_sign.' . $key))) {
                $missingConfiguration[] = $label;
            }
        }

        $status = [
            'enabled' => (bool) config('zoho_sign.enabled'),
            'connected' => $connected,
            'testing' => (bool) config('zoho_sign.testing'),
            'connect_url' => route('admin.zoho-sign.connect'),
        ];

        if ($request->expectsJson()) {
            return response()->json($status + ['connection' => $connection]);
        }

        $recentAgreements = ArtworkSignatureAgreement::query()
            ->with(['pdf' => function ($query) {
                $query->withoutGlobalScopes()->select('id', 'serial');
            }])
            ->latest('id')
            ->limit(50)
            ->get([
                'id',
                'public_id',
                'pdf_id',
                'proof_version',
                'provider',
                'status',
                'spec_snapshot',
                'signer_name',
                'signer_email',
                'provider_request_id',
                'signed_document_path',
                'completion_certificate_path',
                'signed_at',
                'created_at',
            ]);

        $settingDefinitions = ZohoSignSettingsService::definitions();
        $settingGroups = ZohoSignSettingsService::groupLabels();
        $formValues = $this->settings->formValues();
        $settingSources = [];
        foreach (array_keys($settingDefinitions) as $key) {
            $settingSources[$key] = $this->settings->sourceLabel($key);
        }

        return view('admin.integrations.zoho-sign', $status + [
            'account' => $connected ? $account : null,
            'connection' => $connection,
            'configurationReady' => $missingConfiguration === [],
            'missingConfiguration' => $missingConfiguration,
            'webhookConfigured' => trim((string) config('zoho_sign.webhook_secret')) !== '',
            'callbackUrl' => route('admin.zoho-sign.callback'),
            'recentAgreements' => $recentAgreements,
            'clientProfiles' => $this->settings->clientProfiles(),
            'activeClientProfile' => $this->settings->activeClientProfile(),
            'settingDefinitions' => $settingDefinitions,
            'settingGroups' => $settingGroups,
            'formValues' => $formValues,
            'settingSources' => $settingSources,
            'settingsTablesReady' => $this->settings->tablesReady(),
        ]);
    }

    public function saveSettings(Request $request)
    {
        $this->authorizeAdministrator();
        abort_unless($this->settings->tablesReady(), 503, 'Zoho Sign settings tables are not migrated yet.');

        $rules = [];
        foreach (ZohoSignSettingsService::definitions() as $key => $definition) {
            switch ($definition['type']) {
                case 'bool':
                    $rules[$key] = ['nullable'];
                    break;
                case 'int':
                    $rules[$key] = ['nullable', 'integer', 'min:0'];
                    break;
                default:
                    $rules[$key] = ['nullable', 'string', 'max:5000'];
                    break;
            }
        }

        $validated = $request->validate($rules);
        $this->settings->saveSettings($validated + $request->only(array_keys(ZohoSignSettingsService::definitions())));

        return redirect()->route('admin.zoho-sign.status', ['tab' => 'settings'])->with([
            'alert-type' => 'success',
            'message' => 'Zoho Sign settings saved.',
        ]);
    }

    public function storeClient(Request $request)
    {
        $this->authorizeAdministrator();
        abort_unless($this->settings->tablesReady(), 503, 'Zoho Sign settings tables are not migrated yet.');

        $validated = $request->validate([
            'account_name' => ['required', 'string', 'max:191'],
            'account_email' => ['required', 'email', 'max:191'],
            'client_id' => ['required', 'string', 'max:255'],
            'client_secret' => ['required', 'string', 'max:500'],
            'activate' => ['nullable', 'boolean'],
        ]);

        $validated['activate'] = $request->boolean('activate');
        $this->settings->createClientProfile($validated);

        $message = $validated['activate']
            ? 'Client profile saved and activated. Existing OAuth connection was disconnected — reconnect with the new app.'
            : 'Client profile saved.';

        return redirect()->route('admin.zoho-sign.status', ['tab' => 'clients'])->with([
            'alert-type' => 'success',
            'message' => $message,
        ]);
    }

    public function updateClient(Request $request, ZohoSignClientProfile $profile)
    {
        $this->authorizeAdministrator();
        abort_unless($this->settings->tablesReady(), 503, 'Zoho Sign settings tables are not migrated yet.');

        $validated = $request->validate([
            'account_name' => ['required', 'string', 'max:191'],
            'account_email' => ['required', 'email', 'max:191'],
            'client_id' => ['required', 'string', 'max:255'],
            'client_secret' => ['nullable', 'string', 'max:500'],
        ]);

        $this->settings->updateClientProfile($profile, $validated);

        return redirect()->route('admin.zoho-sign.status', ['tab' => 'clients'])->with([
            'alert-type' => 'success',
            'message' => 'Client profile updated.' . ($profile->fresh()->is_active && $request->filled('client_secret')
                ? ' Active credentials changed — reconnect Zoho Sign if needed.'
                : ''),
        ]);
    }

    public function activateClient(ZohoSignClientProfile $profile)
    {
        $this->authorizeAdministrator();
        abort_unless($this->settings->tablesReady(), 503, 'Zoho Sign settings tables are not migrated yet.');

        $this->settings->activateClientProfile($profile);

        return redirect()->route('admin.zoho-sign.status', ['tab' => 'clients'])->with([
            'alert-type' => 'success',
            'message' => 'Active Zoho client switched to "' . $profile->account_name . '". OAuth was disconnected — click Connect Zoho Sign while logged into that Zoho account.',
        ]);
    }

    public function destroyClient(ZohoSignClientProfile $profile)
    {
        $this->authorizeAdministrator();
        abort_unless($this->settings->tablesReady(), 503, 'Zoho Sign settings tables are not migrated yet.');

        $name = $profile->account_name;
        $wasActive = (bool) $profile->is_active;
        $this->settings->deleteClientProfile($profile);

        return redirect()->route('admin.zoho-sign.status', ['tab' => 'clients'])->with([
            'alert-type' => 'success',
            'message' => 'Client profile "' . $name . '" deleted.'
                . ($wasActive ? ' OAuth was disconnected.' : ''),
        ]);
    }

    public function importFromEnv()
    {
        $this->authorizeAdministrator();
        abort_unless($this->settings->tablesReady(), 503, 'Zoho Sign settings tables are not migrated yet.');

        $imported = $this->settings->importEnvFallbacksToDatabase();

        return redirect()->route('admin.zoho-sign.status', ['tab' => 'settings'])->with([
            'alert-type' => 'success',
            'message' => 'Loaded ' . $imported . ' default setting(s) into the database.',
        ]);
    }

    public function connect()
    {
        $this->authorizeAdministrator();
        $this->settings->applyToConfig();

        return redirect()->away($this->oauth->authorizationUrl());
    }

    public function callback(Request $request)
    {
        $this->authorizeAdministrator();
        $this->settings->applyToConfig();
        $request->validate(['code' => 'required|string', 'state' => 'required|string']);

        try {
            $this->oauth->exchangeAuthorizationCode($request->input('code'), $request->input('state'));
            return redirect()->route('admin.zoho-sign.status')->with([
                'alert-type' => 'success',
                'message' => 'Zoho Sign connected successfully.',
            ]);
        } catch (Throwable $exception) {
            report($exception);
            return redirect()->route('admin.zoho-sign.status')->with([
                'alert-type' => 'error',
                'message' => 'Zoho Sign connection failed: ' . $exception->getMessage(),
            ]);
        }
    }

    public function disconnect(Request $request)
    {
        $this->authorizeAdministrator();
        $this->oauth->disconnect();

        if ($request->expectsJson()) {
            return response()->json(['status' => 'success', 'message' => 'Zoho Sign disconnected.']);
        }

        return redirect()->route('admin.zoho-sign.status')->with([
            'alert-type' => 'success',
            'message' => 'Zoho Sign disconnected successfully.',
        ]);
    }

    private function authorizeAdministrator(): void
    {
        abort_unless(auth()->check() && checkUserRoles('admin', 'developer'), 403);
    }
}
