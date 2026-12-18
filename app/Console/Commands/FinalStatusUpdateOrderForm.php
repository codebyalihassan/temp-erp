<?php

namespace App\Console\Commands;

use App\Models\UsShipmentTracking;
use App\Models\UsCustomerOrder;
use App\Models\UsOrderPackingList;
use App\UsOrderPackingListOrder;
use Carbon\Carbon;
use Illuminate\Console\Command;

class FinalStatusUpdateOrderForm extends Command
{

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:final-status-update-order-form';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Auto update final status for recent facility orders';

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
        $orders = UsCustomerOrder::whereNotNull('facility_id')
            ->where('job_date', '>=', Carbon::now()->subDays(70))
            ->where('new_status',3) // 3 is Delivered
             ->where('final_status','!=',3) // 3 is Delivered
            ->get();

        if ($orders->isEmpty()) {
            $this->info('No eligible orders found in last 1 month.');
            return 0;
        }

        $updatedCount = 0;

        foreach ($orders as $order) {
            $newStatus = 0; // In Production (default)

            $packingListIds = UsOrderPackingListOrder::where('order_id', $order->id)
                ->pluck('packing_list_id')
                ->unique()
                ->values();

            if ($packingListIds->isNotEmpty()) {
                $newStatus = 1; // Packing List Created

                $shipments = UsShipmentTracking::forPackingLists($packingListIds)
                    ->get(['status', 'tracking_number']);
                $packingLists = UsOrderPackingList::whereIn('id', $packingListIds)
                    ->get(['manual_delivery_status']);

                $hasTracking = $shipments->contains(function ($shipment) {
                    return !empty(trim((string) $shipment->tracking_number));
                });

                if ($hasTracking) {
                    $newStatus = 2; // In Transit
                }

                $hasCompleteDeliveredByShipment = $shipments->where('status', 3)->isNotEmpty();
                $hasPartialDeliveredByShipment = $shipments->where('status', 1)->isNotEmpty();
                $hasCompleteDeliveredByManualStatus = $packingLists->where('manual_delivery_status', 3)->isNotEmpty();
                $hasPartialDeliveredByManualStatus = $packingLists->where('manual_delivery_status', 1)->isNotEmpty();
//                dd($hasCompleteDeliveredByShipment , $hasCompleteDeliveredByManualStatus,$shipments);

                if ($hasCompleteDeliveredByShipment || $hasCompleteDeliveredByManualStatus) {
                    $newStatus = 3; // Complete Delivered
                } elseif ($hasPartialDeliveredByShipment || $hasPartialDeliveredByManualStatus) {
                    $newStatus = 4; // Partial Delivered
                }
            }

            if ((int) $order->final_status !== $newStatus) {
                $order->final_status = $newStatus;
                $order->save();
                $updatedCount++;
            }
        }

        $this->info("Final status updated for {$updatedCount} order(s).");
        return 0;
    }
}
