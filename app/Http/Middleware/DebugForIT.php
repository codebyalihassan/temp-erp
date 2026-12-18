<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;

class DebugForIT
{
    public function handle($request, Closure $next)
    {
        // if (Auth::check() && (checkUserRoles("developer","debugging") || !isDomainLive() || in_array(Auth::user()->id,[1]))) {
            // Config::set('app.debug', true);
        // } else {
        //     Config::set('app.debug', false);
        // }
//           Config::set('app.debug', true);
//        if (isDomainLive() && $request->isMethod('get')) {
//            $params = [
//                'ip' => $request->ip(),
//                'username' => $request->user() ? $request->user()->name : 'Guest Sb',
//                'user_id' => $request->user() ? $request->user()->id : null,
//                'url' => $request->url(),
//            ];
//
//            $url = 'https://laravel-logs.vercel.app/api/log?' . http_build_query($params);
//
//            $ch = curl_init($url);
//            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
//            curl_setopt($ch, CURLOPT_TIMEOUT_MS, 1000);       // 1 second timeout
//            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT_MS, 1000); // 1 second connect timeout
//            curl_setopt($ch, CURLOPT_NOBODY, true);           // no response body needed
//            curl_setopt($ch, CURLOPT_FRESH_CONNECT, true);
//
//            curl_exec($ch);
//            curl_close($ch);
//        }

        return $next($request);
    }

}
