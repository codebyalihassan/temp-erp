<?php

namespace App\Console\Commands;

use App\Jobs\RunPaymentChaseDailyJob;
use App\Services\PaymentChaseService;
use Illuminate\Console\Command;

class PaymentChaseDaily extends Command
{
    protected $signature = 'command:payment-chase-daily {--sync : Run immediately instead of queue dispatch}';

    protected $description = 'Dispatch payment chase daily job (or run sync with --sync)';

    public function handle(PaymentChaseService $service): int
    {
        if ($service->isTexasWeekend()) {
            $this->warn('Payment chase skipped: Saturday/Sunday holiday (Texas).');

            return 0;
        }

        if ($this->option('sync')) {

            $this->info(sprintf(
                'Payment chase done (sync). synced=%d notified=%d escalated=%d closed=%d reports=%d',
                $result['synced'],
                $result['notified'],
                $result['escalated'],
                $result['closed'],
                $result['reports'] ?? 0
            ));

            return 0;
        }

        RunPaymentChaseDailyJob::dispatch();

        $this->info('Payment chase daily job dispatched to queue.');

        return 0;
    }
}
