<?php

namespace App\Console\Commands\old;

use App\Models\Models\UsShipmentTrackingTransitCheck;
use App\Models\UsShipmentTracking;
use App\Traits\Whatsapp;
use Illuminate\Console\Command;

class ShipmentInTransitAlert extends Command
{
    use Whatsapp;

    protected $signature = 'shipment:alert';

    protected $description = 'Send alert for shipments in transit every day at 03:00 and 18:00';

    public function __construct()
    {
        parent::__construct();
    }

    public function handle()
    {


        $currentHour = (int)date('H');
        $transists = UsShipmentTracking::where('status', 0)->orderBy('id', 'desc')->get();
        $keep_records = [];

        foreach ($transists as $transit) {
            $record = [
                'us_shipment_tracking_id' => $transit->id,
                'invoice_id' => $transit->inv_no,
                'tracking_no' => $transit->tracking_number,
                'customer_id' => $transit->customer_id,
            ];

            // Check if the us_shipment_tracking_id already exists in the table
            $existingRecord = UsShipmentTrackingTransitCheck::where('us_shipment_tracking_id', $transit->id)->first();

            if (!$existingRecord) {
                $keep_records[] = $record;
            }
        }
//\Log::info('console command 03:31');
        UsShipmentTrackingTransitCheck::insert($keep_records);



    }


}
