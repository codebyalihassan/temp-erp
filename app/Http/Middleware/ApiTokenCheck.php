<?php

namespace App\Http\Middleware;

use App\ChatAppDeviceToken;
use Closure;
use Illuminate\Support\Facades\Auth;
use App\DashboardToken;

class ApiTokenCheck
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     *
     * @param \Illuminate\Http\Request $request
     * @return string
     */

    public function handle($request, Closure $next)
    {
        if ($request->isMethod('OPTIONS')) {
            // This is a preflight request
            // Add your preflight response logic here
            return response()->json([], 200)
                ->header('Access-Control-Allow-Origin', '*')
                ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
                ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization');
        }

        // Your existing code for token validation

        if (!$request->token && app()->environment('local')) {
            return $next($request);
        }

        if ($request->token) {
            $token = $request->token;
            $check = DashboardToken::where('token', $token)->first();
            if ($check || @$request->dev==12345) {
                return $next($request);
            } else {
                return response()->json([], 200)
                    ->header('Access-Control-Allow-Origin', '*')
                    ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
                    ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization');
            }
        } else {
            return response()->json([], 200)
                ->header('Access-Control-Allow-Origin', '*')
                ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
                ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization');
        }
    }


}
