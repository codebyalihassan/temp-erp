<?php

namespace App\Http\Middleware;

use App\Traits\GenerateEncodedToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class SecureTabLink
{
    use GenerateEncodedToken;
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string|null  $pageKey
     * @return mixed
     */
    public function handle(Request $request, Closure $next, $pageKey = null)
    {
        $token = $request->token;
        $decoded = $this->decodeToken($token);
        $id = @$decoded['id'];
        $time = @$decoded['time'];
        // dd($time < time(),$time, time());
        if($time < time()){
            abort(403, 'Link expired.');
        }
        $path = $request->path();
        $path = explode('/', $path);
        $serial = $path[count($path) - 1];
        if($id != $serial){
            abort(403, 'Invalid Link.');
        }

        // The token is validated on the initial GET. Keep a short-lived,
        // server-side grant so subsequent CSRF-protected approval requests
        // cannot be made by somebody who only knows the public proof serial.
        Session::put(
            'artwork_proof_access.' . hash('sha256', (string) $serial),
            time() + 3600
        );

        return $next($request);
    }
}


