<?php

namespace App\Http\Middleware;

use App\Session as SessionModel;
use App\Services\DeviceTrackingService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Session;

class EnforceDbSessionActive
{
    /**
     * If this browser's tracked session was expired from Active Login Sessions, force re-login.
     */
    public function handle(Request $request, Closure $next)
    {
        if (!Auth::check()) {
            return $next($request);
        }

        $sessionId = $request->session()->getId();
        $userId = (int) Auth::id();

        // Explicitly revoked session id (admin clicked Expire).
        if ($sessionId && Cache::has('erp_revoked_session:' . $sessionId)) {
            return $this->forceLogout($request, $sessionId);
        }

        // User was force-expired; block remember-me / silent restore until fresh login clears flag.
        if ($userId > 0 && Cache::has('erp_force_relogin_user:' . $userId)) {
            // Allow only if this session was created AFTER the force flag (fresh login).
            $forcedAt = (int) Cache::get('erp_force_relogin_user:' . $userId);
            $loginAt = (int) $request->session()->get('erp_login_at', 0);

            if ($loginAt < $forcedAt) {
                return $this->forceLogout($request, $sessionId ?: '');
            }
        }

        if (!$sessionId) {
            return $next($request);
        }

        try {
            $row = SessionModel::find($sessionId);
        } catch (\Throwable $e) {
            return $next($request);
        }

        // No tracking row yet — allow; UpdateSessionActivity will create it.
        if (!$row) {
            return $next($request);
        }

        if ((int) $row->active === 1) {
            return $next($request);
        }

        return $this->forceLogout($request, $sessionId);
    }

    protected function forceLogout(Request $request, string $sessionId)
    {
        if ($sessionId !== '') {
            try {
                app(DeviceTrackingService::class)->recordLogout($sessionId);
            } catch (\Throwable $e) {
                // ignore
            }

            if (function_exists('logoutSession')) {
                logoutSession($sessionId);
            }

            Cache::put('erp_revoked_session:' . $sessionId, 1, now()->addDays(2));
        }

        Cache::forget('new_auth_user');
        Session::forget('usermain');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        try {
            Cookie::queue(Cookie::forget(Auth::getRecallerName()));
        } catch (\Throwable $e) {
            // ignore
        }

        $message = 'Your session was expired. Please log in again.';

        if ($request->expectsJson() || (function_exists('isAjaxRequest') && isAjaxRequest())) {
            return response()->json(['message' => $message, 'session_expired' => true], 401);
        }

        return redirect()
            ->guest('/admin/login')
            ->withErrors(['email' => $message]);
    }
}
