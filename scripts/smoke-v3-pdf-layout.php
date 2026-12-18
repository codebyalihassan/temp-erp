<?php

// All source artwork is synthetic. No envelopes, messages or DB writes.
use App\Pdf;
use App\Services\ZohoSign\V3ProofAgreementDocument;
use Illuminate\Contracts\Console\Kernel;
use Symfony\Component\Process\Process;

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$referenceSample = in_array('--reference-sample', $argv, true);
if (in_array('--no-sandbox', $argv, true)) {
    config(['zoho_sign.v3_pdf.no_sandbox' => true]);
}
$pdf = new class extends Pdf {
    public function loadCount($relations) { return $this; }
};
$pdf->forceFill([
    'serial' => 'V3-LAYOUT-FIXTURE',
    'name' => 'V3 layout verification - synthetic artwork',
    'status' => 0, 'sale_rep_approvel' => 1, 'ap_status' => 0,
    'file' => 'https://example.com/fixture.pdf', 'file_versions' => 3,
    'revision_count' => 2, 'size' => '6 x 8 in', 'style' => 'Custom Label',
    'quantity' => '1000', 'stock' => 'White BOPP',
    'printing' => 'CMYK', 'finishing' => 'Matte Lamination',
    'created_at' => '2026-09-21 12:00:00',
]);
foreach (['customer', 'sale', 'designer', 'usCustomerOrder', 'material', 'file_type', 'flimRollDirection', 'invoice_detail'] as $relation) {
    $pdf->setRelation($relation, null);
}
$pdf->setRelation('logs', collect());
if ($referenceSample) {
    // Text transcribed from sample-v3-pdfs/actual.png; artwork remains explicitly synthetic.
    $pdf->forceFill([
        'name' => 'test',
        'file' => 'https://example.com/1790006382091_10ctcardpouches1.pdf',
        'file_versions' => 1, 'revision_count' => 0,
        'size' => '1" x 2" x 3"', 'style' => 'Flat Bottom Bag', 'quantity' => '1500',
        'stock' => 'PET + MPET + PE', 'finishing' => 'Gloss Finish + Window',
        'printing' => 'White + CMYK 4/0 + Standard Zipper(Zipper) + Tear Notch',
        'created_at' => '2026-02-27 12:00:00',
    ]);
    $pdf->setRelation('designer', new \Illuminate\Support\Fluent(['name' => 'Tyson Blake']));
    $pdf->setRelation('usCustomerOrder', new \Illuminate\Support\Fluent([
        'ref_order_id' => '10815', 'order_ref' => '10815-2026-02',
    ]));
}
$directory = storage_path('app/v3-pdf-preview');
app('files')->ensureDirectoryExists($directory);
$renderer = app(V3ProofAgreementDocument::class);
view()->composer('test.spec_sheet_v3', function ($view) use ($directory) {
    if (!empty($view->getData()['agreementPdf'])) {
        $html = view()->file($view->getPath(), $view->getData())->render();
        if (strpos($html, '@media (max-width:') !== false || strpos($html, '<script') !== false) {
            throw new RuntimeException('Print view includes mobile breakpoints or interactive scripts.');
        }
        file_put_contents($directory . '/fixture-print.html', $html);
    }
});
$browserHtml = view('test.spec_sheet_v3', [
    'data' => $pdf,
    'proof' => app(\App\Services\ArtworkProofService::class)->present($pdf),
    'selectedDirection' => null,
    'directionOptions' => collect(),
    'user' => null,
    'signature' => ['enabled' => false, 'status' => null, 'public_id' => null, 'can_approve' => true, 'downloads' => []],
])->render();
foreach (['id="adobe-dc-view"', 'artwork-proof-v3.js', 'data-modal="approve"'] as $required) {
    if (strpos($browserHtml, $required) === false) {
        throw new RuntimeException('Browser approval UI missing: ' . $required);
    }
}
echo 'PASS: browser view retains viewer, scripts and approval dialog.' . PHP_EOL;
foreach ($referenceSample ? [1] : [1, 9] as $pageCount) {
    $artwork = new TCPDF();
    $artwork->setPrintHeader(false);
    $artwork->setPrintFooter(false);
    for ($page = 1; $page <= $pageCount; $page++) {
        $artwork->AddPage();
        $artwork->SetFillColor(0, 168, 221);
        $artwork->Rect(25, 35, 160, 180, 'F');
        $artwork->SetFont('helvetica', 'B', 24);
        $artwork->SetXY(35, 95);
        $artwork->Cell(140, 25, 'TEST ARTWORK ' . $page, 0, 1, 'C');
    }
    $output = $renderer->render($pdf, $artwork->Output('', 'S'));
    $path = $directory . ($referenceSample ? '/reference-layout-preview.pdf' : '/fixture-' . $pageCount . '-page.pdf');
    file_put_contents($path, $output);
    $text = new Process(['pdftotext', $path, '-']);
    $text->mustRun();
    foreach (['ARTWORK PROOF', 'PRODUCTION SPECIFICATIONS', $pdf->stock, $pdf->finishing, 'DISCLAIMER:', 'CUSTOMER AUTHORIZATION'] as $required) {
        if (strpos($text->getOutput(), $required) === false) {
            throw new RuntimeException('Missing proof content: ' . $required);
        }
    }
    if ($pageCount === 9 && strpos($text->getOutput(), 'Artwork page 9 of 9') === false) {
        throw new RuntimeException('The ninth artwork page was omitted.');
    }
    echo 'PASS: ' . $pageCount . ' artwork pages, shared V3 content: ' . $path . PHP_EOL;
}
try {
    $renderer->render($pdf, '%PDF-invalid');
    throw new LogicException('Invalid artwork was accepted.');
} catch (\Symfony\Component\Process\Exception\ProcessFailedException $expected) {
    echo 'PASS: invalid artwork blocks PDF generation.' . PHP_EOL;
}
if (glob(storage_path('app/artwork-signatures/render-*'))) {
    throw new RuntimeException('Temporary rendering files were not cleaned up.');
}
echo 'PASS: private rendering files cleaned up.' . PHP_EOL;
