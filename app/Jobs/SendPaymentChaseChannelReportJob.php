<?php

namespace App\Jobs;

use App\Services\PaymentChaseService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendPaymentChaseChannelReportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 180;

    public $tries = 2;

    public function handle(PaymentChaseService $service): void
    {
        if ($service->isTexasWeekend()) {
            Log::info('SendPaymentChaseChannelReportJob skipped: Saturday/Sunday holiday');

            return;
        }
        $synced = $service->syncOpenCases();
        $ok = $service->sendDailyChannelReport();

        Log::info('SendPaymentChaseChannelReportJob finished', [
            'channel_id' => PaymentChaseService::CLIQ_CHANNEL_ID,
            'synced' => $synced,
            'sent' => $ok,
        ]);
    }
}
