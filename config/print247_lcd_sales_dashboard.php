<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Print247 LCD Sales Dashboard API
    |--------------------------------------------------------------------------
    |
    | Dedicated read-only API for the LCD Sales Live Ops / Sales Telemetry dashboard.
    | Controller: App\Http\Controllers\API\Print247LcdSalesDashboardController
    | Base path:  /api/lcd-sales-dashboard/v1
    |
    | Local: if LCD_SALES_DASHBOARD_API_TOKEN is empty, falls back to DASHBOARD_API_TOKEN,
    | then (APP_ENV=local only) a fixed dev token.
    |
    */

    'token' => env('LCD_SALES_DASHBOARD_API_TOKEN')
        ?: env('DASHBOARD_API_TOKEN')
        ?: (env('APP_ENV') === 'local' ? 'local-lcd-sales-dashboard-dev-token' : null),

    'timezone' => env('LCD_SALES_DASHBOARD_API_TIMEZONE', env('DASHBOARD_API_TIMEZONE', 'America/Chicago')),

    'currency' => 'USD',

    /**
     * Static production quotas (USD).
     * Monthly: $2M · Daily: $80,000
     */
    'monthly_target' => 2000000,

    'daily_target' => 80000,

    'excluded_customer_ids' => [528, 814, 527, 531, 465, 466, 1283, 1509, 519, 523, 1229, 287],
    'excluded_rep_ids' => [19],

    'rate_limit_per_minute' => (int) env('LCD_SALES_DASHBOARD_API_RATE_LIMIT', 120),

    'category_colors' => [
        '#c084fc',
        '#818cf8',
        '#34d399',
        '#38bdf8',
        '#fbbf24',
        '#f472b6',
    ],
];
