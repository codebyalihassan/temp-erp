<?php

namespace App\Jobs;

use App\Services\PaymentChaseService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class RunPaymentChaseDailyJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 600;

    public $tries = 1;

    public function handle(PaymentChaseService $service): void
    {
        if ($service->isTexasWeekend()) {
            Log::info('RunPaymentChaseDailyJob skipped: Saturday/Sunday holiday');

            return;
        }
        $result = $service->processDailyChase();

        Log::info('RunPaymentChaseDailyJob processed', [
            'synced' => $result['synced'],
            'notified' => $result['notified'],
            'escalated' => $result['escalated'],
            'closed' => $result['closed'],
            'report_groups' => count($result['report_groups']),
        ]);

        foreach ($result['report_groups'] as $group) {
            SendPaymentChaseSaleRepReportJob::dispatch($group);
        }
    }
}
