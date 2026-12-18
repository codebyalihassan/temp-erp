<?php

namespace App\Providers;

use App\Events\AuditCreated;
use App\Listeners\AuditCreatedListener;
use App\Listeners\stripewebhook;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;

use Laravel\Cashier\Events\WebhookReceived;
use SocialiteProviders\Manager\SocialiteWasCalled;
use SocialiteProviders\Zoho\ZohoExtendSocialite;
class EventServiceProvider extends ServiceProvider
{
    /**
     * The event listener mappings for the application.
     *
     * @var array
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],
        WebhookReceived::class => [
            stripewebhook::class,
        ],
        AuditCreated::class => [
            AuditCreatedListener::class,
        ],
        SocialiteWasCalled::class => [
            ZohoExtendSocialite::class.'@handle',
        ],
    ];

    /**
     * Register any events for your application.
     *
     * @return void
     */
    public function boot()
    {
        //
    }
}
