<?php

namespace App\Console\Commands;

use App\Models\UsOrderPackingList;
use App\Models\UsShipmentTracking;
use App\Services\FedExTrackingService;
use App\Services\UpsTrackingService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class UpdatePackingListStatus extends Command
{
    protected $fedexService;


    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:update-packing-list-status';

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

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function __construct()
    {
        parent::__construct();
    }
    public function handle()
    {
        $us_order_packing_lists = UsOrderPackingList::where('is_delivered', 0)
            ->where('process_check', 0)
            ->where('created_at', '>=', Carbon::now()->subMonths(2))
            ->limit(5)   // or ->take(10)
            ->get();

        if($us_order_packing_lists->count() == 0) {
            UsOrderPackingList::where('is_delivered', 0) ->where('created_at', '>=', Carbon::now()->subMonths(2))
                ->update(['process_check' => 0]);

            return; // stop the job
        }



        foreach ($us_order_packing_lists as $us_order_packing_list){
            $us_order_packing_list->update([
                'process_check' => 1
            ]);
            $status = 0;
            $shipment = null;
            if(in_array((int) $us_order_packing_list->customer_pickup, [1, 2], true)){
                $status=1;
            }else {
                $status = 0;
                $all_shipments = UsShipmentTracking::forPackingList((int) $us_order_packing_list->id)->get();
                foreach ($all_shipments as $shipment) {
                    if ($shipment->status == 3) {
                        $status = 1;
                    } else {
                        $status = 0;
                        break;
                    }
                }
            }
            if ($us_order_packing_list && $status == 1) {
                $us_order_packing_list->is_delivered=1;
                $us_order_packing_list->save();
                $order_ids = json_decode($us_order_packing_list->order_id);
                if (is_array($order_ids)) {
                    foreach ($order_ids as $order_id) {
                        $order = \App\Models\UsCustomerOrder::find($order_id);
                        if ($order) {
                            $order->is_delivered = 1;
                            $order->ship_status = 2;
                            $order->delivery_date = $us_order_packing_list->manual_delivery_date
                                ?: (@$shipment->delivery_date ?: Carbon::now()->toDateString());
                            $order->save();
                        }
                    }
                }

            }

        }
    }



}
