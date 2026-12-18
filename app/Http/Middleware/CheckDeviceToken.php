<?php

namespace App\Http\Middleware;

use App\ChatAppDeviceToken;
use Closure;
use Illuminate\Support\Facades\Auth;

class CheckDeviceToken
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     *
     * @param \Illuminate\Http\Request $request
     * @return string
     */
    public function handle($request, Closure $next)
    {
        $url = $request->url();
        $user = Auth::user();
        $tokens = ChatAppDeviceToken::where('user_id', $user->id)->pluck('token')->toArray();
        $device_token = @$request->header('device_token');
        if (in_array($device_token, $tokens)) {
            if (strpos($url, 'twilio') !== false) {
                if (!$user->hasRole('twilio-calls')) {
                    return response()->json(['error' => 'Unauthorised Role'], 401);
                }
            }
            return $next($request);
        }
        return response()->json(['error' => 'Unauthorised Device Token'], 401);
    }
}
