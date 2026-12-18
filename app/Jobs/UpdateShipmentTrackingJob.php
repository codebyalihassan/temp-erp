<?php

namespace App\Jobs;

use App\Models\UsShipmentTracking;
use App\Services\DaylightTransportTrackingService;
use App\Services\FedExTrackingService;
use App\Services\ODFLShipmentTracking;
use App\Services\UpsTrackingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class UpdateShipmentTrackingJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 60;

    public $tries = 2;

    public int $shipmentId;

    public function __construct(int $shipmentId)
    {
        $this->shipmentId = $shipmentId;
        $this->onConnection('database');
        $this->onQueue('shipment-tracking');
    }

    public function handle(
        FedExTrackingService $fedexService,
        DaylightTransportTrackingService $daylightTransportService,
        ODFLShipmentTracking $odflShipmentTracking
    ): void {
        $shipment = UsShipmentTracking::find($this->shipmentId);
        if (!$shipment) {
            return;
        }

        $trackingNumber = function_exists('normalizeTrackingNumber')
            ? normalizeTrackingNumber($shipment->tracking_number)
            : $shipment->tracking_number;

        if ($trackingNumber !== '' && $trackingNumber !== $shipment->tracking_number) {
            $shipment->tracking_number = $trackingNumber;
            $shipment->save();
        }

        $carrier = trackCarrier($trackingNumber);

        if ($carrier == 'fadex') {
            try {
                $fedexService->track($shipment->tracking_number);
            } catch (\Throwable $e) {
                \Log::error('FedEx cron tracking failed', [
                    'tracking_number' => $shipment->tracking_number,
                    'error' => $e->getMessage(),
                ]);
            }
        } elseif ($carrier == 'ups') {
            try {
                (new UpsTrackingService())->track($shipment->tracking_number);
            } catch (\Exception $e) {
                \Log::error('UPS cron tracking failed', [
                    'tracking_number' => $shipment->tracking_number,
                    'error' => $e->getMessage(),
                ]);
            }
        } elseif ($carrier == 'daylight') {
            $daylightTransportService->track($shipment->tracking_number);
        } elseif ($carrier == 'odfl') {
            $odflShipmentTracking->trackODFLShipment($shipment->tracking_number);
        } else {
            $shipment->status = -1;
            $shipment->save();
        }
    }
}
