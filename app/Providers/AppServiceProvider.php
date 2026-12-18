<?php

namespace App\Providers;

use Barryvdh\Debugbar\Facade as Debugbar;
use Illuminate\Support\ServiceProvider;
use App\Adapters\WhatsAppAdapter;
use App\Services\ZohoSign\ZohoSignSettingsService;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->singleton(WhatsAppAdapter::class, function () {
            return new WhatsAppAdapter();
        });

        $this->app->singleton(ZohoSignSettingsService::class);
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        if (class_exists(\Barryvdh\Debugbar\Facade::class)) {
            if (@$_REQUEST["log"] === "enable") {
                Debugbar::enable();
            } else {
                Debugbar::disable();
            }
        }

        $this->applyZohoSignDatabaseSettings();
    }

    private function applyZohoSignDatabaseSettings(): void
    {
        try {
            $this->app->make(ZohoSignSettingsService::class)->applyToConfig();
        } catch (Throwable $exception) {
            // Database may be unavailable during early boot / migrations.
        }
    }
}
