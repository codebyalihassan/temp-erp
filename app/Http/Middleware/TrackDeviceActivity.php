<?php

namespace App\Http\Middleware;

use App\Services\DeviceTrackingService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TrackDeviceActivity
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if (!Auth::check()) {
            return $response;
        }

        if (function_exists('isAjaxRequest') && isAjaxRequest()) {
            return $response;
        }

        try {
            app(DeviceTrackingService::class)->updateActivity($request);
        } catch (\Throwable $e) {
            // Activity tracking must never break requests.
        }

        return $response;
    }
}
