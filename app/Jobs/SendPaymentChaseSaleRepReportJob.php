<?php

namespace App\Jobs;

use App\Services\PaymentChaseService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendPaymentChaseSaleRepReportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 120;

    public $tries = 2;

    /** @var array */
    public $group;

    public function __construct(array $group)
    {
        $this->group = $group;
    }

    public function handle(PaymentChaseService $service): void
    {
        $ok = $service->sendSaleRepReport($this->group);

        Log::info('SendPaymentChaseSaleRepReportJob finished', [
            'sale_rep_id' => $this->group['sale_rep_id'] ?? null,
            'sale_rep_name' => $this->group['sale_rep_name'] ?? null,
            'sent' => $ok,
        ]);
    }
}
