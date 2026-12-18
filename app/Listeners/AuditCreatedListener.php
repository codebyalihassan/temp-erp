<?php

namespace App\Listeners;

use App\Events\AuditCreated;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class AuditCreatedListener
{
    /**
     * Create the event listener.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     *
     * @param  \App\Events\AuditCreated  $event
     * @return void
     */
    public function handle(AuditCreated $event)
    {
        \Log::info($event->audit->data);

//        \Log::info($event);
    }
}
