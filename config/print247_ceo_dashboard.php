<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Print247 CEO Dashboard API
    |--------------------------------------------------------------------------
    |
    | Dedicated read-only API for the CEO React / Node dashboard.
    | Controller: App\Http\Controllers\API\Print247CeoDashboardController
    | Base path:  /api/dashboard/v1
    |
    | Local: if DASHBOARD_API_TOKEN is empty and APP_ENV=local, a fixed
    | dev token is used so React can call localhost without extra setup.
    |
    */

    'token' => env('DASHBOARD_API_TOKEN')
        ?: (env('APP_ENV') === 'local' ? 'local-ceo-dashboard-dev-token' : null),

    /** Business calendar for from/to (Texas). */
    'timezone' => env('DASHBOARD_API_TIMEZONE', 'America/Chicago'),

    'currency' => 'USD',

    'pagination' => [
        'default_per_page' => 200,
        'max_per_page' => 500,
    ],

    'excluded_customer_ids' => [528, 814, 527, 531, 465, 466, 1283, 1509, 519, 523, 1229, 287],
    'excluded_rep_ids' => [19],

    'rate_limit_per_minute' => (int) env('DASHBOARD_API_RATE_LIMIT', 120),
];
