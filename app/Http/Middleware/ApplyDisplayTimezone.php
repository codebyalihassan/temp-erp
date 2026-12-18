<?php

namespace App\Http\Middleware;

use Closure;

class ApplyDisplayTimezone
{
    public function handle($request, Closure $next)
    {
        $user = auth()->user();
        if ($user && method_exists($user, 'displayTimezone')) {
            config(['app.display_timezone' => $user->displayTimezone()]);
        }

        return $next($request);
    }
}
