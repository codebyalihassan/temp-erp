<?php

namespace App\Jobs;

use App\Models\ArtworkSignatureAgreement;
use App\Services\ZohoSign\ZohoSignClient;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class RecallSupersededZohoRequest implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 5;
    public $timeout = 90;

    private int $agreementId;

    public function __construct(int $agreementId)
    {
        $this->agreementId = $agreementId;
    }

    public function backoff(): array
    {
        return [30, 120, 600, 1800];
    }

    public function handle(ZohoSignClient $client): void
    {
        $agreement = ArtworkSignatureAgreement::find($this->agreementId);
        if (!$agreement
            || $agreement->status !== ArtworkSignatureAgreement::SUPERSEDED
            || !$agreement->provider_request_id
            || strtolower((string) $agreement->provider_status) === 'recalled') {
            return;
        }

        $response = $client->recallRequest($agreement->provider_request_id);

        ArtworkSignatureAgreement::whereKey($agreement->id)
            ->where('status', ArtworkSignatureAgreement::SUPERSEDED)
            ->update([
                'provider_status' => 'recalled',
                'provider_payload' => json_encode($response),
                'cancelled_at' => now(),
                'failure_code' => null,
                'failure_message' => null,
                'updated_at' => now(),
            ]);
    }

    public function failed(Throwable $exception): void
    {
        ArtworkSignatureAgreement::whereKey($this->agreementId)->update([
            'retry_count' => DB::raw('retry_count + 1'),
            'failure_code' => class_basename($exception),
            'failure_message' => Str::limit($exception->getMessage(), 1000, ''),
            'updated_at' => now(),
        ]);
    }
}
