<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stored result of the OCR keyword scan for a Share & Proof artwork.
 */
class ArtworkKeywordScan extends Model
{
    public const PENDING = 'pending';
    public const PROCESSING = 'processing';
    public const COMPLETED = 'completed';
    public const FAILED = 'failed';

    protected $table = 'artwork_keyword_scans';

    protected $guarded = [];

    protected $casts = [
        'has_matches' => 'boolean',
        'scanned_at' => 'datetime',
    ];

    private static $tableReady;

    /**
     * Lets callers (browse pages, model hooks) degrade gracefully until the migration has run.
     */
    public static function tableReady(): bool
    {
        if (self::$tableReady === null) {
            try {
                self::$tableReady = Schema::hasTable('artwork_keyword_scans');
                if (self::$tableReady) {
                    self::ensureClickColumns();
                }
            } catch (\Throwable $e) {
                self::$tableReady = false;
            }
        }

        return self::$tableReady;
    }

    /**
     * Who clicked the Flagged badge, and their Zoho Cliq name.
     */
    public static function ensureClickColumns(): void
    {
        static $ready = false;
        if ($ready || !Schema::hasTable('artwork_keyword_scans')) {
            return;
        }

        $columns = [
            'flag_clicked_by' => function (Blueprint $table) {
                $table->unsignedInteger('flag_clicked_by')->nullable();
            },
            'flag_clicked_name' => function (Blueprint $table) {
                $table->string('flag_clicked_name', 191)->nullable();
            },
            'flag_clicked_at' => function (Blueprint $table) {
                $table->dateTime('flag_clicked_at')->nullable();
            },
        ];

        $missing = [];
        foreach ($columns as $name => $adder) {
            if (!Schema::hasColumn('artwork_keyword_scans', $name)) {
                $missing[$name] = $adder;
            }
        }

        if ($missing !== []) {
            Schema::table('artwork_keyword_scans', function (Blueprint $table) use ($missing) {
                foreach ($missing as $adder) {
                    $adder($table);
                }
            });
        }

        $ready = true;
    }

    public function getResultArrayAttribute(): ?array
    {
        $decoded = $this->result ? json_decode($this->result, true) : null;

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * Small status badge for the Production (QC) browse table.
     * Click opens the stored report modal (partial: pdf/keyword-scan).
     */
    public static function badgeHtml(?self $scan, $pdf): string
    {
        $reportUrl = url('admin/artwork-keyword-scan/' . $pdf->id . '/report');
        $scanUrl = checkUserRoles('admin') ? url('admin/artwork-keyword-scan/' . $pdf->id) : '';
        $attrs = ' data-url="' . e($reportUrl) . '" data-scan-url="' . e($scanUrl) . '"'
            . ' data-serial="' . e($pdf->serial) . '" data-artwork="' . e($pdf->b_artwork_file ?: $pdf->file) . '"';

        if (!$scan) {
            return '<span class="text-muted">-</span>';
        }

        if (in_array($scan->status, [self::PENDING, self::PROCESSING], true)) {
            $progress = \App\Services\ArtworkKeywordScanService::progressFromResult($scan->result);
            $read = (int) ($progress['pages_read'] ?? 0);
            $total = isset($progress['total_pages']) ? (int) $progress['total_pages'] : 0;
            $label = $total > 0 ? ($read . '/' . $total) : ($read > 0 ? (string) $read : '…');
            $flagged = !empty($progress['flagged']) && !empty($progress['keywords']);
            $flagText = $flagged ? implode(', ', $progress['keywords']) : 'No flag yet';
            $flagColor = $flagged ? '#b71c1c' : '#1b5e20';
            $progressUrl = url('admin/artwork-keyword-scan/' . $pdf->id . '/progress');

            return '<button type="button" class="btn btn-xs btn-default kw-report-btn kw-scanning"' . $attrs
                . ' data-progress-url="' . e($progressUrl) . '"><i class="fas fa-spinner fa-spin"></i> Scanning <span class="kw-scan-label">' . e($label) . '</span></button>'
                . '<div class="kw-scan-flag" style="font-size:11px;margin-top:3px;font-weight:600;color:' . $flagColor . ';">' . e($flagText) . '</div>';
        }

        if ($scan->status === self::FAILED) {
            return '<button type="button" class="btn btn-xs btn-warning kw-report-btn"' . $attrs . ' title="' . e($scan->error) . '">Scan failed</button>';
        }

        if ($scan->has_matches) {
            // Same endpoint Re-scan uses. ?ack=1 sends the Cliq message once.
            $ackUrl = url('admin/artwork-keyword-scan/' . $pdf->id) . '?ack=1';
            $clicked = trim((string) $scan->flag_clicked_name);

            return '<button type="button" class="btn btn-xs btn-danger kw-report-btn"' . $attrs
                . ' data-ack-url="' . e($ackUrl) . '"><i class="fas fa-exclamation-triangle"></i> Flagged</button>'
                . '<div style="font-size:11px;margin-top:3px;font-weight:600;color:#b71c1c;">' . e($scan->matched_keywords) . '</div>'
                . ($clicked !== ''
                    ? '<div class="kw-flag-by" style="font-size:11px;margin-top:2px;font-weight:600;color:#333;">' . e($clicked) . '</div>'
                    : '');
        }

        return '<button type="button" class="btn btn-xs btn-success kw-report-btn"' . $attrs . '><i class="fas fa-check"></i> Scan Done</button>';
    }
}
