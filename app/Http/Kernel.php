<?php

namespace App\Http;

use App\Http\Middleware\UpdateLastSeen;
use Illuminate\Foundation\Http\Kernel as HttpKernel;

class Kernel extends HttpKernel
{
    /**
     * The application's global HTTP middleware stack.
     *
     * These middleware are run during every request to your application.
     *
     * @var array
     */
    protected $middleware = [
        \App\Http\Middleware\CheckForMaintenanceMode::class,
        \Illuminate\Foundation\Http\Middleware\ValidatePostSize::class,
        \App\Http\Middleware\TrimStrings::class,
        \Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull::class,
        \App\Http\Middleware\TrustProxies::class,
    ];

    /**
     * The application's route middleware groups.
     *
     * @var array
     */
    protected $middlewareGroups = [
        'web' => [
            \App\Http\Middleware\EncryptCookies::class,
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            \Illuminate\Session\Middleware\StartSession::class,
            \App\Http\Middleware\ApplyDisplayTimezone::class,
            // \Illuminate\Session\Middleware\AuthenticateSession::class,
            // mobiletoken auto-login must run after session, before check_login/auth
            // (covers admin calculate_price + mobile RFQ paths — no-op elsewhere)
            \App\Http\Middleware\AutoLoginViaMobileToken::class,
            // If session was expired from Active Login Sessions, force re-login
            \App\Http\Middleware\EnforceDbSessionActive::class,
            // Require browser location unless users.login_without_location = 1
            \App\Http\Middleware\EnsureLocationAccess::class,
            // Force logout when client IP differs from IP stored at login
            \App\Http\Middleware\ValidateSessionIp::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
            \App\Http\Middleware\VerifyCsrfToken::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            \App\Http\Middleware\DebugForIT::class,
            \App\Http\Middleware\UpdateLastSeen::class,
            // Keep DB sessions table in sync for active-login-sessions browse
            \App\Http\Middleware\UpdateSessionActivity::class,
        ],

        'api' => [
            'throttle:200,1',
            'bindings',
        ],
    ];

    /**
     * The application's route middleware.
     *
     * These middleware may be assigned to groups or used individually.
     *
     * @var array
     */
    protected $routeMiddleware = [
        'auth' => \App\Http\Middleware\Authenticate::class,
        'auth.basic' => \Illuminate\Auth\Middleware\AuthenticateWithBasicAuth::class,
        'bindings' => \Illuminate\Routing\Middleware\SubstituteBindings::class,
        'cache.headers' => \Illuminate\Http\Middleware\SetCacheHeaders::class,
        'can' => \Illuminate\Auth\Middleware\Authorize::class,
        'guest' => \App\Http\Middleware\RedirectIfAuthenticated::class,
        'signed' => \Illuminate\Routing\Middleware\ValidateSignature::class,
        'throttle' => \Illuminate\Routing\Middleware\ThrottleRequests::class,
        'verified' => \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class,
        '2fa' => \App\Http\Middleware\LoginSecurityMiddleware::class,
        'cors' => \App\Http\Middleware\CORS::class,
        'api_token_check' => \App\Http\Middleware\ApiTokenCheck::class,
        'auth.api_token' => \App\Http\Middleware\AuthenticateApiToken::class,
        'check_device_token' => \App\Http\Middleware\CheckDeviceToken::class,
        'url_access_check'=>\App\Http\Middleware\UrlAccessCheckMiddleware::class,
        'check_login'=>\App\Http\Middleware\AuthenticateMiddleware::class,
        'checkRequestMethodAccess' => \App\Http\Middleware\CheckRequestMethodAccess::class,
        'updateSessionActivity' => \App\Http\Middleware\UpdateSessionActivity::class,
        'track_device_activity' => \App\Http\Middleware\TrackDeviceActivity::class,
        'secure_tab_link' => \App\Http\Middleware\SecureTabLink::class,
        'customer_app.token' => \App\Http\Middleware\CustomerAppTokenValidation::class,
        'mobile.token.login' => \App\Http\Middleware\AutoLoginViaMobileToken::class,
        'auth.mobile_token' => \App\Http\Middleware\AuthenticateMobileToken::class,
        'auth.print247_ceo_dashboard' => \App\Http\Middleware\AuthenticatePrint247CeoDashboardToken::class,
        'auth.print247_lcd_sales_dashboard' => \App\Http\Middleware\AuthenticatePrint247LcdSalesDashboardToken::class,
    ];


    /**
     * The priority-sorted list of middleware.
     *
     * This forces non-global middleware to always be in the given order.
     *
     * @var array
     */
    protected $middlewarePriority = [
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        // Must run before Authenticate so ?mobiletoken= can log the user in first
        \App\Http\Middleware\AutoLoginViaMobileToken::class,
        \App\Http\Middleware\Authenticate::class,
        \Illuminate\Session\Middleware\AuthenticateSession::class,
        \Illuminate\Routing\Middleware\SubstituteBindings::class,
        \Illuminate\Auth\Middleware\Authorize::class,
    ];
}
