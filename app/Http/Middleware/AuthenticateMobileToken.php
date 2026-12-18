<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthenticateMobileToken
{
    /**
     * Authenticate Expo / native RFQ app via users.mobile_token (Bearer).
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethod('OPTIONS')) {
            return $this->corsResponse(response()->json([], 204));
        }

        $token = null;
        $authHeader = $request->header('Authorization');
        if (is_string($authHeader) && $authHeader !== '') {
            if (stripos($authHeader, 'Bearer ') === 0) {
                $token = trim(substr($authHeader, 7));
            } else {
                $token = trim($authHeader);
            }
        }

        // Apache sometimes only exposes Authorization via redirects
        if (!$token) {
            $token = trim((string) (
                $request->server('HTTP_AUTHORIZATION')
                ?: $request->server('REDIRECT_HTTP_AUTHORIZATION')
                ?: ''
            ));
            if (stripos($token, 'Bearer ') === 0) {
                $token = trim(substr($token, 7));
            }
        }

        if (!$token && $request->has('mobiletoken')) {
            $token = trim((string) $request->input('mobiletoken'));
        }

        if (!$token) {
            return $this->corsResponse(response()->json([
                'status' => 'error',
                'message' => 'Mobile token not provided',
            ], 401));
        }

        $user = User::withoutGlobalScopes()->where('mobile_token', $token)->first();

        if (!$user) {
            return $this->corsResponse(response()->json([
                'status' => 'error',
                'message' => 'Invalid mobile token',
            ], 401));
        }

        // Stateless API auth — set the user for this request only.
        // Do NOT Auth::login() / userLoggedIn() here: every /mobile-rfq/* call
        // would spam "User Login Detected" (native iOS/Android pricing app).
        Auth::setUser($user);
        Auth::guard('web')->setUser($user);
        $request->setUserResolver(function () use ($user) {
            return $user;
        });

        return $this->corsResponse($next($request));
    }

    /**
     * Browser (Expo web) needs CORS without credentials + wildcard conflict.
     */
    protected function corsResponse($response)
    {
        $origin = request()->headers->get('Origin');
        // Echo request origin when present (needed for some browsers); else *
        $allowOrigin = $origin ?: '*';

        return $response
            ->header('Access-Control-Allow-Origin', $allowOrigin)
            ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS')
            ->header('Access-Control-Allow-Headers', 'Origin, Content-Type, Accept, Authorization, X-Requested-With')
            ->header('Access-Control-Max-Age', '86400')
            ->header('Vary', 'Origin');
    }
}
