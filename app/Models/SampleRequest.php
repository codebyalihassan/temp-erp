<?php

namespace App\Models;

use App\Pdf;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class SampleRequest extends Model
{
    use SoftDeletes;

    protected $table = 'sample_requests';

    protected $fillable = [
        'customer_id',
        'cad_id',
        'cad_no',
        'with_printing',
        'attachment',
        'comments',
        'status',
        'sale_rep_id',
        'designer_id',
        'completed_by',
        'completed_at',
        'deletion_reason',
        'deleted_by',
    ];

    protected $appends = [
        'reference_no',
        'printing_label',
    ];

    public const STATUS_PENDING = 0;      // with sale rep, editable
    public const STATUS_COMPLETED = 1;    // closed, view only
    public const STATUS_WITH_DESIGNER = 2; // sent for sample, view only until reversed

    public const PRINTING_WITHOUT = 0;
    public const PRINTING_WITH = 1;

    public function getReferenceNoAttribute(): string
    {
        return sprintf('%04d', (int) $this->id);
    }

    public function getPrintingLabelAttribute(): string
    {
        return $this->isWithPrinting() ? 'With Printing' : 'Without Printing';
    }

    public function isWithPrinting(): bool
    {
        return (int) $this->with_printing === self::PRINTING_WITH;
    }

    public function requiresAttachment(): bool
    {
        return $this->isWithPrinting();
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function cad()
    {
        return $this->belongsTo(Pdf::class, 'cad_id');
    }

    public function saleRep()
    {
        return $this->belongsTo(User::class, 'sale_rep_id');
    }

    public function designer()
    {
        return $this->belongsTo(User::class, 'designer_id');
    }

    public function completedBy()
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function deletedBy()
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function getStatusLabelAttribute(): string
    {
        switch ((int) $this->status) {
            case self::STATUS_COMPLETED:
                return 'Completed';
            case self::STATUS_WITH_DESIGNER:
                return 'With Designer';
            default:
                return 'Pending';
        }
    }

    public function isPending(): bool
    {
        return (int) $this->status === self::STATUS_PENDING;
    }

    public function isWithDesigner(): bool
    {
        return (int) $this->status === self::STATUS_WITH_DESIGNER;
    }

    public function isCompleted(): bool
    {
        return (int) $this->status === self::STATUS_COMPLETED;
    }

    public function getAttachmentsListAttribute(): array
    {
        return self::parseAttachments($this->attachment);
    }

    public function hasAttachments(): bool
    {
        return count($this->attachments_list) > 0;
    }

    public function getCommentsListAttribute(): array
    {
        $list = self::parseComments($this->comments);

        // Once sent / completed, everything is treated as locked for display.
        if (!$this->isPending()) {
            foreach ($list as $index => $item) {
                $list[$index]['locked'] = true;
            }
        }

        return $list;
    }

    public function getLockedCommentsAttribute(): array
    {
        return array_values(array_filter($this->comments_list, function ($item) {
            return !empty($item['locked']);
        }));
    }

    public function getOpenCommentAttribute(): string
    {
        foreach (array_reverse($this->comments_list) as $item) {
            if (empty($item['locked']) && ($item['type'] ?? '') === 'sale_rep') {
                return (string) ($item['text'] ?? '');
            }
        }

        return '';
    }

    public function getCommentsPreviewAttribute(): string
    {
        $parts = [];
        foreach ($this->comments_list as $item) {
            $text = trim((string) ($item['text'] ?? ''));
            if ($text !== '') {
                $parts[] = $text;
            }
        }

        return implode("\n", $parts);
    }

    public function setOpenComment(?string $text, $user = null): void
    {
        $text = trim((string) $text);
        $comments = $this->comments_list;
        $user = $user ?: Auth::user();

        $openIndex = null;
        foreach ($comments as $index => $item) {
            if (empty($item['locked']) && ($item['type'] ?? '') === 'sale_rep') {
                $openIndex = $index;
            }
        }

        if ($text === '') {
            if ($openIndex !== null) {
                unset($comments[$openIndex]);
                $comments = array_values($comments);
            }
            $this->comments = empty($comments) ? null : json_encode($comments);
            return;
        }

        $entry = [
            'type' => 'sale_rep',
            'text' => $text,
            'locked' => false,
            'user_id' => optional($user)->id,
            'user_name' => optional($user)->name,
            'at' => now()->toDateTimeString(),
        ];

        if ($openIndex !== null) {
            $entry['at'] = $comments[$openIndex]['at'] ?? $entry['at'];
            $comments[$openIndex] = $entry;
        } else {
            $comments[] = $entry;
        }

        $this->comments = json_encode(array_values($comments));
    }

    public function lockOpenComments(): void
    {
        $comments = $this->comments_list;
        $changed = false;

        foreach ($comments as $index => $item) {
            if (empty($item['locked'])) {
                $comments[$index]['locked'] = true;
                $comments[$index]['locked_at'] = now()->toDateTimeString();
                $changed = true;
            }
        }

        if ($changed) {
            $this->comments = json_encode(array_values($comments));
        }
    }

    public function appendRevisionComment(string $text, $user = null): void
    {
        $text = trim($text);
        if ($text === '') {
            return;
        }

        $user = $user ?: Auth::user();
        $comments = $this->comments_list;
        $comments[] = [
            'type' => 'revision',
            'text' => $text,
            'locked' => true,
            'user_id' => optional($user)->id,
            'user_name' => optional($user)->name,
            'at' => now()->toDateTimeString(),
            'locked_at' => now()->toDateTimeString(),
        ];

        $this->comments = json_encode(array_values($comments));
    }

    public static function parseComments($raw): array
    {
        if (is_array($raw)) {
            return self::normalizeCommentEntries($raw);
        }

        $raw = trim((string) $raw);
        if ($raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            // Legacy: plain string array
            if (isset($decoded[0]) && is_string($decoded[0])) {
                return self::normalizeCommentEntries(array_map(function ($text) {
                    return [
                        'type' => 'sale_rep',
                        'text' => $text,
                        'locked' => false,
                    ];
                }, $decoded));
            }

            return self::normalizeCommentEntries($decoded);
        }

        // Legacy plain text comment (editable until first send)
        return self::normalizeCommentEntries([[
            'type' => 'sale_rep',
            'text' => $raw,
            'locked' => false,
        ]]);
    }

    private static function normalizeCommentEntries(array $items): array
    {
        $normalized = [];
        foreach ($items as $item) {
            if (is_string($item)) {
                $text = trim($item);
                if ($text === '') {
                    continue;
                }
                $normalized[] = [
                    'type' => 'sale_rep',
                    'text' => $text,
                    'locked' => false,
                    'user_id' => null,
                    'user_name' => null,
                    'at' => null,
                ];
                continue;
            }

            if (!is_array($item)) {
                continue;
            }

            $text = trim((string) ($item['text'] ?? ''));
            if ($text === '') {
                continue;
            }

            $normalized[] = [
                'type' => ($item['type'] ?? '') === 'revision' ? 'revision' : 'sale_rep',
                'text' => $text,
                'locked' => array_key_exists('locked', $item) ? !empty($item['locked']) : false,
                'user_id' => $item['user_id'] ?? null,
                'user_name' => $item['user_name'] ?? null,
                'at' => $item['at'] ?? null,
                'locked_at' => $item['locked_at'] ?? null,
            ];
        }

        return array_values($normalized);
    }

    public static function parseAttachments($raw): array
    {
        if (is_array($raw)) {
            return array_values(array_filter(array_map('trim', $raw)));
        }

        $raw = trim((string) $raw);
        if ($raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return array_values(array_filter(array_map(function ($item) {
                return trim((string) $item);
            }, $decoded)));
        }

        if (strpos($raw, ',') !== false) {
            return array_values(array_filter(array_map('trim', explode(',', $raw))));
        }

        return [$raw];
    }

    public static function attachmentType(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH);
        $ext = strtolower(pathinfo((string) $path, PATHINFO_EXTENSION));

        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg'], true)) {
            return 'image';
        }

        if (in_array($ext, ['mp4', 'webm', 'ogg', 'mov', 'm4v'], true)) {
            return 'video';
        }

        return 'file';
    }
}
