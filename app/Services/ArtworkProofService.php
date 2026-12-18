<?php

namespace App\Services;

use App\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class ArtworkProofService
{
    /**
     * Resolve current serial links and the known legacy wrapped-ID format.
     */
    public function findForPublicReview(?string $serial, Request $request): ?Pdf
    {
        $query = Pdf::with([
            'customer',
            'sale',
            'designer',
            'usCustomerOrder',
            'material',
            'file_type',
            'flimRollDirection',
            'logs' => function ($logs) {
                $logs->whereIn('status', ['approve', 'revision'])
                    ->where(function ($publicLogs) {
                        $publicLogs->whereIn('user_type', ['Customer', 'Guest'])
                            ->orWhereNull('user_id');
                    })
                    ->orderBy('id');
            },
        ])->withCount('revision');

        $pdf = $serial
            ? (clone $query)->where('serial', $serial)->latest('id')->first()
            : null;

        if ($pdf || !$request->filled('id')) {
            return $pdf;
        }

        $legacyReference = (string) $request->query('id');
        if (!preg_match('/^198(\d+)587$/', $legacyReference, $matches)) {
            return null;
        }

        return (clone $query)->find((int) $matches[1]);
    }

    public function present(Pdf $pdf, bool $server1Enabled = false, bool $server2Enabled = false): array
    {
        $artworkUrl = $pdf->b_artwork_file ?: $pdf->file;
        $publicLogs = $pdf->logs instanceof Collection ? $pdf->logs : collect();
        $approvalLog = $publicLogs->where('status', 'approve')->last();
        $revisionLog = $publicLogs->where('status', 'revision')->last();
        $status = $this->statusFor($pdf);
        $version = (int) $pdf->file_versions > 0 ? (int) $pdf->file_versions : null;

        // dd($status,$pdf,$status['key'] === 'awaiting' ,$this->isSafeRemoteUrl($artworkUrl));
        return [
            'artwork_url' => $this->isSafeRemoteUrl($artworkUrl) ? $artworkUrl : null,
            'artwork_filename' => $this->fileNameFromUrl($artworkUrl),
            'serial' => $pdf->serial,
            'status' => $status,
            'can_act' => $status['key'] === 'awaiting' && $this->isSafeRemoteUrl($artworkUrl),
            'version' => $version,
            'version_label' => $version ? 'V' . $version : null,
            'order_reference' => $this->orderReference($pdf),
            'details' => $this->details($pdf, $version, $artworkUrl),
            'specifications' => $this->specifications($pdf),
            'history' => $this->history($publicLogs),
            'approval' => $approvalLog ? $this->actionLog($approvalLog) : null,
            'revision' => $revisionLog ? $this->actionLog($revisionLog) : null,
            'downloads' => $this->downloads($pdf, $server1Enabled, $server2Enabled),
            'sales_contact_email' => optional($pdf->sale)->email,
        ];
    }

    public function isSafeRemoteUrl(?string $url): bool
    {
        if (!$url || !filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        return in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true);
    }

    public function sourceFileBelongsTo(Pdf $pdf, string $link, string $serverName): bool
    {
        $files = $this->normaliseFileList($pdf->server_source_file);

        if ($pdf->usCustomerOrder && $pdf->usCustomerOrder->nfc_file) {
            $files[] = $pdf->usCustomerOrder->nfc_file;
        }

        foreach ($files as $file) {
            [$expectedLink, $expectedServer] = artworkLinkAndServer($file);
            if ($expectedLink && $expectedServer
                && hash_equals((string) $expectedLink, $link)
                && hash_equals((string) $expectedServer, $serverName)) {
                return true;
            }
        }

        return false;
    }

    private function statusFor(Pdf $pdf): array
    {
        if ((int) $pdf->ap_status >= 1) {
            return ['key' => 'approved', 'label' => 'Artwork Approved', 'tone' => 'success'];
        }

        if ((int) $pdf->status === 3) {
            return ['key' => 'changes_requested', 'label' => 'Changes Requested', 'tone' => 'warning'];
        }

        if (in_array((int) $pdf->status, [2, 4], true)) {
            return ['key' => 'unavailable', 'label' => 'Proof Unavailable', 'tone' => 'danger'];
        }

        if ((int) $pdf->status === 0 && $pdf->sale_rep_approvel === 1 && !empty($pdf->file)) {
            return ['key' => 'awaiting', 'label' => 'Awaiting Approval', 'tone' => 'pending'];
        }

        return ['key' => 'preparing', 'label' => 'Proof in Review', 'tone' => 'neutral'];
    }

    private function details(Pdf $pdf, ?int $version, ?string $artworkUrl): array
    {
        return $this->rows([
            ['label' => 'Order', 'value' => $this->orderReference($pdf)],
            ['label' => 'Project', 'value' => $pdf->name],
            ['label' => 'Customer', 'value' => optional($pdf->customer)->company_name],
            ['label' => 'Proof version', 'value' => $version ? 'V' . $version : null],
            ['label' => 'Artwork file', 'value' => $this->fileNameFromUrl($artworkUrl)],
            ['label' => 'Prepared', 'value' => $this->formatDate($pdf->created_at)],
            ['label' => 'Designer', 'value' => optional($pdf->designer)->name],
            ['label' => 'Dieline', 'value' => $pdf->cad_no],
        ]);
    }

    private function specifications(Pdf $pdf): array
    {
        $dimension = $pdf->size ?: $this->dimension($pdf->dimension);
        $material = $pdf->stock ?: optional($pdf->material)->name;
        $product = $pdf->style ?: optional($pdf->file_type)->name;
        $rollDirection = optional($pdf->flimRollDirection)->name2
            ?: optional($pdf->flimRollDirection)->name
            ?: $pdf->roll_direction;

        $thickness = null;
        if ($this->hasValue($pdf->thickness_micron)) {
            $thickness = $pdf->thickness_micron . ' micron';
        } elseif ($this->hasValue($pdf->thickness_mill)) {
            $thickness = $pdf->thickness_mill . ' mil';
        }

        $quantity = $this->hasValue($pdf->quantity) && (string) $pdf->quantity !== '0'
            ? $pdf->quantity
            : null;

        return $this->rows([
            ['label' => 'Size', 'value' => $dimension],
            ['label' => 'Product / style', 'value' => $product],
            ['label' => 'Quantity', 'value' => $quantity],
            ['label' => 'Material', 'value' => $material],
            ['label' => 'Printing / colors', 'value' => $pdf->printing],
            ['label' => 'Finish', 'value' => $pdf->finishing],
            ['label' => 'Thickness', 'value' => $thickness],
            ['label' => 'Label type', 'value' => $pdf->label_type],
            ['label' => 'Orientation', 'value' => $pdf->direction],
            ['label' => 'Roll direction', 'value' => $rollDirection],
            ['label' => 'Core diameter', 'value' => $pdf->core_dia ?: $pdf->core_diameter],
            ['label' => 'Outer diameter', 'value' => $pdf->outer_diameter ?: $pdf->maximum_roll_dia],
            ['label' => 'Labels per roll', 'value' => $pdf->no_of_label_per_roll],
            ['label' => 'Ups on roll', 'value' => $pdf->ups_on_roll],
            ['label' => 'Eye mark', 'value' => $pdf->eye_mark],
        ]);
    }

    private function history(Collection $logs): array
    {
        return $logs->sortByDesc('id')->map(function ($log) {
            $action = $this->actionLog($log);
            $action['title'] = $log->status === 'approve' ? 'Artwork approved' : 'Changes requested';
            return $action;
        })->values()->all();
    }

    private function actionLog($log): array
    {
        return [
            'status' => $log->status,
            'actor' => $log->actor_name ?: ($log->user_type === 'Guest' ? 'Customer' : null),
            'date' => $this->formatDateTime($log->created_at),
            'date_iso' => $log->created_at ? $log->created_at->toIso8601String() : null,
            'description' => $log->description,
            'category' => $this->categoryLabel($log->request_category),
        ];
    }

    private function downloads(Pdf $pdf, bool $server1Enabled, bool $server2Enabled): array
    {
        if ((int) $pdf->status !== 1) {
            return [];
        }

        $downloads = [];

        if ($server1Enabled) {
            foreach ($this->normaliseFileList($pdf->server_source_file) as $index => $file) {
                [$link, $serverName] = artworkLinkAndServer($file);
                if ($link && $serverName) {
                    $downloads[] = [
                        'label' => 'Source file ' . ($index + 1),
                        'url' => route('pdf.approval.v2.file', [
                            'serial' => $pdf->serial,
                            'link' => $link,
                            'sName' => $serverName,
                        ]),
                    ];
                }
            }
        }

        if ($server2Enabled) {
            foreach ($this->normaliseFileList($pdf->cloud_source_file) as $index => $file) {
                if ($this->isSafeRemoteUrl($file)) {
                    $downloads[] = ['label' => 'Cloud source file ' . ($index + 1), 'url' => $file];
                }
            }
        }

        $nfcFile = optional($pdf->usCustomerOrder)->nfc_file;
        if ($nfcFile) {
            if ($this->isSafeRemoteUrl($nfcFile) && strpos($nfcFile, 'firebasestorage') !== false) {
                $downloads[] = ['label' => 'NFC file', 'url' => $nfcFile];
            } else {
                [$link, $serverName] = artworkLinkAndServer($nfcFile);
                if ($link && $serverName) {
                    $downloads[] = [
                        'label' => 'NFC file',
                        'url' => route('pdf.approval.v2.file', [
                            'serial' => $pdf->serial,
                            'link' => $link,
                            'sName' => $serverName,
                        ]),
                    ];
                }
            }
        }

        return $downloads;
    }

    private function normaliseFileList($value): array
    {
        if (!$value) {
            return [];
        }

        $decoded = json_decode($value, true);
        $files = is_array($decoded) ? $decoded : [$value];

        return array_values(array_filter($files, function ($file) {
            return is_string($file) && trim($file) !== '';
        }));
    }

    private function orderReference(Pdf $pdf): ?string
    {
        $order = $pdf->usCustomerOrder;
        if (!$order || !$this->hasValue($order->ref_order_id)) {
            return null;
        }

        return $order->order_ref;
    }

    private function dimension($dimension): ?string
    {
        if (!$dimension) {
            return null;
        }

        $decoded = json_decode($dimension, true);
        if (!is_array($decoded)) {
            return $dimension;
        }

        return implode(' x ', array_filter($decoded, [$this, 'hasValue']));
    }

    private function fileNameFromUrl(?string $url): ?string
    {
        if (!$url) {
            return null;
        }

        $path = rawurldecode((string) parse_url($url, PHP_URL_PATH));
        $name = basename($path);

        return $name !== '' ? $name : null;
    }

    private function rows(array $rows): array
    {
        return array_values(array_filter($rows, function ($row) {
            return $this->hasValue($row['value']);
        }));
    }

    private function hasValue($value): bool
    {
        return $value !== null && $value !== '' && $value !== [];
    }

    private function formatDate($date): ?string
    {
        return $date ? $date->format('M j, Y') : null;
    }

    private function formatDateTime($date): ?string
    {
        return $date ? $date->format('M j, Y \a\t g:i A T') : null;
    }

    private function categoryLabel(?string $category): ?string
    {
        $labels = [
            'text' => 'Text / spelling',
            'color' => 'Color',
            'graphics' => 'Image / graphics',
            'position' => 'Size / position',
            'barcode' => 'Barcode / QR code',
            'production' => 'Production specification',
            'other' => 'Other',
        ];

        return $category && isset($labels[$category]) ? $labels[$category] : null;
    }
}
