<?php

namespace App\Services\ZohoSign;

use App\Models\ZohoSignClientProfile;
use App\Models\ZohoSignSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

class ZohoSignSettingsService
{
    public const CACHE_KEY = 'zoho_sign.settings.resolved';
    public const CACHE_TTL_SECONDS = 300;

    /** @var array<string, mixed>|null */
    private ?array $baseValues = null;

    /**
     * Admin-managed setting definitions.
     * config_path uses dotted notation under the zoho_sign config tree.
     *
     * @return array<string, array{label: string, group: string, type: string, config_path: string, secret?: bool, help?: string}>
     */
    public static function definitions(): array
    {
        return [
            'enabled' => [
                'label' => 'Integration enabled',
                'group' => 'general',
                'type' => 'bool',
                'config_path' => 'enabled',
                'help' => 'When off, artwork approvals will not send Zoho Sign requests.',
            ],
            'testing' => [
                'label' => 'Testing mode',
                'group' => 'general',
                'type' => 'bool',
                'config_path' => 'testing',
                'help' => 'OFF for live docs. ON stamps “Zoho Sign Document ID” and “For demo purpose only” on every page. Zoho trial accounts also stamp this until you cancel the trial or upgrade.',
            ],
            'sign_every_page' => [
                'label' => 'Sign every page',
                'group' => 'signing',
                'type' => 'bool',
                'config_path' => 'sign_every_page',
                'help' => 'Place a signature field on every Final Specification page.',
            ],
            'require_otp' => [
                'label' => 'Require OTP',
                'group' => 'signing',
                'type' => 'bool',
                'config_path' => 'require_otp',
                'help' => 'Require recipient OTP verification before signing.',
            ],
            'verification_type' => [
                'label' => 'OTP verification type',
                'group' => 'signing',
                'type' => 'string',
                'config_path' => 'verification_type',
                'help' => 'Usually EMAIL. Used when Require OTP is enabled.',
            ],
            'terms_auto_check' => [
                'label' => 'Terms auto-check',
                'group' => 'signing',
                'type' => 'bool',
                'config_path' => 'terms_auto_check',
                'help' => 'Pre-check the V6 Terms & Conditions checkbox in Zoho Sign.',
            ],
            'expiration_days' => [
                'label' => 'Expiration days',
                'group' => 'signing',
                'type' => 'int',
                'config_path' => 'expiration_days',
            ],
            'reminder_period' => [
                'label' => 'Reminder period (days)',
                'group' => 'signing',
                'type' => 'int',
                'config_path' => 'reminder_period',
                'help' => 'How often Zoho sends signing reminders.',
            ],
            'redirect_uri' => [
                'label' => 'OAuth redirect URI',
                'group' => 'oauth',
                'type' => 'string',
                'config_path' => 'redirect_uri',
                'help' => 'Must match the redirect URI registered in the Zoho API console.',
            ],
            'accounts_url' => [
                'label' => 'Accounts URL',
                'group' => 'oauth',
                'type' => 'string',
                'config_path' => 'accounts_url',
                'help' => 'e.g. https://accounts.zoho.com',
            ],
            'api_url' => [
                'label' => 'API URL',
                'group' => 'oauth',
                'type' => 'string',
                'config_path' => 'api_url',
                'help' => 'e.g. https://sign.zoho.com/api/v1',
            ],
            'scopes' => [
                'label' => 'OAuth scopes',
                'group' => 'oauth',
                'type' => 'string',
                'config_path' => 'scopes',
            ],
            'webhook_secret' => [
                'label' => 'Webhook secret',
                'group' => 'security',
                'type' => 'string',
                'config_path' => 'webhook_secret',
                'secret' => true,
                'help' => 'Shared secret used to validate incoming Zoho webhook requests. Leave blank to keep the current value.',
            ],
            'post_sign_host' => [
                'label' => 'Post-sign host',
                'group' => 'oauth',
                'type' => 'string',
                'config_path' => 'post_sign_host',
            ],
            'queue_connection' => [
                'label' => 'Queue connection',
                'group' => 'queue',
                'type' => 'string',
                'config_path' => 'queue_connection',
            ],
            'queue' => [
                'label' => 'Queue name',
                'group' => 'queue',
                'type' => 'string',
                'config_path' => 'queue',
            ],
            'source_max_bytes' => [
                'label' => 'Source max bytes',
                'group' => 'documents',
                'type' => 'int',
                'config_path' => 'source_max_bytes',
            ],
            'source_allowed_hosts' => [
                'label' => 'Source allowed hosts',
                'group' => 'documents',
                'type' => 'list',
                'config_path' => 'source_allowed_hosts',
                'help' => 'Comma-separated hostnames allowed for remote artwork sources.',
            ],
            'v4_python_binary' => [
                'label' => 'V4 Python binary',
                'group' => 'v4_pdf',
                'type' => 'string',
                'config_path' => 'v4_pdf.python_binary',
            ],
            'v4_force_raster' => [
                'label' => 'V4 force raster',
                'group' => 'v4_pdf',
                'type' => 'bool',
                'config_path' => 'v4_pdf.force_raster',
            ],
            'v4_separate_artwork' => [
                'label' => 'V4 separate artwork',
                'group' => 'v4_pdf',
                'type' => 'bool',
                'config_path' => 'v4_pdf.separate_artwork',
            ],
        ];
    }

    public static function groupLabels(): array
    {
        return [
            'general' => 'General',
            'signing' => 'Signing options',
            'oauth' => 'OAuth & endpoints',
            'security' => 'Security',
            'queue' => 'Queue',
            'documents' => 'Documents',
            'v4_pdf' => 'V4 PDF generation',
        ];
    }

    /**
     * Snapshot env/file-backed config before DB overrides are applied.
     * Safe with `php artisan config:cache` (does not call env() at runtime).
     */
    public function captureBaseFromConfig(): void
    {
        if ($this->baseValues !== null) {
            return;
        }

        $config = config('zoho_sign', []);

        $this->baseValues = [
            'enabled' => (bool) ($config['enabled'] ?? false),
            'testing' => (bool) ($config['testing'] ?? false),
            'sign_every_page' => (bool) ($config['sign_every_page'] ?? true),
            'require_otp' => (bool) ($config['require_otp'] ?? false),
            'verification_type' => $config['verification_type'] ?? 'EMAIL',
            'terms_auto_check' => (bool) ($config['terms_auto_check'] ?? false),
            'expiration_days' => (int) ($config['expiration_days'] ?? 7),
            'reminder_period' => (int) ($config['reminder_period'] ?? 2),
            'redirect_uri' => $config['redirect_uri'] ?? null,
            'accounts_url' => $config['accounts_url'] ?? null,
            'api_url' => $config['api_url'] ?? null,
            'scopes' => $config['scopes'] ?? null,
            'webhook_secret' => $config['webhook_secret'] ?? null,
            'post_sign_host' => $config['post_sign_host'] ?? null,
            'queue_connection' => $config['queue_connection'] ?? null,
            'queue' => $config['queue'] ?? null,
            'source_max_bytes' => (int) ($config['source_max_bytes'] ?? 26214400),
            'source_allowed_hosts' => $config['source_allowed_hosts'] ?? [],
            'v4_python_binary' => data_get($config, 'v4_pdf.python_binary', 'python3'),
            'v4_force_raster' => (bool) data_get($config, 'v4_pdf.force_raster', false),
            'v4_separate_artwork' => (bool) data_get($config, 'v4_pdf.separate_artwork', false),
        ];
    }

    public function tablesReady(): bool
    {
        try {
            return Schema::hasTable('zoho_sign_settings')
                && Schema::hasTable('zoho_sign_client_profiles');
        } catch (Throwable $exception) {
            return false;
        }
    }

    /**
     * Merge DB settings (and active client profile) into runtime config.
     * Prefers DB when a row exists; otherwise keeps env-backed config values.
     */
    public function applyToConfig(): void
    {
        $this->captureBaseFromConfig();

        if (!$this->tablesReady()) {
            return;
        }

        $resolved = $this->resolvedValues();

        foreach (self::definitions() as $key => $definition) {
            if (!array_key_exists($key, $resolved)) {
                continue;
            }

            $value = $resolved[$key];
            if ($value === null) {
                continue;
            }

            config(['zoho_sign.' . $definition['config_path'] => $value]);
        }

        $profile = $this->activeClientProfile();
        if ($profile) {
            config([
                'zoho_sign.client_id' => $profile->client_id,
                'zoho_sign.client_secret' => $profile->client_secret,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function resolvedValues(bool $useCache = true): array
    {
        if (!$this->tablesReady()) {
            return $this->envFallbackValues();
        }

        if ($useCache) {
            return Cache::remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, function () {
                return $this->buildResolvedValues();
            });
        }

        return $this->buildResolvedValues();
    }

    /**
     * Values for the admin form: DB plain values with env fallbacks for empty keys.
     *
     * @return array<string, mixed>
     */
    public function formValues(): array
    {
        $env = $this->envFallbackValues();
        $stored = $this->storedPlainMap();
        $out = [];

        foreach (self::definitions() as $key => $definition) {
            if (array_key_exists($key, $stored) && $stored[$key] !== null && $stored[$key] !== '') {
                $out[$key] = $this->castStored($stored[$key], $definition['type']);
            } else {
                $out[$key] = $env[$key] ?? null;
            }

            if ($definition['type'] === 'list' && is_array($out[$key])) {
                $out[$key] = implode(', ', $out[$key]);
            }

            // Secrets: never echo plaintext into the form; use placeholder when set.
            if (!empty($definition['secret'])) {
                $hasDb = array_key_exists($key, $stored) && $stored[$key] !== null && $stored[$key] !== '';
                $hasEnv = !empty($env[$key]);
                $out[$key . '_is_set'] = $hasDb || $hasEnv;
                $out[$key] = '';
            }
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function saveSettings(array $input): void
    {
        foreach (self::definitions() as $key => $definition) {
            if (!array_key_exists($key, $input)) {
                // Unchecked checkboxes are absent from POST.
                if ($definition['type'] === 'bool') {
                    $this->persistSetting($key, '0', $definition);
                }
                continue;
            }

            $raw = $input[$key];

            if (!empty($definition['secret'])) {
                $raw = is_string($raw) ? trim($raw) : $raw;
                if ($raw === null || $raw === '') {
                    continue; // keep existing secret
                }
            }

            if ($definition['type'] === 'bool') {
                $raw = $this->normalizeBool($raw) ? '1' : '0';
            } elseif ($definition['type'] === 'list' && is_array($raw)) {
                $raw = implode(',', array_map('trim', $raw));
            } elseif ($definition['type'] === 'int') {
                $raw = (string) (int) $raw;
            } else {
                $raw = is_string($raw) ? trim($raw) : (string) $raw;
            }

            $this->persistSetting($key, $raw, $definition);
        }

        $this->forgetCache();
        $this->applyToConfig();
    }

    public function activeClientProfile(): ?ZohoSignClientProfile
    {
        if (!$this->tablesReady()) {
            return null;
        }

        return ZohoSignClientProfile::query()->active()->latest('id')->first();
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, ZohoSignClientProfile>
     */
    public function clientProfiles()
    {
        if (!$this->tablesReady()) {
            return ZohoSignClientProfile::query()->whereRaw('1 = 0')->get();
        }

        return ZohoSignClientProfile::query()->orderByDesc('is_active')->orderBy('account_name')->get();
    }

    /**
     * @param  array{account_name: string, account_email?: string|null, client_id: string, client_secret: string, activate?: bool}  $data
     */
    public function createClientProfile(array $data): ZohoSignClientProfile
    {
        $profile = new ZohoSignClientProfile([
            'account_name' => trim((string) $data['account_name']),
            'account_email' => isset($data['account_email']) ? trim((string) $data['account_email']) : null,
            'client_id' => trim((string) $data['client_id']),
            'client_secret' => (string) $data['client_secret'],
            'is_active' => false,
        ]);
        $profile->save();

        if (!empty($data['activate'])) {
            $this->activateClientProfile($profile);
        } else {
            $this->forgetCache();
            $this->applyToConfig();
        }

        return $profile;
    }

    /**
     * @param  array{account_name?: string, account_email?: string|null, client_id?: string, client_secret?: string|null}  $data
     */
    public function updateClientProfile(ZohoSignClientProfile $profile, array $data): ZohoSignClientProfile
    {
        if (array_key_exists('account_name', $data)) {
            $profile->account_name = trim((string) $data['account_name']);
        }
        if (array_key_exists('account_email', $data)) {
            $profile->account_email = $data['account_email'] !== null
                ? trim((string) $data['account_email'])
                : null;
        }
        if (array_key_exists('client_id', $data) && trim((string) $data['client_id']) !== '') {
            $profile->client_id = trim((string) $data['client_id']);
        }
        if (array_key_exists('client_secret', $data) && trim((string) ($data['client_secret'] ?? '')) !== '') {
            $profile->client_secret = (string) $data['client_secret'];
        }

        $credentialsChanged = $profile->isDirty(['client_id', 'client_secret']);
        $profile->save();

        if ($credentialsChanged && $profile->is_active) {
            app(ZohoSignOAuthService::class)->disconnect();
        }

        $this->forgetCache();
        $this->applyToConfig();

        return $profile;
    }

    public function activateClientProfile(ZohoSignClientProfile $profile): void
    {
        $previous = $this->activeClientProfile();
        $switching = !$previous || (int) $previous->id !== (int) $profile->id;

        ZohoSignClientProfile::query()->where('is_active', true)->update(['is_active' => false]);
        $profile->is_active = true;
        $profile->save();

        if ($switching) {
            app(ZohoSignOAuthService::class)->disconnect();
        }

        $this->forgetCache();
        $this->applyToConfig();
    }

    public function deleteClientProfile(ZohoSignClientProfile $profile): void
    {
        $wasActive = (bool) $profile->is_active;
        $profile->delete();

        if ($wasActive) {
            app(ZohoSignOAuthService::class)->disconnect();
        }

        $this->forgetCache();
        $this->applyToConfig();
    }

    public function forgetCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Copy current env/file-backed values into the settings table (skips blank secrets already stored).
     */
    public function importEnvFallbacksToDatabase(): int
    {
        $env = $this->envFallbackValues();
        $imported = 0;

        foreach (self::definitions() as $key => $definition) {
            if (!array_key_exists($key, $env)) {
                continue;
            }

            $value = $env[$key];
            if ($value === null) {
                continue;
            }

            if ($definition['type'] === 'list' && is_array($value)) {
                $value = implode(',', $value);
            } elseif ($definition['type'] === 'bool') {
                $value = $this->normalizeBool($value) ? '1' : '0';
            } else {
                $value = is_scalar($value) ? (string) $value : '';
            }

            if ($value === '' && !empty($definition['secret'])) {
                continue;
            }

            $this->persistSetting($key, $value, $definition);
            $imported++;
        }

        $this->forgetCache();
        $this->applyToConfig();

        return $imported;
    }

    public function sourceLabel(string $key): string
    {
        if (!$this->tablesReady()) {
            return 'default';
        }

        $exists = ZohoSignSetting::query()->where('key', $key)->whereNotNull('value')->exists();

        return $exists ? 'database' : 'default';
    }

    /**
     * @return array<string, mixed>
     */
    private function buildResolvedValues(): array
    {
        $env = $this->envFallbackValues();
        $stored = $this->storedPlainMap();
        $out = [];

        foreach (self::definitions() as $key => $definition) {
            if (array_key_exists($key, $stored) && $stored[$key] !== null && $stored[$key] !== '') {
                $out[$key] = $this->castStored($stored[$key], $definition['type']);
            } else {
                $out[$key] = $env[$key] ?? null;
            }
        }

        return $out;
    }

    /**
     * @return array<string, string|null>
     */
    private function storedPlainMap(): array
    {
        $map = [];
        foreach (ZohoSignSetting::query()->get() as $row) {
            /** @var ZohoSignSetting $row */
            $map[$row->key] = $row->plain_value;
        }

        return $map;
    }

    /**
     * Env/file-backed fallbacks captured before any DB merge.
     *
     * @return array<string, mixed>
     */
    private function envFallbackValues(): array
    {
        $this->captureBaseFromConfig();

        return $this->baseValues ?? [];
    }

    /**
     * @param  array{label: string, group: string, type: string, config_path: string, secret?: bool}  $definition
     */
    private function persistSetting(string $key, ?string $raw, array $definition): void
    {
        $row = ZohoSignSetting::query()->firstOrNew(['key' => $key]);
        $row->type = $definition['type'];
        $row->setPlainValue($raw, !empty($definition['secret']));
        $row->save();
    }

    /**
     * @return mixed
     */
    private function castStored(?string $value, string $type)
    {
        if ($value === null) {
            return null;
        }

        switch ($type) {
            case 'bool':
                return $this->normalizeBool($value);
            case 'int':
                return (int) $value;
            case 'list':
                return array_values(array_filter(array_map('trim', explode(',', $value))));
            default:
                return $value;
        }
    }

    /**
     * @param  mixed  $value
     */
    private function normalizeBool($value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return in_array(strtolower((string) $value), ['1', 'true', 'yes', 'on'], true);
    }
}
