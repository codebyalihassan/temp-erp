<?php

namespace App\Jobs;

use App\Models\UsCustomerOrderLastest;
use App\Services\Customer360Service;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class FetchCustomer360ForQuoteJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 180;

    public $tries = 1;

    public function __construct(public int $quoteId)
    {
    }

    public function handle(): void
    {
        ignore_user_abort(true);
        if (function_exists('fastcgi_finish_request')) {
            @fastcgi_finish_request();
        }

        $quote = UsCustomerOrderLastest::query()->find($this->quoteId);
        if (!$quote) {
            return;
        }

        Customer360Service::fetchAndSave($quote);
    }
}
