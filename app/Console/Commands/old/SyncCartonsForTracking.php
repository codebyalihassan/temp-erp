<?php

namespace App\Console\Commands\old;


use App\EmployeProfile;
use App\Models\HrmAttendance;
use App\Traits\ShipmentTracking;
use GuzzleHttp\Client;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncCartonsForTracking extends Command
{
    use ShipmentTracking;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
//    use Whatsapp;

    protected $signature = 'command:sync-cartons-for-tracking';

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
     * @return void
     */
    public function handle()
    {
        $client = new Client();
        $url = 'https://odoo.biztekapps.us/api/cartons/get-tracking-numbers';
        $response = $client->get($url);
        $body = $response->getBody()->getContents();
        $trackingNumbers = json_decode($body,true);
        $cartons = DB::table('packing_lists_cartons')->select('tracking_id');
        if(count($trackingNumbers)){
            $cartons = $cartons->whereNotIn('tracking_id',$trackingNumbers);
        }
        $cartons = $cartons->pluck('tracking_id')->toArray();
        $this->sendForTracking($cartons);
    }
}
