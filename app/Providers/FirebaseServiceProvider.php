<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Firestore;
use Kreait\Firebase\Messaging;

class FirebaseServiceProvider extends ServiceProvider
{
    public function register()
    {
        // Register the Firebase factory as a singleton
        $this->app->singleton(Factory::class, function () {
            return (new Factory)
                ->withServiceAccount(storage_path('app/credentials/firebase.json'));
//                ->withDatabaseUri('https://your-database-url.firebaseio.com'); // Optional, adjust if needed
        });

        // Register Firestore as a singleton
        $this->app->singleton('firebase.firestore', function ($app) {
            return $app[Factory::class]->createFirestore();
        });

        // Register Messaging as a singleton
        $this->app->singleton('firebase.messaging', function ($app) {
            return $app[Factory::class]->createMessaging();
        });
    }

    public function boot()
    {
        //
    }
}
