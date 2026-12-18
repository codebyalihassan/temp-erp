<?php

use App\Http\Middleware\ApplyDisplayTimezone;
use App\Http\Middleware\Authenticate;
use App\Http\Middleware\AuthenticateApiToken;
use App\Http\Middleware\AuthenticateMiddleware;
use App\Http\Middleware\AuthenticateMobileToken;
use App\Http\Middleware\AuthenticateColorwingPortalOrderPrice;
use App\Http\Middleware\AuthenticatePrint247CeoDashboardToken;
use App\Http\Middleware\AuthenticatePrint247LcdSalesDashboardToken;
use App\Http\Middleware\AutoLoginViaMobileToken;
use App\Http\Middleware\ApiTokenCheck;
use App\Http\Middleware\CheckDeviceToken;
use App\Http\Middleware\CheckRequestMethodAccess;
use App\Http\Middleware\CORS;
use App\Http\Middleware\CustomerAppTokenValidation;
use App\Http\Middleware\DebugForIT;
use App\Http\Middleware\EnforceDbSessionActive;
use App\Http\Middleware\EnsureLocationAccess;
use App\Http\Middleware\LoginSecurityMiddleware;
use App\Http\Middleware\RedirectIfAuthenticated;
use App\Http\Middleware\SecureTabLink;
use App\Http\Middleware\TrackDeviceActivity;
use App\Http\Middleware\UpdateLastSeen;
use App\Http\Middleware\UpdateSessionActivity;
use App\Http\Middleware\UrlAccessCheckMiddleware;
use App\Http\Middleware\ValidateSessionIp;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware('web')
                ->group(base_path('routes/lcd.php'));

            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/colorwing-api.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->use([
            \App\Http\Middleware\TrustProxies::class,
            \Illuminate\Http\Middleware\HandleCors::class,
            \App\Http\Middleware\PreventRequestsDuringMaintenance::class,
            \Illuminate\Foundation\Http\Middleware\ValidatePostSize::class,
            \App\Http\Middleware\TrimStrings::class,
            \Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull::class,
        ]);

        $middleware->web(append: [
            ApplyDisplayTimezone::class,
            AutoLoginViaMobileToken::class,
            EnforceDbSessionActive::class,
            EnsureLocationAccess::class,
            ValidateSessionIp::class,
            DebugForIT::class,
            UpdateLastSeen::class,
            UpdateSessionActivity::class,
        ]);

        $middleware->api(prepend: [
            'throttle:200,1',
        ]);

        $middleware->alias([
            'auth' => Authenticate::class,
            'auth.basic' => \Illuminate\Auth\Middleware\AuthenticateWithBasicAuth::class,
            'bindings' => \Illuminate\Routing\Middleware\SubstituteBindings::class,
            'cache.headers' => \Illuminate\Http\Middleware\SetCacheHeaders::class,
            'can' => \Illuminate\Auth\Middleware\Authorize::class,
            'guest' => RedirectIfAuthenticated::class,
            'signed' => \Illuminate\Routing\Middleware\ValidateSignature::class,
            'throttle' => \Illuminate\Routing\Middleware\ThrottleRequests::class,
            'verified' => \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class,
            '2fa' => LoginSecurityMiddleware::class,
            'cors' => CORS::class,
            'api_token_check' => ApiTokenCheck::class,
            'auth.api_token' => AuthenticateApiToken::class,
            'check_device_token' => CheckDeviceToken::class,
            'url_access_check' => UrlAccessCheckMiddleware::class,
            'check_login' => AuthenticateMiddleware::class,
            'checkRequestMethodAccess' => CheckRequestMethodAccess::class,
            'updateSessionActivity' => UpdateSessionActivity::class,
            'track_device_activity' => TrackDeviceActivity::class,
            'secure_tab_link' => SecureTabLink::class,
            'customer_app.token' => CustomerAppTokenValidation::class,
            'mobile.token.login' => AutoLoginViaMobileToken::class,
            'auth.mobile_token' => AuthenticateMobileToken::class,
            'auth.print247_ceo_dashboard' => AuthenticatePrint247CeoDashboardToken::class,
            'auth.colorwing_order_price' => AuthenticateColorwingPortalOrderPrice::class,
            'auth.print247_lcd_sales_dashboard' => AuthenticatePrint247LcdSalesDashboardToken::class,
        ]);

        $middleware->priority([
            \Illuminate\Session\Middleware\StartSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
            AutoLoginViaMobileToken::class,
            Authenticate::class,
            \Illuminate\Session\Middleware\AuthenticateSession::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            \Illuminate\Auth\Middleware\Authorize::class,
        ]);
    })
    ->withSchedule(function (Schedule $schedule) {
        \App\Console\Kernel::registerSchedule($schedule);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
