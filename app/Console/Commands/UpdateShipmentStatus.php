<?php

namespace App\Console\Commands;

use App\Jobs\UpdateShipmentTrackingJob;
use App\Models\UsShipmentTracking;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class UpdateShipmentStatus extends Command
{
    private const BATCH_LIMIT = 50;

    private const LOOKBACK_DAYS = 50;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:update-shipment-status';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Queue pending shipment tracking updates';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        if (DB::table('jobs')->where('queue', 'shipment-tracking')->exists()) {
            $this->info('Shipment tracking queue still has jobs; skipped.');

            return 0;
        }

        $shipments = $this->pendingShipments();

        if ($shipments->isEmpty()) {
            UsShipmentTracking::whereIn('status', [-1, 0, 1])
                ->where('created_at', '>=', Carbon::now()->subDays(self::LOOKBACK_DAYS))
                ->update(['procees_check' => 0]);

            $shipments = $this->pendingShipments();
        }

        if ($shipments->isEmpty()) {
            $this->info('No pending shipments to queue.');

            return 0;
        }

        $ids = $shipments->pluck('id');
        UsShipmentTracking::whereIn('id', $ids)->update(['procees_check' => 1]);

        foreach ($ids as $id) {
            UpdateShipmentTrackingJob::dispatch((int) $id);
        }

        $this->info('Queued ' . $ids->count() . ' shipment tracking jobs.');

        return 0;
    }

    private function pendingShipments()
    {
        return UsShipmentTracking::whereIn('status', [-1, 0, 1])
            ->where('procees_check', 0)
            ->where('created_at', '>=', Carbon::now()->subDays(self::LOOKBACK_DAYS))
            ->latest()
            ->take(self::BATCH_LIMIT)
            ->get(['id']);
    }
}
