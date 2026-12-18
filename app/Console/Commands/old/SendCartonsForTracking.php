<?php

namespace App\Console\Commands\old;

use App\PackingListsCarton;
use App\Traits\ShipmentTracking;
use Illuminate\Console\Command;

class SendCartonsForTracking extends Command
{
    use ShipmentTracking;
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
//    use Whatsapp;

    protected $signature = 'command:send-cartons-for-tracking';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description HeadOfficeAbsentReport';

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
        $trackingNumbers = PackingListsCarton::where('send',0)->pluck('tracking_id')->toArray();
        if($trackingNumbers){
            $this->sendForTracking($trackingNumbers);
        }
    }
}
