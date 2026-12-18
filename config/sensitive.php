<?php

/**
 * Central place for hardcoded secrets previously scattered in the codebase.
 * Defaults keep current behavior; move each value into .env and remove the 2nd arg later.
 */

return [

    'adobe' => [
        'client_id' => env('ADOBE_CLIENT_ID', '82336399805340cfbff40a68d1c1baa9'),
        'client_secret' => env('ADOBE_CLIENT_SECRET', 'p8e--dAc5iLok5t7x90LUEvWYoJJij9yGjor'),
        'redirect_uri' => env('ADOBE_REDIRECT_URI', 'httpS://erp.print247.us/adobe/callback'),
    ],

    'zoom' => [
        'api_key' => env('ZOOM_API_KEY', 'vT9O2AfMQHiWlPP3Zzduqg'),
        'api_secret' => env('ZOOM_API_SECRET', 'PuUsgHjARFvG57iBiva860RaI8hOaWXp'),
        // Sir Haroon app (legacy, unused)
        'api_key_alt' => env('ZOOM_API_KEY_ALT', 'oVQJ4CPeTuOzRb2qUtpK3g'),
        'api_secret_alt' => env('ZOOM_API_SECRET_ALT', 'P9o6OC1QrjA0RoHoTdJPcGBIdqxVKpGT'),
        'embed_access_token' => env(
            'ZOOM_EMBED_ACCESS_TOKEN',
            'eyJhbGciOiJIUzI1NiJ9.eyJhdWQiOm51bGwsImlzcyI6Im1LR3NMNV9zUnIyMmpRQU14S3VtQXciLCJleHAiOjE2ODU5NzA2MDMsImlhdCI6MTY4NTM2NTgwM30.Hr_V4MfcNUQdtzr7SaqORs5UUMLEtFXLgNweLYpxnRw'
        ),
    ],

    'ups' => [
        'client_id' => env('UPS_CLIENT_ID', '2LO0PMlrR8yV6D7bV7umTXHWeAWYO579GnALwaLap5SP2HfO'),
        'client_secret' => env('UPS_CLIENT_SECRET', 'Sd4Ay5N2KASIx5DunqI0OywHnA65aVNKjR7AjoVbASAtRiAKuAsw13s2voZsK4u8'),
        // TestController / Locator widget credentials
        'locator_client_id' => env('UPS_LOCATOR_CLIENT_ID', 'FwSFczydSKQRDQqVxZZwOxgUekOAZIMcOvLWBD0hf0j0kTuI'),
        'locator_client_secret' => env('UPS_LOCATOR_CLIENT_SECRET', 'wDVg9PAecDC63RdCmpQetEiX2MjGyLkhsGjGDtnw3dTaecJOGxDZGAAviECJWB7m'),
    ],

    'daylight' => [
        'api_key' => env('DAYLIGHT_API_KEY', 'u4FZt4TCsVsGMpERxwR3f3JVUVy7CNYh'),
        'api_secret' => env('DAYLIGHT_API_SECRET', '6lEyIZdogkngqQG6'),
    ],

    'odfl' => [
        'username' => env('ODFL_USERNAME', 'print247'),
        'password' => env('ODFL_PASSWORD', 'Hus@3790'),
    ],

    'diecuttemplates' => [
        'auth_token' => env('DIECUTTEMPLATES_AUTH_TOKEN', '384a1e15c0df417f85383815f51ce7f3'),
    ],

    'biotech' => [
        'client_id' => env('BIOTECH_CLIENT_ID', 'c3YU2P1Fz28VW2E4ZnzdQQZx8rTYPPWO'),
        'client_secret' => env('BIOTECH_CLIENT_SECRET', 'NqJgyXiKVV4y0DECGl2mu-I02c5yZ0Hw6Nt56iI0zTqjoWVwH8lH115qi4ocS5BG'),
    ],

    'sinalite' => [
        'bearer_token' => env(
            'SINALITE_BEARER_TOKEN',
            'eyJhbGciOiJSUzI1NiIsInR5cCI6IkpXVCIsImtpZCI6Ik5BSjZ6WUMwWmN2ZjBDOVFMR0htLSJ9.eyJpc3MiOiJodHRwczovL3NpbmFsaXRlLnVzLmF1dGgwLmNvbS8iLCJzdWIiOiJjM1lVMlAxRnoyOFZXMkU0Wm56ZFFRWng4clRZUFBXT0BjbGllbnRzIiwiYXVkIjoiaHR0cHM6Ly9hcGljb25uZWN0LnNpbmFsaXRlLmNvbSIsImlhdCI6MTY4NTU1NTY4MSwiZXhwIjoxNjg2MTYwNDgxLCJhenAiOiJjM1lVMlAxRnoyOFZXMkU0Wm56ZFFRWng4clRZUFBXTyIsImd0eSI6ImNsaWVudC1jcmVkZW50aWFscyJ9.lNlVqZuwzPYpY6EDzwk5m4y6q9f2BRQGam_tAd0kWmZed9rsbMWkum3s16R43GI6eqMnSeERdJkjtiwyYF68K-y6pjvVw9Tvmuxsg3tRVjj0769Tq56OWTSL_xdlqeDf7JdNNkk2i-B20K7AqsNiFhJ1YJLFVmhHNidSZCixoOoHW1NnnHe89SKgjQ853ABiYj4nU7twACR7L6LKda7GCbmPaIRCg29Ps1RL789HN0T0-TCcbuTPtplv1gaH6ZhO5WUSnGqGrvNY7uGi1_JRhuukFDdHONzIQcyahKVrBMtOwlCbTmhM2dzuGU3-ej9Y_AqKWIJihm60uV97fJc5zQ'
        ),
        'bearer_token_alt' => env(
            'SINALITE_BEARER_TOKEN_ALT',
            'eyJhbGciOiJSUzI1NiIsInR5cCI6IkpXVCIsImtpZCI6Ik5BSjZ6WUMwWmN2ZjBDOVFMR0htLSJ9.eyJpc3MiOiJodHRwczovL3NpbmFsaXRlLnVzLmF1dGgwLmNvbS8iLCJzdWIiOiJjM1lVMlAxRnoyOFZXMkU0Wm56ZFFRWng4clRZUFBXT0BjbGllbnRzIiwiYXVkIjoiaHR0cHM6Ly9hcGljb25uZWN0LnNpbmFsaXRlLmNvbSIsImlhdCI6MTY4NzQ1MzYyMSwiZXhwIjoxNjg4MDU4NDIxLCJhenAiOiJjM1lVMlAxRnoyOFZXMkU0Wm56ZFFRWng4clRZUFBXTyIsImd0eSI6ImNsaWVudC1jcmVkZW50aWFscyJ9.SqMaOJqrcanpDhelL3A8wHHoJeZ9OlsDzCEwcm1pT3nBwmvjzbkMoafCEtNPI-nTcx_D_7qNAhXnILUXyKj-nKDNZFxoALxTFblbxvcvrzt_YqxyuOgLMXsxU0ETS_r36ZPpdYd8CNlOlf9hThFZ5MFAqTITXPjXIjBph0bsEYy32xFbC2xRkQUIx49D_S5cUHDaSOBVw_euZzjPALnyJVANaO9XahyZZ6AKPmMrkYvRia_tqjZTkhFMPLMRDJfFG4l68xs43rGPCgV5HiOj9gbJTeOxdpdskDD-kYo_g7E8vLTOPEeE9TrCeosElwUW4iJovTOB3vfo7K1wNGZUbg'
        ),
    ],

    'stripe' => [
        'webhook_signing_secret' => env('STRIPE_WEBHOOK_SIGNING_SECRET', 'whsec_bLMaBH9CjEgs3wDrNQFYTfw6xRzvjmNv'),
        'publishable_key' => env(
            'STRIPE_PUBLISHABLE_KEY',
            'pk_test_51KgFvNJWmmztQSQ8oE7uBcIbgMXtdQCkwgGQfCoeG7Y0PTY2XmfuSPGh5cMcnUNA4krbbHWvykm4xmZHR1DBLRn000yPYexglS'
        ),
    ],

    'google' => [
        'maps_key' => env('GOOGLE_MAPS_API_KEY', 'AIzaSyCt-rkQiIUZyJjsSYmACOy56_hpxYqF96Y'),
        'maps_key_alt' => env('GOOGLE_MAPS_API_KEY_ALT', 'AIzaSyCnOWw_TFNGDCKjCZMhJMXfgz93XZGgyGc'),
        'vision_key' => env('GOOGLE_VISION_API_KEY', 'AIzaSyC0OKAlTcvgO0yp6HK4WOMwgLU71lhB59A'),
        'firestore_access_token' => env('GOOGLE_FIRESTORE_ACCESS_TOKEN', 'AIzaSyBn-xgVWJzoqo91aLwpVqNSyBi9O2aklhs'),
        'chat_firebase_api_key' => env('CHAT_FIREBASE_API_KEY_FALLBACK', 'AIzaSyCku-jMCA4poH_WMVXuu8LLoC3eUNOsKfI'),
    ],

    'fbr' => [
        'bearer_token' => env('FBR_BEARER_TOKEN', '1298b5eb-b252-3d97-8622-a4a69d5bf818'),
    ],

    'app' => [
        'encoded_token_secret' => env('ENCODED_TOKEN_SECRET', 'print247_secret_key_123'),
        'mail_test_password' => env('MAIL_TEST_PASSWORD', 'Pakistan@47'),
    ],

];
