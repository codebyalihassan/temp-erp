<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AuthenticateColorwingPortalOrderPrice
{
    public function handle(Request $request, Closure $next, string $mode = 'portal')
    {
        if ($mode === 'token') {
            if ($request->isMethod('OPTIONS')) {
                return $next($request);
            }

            $denied = $this->denyUnlessToken($request);
            if ($denied) {
                return $denied;
            }

            return $next($request);
        }

        $allowedHost = strtolower((string) config('colorwing_order_price.allowed_host', 'portal.colorwing.com'));

        if ($request->isMethod('OPTIONS')) {
            $originHost = $this->hostFromValue($request->headers->get('Origin'));
            if ($originHost !== $allowedHost) {
                return response()->json([
                    'success' => false,
                    'message' => 'Request is not from portal.colorwing.com.',
                ], 403);
            }

            return response('', 204)
                ->header('Access-Control-Allow-Origin', 'https://' . $allowedHost)
                ->header('Access-Control-Allow-Methods', 'POST, OPTIONS')
                ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Portal-Origin, Accept')
                ->header('Vary', 'Origin');
        }

        $portalHost = $this->requestPortalHost($request);
        if ($portalHost !== $allowedHost) {
            return response()->json([
                'success' => false,
                'message' => 'Order price is only available to portal.colorwing.com.',
            ], 403);
        }

        $denied = $this->denyUnlessToken($request);
        if ($denied) {
            return $denied;
        }

        return $next($request);
    }

    private function denyUnlessToken(Request $request)
    {
        $expected = (string) config('colorwing_order_price.token');
        if ($expected === '') {
            return response()->json([
                'success' => false,
                'message' => 'COLORWING_ORDER_PRICE_TOKEN is not configured.',
            ], 503);
        }

        $token = $this->bearerToken($request);
        if ($token === null || !hash_equals($expected, $token)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or missing API token.',
            ], 401);
        }

        return null;
    }

    private function requestPortalHost(Request $request): ?string
    {
        foreach (['Origin', 'Referer', 'X-Portal-Origin'] as $header) {
            $host = $this->hostFromValue($request->headers->get($header));
            if ($host) {
                return $host;
            }
        }

        return null;
    }

    private function hostFromValue(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        if (!str_contains($value, '://')) {
            $value = 'https://' . $value;
        }

        $host = parse_url($value, PHP_URL_HOST);

        return $host ? strtolower($host) : null;
    }

    private function bearerToken(Request $request): ?string
    {
        $header = (string) $request->header('Authorization', '');
        if (stripos($header, 'Bearer ') === 0) {
            $token = trim(substr($header, 7));

            return $token !== '' ? $token : null;
        }

        return null;
    }
}
