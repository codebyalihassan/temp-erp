<?php

namespace App\Services\ZohoSign;

use App\Models\IntegrationOAuthAccount;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class ZohoSignOAuthService
{
    private const PROVIDER = 'zoho_sign';

    public function authorizationUrl(): string
    {
        $this->assertClientConfiguration();
        $state = Str::random(64);
        session(['zoho_sign_oauth_state' => $state]);

        return config('zoho_sign.accounts_url') . '/oauth/v2/auth?' . http_build_query([
            'scope' => config('zoho_sign.scopes'),
            'client_id' => config('zoho_sign.client_id'),
            'state' => $state,
            'response_type' => 'code',
            'redirect_uri' => config('zoho_sign.redirect_uri'),
            'access_type' => 'offline',
            'prompt' => 'consent',
        ]);
    }

    public function exchangeAuthorizationCode(string $code, string $state): IntegrationOAuthAccount
    {
        $expected = (string) session()->pull('zoho_sign_oauth_state');
        if ($expected === '' || !hash_equals($expected, $state)) {
            throw new RuntimeException('The Zoho Sign OAuth state is invalid or expired.');
        }

        $this->assertClientConfiguration();
        $response = Http::asForm()->timeout(20)->post(config('zoho_sign.accounts_url') . '/oauth/v2/token', [
            'grant_type' => 'authorization_code',
            'client_id' => config('zoho_sign.client_id'),
            'client_secret' => config('zoho_sign.client_secret'),
            'redirect_uri' => config('zoho_sign.redirect_uri'),
            'code' => $code,
        ]);

        // Always replace the previous org connection when connecting a new app/account.
        $this->disconnect();

        return $this->storeTokenResponse($response->json() ?: [], null, $response->successful());
    }

    public function accessToken(bool $forceRefresh = false): string
    {
        $account = IntegrationOAuthAccount::where('provider', self::PROVIDER)->first();
        if (!$account) {
            throw new RuntimeException('Zoho Sign has not been connected by an administrator.');
        }

        if ($this->credentialsChanged($account)) {
            $this->disconnect();
            throw new RuntimeException(
                'Zoho Sign OAuth app credentials changed. Disconnect is automatic — open Admin → Zoho Sign and Connect again while logged into the new Zoho account.'
            );
        }

        if (!$forceRefresh && $account->access_token && $account->access_token_expires_at && $account->access_token_expires_at->gt(now()->addMinutes(2))) {
            $this->ensureClientIdHash($account);

            return $account->access_token;
        }

        return Cache::lock('zoho-sign-oauth-refresh', 30)->block(10, function () use ($forceRefresh) {
            $fresh = IntegrationOAuthAccount::where('provider', self::PROVIDER)->first();
            if (!$fresh || !$fresh->refresh_token) {
                throw new RuntimeException('Zoho Sign refresh credentials are unavailable. Reconnect the integration.');
            }

            if ($this->credentialsChanged($fresh)) {
                $this->disconnect();
                throw new RuntimeException(
                    'Zoho Sign OAuth app credentials changed. Open Admin → Zoho Sign and Connect again with the new account.'
                );
            }

            if (!$forceRefresh && $fresh->access_token && $fresh->access_token_expires_at && $fresh->access_token_expires_at->gt(now()->addMinutes(2))) {
                $this->ensureClientIdHash($fresh);

                return $fresh->access_token;
            }

            $this->assertClientConfiguration();
            $response = Http::asForm()->timeout(20)->post(config('zoho_sign.accounts_url') . '/oauth/v2/token', [
                'grant_type' => 'refresh_token',
                'client_id' => config('zoho_sign.client_id'),
                'client_secret' => config('zoho_sign.client_secret'),
                'refresh_token' => $fresh->refresh_token,
            ]);

            return $this->storeTokenResponse($response->json() ?: [], $fresh, $response->successful())->access_token;
        });
    }

    public function isConnected(): bool
    {
        $account = IntegrationOAuthAccount::where('provider', self::PROVIDER)
            ->whereNotNull('refresh_token')
            ->first();

        return $account && !$this->credentialsChanged($account);
    }

    public function disconnect(): void
    {
        IntegrationOAuthAccount::where('provider', self::PROVIDER)->delete();
    }

    public function connectedAccountSummary(): array
    {
        $account = IntegrationOAuthAccount::where('provider', self::PROVIDER)
            ->whereNotNull('refresh_token')
            ->first();
        if (!$account) {
            return [
                'connected' => false,
                'credentials_match' => true,
                'email' => null,
                'org' => null,
            ];
        }

        $metadata = is_array($account->metadata) ? $account->metadata : [];

        return [
            'connected' => true,
            'credentials_match' => !$this->credentialsChanged($account),
            'email' => $metadata['user_email'] ?? null,
            'org' => $metadata['org_name'] ?? null,
            'connected_at' => optional($account->updated_at)->toDateTimeString(),
        ];
    }

    private function storeTokenResponse(array $payload, ?IntegrationOAuthAccount $account, bool $successful): IntegrationOAuthAccount
    {
        if (!$successful || empty($payload['access_token'])) {
            throw new RuntimeException('Zoho Sign OAuth failed: ' . ($payload['error'] ?? 'unknown response'));
        }

        $account = $account ?: IntegrationOAuthAccount::firstOrNew(['provider' => self::PROVIDER]);
        $account->access_token = $payload['access_token'];
        if (!empty($payload['refresh_token'])) {
            $account->refresh_token = $payload['refresh_token'];
        }
        $account->access_token_expires_at = now()->addSeconds(max(60, (int) ($payload['expires_in'] ?? 3600)));
        $account->accounts_domain = config('zoho_sign.accounts_url');
        $account->scopes = config('zoho_sign.scopes');

        $identity = $this->fetchCurrentUserIdentity((string) $payload['access_token']);
        $account->metadata = array_filter([
            'api_domain' => $payload['api_domain'] ?? null,
            'token_type' => $payload['token_type'] ?? null,
            'client_id_hash' => $this->clientIdHash(),
            'user_email' => $identity['email'] ?? null,
            'org_name' => $identity['org'] ?? null,
            'connected_at' => now()->toIso8601String(),
        ], static function ($value) {
            return $value !== null && $value !== '';
        });
        $account->save();

        return $account;
    }

    private function fetchCurrentUserIdentity(string $accessToken): array
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Zoho-oauthtoken ' . $accessToken,
                'Accept' => 'application/json',
            ])->timeout(15)->get(rtrim((string) config('zoho_sign.api_url'), '/') . '/currentuser');

            $payload = $response->json();
            if (!$response->successful() || !is_array($payload)) {
                return [];
            }

            $user = $payload['users'] ?? $payload['user'] ?? $payload;
            if (isset($user[0]) && is_array($user[0])) {
                $user = $user[0];
            }

            return [
                'email' => $user['email'] ?? $user['email_id'] ?? data_get($payload, 'users.0.email'),
                'org' => $user['org_name'] ?? $user['organization_name'] ?? data_get($payload, 'organizations.0.organization_name'),
            ];
        } catch (Throwable $exception) {
            Log::channel('zoho-sign')->warning('Could not resolve Zoho Sign current user after OAuth.', [
                'message' => $exception->getMessage(),
            ]);

            return [];
        }
    }

    private function credentialsChanged(IntegrationOAuthAccount $account): bool
    {
        $stored = data_get($account->metadata, 'client_id_hash');
        // Legacy rows (no hash yet) stay connected; hash is backfilled on next successful token use.
        // Only force reconnect when a stored hash exists and no longer matches .env client_id.
        if (!$stored) {
            return false;
        }

        return !hash_equals((string) $stored, $this->clientIdHash());
    }

    private function ensureClientIdHash(IntegrationOAuthAccount $account): void
    {
        if (data_get($account->metadata, 'client_id_hash')) {
            return;
        }

        $metadata = is_array($account->metadata) ? $account->metadata : [];
        $metadata['client_id_hash'] = $this->clientIdHash();
        $account->metadata = $metadata;
        $account->save();
    }

    private function clientIdHash(): string
    {
        return hash('sha256', trim((string) config('zoho_sign.client_id')));
    }

    private function assertClientConfiguration(): void
    {
        foreach (['client_id', 'client_secret', 'redirect_uri'] as $key) {
            if (!trim((string) config('zoho_sign.' . $key))) {
                throw new RuntimeException('Zoho Sign OAuth configuration is incomplete.');
            }
        }
    }
}
