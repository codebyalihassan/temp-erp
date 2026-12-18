<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AutoLoginViaMobileToken
{
    /**
     * If URL has ?mobiletoken=... and it matches users.mobile_token, log that user in.
     *
     * Allowed paths (mobile WebView + pricing deep-links):
     * - us-customer-order-latests-mobile/*
     * - pending-requests-mobile/*
     * - pending-approvals-mobile/*
     * - facility-wise-orders/organogram/*
     * - admin/us-customer-order-latests/calculate_price/*
     * - admin/us-customer-order-latests/calculate_price_ceo/*
     *
     * Must run after StartSession and before auth / check_login.
     * If already authenticated as the same user, skip Auth::login (avoids
     * "bar bar token login" on WebView remount / focus).
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        if (!$this->isAllowedPath($request)) {
            return $next($request);
        }

        if ($request->is('pending-approvals-mobile') || $request->is('pending-approvals-mobile/*')) {
            $request->session()->put('is_mobile_app', true);
        }

        $mobileToken = $request->query('mobiletoken');

        if (!is_string($mobileToken) || trim($mobileToken) === '') {
            return $next($request);
        }

        $mobileToken = trim($mobileToken);

        $user = User::where('mobile_token', $mobileToken)->first();

        if (!$user) {
            return $next($request);
        }

        // Already the right session — do NOT re-login (prevents repeat token login)
        if (Auth::check() && (int) Auth::id() === (int) $user->id) {
            return $next($request);
        }

        // Silent session establish for ?mobiletoken= — never call userLoggedIn().
        // That Cliq alert is for real password/Zoho logins only; mobiletoken
        // remounts were flooding "User Login Detected" on every page load.
        Auth::login($user, true);
        $request->session()->put('login_ip', $request->ip());

        // Same request — do not redirect first (auth must see the logged-in user)
        return $next($request);
    }

    private function isAllowedPath(Request $request): bool
    {
        return $request->is('us-customer-order-latests-mobile')
            || $request->is('us-customer-order-latests-mobile/*')
            || $request->is('pending-requests-mobile')
            || $request->is('pending-requests-mobile/*')
            || $request->is('pending-approvals-mobile')
            || $request->is('pending-approvals-mobile/*')
            || $request->is('facility-wise-orders/organogram')
            || $request->is('facility-wise-orders/organogram/*')
            // Admin pricing pages (notification / deep-link URLs with ?mobiletoken=)
            || $request->is('admin/us-customer-order-latests/calculate_price/*')
            || $request->is('admin/us-customer-order-latests/calculate_price_ceo/*');
    }
}
