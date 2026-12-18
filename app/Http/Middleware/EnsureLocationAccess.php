<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureLocationAccess
{
    /** Seconds after login for the browser to report GPS before forcing logout. */
    public const GRACE_SECONDS = 60;

    /**
     * login_without_location=1 → allow without GPS.
     * Everyone else must have real verified lat/lng in session on every admin request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return $next($request);
        }

        if (!$this->shouldEnforceOnRequest($request)) {
            return $next($request);
        }

        if (function_exists('isExemptFromLocationRules') && isExemptFromLocationRules(Auth::user())) {
            return $next($request);
        }

        if ($this->hasVerifiedLocation($request)) {
            return $next($request);
        }

        $graceUntil = (int) $request->session()->get('location_grace_until', 0);
        if ($graceUntil > time()) {
            return $next($request);
        }

        // First full page load without GPS: open one grace window so master.js can POST coords.
        // Do not refresh forever — after grace expires, enforce logout.
        if (
            !$request->expectsJson()
            && !$request->ajax()
            && !(int) $request->session()->get('location_grace_used', 0)
        ) {
            $request->session()->put('location_grace_used', 1);
            $request->session()->put('location_grace_until', time() + self::GRACE_SECONDS);

            return $next($request);
        }

        return $this->forceLogout($request);
    }

    protected function hasVerifiedLocation(Request $request): bool
    {
        if (!$request->session()->get('location_verified')) {
            return false;
        }

        $lat = $request->session()->get('login_latitude');
        $lng = $request->session()->get('login_longitude');

        return $lat !== null && $lat !== '' && $lng !== null && $lng !== '';
    }

    protected function shouldEnforceOnRequest(Request $request): bool
    {
        $path = trim($request->path(), '/');

        if ($path !== 'admin' && !str_starts_with($path, 'admin/')) {
            return false;
        }

        $exemptExact = [
            'admin/login',
            'admin/logout',
            'admin/saved-activity-logs',
        ];
        if (in_array($path, $exemptExact, true)) {
            return false;
        }

        $exemptPrefixes = [
            'admin/login',
            'auth/zoho',
            'admin/voyager-assets',
            'admin/assets',
        ];
        foreach ($exemptPrefixes as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                return false;
            }
        }

        if ($request->session()->get('mobile_token_login') || $request->session()->get('is_mobile_app')) {
            return false;
        }

        return true;
    }

    protected function forceLogout(Request $request): Response
    {
        $message = 'Location access is required. Please enable location and log in again.';

        try {
            if (class_exists(\App\ActivityLog::class) && Auth::id()) {
                \App\ActivityLog::create([
                    'ip_address' => $request->ip(),
                    'user_id' => Auth::id(),
                    'username' => optional(Auth::user())->name,
                    'status' => 'Location Disable Logout',
                ]);
            }
        } catch (\Throwable $e) {
            // ignore
        }

        $request->session()->forget([
            'location_verified',
            'location_grace_until',
            'location_grace_used',
            'login_latitude',
            'login_longitude',
            'login_location_accuracy',
        ]);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 2,
                'message' => $message,
            ], 401);
        }

        return redirect('/admin/login')->withErrors([
            'email' => $message,
        ]);
    }
}
