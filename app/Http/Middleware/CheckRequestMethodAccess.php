<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckRequestMethodAccess
{
    /**
     * Handle an incoming request.
     *
     * @param \Illuminate\Http\Request $request
     * @param \Closure $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        if (checkUserRoles('access-denied')) {

            // Allow GET requests
            if ($request->isMethod('get')) {
                return $next($request);
            }

            // Proper AJAX / API detection
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Access Denied'
                ], 403);
            }

            return redirect()
                ->back()
                ->with([
                    'alert-type' => 'error',
                    'message'    => 'Access Denied'
                ]);
        }

        return $next($request);



    }
}
