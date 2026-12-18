<?php

namespace App\Services\ZohoSign;

use App\Pdf;
use App\QueryDirection;
use App\Services\ArtworkProofService;
use RuntimeException;
use Symfony\Component\Process\Process;
use Illuminate\Support\Facades\DB;

class V3ProofAgreementDocument
{
    // Included in the agreement identity so older uploaded layouts are not reused.
    public const LAYOUT_VERSION = 'v3-browser-sheet-2026-09-22';

    private ArtworkProofService $proofs;

    public function __construct(ArtworkProofService $proofs)
    {
        $this->proofs = $proofs;
    }

    public function render(Pdf $pdf, string $sourcePdf): string
    {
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
        $proof['specifications'] = $this->v3Specifications($proof['specifications'], $pdf);
        $selectedDirection = $this->selectedDirection($pdf);
        $directionOptions = $selectedDirection ? $this->directionOptions($selectedDirection) : collect();
        $directory = storage_path('app/artwork-signatures/render-' . bin2hex(random_bytes(16)));
        if (!mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('Could not create the V3 PDF rendering directory.');
        }

        try {
            $artworkPages = $this->artworkPreviewImages($sourcePdf, $directory);
            $html = view('test.spec_sheet_v3', [
                'data' => $pdf,
                'proof' => $proof,
                'selectedDirection' => $selectedDirection,
                'directionOptions' => $directionOptions,
                'artworkPages' => $artworkPages,
                'agreementPdf' => true,
                'agreementStyles' => str_replace(
                    '@media (max-width:',
                    '@media screen and (max-width:',
                    file_get_contents(public_path('css/artwork-proof-v3.css'))
                ),
                'logoData' => $this->imageData(public_path('images/print247_brand_logo.png')),
                'user' => null,
                'signature' => [
                    'enabled' => false,
                    'status' => null,
                    'public_id' => null,
                    'can_approve' => false,
                    'downloads' => [],
                ],
            ])->render();
            $input = $directory . '/proof.html';
            $output = $directory . '/proof.pdf';
            file_put_contents($input, $html);

            $arguments = [
                config('zoho_sign.v3_pdf.chrome_binary', 'chromium'),
                '--headless', '--disable-gpu', '--disable-dev-shm-usage',
                '--window-size=1600,2200',
                '--no-first-run', '--no-default-browser-check',
                '--disable-extensions', '--disable-background-networking',
                '--no-pdf-header-footer', '--print-to-pdf-no-header',
                '--user-data-dir=' . $directory . '/browser',
                '--print-to-pdf=' . $output,
            ];
            if (config('zoho_sign.v3_pdf.no_sandbox', false)) {
                $arguments[] = '--no-sandbox';
            }
            $arguments[] = 'file:///' . ltrim(str_replace('\\', '/', $input), '/');
            (new Process($arguments, null, null, null, 45))->mustRun();

            $bytes = is_file($output) ? file_get_contents($output) : '';
            if (strncmp($bytes, '%PDF-', 5) !== 0) {
                throw new RuntimeException('The V3 proof sheet could not be rendered for signing.');
            }
            if (strlen($bytes) > (int) config('zoho_sign.source_max_bytes', 26214400)) {
                throw new RuntimeException('The V3 proof sheet exceeds the configured signing size limit.');
            }

            return $bytes;
        } finally {
            // Only remove this request's randomly named private rendering directory.
            app('files')->deleteDirectory($directory);
        }
    }

    private function artworkPreviewImages(string $pdfBytes, string $directory): array
    {
        if (strncmp($pdfBytes, '%PDF-', 5) !== 0) {
            throw new RuntimeException('The artwork is not a valid PDF.');
        }

        $source = $directory . '/artwork.pdf';
        file_put_contents($source, $pdfBytes);
        (new Process([
            config('zoho_sign.v3_pdf.pdftoppm_binary', 'pdftoppm'),
            '-png', '-r', '150', '-scale-to', '2400',
            $source, $directory . '/artwork',
        ], null, null, null, 45))->mustRun();
        $files = glob($directory . '/artwork-*.png') ?: [];
        natsort($files);
        if (!$files) {
            throw new RuntimeException('The artwork pages could not be rendered for signing.');
        }

        // Include every page, in order. Never send a placeholder or a truncated proof.
        return array_values(array_map([$this, 'imageData'], $files));
    }

    private function imageData(string $path): string
    {
        if (!is_file($path)) {
            throw new RuntimeException('A required V3 proof image is missing.');
        }
        $type = mime_content_type($path);
        if (strpos((string) $type, 'image/') !== 0) {
            throw new RuntimeException('A V3 proof asset is not an image.');
        }

        return 'data:' . $type . ';base64,' . base64_encode(file_get_contents($path));
    }

    private function v3Specifications(array $specifications, Pdf $pdf): array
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
