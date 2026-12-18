<?php

namespace App\Services;

use App\Http\Controllers\VisionController;
use App\Jobs\ScanArtworkKeywordsJob;
use App\Models\ArtworkKeywordScan;
use App\Pdf;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * OCRs every page of a Share & Proof artwork (via the existing Google Vision
 * integration) and reports which configured keywords appear in it, and on which pages.
 */
class ArtworkKeywordScanService
{
    /**
     * @param  array|null  $keywords  Overrides config('artwork_keywords.keywords')
     */
    public function scanPdf(Pdf $pdf, ?array $keywords = null, bool $refresh = false): array
    {
        $url = trim((string) ($pdf->b_artwork_file ?: $pdf->file));

        if ($url === '' || !app(ArtworkProofService::class)->isSafeRemoteUrl($url)) {
            throw new \InvalidArgumentException('This proof has no artwork file to scan.');
        }

        $keywords = $this->cleanKeywords($keywords ?? config('artwork_keywords.keywords', []));
        if (!$keywords) {
            throw new \InvalidArgumentException('No keywords are configured (config/artwork_keywords.php).');
        }

        $maxPages = max(1, (int) config('artwork_keywords.max_pages', 50));
        $cacheKey = 'artwork_keyword_scan:v3:' . md5($url . '|' . $maxPages . '|' . implode('|', $keywords));
        $ttl = now()->addDays((int) config('artwork_keywords.cache_days', 7));

        if ($refresh) {
            Cache::forget($cacheKey);
        }

        $pdfId = (int) $pdf->id;

        return Cache::remember($cacheKey, $ttl, function () use ($url, $keywords, $maxPages, $pdfId) {
            $ocr = app(VisionController::class)->extractAllPagesText($url, $maxPages, function (array $pages, ?int $total) use ($pdfId, $keywords) {
                $this->storeScanProgress($pdfId, $pages, $total, $keywords);
            });

            return [
                'artwork_url' => $url,
                'scanned_at' => now()->toDateTimeString(),
                'total_pages' => $ocr['total_pages'],
                'pages_read' => $ocr['read_pages'],
                'failed_pages' => array_values($ocr['failed_pages'] ?? []),
                'text_length' => array_sum(array_map('mb_strlen', $ocr['pages'])),
                'keywords_checked' => $keywords,
                'matches' => $this->findKeywords($ocr['pages'], $keywords),
            ];
        });
    }

    /**
     * Mark a scan as pending and run it after the HTTP response is sent, so the
     * sales rep's approval is never slowed down by the OCR.
     */
    public function queueScan(Pdf $pdf): void
    {
        if (!ArtworkKeywordScan::tableReady()) {
            return;
        }

        $url = trim((string) ($pdf->b_artwork_file ?: $pdf->file));
        if ($url === '') {
            return;
        }

        $existing = ArtworkKeywordScan::where('pdf_id', $pdf->id)->first();
        // This exact file is already scanned, or is being scanned right now: don't run again.
        // (A changed file, or an earlier failed scan, does re-run.)
        if ($existing && $existing->artwork_url === $url) {
            if ($existing->status === ArtworkKeywordScan::COMPLETED) {
                return;
            }
            if (in_array($existing->status, [ArtworkKeywordScan::PENDING, ArtworkKeywordScan::PROCESSING], true)
                && $existing->updated_at && $existing->updated_at->gt(now()->subMinutes(10))) {
                return;
            }
        }

        ArtworkKeywordScan::updateOrCreate(
            ['pdf_id' => $pdf->id],
            [
                'artwork_url' => $url,
                'status' => ArtworkKeywordScan::PENDING,
                'has_matches' => false,
                'matched_keywords' => null,
                'result' => null,
                'error' => null,
                'scanned_at' => null,
                'flag_clicked_by' => null,
                'flag_clicked_name' => null,
                'flag_clicked_at' => null,
            ]
        );

        dispatch(new ScanArtworkKeywordsJob($pdf->id))->afterResponse();
    }

    /**
     * Scan and persist the report QC sees on the Production browse page.
     */
    public function scanAndStore(Pdf $pdf, bool $refresh = false): ArtworkKeywordScan
    {
        ignore_user_abort(true);
        @set_time_limit(0);

        $url = trim((string) ($pdf->b_artwork_file ?: $pdf->file));
        $canStore = ArtworkKeywordScan::tableReady();

        if ($canStore) {
            ArtworkKeywordScan::updateOrCreate(
                ['pdf_id' => $pdf->id],
                [
                    'artwork_url' => $url,
                    'status' => ArtworkKeywordScan::PROCESSING,
                    'error' => null,
                    'result' => json_encode([
                        'progress' => true,
                        'pages_read' => 0,
                        'total_pages' => null,
                        'flagged' => false,
                        'keywords' => [],
                    ]),
                    'flag_clicked_by' => null,
                    'flag_clicked_name' => null,
                    'flag_clicked_at' => null,
                ]
            );
        }

        try {
            $result = $this->scanPdf($pdf, null, $refresh);
        } catch (\Throwable $e) {
            if ($canStore) {
                ArtworkKeywordScan::where('pdf_id', $pdf->id)->update([
                    'status' => ArtworkKeywordScan::FAILED,
                    'error' => mb_substr($e->getMessage(), 0, 1000),
                ]);
            }
            throw $e;
        }

        $record = new ArtworkKeywordScan(['pdf_id' => $pdf->id]);
        if ($canStore) {
            $record = ArtworkKeywordScan::updateOrCreate(
                ['pdf_id' => $pdf->id],
                [
                    'artwork_url' => $url,
                    'status' => ArtworkKeywordScan::COMPLETED,
                    'has_matches' => count($result['matches']) > 0,
                    'matched_keywords' => mb_substr(implode(', ', array_column($result['matches'], 'keyword')), 0, 500) ?: null,
                    'result' => json_encode($result),
                    'error' => null,
                    'scanned_at' => now(),
                ]
            );
        }

        return $record;
    }

    /**
     * Live page count while OCR is still running. Stored on the processing row so the modal can poll it.
     */
    public function storeScanProgress(int $pdfId, array $pages, ?int $total, array $keywords): void
    {
        if ($pdfId < 1 || !ArtworkKeywordScan::tableReady()) {
            return;
        }

        try {
            $matches = $this->findKeywords($pages, $keywords);
            ArtworkKeywordScan::where('pdf_id', $pdfId)
                ->where('status', ArtworkKeywordScan::PROCESSING)
                ->update([
                    'result' => json_encode([
                        'progress' => true,
                        'pages_read' => count($pages),
                        'total_pages' => $total,
                        'flagged' => count($matches) > 0,
                        'keywords' => array_values(array_unique(array_column($matches, 'keyword'))),
                    ]),
                ]);
        } catch (\Throwable $e) {
            Log::warning('Keyword scan progress update failed', ['pdf_id' => $pdfId, 'error' => $e->getMessage()]);
        }
    }

    public static function progressFromResult(?string $result): ?array
    {
        $decoded = $result ? json_decode($result, true) : null;
        if (!is_array($decoded) || empty($decoded['progress'])) {
            return null;
        }

        return [
            'pages_read' => (int) ($decoded['pages_read'] ?? 0),
            'total_pages' => isset($decoded['total_pages']) ? (int) $decoded['total_pages'] : null,
            'flagged' => (bool) ($decoded['flagged'] ?? false),
            'keywords' => array_values(array_filter((array) ($decoded['keywords'] ?? []))),
        ];
    }

    /**
     * Keyword Flags channel. Approval scan sends this as soon as a flag is found.
     * Click and re-scan pass the clicker; approval does not.
     */
    public function sendFlagMessage(Pdf $pdf, ArtworkKeywordScan $scan, string $clickerName = '', ?int $clickerId = null, bool $rescan = false, bool $onApproval = false): void
    {
        if (!$pdf->relationLoaded('usCustomerOrder')) {
            $pdf->load('usCustomerOrder');
        }
        if (!$pdf->relationLoaded('customer')) {
            $pdf->load('customer');
        }

        $orderRef = optional($pdf->usCustomerOrder)->order_ref ?: $pdf->serial;
        $customer = optional($pdf->customer)->company_name ?: '-';
        $message = "🚩 Keyword Flag\n"
            . 'Order no: *' . $orderRef . "*\n"
            . 'Job: ' . $pdf->name . "\n"
            . 'Customer: ' . $customer . "\n"
            . 'Keywords: ' . ($scan->matched_keywords ?: '-');

        if ($rescan) {
            $message .= "\nRe-scan";
        }
        if ($onApproval) {
            $message .= "\nFound on approval";
        } else {
            $message .= "\nClicked by: " . ($clickerName !== '' ? $clickerName : '-');
        }

        $tagIds = array_filter([(int) $clickerId]);
        $emails = array_map('strtolower', (array) config('artwork_keywords.tag_emails', []));
        if ($emails) {
            $tagIds = array_merge($tagIds, DB::table('users')
                ->whereIn(DB::raw('LOWER(email)'), $emails)
                ->pluck('id')
                ->all());
        }
        $tagIds = array_values(array_unique(array_filter($tagIds)));
        if ($tagIds && function_exists('tagUsersInClqMessage')) {
            $message = tagUsersInClqMessage($tagIds, $message);
        }

        try {
            $channelId = trim((string) config('artwork_keywords.cliq_channel_id'));
            if ($channelId !== '') {
                zohoCliqSendTextMessageInChannel($channelId, $message);
                return;
            }

            if (!$pdf->relationLoaded('sale')) {
                $pdf->load('sale');
            }
            $email = optional($pdf->sale)->email;
            if ($email) {
                zohoCliqSendTextMessage($email, $message);
            }
        } catch (\Throwable $e) {
            Log::error('Keyword flag Cliq failed', ['pdf_id' => $pdf->id, 'error' => $e->getMessage()]);
        }
    }

    /**
     * @param  array<int,string>  $pages  OCR text keyed by page number
     * @return array<int, array{keyword:string,count:int,pages:int[],contexts:array}>
     */
    public function findKeywords(array $pages, array $keywords): array
    {
        $radius = (int) config('artwork_keywords.snippet_radius', 70);
        $matches = [];

        foreach ($keywords as $keyword) {
            // Whole-word match; spaces/hyphens inside a phrase may be any mix of them.
            $parts = preg_split('/[\s\-]+/u', $keyword, -1, PREG_SPLIT_NO_EMPTY);
            $pattern = implode('[\s\-]+', array_map(function ($p) {
                return preg_quote($p, '/');
            }, $parts));
            $regex = '/(?<![\p{L}\p{N}])' . $pattern . '(?![\p{L}\p{N}])/iu';

            $total = 0;
            $hitPages = [];
            // One entry per distinct context line; identical repeats are folded into a count.
            $contexts = [];

            foreach ($pages as $pageNo => $text) {
                if (!preg_match_all($regex, $text, $found, PREG_OFFSET_CAPTURE)) {
                    continue;
                }

                $hitPages[$pageNo] = true;
                $textLength = mb_strlen($text);

                foreach ($found[0] as [$hit, $byteOffset]) {
                    $total++;
                    $offset = mb_strlen(substr($text, 0, $byteOffset));
                    $start = max(0, $offset - $radius);
                    $before = ltrim(preg_replace('/\s+/u', ' ', mb_substr($text, $start, $offset - $start)));
                    $after = rtrim(preg_replace('/\s+/u', ' ', mb_substr($text, $offset + mb_strlen($hit), $radius)));
                    $hit = preg_replace('/\s+/u', ' ', $hit);

                    $id = mb_strtolower($before . '|' . $hit . '|' . $after);
                    if (!isset($contexts[$id])) {
                        $contexts[$id] = [
                            'before' => $before,
                            'hit' => $hit,
                            'after' => $after,
                            'count' => 0,
                            'pages' => [],
                            'leading' => $start > 0,
                            'trailing' => ($offset + mb_strlen($hit) + $radius) < $textLength,
                        ];
                    }
                    $contexts[$id]['count']++;
                    $contexts[$id]['pages'][$pageNo] = $pageNo;
                }
            }

            if ($total === 0) {
                continue;
            }

            foreach ($contexts as &$context) {
                $context['pages'] = array_values($context['pages']);
            }
            unset($context);

            $matches[] = [
                'keyword' => $keyword,
                'count' => $total,
                'pages' => array_keys($hitPages),
                'contexts' => array_slice(array_values($contexts), 0, 10),
            ];
        }

        return $matches;
    }

    private function cleanKeywords(array $keywords): array
    {
        $clean = [];
        foreach ($keywords as $keyword) {
            $keyword = trim((string) $keyword);
            if ($keyword !== '') {
                $clean[mb_strtolower($keyword)] = $keyword;
            }
        }

        return array_values($clean);
    }
}
