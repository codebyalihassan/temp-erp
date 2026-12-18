<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Laravel\Socialite\SocialiteManager;
use Laravel\Socialite\Two\SocialiteWasCalled;
use Laravel\Socialite\Two\ZohoProvider;

class ZohoServiceProvider extends ServiceProvider
{
    public function boot()
    {
        $this->app['socialite']->extend('zoho', function ($app) {
            $config = $app['config']['services.zoho'];

            return new ZohoProvider(
                $app['request'],
                $config['client_id'],
                $config['client_secret'],
                $config['redirect']
            );
        });
    }
}
