<?php

use Illuminate\Support\Str;

// Generate secure static refresh token if not set in .env
$staticRefreshToken = env('STATIC_REFRESH_TOKEN');
if (!$staticRefreshToken) {
    // Generate a secure 64-character random token
    $staticRefreshToken = bin2hex(random_bytes(32)); // 64 characters
}

$specialDevToken = env('SPECIAL_DEV_TOKEN');
if (!$specialDevToken) {
    // Generate a secure 64-character random token
    $specialDevToken = bin2hex(random_bytes(32)); // 64 characters
}

return [
    /*
    |--------------------------------------------------------------------------
    | Static Refresh Token
    |--------------------------------------------------------------------------
    |
    | This is a static refresh token that will be used for API authentication.
    | You can also set this in .env file as STATIC_REFRESH_TOKEN
    | If not set in .env, a secure random token will be generated automatically
    |
    */

    'static_refresh_token' => $staticRefreshToken,

    /*
    |--------------------------------------------------------------------------
    | API User ID
    |--------------------------------------------------------------------------
    |
    | Default user ID for API access (optional, default: 1)
    | You can set this in .env file as API_USER_ID
    |
    */

    'api_user_id' => env('API_USER_ID', 1),

    'special_dev_token' => $specialDevToken,

    'colorwing_portal_token' => env('COLORWING_PORTAL_TOKEN'),

];
