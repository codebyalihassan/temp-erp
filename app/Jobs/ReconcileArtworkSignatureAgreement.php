<?php

namespace App\Jobs;

use App\Models\ArtworkSignatureAgreement;
use App\Services\ZohoSign\ArtworkSignatureService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ReconcileArtworkSignatureAgreement implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 5;
    public $timeout = 210;

    private int $agreementId;

    public function __construct(int $agreementId)
    {
        $this->agreementId = $agreementId;
    }

    public function backoff(): array
    {
        return [30, 120, 600, 1800];
    }

    public function handle(ArtworkSignatureService $signatures): void
    {
        $agreement = ArtworkSignatureAgreement::find($this->agreementId);
        if ($agreement) {
            $signatures->sync($agreement);
        }
    }
}
