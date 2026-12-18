<?php

namespace App\Http\Middleware;

use App\Models\PartnerApiKey;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\IpUtils;

class CustomerAppTokenValidation
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethod('OPTIONS')) {
            $denied = $this->forbiddenIfClientNotAllowed($request);
            if ($denied !== null) {
                return $denied;
            }

            return response()->json([], 200)
                ->header('Access-Control-Allow-Origin', '*')
                ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
                ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Api-Key, X-Partner-Api-Key');
        }

        $denied = $this->forbiddenIfClientNotAllowed($request);
        if ($denied !== null) {
            return $denied;
        }

        $denied = $this->forbiddenIfPartnerApiKeyInvalidForWebOrigin($request);
        if ($denied !== null) {
            return $denied;
        }

        $plainToken = $this->extractBearerToken($request);

        if ($plainToken === null || $plainToken === '') {
            return response()->json([
                'status' => 'error',
                'message' => 'Token not provided',
            ], 401)
                ->header('Access-Control-Allow-Origin', '*');
        }

        $cachedPayload = $this->getCachedAuth($plainToken);
        if ($cachedPayload !== null) {
            $this->bindCustomerAppToRequest($request, $cachedPayload);

            return $next($request);
        }

        $remoteAuth = $this->validateTokenWithRemote($plainToken);
        if ($remoteAuth === null) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid token',
            ], 401)
                ->header('Access-Control-Allow-Origin', '*');
        }

        $cachedPayload = $this->putCachedAuth($plainToken, $remoteAuth);
        $this->bindCustomerAppToRequest($request, $cachedPayload);

        return $next($request);
    }

    /**
     * Allow if Origin or Referer matches an allowed web origin; otherwise require a whitelisted client IP.
     */
    private function forbiddenIfClientNotAllowed(Request $request): ?JsonResponse
    {
        $allowedOrigins = config('services.customer_app.allowed_origins', []);
        $allowedIps = config('services.customer_app.allowed_ips', []);

        if (! is_array($allowedOrigins)) {


            $allowedOrigins = [];
        }
        if (! is_array($allowedIps)) {
            $allowedIps = [];
        }

        if ($this->requestMatchesAllowedOrigin($request, $allowedOrigins)) {
            return null;
        }

        if ($this->clientIpIsAllowed($request, $allowedIps)) {
            return null;
        }

        return response()->json([
            'status' => 'error',
            'message' => 'Forbidden: client not allowed',
        ], 403)
            ->header('Access-Control-Allow-Origin', '*');
    }

    private function requestMatchesAllowedOrigin(Request $request, array $allowedOrigins): bool
    {
        if ($allowedOrigins === []) {
            return false;
        }

        $originHeader = $request->header('Origin');
        if (is_string($originHeader) && $originHeader !== '') {
            if ($this->originIsAllowed($originHeader, $allowedOrigins)) {
                return true;
            }
        }

        $referer = $request->header('Referer');
        if (is_string($referer) && $referer !== '') {
            $fromReferer = $this->originFromUrl($referer);
            if ($fromReferer !== null && $this->originIsAllowed($fromReferer, $allowedOrigins)) {
                return true;
            }
        }

        return false;
    }

    private function originIsAllowed(string $origin, array $allowedOrigins): bool
    {
        $normalized = $this->normalizeOrigin($origin);
        foreach ($allowedOrigins as $allowed) {
            if (! is_string($allowed) || $allowed === '') {
                continue;
            }
            if ($this->normalizeOrigin($allowed) === $normalized) {
                return true;
            }
        }

        return false;
    }

    private function normalizeOrigin(string $origin): string
    {
        $origin = trim($origin);
        $parts = parse_url($origin);
        if ($parts === false || ! isset($parts['scheme'], $parts['host'])) {
            return strtolower($origin);
        }

        $scheme = strtolower($parts['scheme']);
        $host = strtolower($parts['host']);
        $port = isset($parts['port']) ? (int) $parts['port'] : null;

        $defaultPort = ($scheme === 'https') ? 443 : (($scheme === 'http') ? 80 : null);
        if ($port === null || ($defaultPort !== null && $port === $defaultPort)) {
            return $scheme . '://' . $host;
        }

        return $scheme . '://' . $host . ':' . $port;
    }

    private function originFromUrl(string $url): ?string
    {
        $parts = parse_url($url);
        if ($parts === false || ! isset($parts['scheme'], $parts['host'])) {
            return null;
        }

        $scheme = $parts['scheme'];
        $host = $parts['host'];
        $port = isset($parts['port']) ? ':' . $parts['port'] : '';

        return $scheme . '://' . $host . $port;
    }

    private function clientIpIsAllowed(Request $request, array $allowedIps): bool
    {
        if ($allowedIps === []) {
            return false;
        }

        $clientIp = $request->ip();
        if (! is_string($clientIp) || $clientIp === '') {
            return false;
        }

        foreach ($allowedIps as $allowed) {
            if (! is_string($allowed) || $allowed === '') {
                continue;
            }
            if (strpos($allowed, '/') !== false) {
                if (IpUtils::checkIp($clientIp, $allowed)) {
                    return true;
                }
            } elseif ($clientIp === $allowed) {
                return true;
            }
        }

        return false;
    }

    /**
     * Browser / website requests: find PartnerApiKey by Origin/Referer domain, then verify api_key.
     */
    private function forbiddenIfPartnerApiKeyInvalidForWebOrigin(Request $request): ?JsonResponse
    {
        if (! $this->requestHasWebOrigin($request)) {
            return null;
        }

        $originUrl = $this->getWebOriginUrlForPartnerLookup($request);
        $record = $this->findPartnerRecordForOrigin($originUrl);
        if ($record === null) {
            return $this->partnerAuthenticationFailedResponse('Api key not found');
        }

        $partnerApiKeyValue = $this->extractPartnerApiKey($request);
        if ($partnerApiKeyValue === null || $partnerApiKeyValue === '') {
            return $this->partnerAuthenticationFailedResponse('Api key not found');
        }

        if (! hash_equals((string) $record->api_key, $partnerApiKeyValue)) {
            return $this->partnerAuthenticationFailedResponse('Invalid api key');
        }

        $request->attributes->set('partner_api_key_record', [
            'id' => $record->id,
            'domain' => $record->domain,
            'app_name' => $record->app_name,
            'app_key' => $record->app_key,
        ]);

        return null;
    }

    private function partnerAuthenticationFailedResponse(string $error): JsonResponse
    {
        return response()->json([
            'status' => 'error',
            'message' => 'Authentication failed',
            'error' => $error,
        ], 401)
            ->header('Access-Control-Allow-Origin', '*');
    }

    private function requestHasWebOrigin(Request $request): bool
    {
        $origin = $request->header('Origin');
        if (is_string($origin) && $origin !== '') {
            return true;
        }

        $referer = $request->header('Referer');

        return is_string($referer) && $referer !== '';
    }

    private function getWebOriginUrlForPartnerLookup(Request $request): ?string
    {
        $origin = $request->header('Origin');
        if (is_string($origin) && $origin !== '') {
            return $origin;
        }

        $referer = $request->header('Referer');
        if (is_string($referer) && $referer !== '') {
            return $this->originFromUrl($referer);
        }

        return null;
    }

    private function findPartnerRecordForOrigin(?string $originUrl): ?PartnerApiKey
    {
        if ($originUrl === null || $originUrl === '') {
            return null;
        }

        $requestHost = $this->hostFromDomainOrUrl($originUrl);
        if ($requestHost === null || $requestHost === '') {
            return null;
        }

        return PartnerApiKey::where('domain', $requestHost)->first();
    }

    private function hostFromDomainOrUrl(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        if (preg_match('#^https?://#i', $value)) {
            $host = parse_url($value, PHP_URL_HOST);

            return $host !== null && $host !== '' ? strtolower($host) : null;
        }

        $value = preg_replace('#/.*$#', '', $value);

        return strtolower($value);
    }

    private function extractPartnerApiKey(Request $request): ?string
    {
        foreach (['X-Partner-Api-Key', 'X-Api-Key'] as $headerName) {
            $v = $request->header($headerName);
            if (is_string($v) && trim($v) !== '') {
                return trim($v);
            }
        }

        $q = $request->query('partner_api_key');
        if (is_string($q) && trim($q) !== '') {
            return trim($q);
        }

        return null;
    }

    private function extractBearerToken(Request $request): ?string
    {
        $authHeader = $request->header('Authorization');
        if ($authHeader === null || $authHeader === '') {
            $param = $request->input('token');

            return is_string($param) ? trim($param) : null;
        }

        if (stripos($authHeader, 'Bearer ') === 0) {
            return trim(substr($authHeader, 7));
        }

        return trim($authHeader);
    }

    /**
     * One cache entry per token (key = sha256(token)). Payload: id, role, token, validated_at.
     *
     * @return array{id: mixed, role: mixed, validated_at: ?string, token?: string}|null
     */
    private function getCachedAuth(string $plainToken): ?array
    {
        $raw = Cache::get($this->cacheKeyForToken($plainToken));
        if (! is_array($raw) || ! isset($raw['id'], $raw['role'])) {
            return null;
        }

        if (isset($raw['token']) && is_string($raw['token']) && ! hash_equals($plainToken, $raw['token'])) {
            return null;
        }

        $validatedAt = isset($raw['validated_at']) && is_string($raw['validated_at'])
            ? $raw['validated_at']
            : (isset($raw['cached_at']) && is_string($raw['cached_at']) ? $raw['cached_at'] : null);

        return [
            'id' => $raw['id'],
            'role' => $raw['role'],
            'validated_at' => $validatedAt,
            'token' => isset($raw['token']) && is_string($raw['token']) ? $raw['token'] : $plainToken,
        ];
    }

    /**
     * @param  array{id: mixed, role: mixed}  $auth  From remote validator (user_id → id).
     * @return array{id: mixed, role: mixed, validated_at: string, token: string}
     */
    private function putCachedAuth(string $plainToken, array $auth): array
    {
        $payload = [
            'id' => $auth['id'],
            'role' => $auth['role'],
            'token' => $plainToken,
            'validated_at' => now()->toIso8601String(),
        ];

        $ttl = (int) config('services.customer_app.cache_ttl_seconds', 86400);
        $key = $this->cacheKeyForToken($plainToken);

        if ($ttl <= 0) {
            Cache::forever($key, $payload);
        } else {
            Cache::put($key, $payload, $ttl);
        }

        return $payload;
    }

    private function cacheKeyForToken(string $plainToken): string
    {
        return 'customer_app:auth:'.hash('sha256', $plainToken);
    }

    /**
     * @param  array{id: mixed, role: mixed, validated_at?: string, token?: string}  $auth
     */
    private function bindCustomerAppToRequest(Request $request, array $auth): void
    {
        $request->attributes->set('customer_app_auth', [
            'id' => $auth['id'],
            'role' => $auth['role'],
            'validated_at' => $auth['validated_at'] ?? null,
        ]);
    }

    /**
     * POST JSON { "token": "..." } → { "success": true, "data": { "user_id", "role" } }.
     *
     * @return array{id: mixed, role: mixed}|null
     */
    private function validateTokenWithRemote(string $plainToken): ?array
    {
        $url = config('services.customer_app.validate_url');
        if (! is_string($url) || $url === '') {
            Log::warning('Customer app token validation URL is not configured.');

            return null;
        }

        try {
            $response = Http::timeout(5)
                ->acceptJson()
                ->asJson()
                ->post($url, ['token' => $plainToken]);
        } catch (\Throwable $e) {
            Log::warning('Customer app token remote validation failed.', [
                'message' => $e->getMessage(),
            ]);

            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        $payload = $response->json();
        if (! is_array($payload) || ($payload['success'] ?? false) !== true) {
            return null;
        }

        $data = $payload['data'] ?? null;
        if (! is_array($data)) {
            return null;
        }

        $userId = $data['user_id'] ?? $data['id'] ?? null;
        $role = $data['role'] ?? null;

        if ($userId === null || $role === null || $role === '') {
            return null;
        }

        return [
            'id' => $userId,
            'role' => $role,
        ];
    }
}
