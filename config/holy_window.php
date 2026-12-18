<?php

/**
 * Daily holy-book iframe window (Pakistan Standard Time).
 * Gate is ALWAYS evaluated on the server (Asia/Karachi) — never trust the client clock.
 */
return [

    'enabled' => (bool) env('HOLY_WINDOW_ENABLED', true),

    /** Iframe URL (your other site). Empty = never show. */
    'url' => trim((string) env('HOLY_WINDOW_URL', '')),

    /**
     * Allowed client IPs (comma-separated in .env).
     * Example: HOLY_WINDOW_IPS=39.40.1.10,182.176.22.5
     * Empty list = nobody sees the window.
     */
    'allowed_ips' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('HOLY_WINDOW_IPS', ''))
    ))),

    /** Timezone for the window (server-side only). */
    'timezone' => env('HOLY_WINDOW_TIMEZONE', 'Asia/Karachi'),

    /** Daily window in 24h HH:MM:SS (PKT). Ends exclusive at end_time. */
    'start_time' => env('HOLY_WINDOW_START', '19:25:00'),
    'end_time' => env('HOLY_WINDOW_END', '19:32:00'),
];
