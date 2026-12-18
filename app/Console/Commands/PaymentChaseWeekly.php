<?php

namespace App\Console\Commands;

use App\Jobs\SendPaymentChaseWeeklySummaryJob;
use App\Services\PaymentChaseService;
use Illuminate\Console\Command;

class PaymentChaseWeekly extends Command
{
    protected $signature = 'command:payment-chase-weekly {--sync : Run immediately instead of queue dispatch}';

    protected $description = 'Send Monday sale-rep pending balance summary to manager (Sean)';

    public function handle(PaymentChaseService $service): int
    {
        if ($this->option('sync')) {
            $result = $service->sendWeeklyManagerSummary();

            $this->info(sprintf(
                'Weekly summary done (sync). synced=%d sale_reps=%d total=$%s sent=%s',
                $result['synced'],
                $result['sale_reps'],
                number_format((float) $result['total_outstanding'], 2),
                $result['sent'] ? 'yes' : 'no'
            ));

            return 0;
        }

        SendPaymentChaseWeeklySummaryJob::dispatch();
        $this->info('Weekly payment chase summary job dispatched to queue.');

        return 0;
    }
}
