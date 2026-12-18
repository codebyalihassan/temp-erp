<?php

namespace App\Http\Middleware;

use Illuminate\Support\Facades\Auth;

class UpdateSessionActivity
{
    public function handle($request, \Closure $next)
    {
        if (Auth::check()) {
            $skipAjax = function_exists('isAjaxRequest') && isAjaxRequest();
            if (!$skipAjax && function_exists('syncUserLoginSession')) {
                try {
                    syncUserLoginSession(
                        auth()->id(),
                        session()->getId(),
                        $request->ip(),
                        $request->userAgent()
                    );
                } catch (\Exception $e) {
                    // Session tracking must never break requests.
                }
            }
        }

        return $next($request);
    }
}
