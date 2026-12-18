<?php

namespace App\Console\Commands;

use App\Jobs\SendPaymentChaseChannelReportJob;
use App\Services\PaymentChaseService;
use Illuminate\Console\Command;

class PaymentChaseChannelDaily extends Command
{
    protected $signature = 'command:payment-chase-channel-daily {--sync : Run immediately instead of queue dispatch}';

    protected $description = 'Send daily payment-chase pending report to Cliq channel (sale-rep wise customers)';

    public function handle(PaymentChaseService $service): int
    {
        if ($service->isTexasWeekend()) {
            $this->warn('Payment chase channel skipped: Saturday/Sunday holiday (Texas).');

            return 0;
        }

        if ($this->option('sync')) {
            $synced = $service->syncOpenCases();
            $sent = $service->sendDailyChannelReport();

            $this->info(sprintf(
                'Channel report done (sync). synced=%d sent=%s',
                $synced,
                $sent ? 'yes' : 'no'
            ));

            return 0;
        }

        SendPaymentChaseChannelReportJob::dispatch();
        $this->info('Payment chase channel report job dispatched to queue.');

        return 0;
    }
}
