<?php

namespace App\Jobs;

use App\Services\UnverifiedPaymentCliqAlertService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendUnverifiedPaymentCliqAlertJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 180;

    public $tries = 2;

    public function handle(UnverifiedPaymentCliqAlertService $service): void
    {
        $result = $service->sendAlert();

        Log::info('SendUnverifiedPaymentCliqAlertJob finished', [
            'channel_id' => UnverifiedPaymentCliqAlertService::CLIQ_CHANNEL_ID,
            'count' => $result['count'],
            'sent' => $result['sent'],
        ]);
    }
}
