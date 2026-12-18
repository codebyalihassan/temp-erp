<?php

namespace App\Console\Commands;

use App\Jobs\SendUnverifiedPaymentCliqAlertJob;
use App\Services\UnverifiedPaymentCliqAlertService;
use Illuminate\Console\Command;

class UnverifiedPaymentCliqAlert extends Command
{
    protected $signature = 'command:unverified-payment-cliq-alert {--sync : Run immediately instead of queue dispatch}';

    protected $description = 'Send Cliq channel alert for invoice payments unverified for 48+ hours';

    public function handle(UnverifiedPaymentCliqAlertService $service): int
    {
        if ($this->option('sync')) {
            $result = $service->sendAlert();

            $this->info(sprintf(
                'Unverified payment Cliq alert done (sync). count=%d sent=%s',
                $result['count'],
                $result['sent'] ? 'yes' : 'no'
            ));

            return $result['sent'] ? 0 : 1;
        }

        SendUnverifiedPaymentCliqAlertJob::dispatch();
        $this->info('Unverified payment Cliq alert job dispatched to queue.');

        return 0;
    }
}
