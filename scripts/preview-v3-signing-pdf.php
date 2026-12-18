<?php

// Read-only preview: does not create an envelope, send mail or approve artwork.
use App\Pdf;
use App\Services\ZohoSign\V3ProofAgreementDocument;
use App\Services\ZohoSign\ArtworkSourceDocument;
use Illuminate\Contracts\Console\Kernel;

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$serial = $argv[1] ?? null;
if (!$serial) {
    fwrite(STDERR, "Usage: php scripts/preview-v3-signing-pdf.php SERIAL [--no-sandbox]\n");
    exit(1);
}
if (in_array('--no-sandbox', $argv, true)) {
    config(['zoho_sign.v3_pdf.no_sandbox' => true]);
}
$pdf = Pdf::where('serial', $serial)->latest('id')->firstOrFail();
$source = app(ArtworkSourceDocument::class)->download((string) ($pdf->b_artwork_file ?: $pdf->file));
$result = app(V3ProofAgreementDocument::class)->render($pdf, $source);
$directory = storage_path('app/v3-pdf-preview');
app('files')->ensureDirectoryExists($directory);
$path = $directory . '/proof-' . $pdf->id . '.pdf';
file_put_contents($path, $result);
echo $path . PHP_EOL;
