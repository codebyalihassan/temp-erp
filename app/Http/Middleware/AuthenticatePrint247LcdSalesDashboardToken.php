<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AuthenticatePrint247LcdSalesDashboardToken
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethod('OPTIONS')) {
            return response()->json([], 200)
                ->header('Access-Control-Allow-Origin', '*')
                ->header('Access-Control-Allow-Methods', 'GET, OPTIONS')
                ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization, Accept');
        }

        $token = $this->extractBearerToken($request);
        $expected = config('print247_lcd_sales_dashboard.token');

        if (!$expected) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'misconfigured',
                    'message' => 'LCD_SALES_DASHBOARD_API_TOKEN is not configured on the ERP.',
                ],
            ], 503);
        }

        if (!$token) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'unauthorized',
                    'message' => 'Missing Authorization Bearer token.',
                ],
            ], 401);
        }

        if (!hash_equals((string) $expected, (string) $token)) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'unauthorized',
                    'message' => 'Invalid LCD Sales Dashboard API token.',
                ],
            ], 401);
        }

        return $next($request);
    }

    protected function extractBearerToken(Request $request)
    {
        $header = $request->header('Authorization');
        if ($header && stripos($header, 'Bearer ') === 0) {
            return trim(substr($header, 7));
        }

        return $request->query('token') ?: $request->input('token');
    }
}
