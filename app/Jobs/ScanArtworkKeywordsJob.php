<?php

namespace App\Jobs;

use App\Pdf;
use App\Services\ArtworkKeywordScanService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * OCR-scans a proof's artwork for restricted keywords and stores the report.
 */
class ScanArtworkKeywordsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 600;
    public $tries = 1;

    /** @var int */
    private $pdfId;

    public function __construct(int $pdfId)
    {
        $this->pdfId = $pdfId;
    }

    public function handle(ArtworkKeywordScanService $service): void
    {
        // No auth user in queue workers, so skip tenant/global scopes.
        $pdf = Pdf::withoutGlobalScopes()->find($this->pdfId);
        if (!$pdf) {
            return;
        }

        try {
            $pdf->load(['usCustomerOrder', 'customer', 'sale']);
            $record = $service->scanAndStore($pdf, true);
            if ($record->has_matches) {
                $service->sendFlagMessage($pdf, $record, '', null, false, true);
            }
        } catch (\Throwable $e) {
            // scanAndStore already recorded the failure for QC; just log it.
            \Log::error('Artwork keyword scan job failed', ['pdf_id' => $this->pdfId, 'error' => $e->getMessage()]);
        }
    }
}
