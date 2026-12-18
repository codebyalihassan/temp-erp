<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use App\Models\User;
use App\ApiToken;

class AuthenticateApiToken
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // Handle preflight requests
        if ($request->isMethod('OPTIONS')) {
            return response()->json([], 200)
                ->header('Access-Control-Allow-Origin', '*')
                ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
                ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization');
        }

        // Get token from header or request
        $token = null;

        // Check Authorization header (Bearer token)
        if ($request->header('Authorization')) {
            $authHeader = $request->header('Authorization');
            if (strpos($authHeader, 'Bearer ') === 0) {
                $token = substr($authHeader, 7);
            } else {
                $token = $authHeader;
            }
        }

        // Also check for token in request parameters
        if (!$token && $request->has('token')) {
            $token = $request->input('token');
        }

        if (!$token) {
            return response()->json([
                'status' => 'error',
                'message' => 'Token not provided'
            ], 401)
            ->header('Access-Control-Allow-Origin', '*');
        }

        // create-custom-query: authenticate via users.token_mylor_quote
        if ($request->is('api/create-custom-query') || $request->is('*/create-custom-query')) {
            $user = User::where('token_mylor_quote', $request->token)->first();

            if (!$user) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invalid token'
                ], 401)
                ->header('Access-Control-Allow-Origin', '*');
            }

            Auth::setUser($user);
            Auth::guard('web')->setUser($user);
            Auth::guard('api')->setUser($user);
            $request->setUserResolver(function () use ($user) {
                return $user;
            });

            return $next($request);
        }
        $specialDevToken = config('api.special_dev_token');

        if ($token == $specialDevToken) {
            return $next($request);
        }

        // Check token in database first
        $apiToken = ApiToken::where('token', $token)->first();

        if (!$apiToken) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid token'
            ], 401)
            ->header('Access-Control-Allow-Origin', '*');
        }

        // Check if token is expired
        if ($apiToken->isExpired()) {
            $apiToken->delete();
            return response()->json([
                'status' => 'error',
                'message' => 'Token has expired'
            ], 401)
            ->header('Access-Control-Allow-Origin', '*');
        }

        // Update last used timestamp
        $apiToken->updateLastUsed();

        // Get user from token
        $user = $apiToken->user;

        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'User not found'
            ], 401)
            ->header('Access-Control-Allow-Origin', '*');
        }

        // Set authenticated user
        Auth::setUser($user);
        $request->setUserResolver(function () use ($user) {
            return $user;
        });

        return $next($request);
    }

}
