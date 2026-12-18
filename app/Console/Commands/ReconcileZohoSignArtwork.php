<?php

namespace App\Console\Commands;

use App\Models\ArtworkSignatureAgreement;
use App\Services\ZohoSign\ArtworkSignatureService;
use Illuminate\Console\Command;
use Throwable;

class ReconcileZohoSignArtwork extends Command
{
    protected $signature = 'zoho-sign:reconcile {--agreement=} {--limit=50}';
    protected $description = 'Reconcile non-terminal artwork signature requests with Zoho Sign';

    public function handle(ArtworkSignatureService $signatures)
    {
        if (!config('zoho_sign.enabled')) {
            $this->line('Zoho Sign is disabled.');
            return 0;
        }

        $query = ArtworkSignatureAgreement::whereNotNull('provider_request_id')
            ->whereIn('status', [
                ArtworkSignatureAgreement::CREATING,
                ArtworkSignatureAgreement::OUT_FOR_SIGNATURE,
                ArtworkSignatureAgreement::FAILED,
            ]);
        if ($this->option('agreement')) {
            $query->where('id', (int) $this->option('agreement'));
        }

        $agreements = $query->oldest('id')->limit(max(1, min(500, (int) $this->option('limit'))))->get();
        $failed = 0;
        foreach ($agreements as $agreement) {
            try {
                $signatures->sync($agreement);
                $this->line('Reconciled agreement #' . $agreement->id . '.');
            } catch (Throwable $exception) {
                $failed++;
                report($exception);
                $this->error('Agreement #' . $agreement->id . ': ' . $exception->getMessage());
            }
        }

        return $failed ? 1 : 0;
    }
}
