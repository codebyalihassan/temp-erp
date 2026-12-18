<?php

namespace App\Services\ZohoSign;

use App\Pdf;
use App\QueryDirection;
use App\Services\ArtworkProofService;
use RuntimeException;
use Throwable;
use Symfony\Component\Process\Process;
use Illuminate\Support\Facades\DB;

class V4ProofAgreementDocument
{
    // Included in the agreement identity so older uploaded layouts are not reused.
    public const LAYOUT_VERSION = 'v4-v1-sidebar-combined-pdfium-2026-09-25';

    /** Custom page size in millimeters; certificate PDFs must match for Zoho Sign. */
    public const PAGE_WIDTH_MM = 400;
    public const PAGE_HEIGHT_MM = 566;

    private ArtworkProofService $proofs;

    public function __construct(ArtworkProofService $proofs)
    {
        $this->proofs = $proofs;
    }

    public function renderForSigning(Pdf $pdf, string $sourcePdf): array
    {
        if (strncmp($sourcePdf, '%PDF-', 5) !== 0) {
            throw new RuntimeException('The artwork is not a valid PDF.');
        }

        if (!config('zoho_sign.v4_pdf.separate_artwork', false)) {
            $agreementPdf = $this->render($pdf, $sourcePdf);

            return [
                'agreement_pdf' => $agreementPdf,
                'artwork_pdf' => null,
                'page_count' => $this->countPdfPages($agreementPdf),
            ];
        }

        return [
            'agreement_pdf' => $this->renderSidebarDocument($pdf),
            // Preserve and upload the original PDF bytes: no page conversion,
            // free-parser limitation, or shared-hosting binary is involved.
            'artwork_pdf' => $sourcePdf,
            'page_count' => 1,
        ];
    }

    public function render(Pdf $pdf, string $sourcePdf): string
    {
        if (!class_exists(\setasign\Fpdi\Tcpdf\Fpdi::class)) {
            throw new RuntimeException('V4 PDF library is not installed on this server. Run composer install --no-dev before retrying.');
        }
        $pdf->loadMissing([
            'customer',
            'sale',
            'designer',
            'usCustomerOrder',
            'material',
            'file_type',
            'flimRollDirection',
            'invoice_detail',
        ]);
        if (!$pdf->relationLoaded('logs')) {
            $pdf->load(['logs' => function ($logs) {
                $logs->whereIn('status', ['approve', 'revision'])
                    ->where(function ($publicLogs) {
                        $publicLogs->whereIn('user_type', ['Customer', 'Guest'])
                            ->orWhereNull('user_id');
                    })
                    ->orderBy('id');
            }]);
        }
        $pdf->loadCount('revision');

        $proof = $this->proofs->present($pdf);
        $proof['specifications'] = $this->v4Specifications($proof['specifications'], $pdf);
        $selectedDirection = $this->selectedDirection($pdf);
        $directionOptions = $selectedDirection ? $this->directionOptions($selectedDirection) : collect();
        $directory = storage_path('app/artwork-signatures/render-' . bin2hex(random_bytes(16)));
        if (!mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('Could not create the V4 PDF rendering directory.');
        }

        try {
            if (!config('zoho_sign.v4_pdf.force_raster', false)) {
                try {
                    return $this->renderNativePdf($pdf, $sourcePdf, $directory);
                } catch (Throwable $exception) {
                    // Compressed cross-reference streams are unsupported by
                    // free FPDI, so PDFium renders those documents instead.
                    report($exception);
                }
            }
            $artworkPages = $this->artworkPreviewImages($sourcePdf, $directory);
            return $this->renderRasterizedPdf($pdf, $artworkPages);
        } finally {
            // Only remove this request's randomly named private rendering directory.
            app('files')->deleteDirectory($directory);
        }
    }

    private function renderRasterizedPdf(Pdf $proof, array $artworkPages): string
    {
        $document = new \TCPDF('P', 'mm', [self::PAGE_WIDTH_MM, self::PAGE_HEIGHT_MM], true, 'UTF-8');
        $document->setPrintHeader(false);
        $document->setPrintFooter(false);
        $document->SetMargins(0, 0, 0);
        $document->SetAutoPageBreak(false, 0);
        $document->SetTitle('Print247 V4 Artwork Approval - ' . $proof->serial);

        foreach ($artworkPages as $index => $artworkPage) {
            $dimensions = getimagesize($artworkPage);
            if (!$dimensions || $dimensions[0] < 1 || $dimensions[1] < 1) {
                throw new RuntimeException('A rendered V4 artwork page is invalid.');
            }
            $document->AddPage('P', [self::PAGE_WIDTH_MM, self::PAGE_HEIGHT_MM]);
            $this->drawV4Sidebar(
                $document,
                $proof,
                $this->shouldDrawSignatureOnPage($index === 0),
                $index === 0
            );
            $scale = min(320 / $dimensions[0], 566 / $dimensions[1]);
            $width = $dimensions[0] * $scale;
            $height = $dimensions[1] * $scale;
            $document->Image($artworkPage, 80 + (320 - $width) / 2, 0, $width, $height, 'PNG');
        }

        $bytes = $document->Output('', 'S');
        if (!is_string($bytes) || strncmp($bytes, '%PDF-', 5) !== 0) {
            throw new RuntimeException('The V4 agreement PDF could not be created.');
        }
        return $bytes;
    }

    private function renderNativePdf(Pdf $proof, string $sourcePdf, string $directory): string
    {
        if (strncmp($sourcePdf, '%PDF-', 5) !== 0) {
            throw new RuntimeException('The artwork is not a valid PDF.');
        }
        if (!class_exists(\setasign\Fpdi\Tcpdf\Fpdi::class)) {
            throw new RuntimeException('The FPDI PDF library is not installed. Run composer install on the server.');
        }

        $source = $directory . '/artwork.pdf';
        file_put_contents($source, $sourcePdf);
        $document = new \setasign\Fpdi\Tcpdf\Fpdi('P', 'mm', [self::PAGE_WIDTH_MM, self::PAGE_HEIGHT_MM], true, 'UTF-8');
        $document->setPrintHeader(false);
        $document->setPrintFooter(false);
        $document->SetMargins(0, 0, 0);
        $document->SetAutoPageBreak(false, 0);
        $document->SetTitle('Print247 V4 Artwork Approval - ' . $proof->serial);
        $pageCount = $document->setSourceFile($source);
        if ($pageCount < 1) {
            throw new RuntimeException('The artwork PDF contains no pages.');
        }

        for ($pageNumber = 1; $pageNumber <= $pageCount; $pageNumber++) {
            $template = $document->importPage($pageNumber);
            $size = $document->getTemplateSize($template);
            $document->AddPage('P', [self::PAGE_WIDTH_MM, self::PAGE_HEIGHT_MM]);
            $this->drawV4Sidebar(
                $document,
                $proof,
                $this->shouldDrawSignatureOnPage($pageNumber === 1),
                $pageNumber === 1
            );

            // Match the browser's 300px sidebar, preserving the source PDF
            // as vector content instead of rasterizing or dropping pages.
            $sourceWidth = (float) $size['width'];
            $sourceHeight = (float) $size['height'];
            $scale = min(320 / $sourceWidth, 566 / $sourceHeight);
            $width = $sourceWidth * $scale;
            $height = $sourceHeight * $scale;
            $document->useTemplate($template, 80 + (320 - $width) / 2, 0, $width, $height);
        }

        $bytes = $document->Output('', 'S');
        if (!is_string($bytes) || strncmp($bytes, '%PDF-', 5) !== 0) {
            throw new RuntimeException('The V4 agreement PDF could not be created.');
        }
        if (strlen($bytes) > (int) config('zoho_sign.source_max_bytes', 26214400)) {
            throw new RuntimeException('The V4 agreement PDF exceeds the signing size limit.');
        }

        return $bytes;
    }

    private function renderSidebarDocument(Pdf $proof): string
    {
        $proof->loadMissing(['customer', 'usCustomerOrder']);
        $document = new \TCPDF('P', 'mm', [self::PAGE_WIDTH_MM, self::PAGE_HEIGHT_MM], true, 'UTF-8');
        $document->setPrintHeader(false);
        $document->setPrintFooter(false);
        $document->SetMargins(0, 0, 0);
        $document->SetAutoPageBreak(false, 0);
        $document->SetTitle('Print247 V4 Final Specification - ' . $proof->serial);
        $document->AddPage('P', [self::PAGE_WIDTH_MM, self::PAGE_HEIGHT_MM]);
        $this->drawV4Sidebar($document, $proof, true, true);
        $document->SetTextColor(33, 37, 41);
        $document->SetFont('helvetica', 'B', 20);
        $document->SetXY(90, 35);
        $document->MultiCell(290, 12, 'Original Artwork Proof', 0, 'C');
        $document->SetFont('helvetica', '', 12);
        $document->SetXY(105, 58);
        $document->MultiCell(260, 10, 'The complete, unchanged artwork PDF follows as the next document in this Zoho Sign package.', 0, 'C');

        $bytes = $document->Output('', 'S');
        if (!is_string($bytes) || strncmp($bytes, '%PDF-', 5) !== 0) {
            throw new RuntimeException('The V4 specification PDF could not be created.');
        }

        return $bytes;
    }

    private function drawV4Sidebar(
        \TCPDF $document,
        Pdf $proof,
        bool $includeSignatureBlock = true,
        bool $includeTerms = false
    ): void {
        $logo = public_path('images/print247_brand_logo.png');
        if (is_file($logo)) {
            $document->Image($logo, 8, 4, 55, 15);
        }
        $document->SetTextColor(33, 37, 41);
        $document->SetFont('helvetica', '', 16);
        $document->SetXY(0, 22);
        $document->Cell(79, 9, 'Final Specification', 0, 0, 'C');

        $rows = [
            'Customer Name' => optional($proof->customer)->company_name ?: optional($proof->customer)->name,
            'Job Name' => $proof->name,
            'Size' => $proof->size,
            'Style' => $proof->style,
            'Quantity' => $proof->quantity,
            'Material' => $proof->stock,
            'Finishing' => $proof->printing,
            'Extra Finishing' => $proof->finishing,
        ];
        $links = json_decode((string) optional($proof->usCustomerOrder)->inward_links, true);
        if (is_array($links)) {
            foreach ($links as $number => $link) {
                $rows['Inward ' . $number] = is_scalar($link) ? (string) $link : '';
            }
        }
        $y = 33;
        foreach ($rows as $label => $value) {
            $document->SetFont('helvetica', '', 7.5);
            $html = '<b>' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . ':</b> '
                . htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            $document->writeHTMLCell(70, 0, 5, $y, $html, 0, 1, false, true, 'L', true);
            $y = $document->GetY() + 0.8;
        }

        $note = 'Note: By giving your final approval, you confirm that you have thoroughly reviewed and examined the artworks and are satisfied with their overall quality, accuracy, and adherence to the project requirements. Your consent signifies that you consider the artwork complete, ready for implementation, and fit for its intended purpose. Further amendments after final approval may result in additional costs or delays. Please carefully review the following details.';
        $document->SetFont('helvetica', '', 6.8);
        $document->MultiCell(69, 0, $note, 0, 'J', false, 1, 5, $y + 5, true, 0, false, true, 0, 'T', true);
        $y = $document->GetY() + 5;

        $checks = ['Project Title', 'Artwork Description', 'File Names/Numbers', 'Accuracy of Design Elements', 'Color Accuracy', 'Typography and Fonts', 'Image and Illustration Quality', 'Alignment and Composition'];
        $document->SetFont('helvetica', 'B', 7.5);
        foreach ($checks as $check) {
            $document->SetXY(5, $y);
            $document->Cell(61, 4, $check, 0, 0);
            $document->SetFillColor(20, 138, 57);
            $document->Rect(71, $y + 0.8, 2, 2, 'F');
            $y += 4.5;
        }
        $document->SetFont('helvetica', '', 6.8);
        $document->SetXY(5, $y + 3);
        $document->Cell(70, 4, 'Artwork proof V' . max(1, (int) $proof->file_versions));
        $document->MultiCell(69, 0, 'Artwork and specifications reviewed. On-screen colors may differ from printed colors. Final approval requires the customer\'s Zoho Sign signature.', 0, 'L', false, 1, 5, $y + 10);

        if ($includeSignatureBlock) {
            if ($includeTerms) {
                $this->drawTermsAcceptance($document);
            }
            $document->SetFont('helvetica', 'B', 7.5);
            $document->SetTextColor(33, 37, 41);
            $document->SetXY(5, 343);
            $document->Cell(70, 5, 'Customer approval signature', 0, 1);
            $document->SetDrawColor(20, 138, 105);
            $document->SetLineWidth(0.45);
            // Outer guide box — keep Zoho field inset inside this so typed signatures stay inside.
            // Must stay in sync with config('zoho_sign.v4_signature_field') (points ≈ mm * 72/25.4).
            $document->Rect(4, 349, 72, 42);
            return;
        }

        $document->SetFont('helvetica', 'I', 6.8);
        $document->SetTextColor(90, 98, 110);
        $document->MultiCell(
            69,
            0,
            'Signature fields appear on page 1 only. Signing page 1 approves this entire artwork package.',
            0,
            'L',
            false,
            1,
            5,
            355,
            true,
            0,
            false,
            true,
            0,
            'T',
            true
        );
        $document->SetTextColor(33, 37, 41);
    }

    private function shouldDrawSignatureOnPage(bool $isFirstPage): bool
    {
        return $isFirstPage || (bool) config('zoho_sign.sign_every_page', true);
    }

    private function countPdfPages(string $pdfBytes): int
    {
        if (strncmp($pdfBytes, '%PDF-', 5) !== 0) {
            return 1;
        }

        if (class_exists(\setasign\Fpdi\Tcpdf\Fpdi::class)) {
            $directory = storage_path('app/artwork-signatures/count-' . bin2hex(random_bytes(8)));
            if (!mkdir($directory, 0700, true) && !is_dir($directory)) {
                return 1;
            }
            try {
                $path = $directory . '/count.pdf';
                file_put_contents($path, $pdfBytes);
                $counter = new \setasign\Fpdi\Tcpdf\Fpdi('P', 'mm', [self::PAGE_WIDTH_MM, self::PAGE_HEIGHT_MM], true, 'UTF-8');
                $counter->setPrintHeader(false);
                $counter->setPrintFooter(false);
                $pages = (int) $counter->setSourceFile($path);

                return max(1, $pages);
            } catch (Throwable $exception) {
                report($exception);
            } finally {
                app('files')->deleteDirectory($directory);
            }
        }

        if (preg_match_all('/\/Type\s*\/Page(?!s)\b/', $pdfBytes, $matches)) {
            return max(1, count($matches[0]));
        }

        return 1;
    }

    /**
     * Optional terms acceptance row drawn above the signature box.
     * V6 overlays a mandatory Zoho Sign checkbox on this marker.
     */
    protected function drawTermsAcceptance(\TCPDF $document): void
    {
    }

    private function artworkPreviewImages(string $pdfBytes, string $directory): array
    {
        if (strncmp($pdfBytes, '%PDF-', 5) !== 0) {
            throw new RuntimeException('The artwork is not a valid PDF.');
        }

        $source = $directory . '/artwork.pdf';
        file_put_contents($source, $pdfBytes);
        $prefix = $directory . '/artwork';
        $commands = [
            [config('zoho_sign.v4_pdf.pdftoppm_binary', 'pdftoppm'), '-png', '-r', '150', '-scale-to', '2400', $source, $prefix],
            [config('zoho_sign.v4_pdf.pdftocairo_binary', 'pdftocairo'), '-png', '-r', '150', '-scale-to', '2400', $source, $prefix],
            [config('zoho_sign.v4_pdf.ghostscript_binary', 'gs'), '-dSAFER', '-dBATCH', '-dNOPAUSE', '-sDEVICE=png16m', '-r150', '-sOutputFile=' . $prefix . '-%d.png', $source],
            [config('zoho_sign.v4_pdf.python_binary', 'python3'), base_path('scripts/render-pdf-pages.py'), $source, $prefix, '150', '2400'],
        ];
        $files = [];
        foreach ($commands as $command) {
            try {
                (new Process($command, null, null, null, 90))->mustRun();
                $files = glob($prefix . '-*.png') ?: [];
                if ($files) {
                    break;
                }
            } catch (Throwable $exception) {
                report($exception);
            }
            foreach (glob($prefix . '-*.png') ?: [] as $partialFile) {
                @unlink($partialFile);
            }
        }
        if (!$files && extension_loaded('imagick')) {
            try {
                $image = new \Imagick();
                $image->setResolution(150, 150);
                $image->readImage($source);
                foreach ($image as $index => $page) {
                    $page->setImageBackgroundColor('white');
                    $page->setImageFormat('png');
                    $page->thumbnailImage(2400, 2400, true, true);
                    $page->writeImage($prefix . '-' . ($index + 1) . '.png');
                }
                $image->clear();
                $files = glob($prefix . '-*.png') ?: [];
            } catch (Throwable $exception) {
                report($exception);
                foreach (glob($prefix . '-*.png') ?: [] as $partialFile) {
                    @unlink($partialFile);
                }
            }
        }
        natsort($files);
        if (!$files) {
            throw new RuntimeException('The artwork pages could not be rendered on this server. Install Poppler or Ghostscript, or enable PHP Imagick PDF support.');
        }

        // Include every page, in order. Never send a placeholder or a truncated proof.
        return array_values($files);
    }

    private function imageData(string $path): string
    {
        if (!is_file($path)) {
            throw new RuntimeException('A required V4 proof image is missing.');
        }
        $type = mime_content_type($path);
        if (strpos((string) $type, 'image/') !== 0) {
            throw new RuntimeException('A V4 proof asset is not an image.');
        }

        return 'data:' . $type . ';base64,' . base64_encode(file_get_contents($path));
    }

    private function v4Specifications(array $specifications, Pdf $pdf): array
    {
        $baseLabels = [
            'Size',
            'Product / style',
            'Quantity',
            'Material',
            'Printing / colors',
            'Finish',
            'Label type',
        ];

        $rows = collect($specifications)
            ->whereIn('label', $baseLabels)
            ->values()
            ->all();

        if ((int) $pdf->product_type === 3) {
            $rows = array_merge($rows, [
                $this->specificationRow('Direction', $this->selectedDirection($pdf)),
                $this->specificationRow('Core Dia', $pdf->core_dia),
                $this->specificationRow('No of label per roll', $pdf->no_of_label_per_roll),
                $this->specificationRow('Maximum roll dia', $pdf->maximum_roll_dia),
            ]);
        }

        if ((int) $pdf->product === 52) {
            $rows = array_merge($rows, [
                $this->specificationRow('Outer Diameter', $pdf->outer_diameter),
                $this->specificationRow('Core Diameter', $pdf->core_diameter),
                $this->specificationRow('Ups on Roll', $pdf->ups_on_roll),
                $this->specificationRow('Eye Mark', $this->humanise($pdf->eye_mark)),
                $this->specificationRow('Roll Direction', $this->firstValue([$pdf->roll_direction, $pdf->direction])),
            ]);
        }

        if ((int) optional($pdf->invoice_detail)->type === 2) {
            $rows[] = $this->specificationRow('Microns', $this->mylarMicrons($pdf));
        }

        return array_values(array_filter($rows, function ($row) {
            return $this->hasValue($row['value'] ?? null);
        }));
    }

    private function directionOptions(string $selectedDirection)
    {
        $selected = $this->normaliseDirection($selectedDirection);

        return QueryDirection::query()
            ->whereNotNull('img')
            ->orderBy('id')
            ->get(['id', 'name', 'name2', 'value', 'value2', 'tag', 'img'])
            ->map(function (QueryDirection $direction) use ($selected) {
                $aliases = collect([
                    $direction->id,
                    $direction->name,
                    $direction->name2,
                    $direction->value,
                    $direction->value2,
                ])->filter(function ($value) {
                    return $this->hasValue($value);
                })->map(function ($value) {
                    return $this->normaliseDirection((string) $value);
                });

                $imagePath = public_path('storage/' . ltrim((string) $direction->img, '/'));

                return [
                    'label' => $direction->name ?: $direction->value ?: $direction->name2,
                    'tag' => $direction->tag,
                    'image' => $this->imageData($imagePath),
                    'selected' => $aliases->contains($selected),
                ];
            });
    }

    private function specificationRow(string $label, $value): array
    {
        return [
            'label' => $label,
            'value' => $this->hasValue($value) ? $value : 'Not provided',
        ];
    }

    private function mylarMicrons(Pdf $pdf): ?string
    {
        $microns = $pdf->thickness_micron;
        $invoiceDetail = $pdf->invoice_detail;

        if (!$this->hasValue($microns) && $invoiceDetail) {
            $invoiceJson = DB::table($invoiceDetail->getTable())
                ->where('id', $invoiceDetail->getKey())
                ->value('json');
            $invoiceSnapshot = json_decode((string) $invoiceJson, true);

            if (is_array($invoiceSnapshot)) {
                $microns = $invoiceSnapshot['thickness_micro']
                    ?? $invoiceSnapshot['thickness_micron']
                    ?? null;
            }
        }

        if (!$this->hasValue($microns) && $invoiceDetail && $this->hasValue($invoiceDetail->query_detail_id)) {
            $microns = DB::table('us_customer_order_latest_details')
                ->where('id', $invoiceDetail->query_detail_id)
                ->value('thickness_micro');
        }

        if (!$this->hasValue($microns) || !is_scalar($microns)) {
            return null;
        }

        $microns = trim((string) $microns);

        return stripos($microns, 'micron') === false
            ? $microns . ' microns'
            : $microns;
    }

    private function firstValue(array $values)
    {
        foreach ($values as $value) {
            if ($this->hasValue($value)) {
                return $value;
            }
        }

        return null;
    }

    private function hasValue($value): bool
    {
        if ($value === null || is_bool($value) || !is_scalar($value)) {
            return false;
        }

        if (!is_string($value)) {
            return true;
        }

        $value = trim($value);

        return $value !== '' && strcasecmp($value, 'null') !== 0;
    }

    private function selectedDirection(Pdf $pdf)
    {
        return (int) $pdf->product === 52
            ? $this->firstValue([$pdf->roll_direction, $pdf->direction])
            : $this->firstValue([$pdf->direction, $pdf->roll_direction]);
    }

    private function normaliseDirection(string $value): string
    {
        return strtolower(trim(preg_replace('/\s+/', ' ', $value)));
    }

    private function humanise($value)
    {
        if (!$this->hasValue($value)) {
            return null;
        }

        return ucwords(str_replace(['_', '-'], ' ', (string) $value));
    }
}
