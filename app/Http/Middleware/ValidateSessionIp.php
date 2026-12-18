<?php

namespace App\Http\Middleware;

use App\Services\DeviceTrackingService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Session;

class ValidateSessionIp
{
    /**
     * If the client's IP changed since login, force logout and require re-auth.
     * Office / Imp URL IPs are exempt.
     */
    public function handle(Request $request, Closure $next)
    {
        // Location + IP lock are browser/session only — never touch token APIs.
        if ($this->isApiRequest($request)) {
            return $next($request);
        }

        if (!Auth::check()) {
            return $next($request);
        }

        // User 17 stays logged in when the IP changes.
        if ((int) Auth::id() === 17) {
            return $next($request);
        }

        $currentIp = $this->normalizeIp((string) $request->ip());
        $loginIp = $this->normalizeIp((string) $request->session()->get('login_ip', ''));

        // Existing sessions (pre-deploy) or first bind after login: lock to current IP.
        if ($loginIp === '') {
            $request->session()->put('login_ip', $currentIp);

            return $next($request);
        }

        if ($loginIp === $currentIp || hash_equals($loginIp, $currentIp)) {
            return $next($request);
        }

        // Mobile deep-links can re-auth with ?mobiletoken= — rebind IP instead of fighting the token.
        if (is_string($request->query('mobiletoken')) && trim($request->query('mobiletoken')) !== '') {
            $request->session()->put('login_ip', $currentIp);

            return $next($request);
        }

        // Only stay logged in when BOTH IPs are office/whitelist.
        // Office (e.g. 116.58.20.234) → VPN (e.g. 15.x) must logout.
        if ($this->isOfficeIp($currentIp) && $this->isOfficeIp($loginIp)) {
            $request->session()->put('login_ip', $currentIp);

            return $next($request);
        }

        // Only true localhost (XAMPP/dev) may rebind — VPN/private LAN IP changes still logout.
        if ($this->isLoopbackIp($currentIp) && $this->isLoopbackIp($loginIp)) {
            $request->session()->put('login_ip', $currentIp);

            return $next($request);
        }

        return $this->forceLogout($request);
    }

    /**
     * True for /api/* and Bearer / api_token auth — no session IP / location rules.
     */
    protected function isApiRequest(Request $request): bool
    {
        if ($request->is('api') || $request->is('api/*')) {
            return true;
        }

        $auth = (string) $request->header('Authorization', '');
        if (stripos($auth, 'Bearer ') === 0) {
            return true;
        }

        if ($request->filled('api_token') || $request->header('X-Api-Token') || $request->header('api-token')) {
            return true;
        }

        return false;
    }

    protected function normalizeIp(string $ip): string
    {
        $ip = trim($ip);
        if ($ip === '') {
            return '';
        }

        // IPv4-mapped IPv6 → IPv4
        if (stripos($ip, '::ffff:') === 0) {
            $ip = substr($ip, 7);
        }

        return strtolower($ip);
    }

    /**
     * True only for machine loopback — not VPN / LAN private ranges (10.x, 192.168.x, etc.).
     */
    protected function isLoopbackIp(string $ip): bool
    {
        if ($ip === '' || $ip === '::1' || $ip === 'localhost' || $ip === '127.0.0.1') {
            return true;
        }

        return strpos($ip, '127.') === 0;
    }

    /**
     * Office / trusted IPs from Imp URLs (and static allowlist in whiteListIPs()).
     */
    protected function isOfficeIp(string $ip): bool
    {
        if ($ip === '' || !function_exists('whiteListIPs')) {
            return false;
        }

        try {
            $allowed = array_map(function ($value) {
                return $this->normalizeIp((string) $value);
            }, whiteListIPs());
        } catch (\Throwable $e) {
            return false;
        }

        return in_array($ip, $allowed, true);
    }

    protected function forceLogout(Request $request)
    {
        $sessionId = $request->session()->getId();

        try {
            app(DeviceTrackingService::class)->recordLogout($sessionId);
        } catch (\Throwable $e) {
            // Never block logout on tracking failure.
        }

        if (function_exists('logoutSession')) {
            logoutSession($sessionId);
        }

        Cache::forget('new_auth_user');
        Session::forget('usermain');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $message = 'Your IP address changed. Please log in again.';

        if ($request->expectsJson() || (function_exists('isAjaxRequest') && isAjaxRequest())) {
            return response()->json(['message' => $message, 'ip_changed' => true], 401);
        }

        return redirect()
            ->guest('/admin/login')
            ->with('ip_changed', $message)
            ->withErrors(['email' => $message]);
    }
}
