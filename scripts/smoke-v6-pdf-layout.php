<?php

use App\Pdf;
use App\Services\ZohoSign\V6ProofAgreementDocument;
use Illuminate\Contracts\Console\Kernel;

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$pdf = new class extends Pdf {
    public function loadCount($relations) { return $this; }
};
$pdf->forceFill([
    'serial' => 'V6-SYNTHETIC-FIXTURE', 'name' => 'V6 synthetic proof',
    'status' => 0, 'sale_rep_approvel' => 1, 'ap_status' => 0,
    'file' => 'https://example.com/fixture.pdf', 'file_versions' => 6,
    'revision_count' => 0, 'size' => '6 x 8 in', 'style' => 'Custom Label',
    'quantity' => '1000', 'stock' => 'White BOPP', 'printing' => 'CMYK',
    'finishing' => 'Matte Lamination',
]);
foreach (['customer', 'sale', 'designer', 'usCustomerOrder', 'material', 'file_type', 'flimRollDirection', 'invoice_detail'] as $relation) {
    $pdf->setRelation($relation, null);
}
$pdf->setRelation('logs', collect());

$proof = app(\App\Services\ArtworkProofService::class)->present($pdf);
$proof['access_authorized'] = true;
$browser = view('test.spec_sheet_v6', [
    'data' => $pdf, 'proof' => $proof, 'user' => null,
    'signature' => [
        'enabled' => true, 'connected' => true, 'status' => null, 'public_id' => null,
        'can_approve' => true, 'downloads' => [],
        'signer' => ['name' => 'Test Customer', 'email' => 'customer@example.com'],
    ],
])->render();
foreach (['Final Specification', 'Send for Customer Approval', 'Zoho Sign will email', 'artwork-proof-v5.js', '"nativeZohoEmail":true', 'Terms &amp; Conditions', 'print247.us/terms-and-conditions'] as $expected) {
    if (strpos($browser, $expected) === false) {
        throw new RuntimeException('V6 browser layout missing: ' . $expected);
    }
}
if (stripos($browser, 'EmailJS') !== false) {
    throw new RuntimeException('V6 browser layout must not depend on EmailJS.');
}

$sourceBytes = \Barryvdh\DomPDF\Facade\Pdf::loadHTML(
    '<h1>Artwork page one</h1><div style="page-break-before:always"><h1>Artwork page two</h1></div>'
)->output();
$package = app(V6ProofAgreementDocument::class)->renderForSigning($pdf, $sourceBytes);
$bytes = $package['agreement_pdf'];
if ($bytes === '' || strncmp($bytes, '%PDF-', 5) !== 0) {
    throw new RuntimeException('V6 renderer did not produce a PDF.');
}

$target = storage_path('app/v6-pdf-preview');
app('files')->ensureDirectoryExists($target);
file_put_contents($target . '/fixture.pdf', $bytes);
echo 'V6 layout generated: ' . strlen($bytes) . ' bytes; ' . $target . '/fixture.pdf' . PHP_EOL;
