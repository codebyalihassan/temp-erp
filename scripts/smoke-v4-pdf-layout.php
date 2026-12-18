<?php

use App\Pdf;
use App\Services\ZohoSign\V4ProofAgreementDocument;
use Illuminate\Contracts\Console\Kernel;

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (in_array('--no-sandbox', $argv, true)) {
    config(['zoho_sign.v4_pdf.no_sandbox' => true]);
}
if (in_array('--without-pdftoppm', $argv, true)) {
    config(['zoho_sign.v4_pdf.pdftoppm_binary' => '/missing-v4-pdftoppm']);
}
if (in_array('--imagick-only', $argv, true)) {
    config([
        'zoho_sign.v4_pdf.pdftoppm_binary' => '/missing-v4-pdftoppm',
        'zoho_sign.v4_pdf.pdftocairo_binary' => '/missing-v4-pdftocairo',
        'zoho_sign.v4_pdf.ghostscript_binary' => '/missing-v4-gs',
        'zoho_sign.v4_pdf.chrome_binary' => '/missing-v4-chromium',
        'zoho_sign.v4_pdf.force_raster' => true,
    ]);
}
$pdf = new class extends Pdf {
    public function loadCount($relations) { return $this; }
};
$pdf->forceFill([
    'serial' => 'V4-SYNTHETIC-FIXTURE', 'name' => 'V4 synthetic proof',
    'status' => 0, 'sale_rep_approvel' => 1, 'ap_status' => 0,
    'file' => 'https://example.com/fixture.pdf', 'file_versions' => 4,
    'revision_count' => 0, 'size' => '6 x 8 in', 'style' => 'Custom Label',
    'quantity' => '1000', 'stock' => 'White BOPP', 'printing' => 'CMYK',
    'finishing' => 'Matte Lamination',
]);
foreach (['customer', 'sale', 'designer', 'usCustomerOrder', 'material', 'file_type', 'flimRollDirection', 'invoice_detail'] as $relation) {
    $pdf->setRelation($relation, null);
}
$pdf->setRelation('logs', collect());
$proof = app(\App\Services\ArtworkProofService::class)->present($pdf);
$browser = view('test.spec_sheet_v4', [
    'data' => $pdf, 'proof' => $proof, 'user' => null,
    'signature' => ['enabled' => false, 'status' => null, 'public_id' => null, 'can_approve' => true, 'downloads' => []],
])->render();
foreach (['Final Specification', 'id="attachment-pane"', 'id="adobe-dc-view"', 'artwork-proof-v4.js'] as $expected) {
    if (strpos($browser, $expected) === false) {
        throw new RuntimeException('Browser layout missing: ' . $expected);
    }
}
$sourceBytes = \Barryvdh\DomPDF\Facade\Pdf::loadHTML('<h1>Artwork page one</h1><div style="page-break-before:always"><h1>Artwork page two</h1></div>')->output();
$renderer = app(V4ProofAgreementDocument::class);
if (in_array('--separate-artwork', $argv, true)) {
    config(['zoho_sign.v4_pdf.separate_artwork' => true]);
    $package = $renderer->renderForSigning($pdf, $sourceBytes);
    if (($package['artwork_pdf'] ?? null) !== $sourceBytes) {
        throw new RuntimeException('Separate V4 package did not preserve the original artwork bytes.');
    }
    $bytes = $package['agreement_pdf'];
} else {
    $bytes = $renderer->render($pdf, $sourceBytes);
}
$target = storage_path('app/v4-pdf-preview');
app('files')->ensureDirectoryExists($target);
file_put_contents($target . '/fixture.pdf', $bytes);
echo 'V4 layout generated: ' . strlen($bytes) . ' bytes; ' . $target . '/fixture.pdf' . PHP_EOL;
