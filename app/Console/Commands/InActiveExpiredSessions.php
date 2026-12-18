<?php

namespace App\Console\Commands;

use App\PackingListsCarton;
use App\Traits\ShipmentTracking;
use Illuminate\Console\Command;

class InActiveExpiredSessions extends Command
{
    use ShipmentTracking;
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
//    use Whatsapp;

    protected $signature = 'command:in-active-expired-sessions';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        inActiveExpiredSessions();
    }
}
