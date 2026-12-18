<?php

namespace App\Jobs;

use App\Services\PaymentChaseService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendPaymentChaseWeeklySummaryJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 300;

    public $tries = 1;

    public function handle(PaymentChaseService $service): void
    {
        $result = $service->sendWeeklyManagerSummary();

        Log::info('SendPaymentChaseWeeklySummaryJob finished', $result);
    }
}
